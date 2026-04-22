<?php

$page_title = "Fee Management";

require_once '../config/db.php';

require_once '../config/auth.php';



requireAdmin();



$db = new Database();

$conn = $db->getConnection();



// Handle AJAX request for fee status check

if (isset($_GET['check_fee_status']) && !empty($_GET['check_fee_status'])) {

    $fee_id = $_GET['check_fee_status'];

    

    $get_fee = $conn->prepare("SELECT amount, paid_amount, due_amount, status FROM fees WHERE id = ?");

    $get_fee->bind_param("i", $fee_id);

    $get_fee->execute();

    $fee_data = $get_fee->get_result()->fetch_assoc();

    

    if ($fee_data) {

        header('Content-Type: application/json');

        echo json_encode([

            'amount' => floatval($fee_data['amount']),

            'paid_amount' => floatval($fee_data['paid_amount']),

            'due_amount' => floatval($fee_data['due_amount']),

            'status' => $fee_data['status']

        ]);

        exit();

    } else {

        header('Content-Type: application/json');

        echo json_encode(['error' => 'Fee not found']);

        exit();

    }

}





// Handle CSV export

if (isset($_GET['export']) && $_GET['export'] == 'csv') {

    // Get fees with student details and payment totals

    $fees = $conn->query("

        SELECT f.*, s.name as student_name, s.email as student_email, s.phone as student_phone, s.address as student_address,

               COALESCE(SUM(p.amount), 0) as total_paid,

               MAX(p.payment_date) as last_payment_date,

               GROUP_CONCAT(p.transaction_id ORDER BY p.payment_date DESC SEPARATOR ', ') as transaction_ids,

               GROUP_CONCAT(DISTINCT p.payment_method ORDER BY p.payment_date DESC) as payment_methods

        FROM fees f

        JOIN students s ON f.student_id = s.id

        LEFT JOIN payments p ON f.id = p.fee_id

        GROUP BY f.id

        ORDER BY f.due_date DESC

    ")->fetch_all(MYSQLI_ASSOC);

    

    header('Content-Type: text/csv');

    header('Content-Disposition: attachment; filename="fees_export.csv"');

    header('Cache-Control: no-cache, must-revalidate');

    header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

    

    $output = fopen('php://output', 'w');

    

    // Add BOM to fix Excel encoding issues

    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    

    // CSV headers

    fputcsv($output, ['Student Name', 'Email', 'Phone', 'Address', 'Total Amount', 'Due Date', 'Status', 'Amount Paid', 'Due Amount', 'Transaction IDs', 'Last Payment Date']);

    

    foreach ($fees as $fee) {

        fputcsv($output, [

            $fee['student_name'],

            $fee['student_email'],

            $fee['student_phone'],

            $fee['student_address'],

            $fee['amount'],

            $fee['due_date'] ? date('d/m/Y', strtotime($fee['due_date'])) : '',

            ucfirst($fee['status']),

            $fee['total_paid'],

            $fee['amount'] - $fee['total_paid'],

            $fee['transaction_ids'] ? $fee['transaction_ids'] : '',

            $fee['last_payment_date'] ? date('d/m/Y', strtotime($fee['last_payment_date'])) : ''

        ]);

    }

    

    fclose($output);

    exit();

}



require_once '../includes/header.php';

require_once '../includes/sidebar.php';



$message = '';

$error = '';



// Handle fee operations

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['add_fee'])) {

        $student_id = $_POST['student_id'];

        $amount = $_POST['amount'];

        $due_date = $_POST['due_date'];

        

        $stmt = $conn->prepare("INSERT INTO fees (student_id, amount, due_amount, due_date) VALUES (?, ?, ?, ?)");

        $stmt->bind_param("idds", $student_id, $amount, $amount, $due_date);

        

        if ($stmt->execute()) {

            $message = "Fee added successfully";

        } else {

            $error = "Failed to add fee";

        }

    }

    

    if (isset($_POST['add_payment'])) {

    $fee_id = $_POST['fee_id'];

    $student_id = $_POST['student_id'];

    $amount = $_POST['amount'];

    $payment_date = $_POST['payment_date'];

    $payment_method = $_POST['payment_method'];

    $transaction_id = $_POST['transaction_id'];

    

    // IMMEDIATE VALIDATION: Check fee status before any processing

    $quick_check = $conn->prepare("SELECT due_amount, status FROM fees WHERE id = ?");

    $quick_check->bind_param("i", $fee_id);

    $quick_check->execute();

    $fee_status = $quick_check->get_result()->fetch_assoc();

    

    if (!$fee_status) {

        $error = "Fee not found.";

    } elseif ($fee_status['due_amount'] <= 0 || $fee_status['status'] == 'paid') {

        $error = "This fee has already been fully paid. No additional payments can be made.";

    } else {

        // Proceed with payment processing only if fee is still payable

        $conn->begin_transaction();

        

        try {

            // Get current fee details using proper schema

            $get_fee_details = $conn->prepare("SELECT amount, paid_amount, due_amount, status FROM fees WHERE id = ?");

            $get_fee_details->bind_param("i", $fee_id);

            $get_fee_details->execute();

            $fee_details = $get_fee_details->get_result()->fetch_assoc();

            

            if (!$fee_details) {

                throw new Exception("Fee not found.");

            }

            

            // CORE CALCULATION: Use proper database fields

            $total_amount = $fee_details['amount'];

            $paid_amount = $fee_details['paid_amount'];

            $due_amount = $fee_details['due_amount'];

            

            // DEBUG: Log current state

            error_log("Payment attempt - Fee ID: $fee_id, Total: ₹$total_amount, Paid: ₹$paid_amount, Due: ₹$due_amount, Payment Amount: ₹$amount");

            

            // CORE VALIDATION: Prevent overpayment

            if ($amount > $due_amount) {

                throw new Exception("Payment amount (₹" . number_format($amount, 2) . ") exceeds due amount (₹" . number_format($due_amount, 2) . ").");

            }

            

            if ($due_amount <= 0) {

                throw new Exception("This fee has already been fully paid. No additional payments can be made.");

            }



            // DATABASE LOGIC: Insert each payment into payments table

            $stmt = $conn->prepare("INSERT INTO payments (fee_id, student_id, amount, payment_date, payment_method, transaction_id) VALUES (?, ?, ?, ?, ?, ?)");

            $stmt->bind_param("iidsss", $fee_id, $student_id, $amount, $payment_date, $payment_method, $transaction_id);

            $stmt->execute();

            

            // CORE CALCULATION: Update paid_amount incrementally

            $new_paid_amount = $paid_amount + $amount;

            

            // CORRECT STATUS LOGIC: Apply business rules

            if ($new_paid_amount == 0) {

                $status = 'unpaid';

            } elseif ($new_paid_amount < $total_amount) {

                $status = 'partial';

            } elseif ($new_paid_amount >= $total_amount) {

                $status = 'paid';

            } else {

                $status = 'unpaid'; // fallback

            }

            

            // Update fee record with new paid_amount, due_amount and status
            $new_due_amount = $total_amount - $new_paid_amount;
            $update_fee = $conn->prepare("UPDATE fees SET paid_amount = ?, due_amount = ?, status = ? WHERE id = ?");
            $update_fee->bind_param("ddsi", $new_paid_amount, $new_due_amount, $status, $fee_id);
            $update_fee->execute();

            

            $conn->commit();

            $message = "Payment recorded successfully";

        } catch (Exception $e) {

            $conn->rollback();

            $error = "Failed to record payment: " . $e->getMessage();

        }

    }

    }

}



// Get fees with student details using proper schema and fix due_amount calculation
$fees_query = "
    SELECT f.*, s.name as student_name, s.email as student_email, s.profile_photo,
           (f.amount - f.paid_amount) as calculated_due_amount
    FROM fees f
    JOIN students s ON f.student_id = s.id
    ORDER BY f.due_date DESC
";
$fees_result = $conn->query($fees_query);
$fees = $fees_result->fetch_all(MYSQLI_ASSOC);

// Update due_amount in database for consistency
$update_due_amount = $conn->prepare("UPDATE fees SET due_amount = amount - paid_amount");
$update_due_amount->execute();



// Get students for dropdown - exclude those who have fully paid fees

$students = $conn->query("

    SELECT s.id, s.name, s.email 

    FROM students s 

    WHERE s.status = 'active' 

    AND s.id NOT IN (

        SELECT DISTINCT f.student_id 

        FROM fees f 

        WHERE f.status = 'paid'

    )

    ORDER BY s.name

")->fetch_all(MYSQLI_ASSOC);



// Get students who have fully paid fees (for notification)

$paid_students = $conn->query("

    SELECT DISTINCT s.id, s.name, s.email 

    FROM students s 

    JOIN fees f ON s.id = f.student_id 

    WHERE f.status = 'paid' AND s.status = 'active'

    ORDER BY s.name

")->fetch_all(MYSQLI_ASSOC);



// Get statistics using correct schema calculations

$total_fees_result = $conn->query("SELECT SUM(amount) as total FROM fees")->fetch_assoc();

$total_fees = $total_fees_result['total'] ?? 0;



$collected_fees_result = $conn->query("SELECT SUM(paid_amount) as total FROM fees")->fetch_assoc();

$collected_fees = $collected_fees_result['total'] ?? 0;



$pending_fees_result = $conn->query("SELECT SUM(due_amount) as total FROM fees")->fetch_assoc();

$pending_fees = $pending_fees_result['total'] ?? 0;



?>



<div class="col-md-9 col-lg-10">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2 class="text-danger fw-bold" style="font-size: 1.8rem; text-transform: uppercase; letter-spacing: 1px; text-shadow: 2px 2px 4px rgba(0,0,0,0.3);">

            <i class="fas fa-rupee-sign me-2" style="color: #EF4444;"></i>

            Fee Management

            <i class="fas fa-credit-card ms-2" style="color: #EF4444;"></i>

        </h2>

        <div>

            <?php if (!empty($students)): ?>

                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFeeModal">

                    <i class="fas fa-plus"></i> Add Fee

                </button>

            <?php else: ?>

                <button class="btn btn-secondary" disabled>

                    <i class="fas fa-plus"></i> Add Fee (No eligible students)

                </button>

            <?php endif; ?>

            <a href="fees.php?export=csv" class="btn btn-secondary ms-2">

                <i class="fas fa-download"></i> Export CSV

            </a>

            <button class="btn btn-danger ms-2" onclick="exportFeesPDF()">

                <i class="fas fa-file-alt"></i> Generate Report

            </button>

        </div>

    </div>



    <?php if ($message): ?>

        <div class="alert alert-success"><?php echo $message; ?></div>

    <?php endif; ?>



    <?php if ($error): ?>

        <div class="alert alert-danger"><?php echo $error; ?></div>

    <?php endif; ?>



    

    

    <?php if (empty($students) && empty($paid_students)): ?>

        <div class="alert alert-warning">

            <i class="fas fa-exclamation-triangle me-2"></i>

            <strong>No students found!</strong> Please add students to the system first.

        </div>

    <?php endif; ?>



    <!-- Fee Statistics -->

    <div class="row mb-4">

        <div class="col-md-3">

            <div class="stat-card ui-3d">

                <div class="stat-number">₹<?php echo number_format($total_fees, 2); ?></div>

                <div class="stat-label">Total Fees</div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card ui-3d">

                <div class="stat-number">₹<?php echo number_format($collected_fees, 2); ?></div>

                <div class="stat-label">Collected</div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card ui-3d">

                <div class="stat-number">₹<?php echo number_format($pending_fees, 2); ?></div>

                <div class="stat-label">Pending</div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card ui-3d">

                <div class="stat-number"><?php echo $total_fees > 0 ? round(($collected_fees / $total_fees) * 100, 1) : 0; ?>%</div>

                <div class="stat-label">Collection Rate</div>

            </div>

        </div>

    </div>



    <!-- Fees Table -->

    <div class="card shadow-lg border-0" style="background: var(--card-bg); border: 1px solid var(--border-color); box-shadow: var(--shadow-lg);">

        <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); box-shadow: 0 4px 20px rgba(109, 93, 246, 0.6); border-bottom: 2px solid #6D5DF6;">

            <h5 class="mb-0 text-center fw-bold" style="font-size: 1.2rem; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);">

                <i class="fas fa-file-invoice-dollar me-2 animate-pulse" style="color: #22C55E;"></i>

                <span class="bg-white text-danger px-4 py-2 rounded-pill fw-bold">Fee Records</span>

                <i class="fas fa-receipt ms-2 animate-pulse" style="color: #22C55E;"></i>

            </h5>

        </div>

        <div class="card-body p-0" style="background: var(--card-bg);">

            <div class="table-responsive">

                <table class="table table-hover mb-0" style="background: var(--card-bg);">

                    <thead class="bg-gradient sticky-top" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); color: white; z-index: 10; border-bottom: 2px solid #6D5DF6;">

                        <tr style="height: 60px;">

                            <th class="border-0 text-warning"><i class="fas fa-user-graduate me-1"></i>Student</th>

                            <th class="border-0 text-success"><i class="fas fa-rupee-sign me-1"></i>Amount</th>

                            <th class="border-0 text-info"><i class="fas fa-calendar me-1"></i>Due Date</th>

                            <th class="border-0 text-warning"><i class="fas fa-info-circle me-1"></i>Status</th>

                            <th class="border-0 text-success"><i class="fas fa-hand-holding-usd me-1"></i>Paid Amount</th>

                            <th class="border-0 text-info"><i class="fas fa-calendar-check me-1"></i>Payment Date</th>

                            <th class="border-0 text-light"><i class="fas fa-cogs me-1"></i>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($fees as $fee): ?>

                        <tr style="height: 70px; vertical-align: middle;" style="border-left: 4px solid <?php echo $fee['status'] == 'paid' ? '#10B981' : ($fee['status'] == 'overdue' ? '#EF4444' : '#F59E0B'); ?>; background: <?php echo $fee['status'] == 'paid' ? 'linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(16, 185, 129, 0.1))' : ($fee['status'] == 'overdue' ? 'linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(239, 68, 68, 0.1))' : 'linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(245, 158, 11, 0.1))'); ?>;">

                            <td class="fw-semibold" style="color: #000000; font-size: 1.05em;">

                                <div class="d-flex align-items-center">

                                    <?php 

                                    // Check if profile_photo column exists and has value

                                    $has_photo = isset($fee['profile_photo']) && !empty($fee['profile_photo']);

                                    if ($has_photo) {

                                        echo '<img src="../uploads/students/' . htmlspecialchars($fee['profile_photo']) . '" 

                                             alt="Profile" class="rounded-circle shadow-sm me-2" 

                                             style="width: 40px; height: 40px; object-fit: cover; border: 2px solid #6D5DF6;">';

                                    } else {

                                        echo '<div class="rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px; background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); color: white; border: 2px solid #6D5DF6;">

                                                <i class="fas fa-user"></i>

                                              </div>';

                                    }

                                    ?>

                                    <div>

                                        <?php echo htmlspecialchars($fee['student_name']); ?>

                                        <br><small style="color: #6B7280;">

                                            <i class="fas fa-envelope me-1" style="color: #6B7280;"></i>

                                            <?php echo htmlspecialchars($fee['student_email']); ?>

                                        </small>

                                    </div>

                                </div>

                            </td>

                            <td class="fw-semibold" style="color: #000000; font-size: 1.1em; font-weight: 600;">

                                <i class="fas fa-money-bill-wave me-1" style="color: #6B7280;"></i>

                                ₹<?php echo number_format($fee['amount'], 2); ?>

                            </td>

                            <td class="fw-semibold" style="color: #000000; font-size: 1.1em; font-weight: 600;">

                                <i class="fas fa-calendar-alt me-1" style="color: #6B7280;"></i>

                                <?php echo date('M d, Y', strtotime($fee['due_date'])); ?>

                            </td>

                            <td class="fw-semibold text-center">
                                <?php 
                                // Use calculated due amount for accurate status
                                $total_amount = $fee['amount'];
                                $paid_amount = $fee['paid_amount'];
                                $calculated_due_amount = $fee['calculated_due_amount'];
                                
                                // CORRECT STATUS LOGIC: Use calculated values
                                if ($paid_amount == 0) {
                                    echo '<span class="badge bg-info" style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);"><i class="fas fa-clock me-1"></i>UNPAID</span>';
                                } elseif ($paid_amount < $total_amount) {
                                    echo '<span class="badge bg-warning" style="background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);"><i class="fas fa-hourglass-half me-1"></i>PARTIALLY PAID</span>';
                                    echo '<br><small style="color: #FCD34D;">Due: ₹' . number_format($calculated_due_amount, 2) . '</small>';
                                } elseif ($paid_amount >= $total_amount) {
                                    echo '<span class="badge bg-success" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%);"><i class="fas fa-check-circle me-1"></i>PAID</span>';
                                } else {
                                    echo '<span class="badge bg-info" style="background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%);"><i class="fas fa-clock me-1"></i>UNPAID</span>';
                                }
                                ?>
                            </td>

                            <td class="fw-semibold" style="color: #000000; font-size: 1.1em; font-weight: 600;">

                                <?php if ($fee['paid_amount'] > 0): ?>

                                    <?php echo number_format($fee['paid_amount'], 2); ?>

                                <?php else: ?>

                                    <i class="fas fa-times-circle text-muted me-1" style="color: #6B7280;"></i>

                                    -

                                <?php endif; ?>

                            </td>

                            <td class="fw-semibold" style="color: #000000; font-size: 1.1em; font-weight: 600;">

                                <?php if ($fee['paid_amount'] > 0): ?>

                                    <i class="fas fa-calendar-check me-1" style="color: #6B7280;"></i>

                                    <?php 

                                    // Get the latest payment date

                                    $get_latest_payment = $conn->prepare("SELECT payment_date FROM payments WHERE fee_id = ? ORDER BY payment_date DESC LIMIT 1");

                                    $get_latest_payment->bind_param("i", $fee['id']);

                                    $get_latest_payment->execute();

                                    $latest_payment = $get_latest_payment->get_result()->fetch_assoc();

                                    if ($latest_payment) {

                                        echo date('M d, Y', strtotime($latest_payment['payment_date']));

                                    }

                                    ?>

                                <?php else: ?>

                                    <i class="fas fa-calendar-times me-1" style="color: #6B7280;"></i>

                                    <span style="color: #6B7280;">Not paid</span>

                                <?php endif; ?>

                            </td>

                            <td class="text-center">
                                <?php 
                                // Use calculated due amount for accurate UI logic
                                $total_amount = $fee['amount'];
                                $paid_amount = $fee['paid_amount'];
                                $calculated_due_amount = $fee['calculated_due_amount'];
                                
                                // CORRECT UI LOGIC: Show "Add Payment" button ONLY if calculated_due_amount > 0
                                if ($calculated_due_amount > 0) {
                                    $button_text = ($paid_amount > 0) ? 'Add Payment' : 'Pay Now';
                                    echo '<button class="btn btn-sm btn-success ui-3d" onclick="setPaymentData(' . $fee['id'] . ', ' . $fee['student_id'] . ', ' . $total_amount . ', ' . $paid_amount . ')" data-bs-toggle="modal" data-bs-target="#paymentModal">
                                        <i class="fas fa-money-bill-wave"></i> ' . $button_text . '
                                    </button>';
                                } else {
                                    echo '<span class="text-success"><i class="fas fa-check-circle"></i> Fully Paid</span>';
                                }
                                ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </table>

                

                <?php if (empty($fees)): ?>

                    <div class="text-center py-4">

                        <p class="text-muted">No fee records found</p>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>



<!-- Add Fee Modal -->

<div class="modal fade" id="addFeeModal" tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header bg-primary text-white">

                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add Fee</h5>

                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>

            </div>

            <form method="POST">

                <div class="modal-body">

                    <div class="mb-3">

                        <label class="form-label"><i class="fas fa-user-graduate me-2 text-primary"></i>Student</label>

                        <select class="form-control" name="student_id" required>

                            <option value="">Select Student</option>

                            <?php foreach ($students as $student): ?>

                                <option value="<?php echo $student['id']; ?>">

                                    <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['email']); ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="mb-3">

                        <label class="form-label"><i class="fas fa-rupee-sign me-2 text-success"></i>Amount (₹)</label>

                        <input type="number" class="form-control" name="amount" min="0" step="0.01" required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label"><i class="fas fa-calendar-alt me-2 text-info"></i>Due Date</label>

                        <input type="date" class="form-control" name="due_date" required>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>

                    <button type="submit" name="add_fee" class="btn btn-success ui-3d" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);">Add Fee</button>

                </div>

            </form>

        </div>

    </div>

</div>



<!-- Payment Modal -->

<div class="modal fade" id="paymentModal" tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header bg-success text-white">

                <h5 class="modal-title"><i class="fas fa-money-bill-wave me-2"></i>Record Payment</h5>

                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>

            </div>

            <form method="POST">

                <div class="modal-body">

                    <input type="hidden" id="paymentFeeId" name="fee_id">

                    <input type="hidden" id="paymentStudentId" name="student_id">

                    

                    <div class="mb-3">

                        <label class="form-label"><i class="fas fa-tag me-2 text-primary"></i>Fee Amount</label>

                        <input type="text" class="form-control" id="paymentAmount" readonly>

                    </div>

                    

                    <div class="mb-3">

                        <label class="form-label"><i class="fas fa-rupee-sign me-2 text-success"></i>Payment Amount (₹)</label>

                        <input type="number" class="form-control" name="amount" min="0" step="0.01" required>

                    </div>

                    

                    <div class="mb-3">

                        <label class="form-label"><i class="fas fa-calendar-alt me-2 text-info"></i>Payment Date</label>

                        <input type="date" class="form-control" name="payment_date" required>

                    </div>

                    

                    <div class="mb-3">

                        <label class="form-label"><i class="fas fa-credit-card me-2 text-warning"></i>Payment Method</label>

                        <select class="form-control" name="payment_method" required>

                            <option value="">Select Method</option>

                            <option value="cash">Cash</option>

                            <option value="bank_transfer">Bank Transfer</option>

                            <option value="cheque">Cheque</option>

                            <option value="online">Online Payment</option>

                        </select>

                    </div>

                    

                    <div class="mb-3">

                        <label class="form-label"><i class="fas fa-receipt me-2 text-secondary"></i>Transaction ID (Optional)</label>

                        <input type="text" class="form-control" name="transaction_id">

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>

                    <button type="submit" name="add_payment" class="btn btn-primary ui-3d">Record Payment</button>

                </div>

            </form>

        </div>

    </div>

</div>



<?php require_once '../includes/footer.php'; ?>



<script>

function setPaymentData(feeId, studentId, totalAmount, paidAmount = 0) {

    // BUSINESS RULES: Calculate amounts

    const dueAmount = totalAmount - paidAmount;

    

    // PREVENTION: Check if fee is already fully paid

    if (dueAmount <= 0) {

        alert('This fee has already been fully paid. No additional payments can be made.');

        return false;

    }

    

    // ADDITIONAL SERVER-SIDE VALIDATION: Make AJAX call to verify fee status

    fetch(`fees.php?check_fee_status=${feeId}`, {

        method: 'GET',

        headers: {

            'X-Requested-With': 'XMLHttpRequest'

        }

    })

    .then(response => response.json())

    .then(data => {

        if (data.due_amount <= 0) {

            alert('This fee has already been fully paid. No additional payments can be made.');

            return false;

        }

        

        // If fee is still payable, proceed with modal

        proceedWithPayment(feeId, studentId, totalAmount, paidAmount, dueAmount);

    })

    .catch(error => {

        console.error('Error checking fee status:', error);

        // Fallback to client-side calculation if AJAX fails

        proceedWithPayment(feeId, studentId, totalAmount, paidAmount, dueAmount);

    });

    

    return false;

}



function proceedWithPayment(feeId, studentId, totalAmount, paidAmount, dueAmount) {

    document.getElementById('paymentFeeId').value = feeId;

    document.getElementById('paymentStudentId').value = studentId;

    

    // Update payment modal with business logic

    document.getElementById('paymentAmount').value = '₹' + totalAmount.toFixed(2);

    

    // Show payment breakdown following business rules

    const balanceInfo = document.createElement('div');

    balanceInfo.className = 'alert alert-info mt-2';

    balanceInfo.innerHTML = `

        <strong>Payment Breakdown:</strong><br>

        <i class="fas fa-receipt me-1"></i>Total Fee: ₹${totalAmount.toFixed(2)}<br>

        <i class="fas fa-hand-holding-usd me-1"></i>Already Paid: ₹${paidAmount.toFixed(2)}<br>

        <i class="fas fa-calculator me-1"></i>Due Amount: ₹${dueAmount.toFixed(2)}

    `;

    

    // Remove existing balance info and errors

    const existingBalance = document.querySelector('.alert-info');

    const existingError = document.querySelector('.alert-danger');

    if (existingBalance) existingBalance.remove();

    if (existingError) existingError.remove();

    

    // Add balance info after the fee amount field

    const feeAmountField = document.getElementById('paymentAmount').parentNode;

    feeAmountField.appendChild(balanceInfo);

    

    // Set today's date as default

    const today = new Date().toISOString().split('T')[0];

    document.querySelector('input[name="payment_date"]').value = today;

}



// Add form validation to prevent submission of fully paid fees

document.addEventListener('DOMContentLoaded', function() {

    const paymentForm = document.querySelector('form[method="POST"]');

    if (paymentForm) {

        paymentForm.addEventListener('submit', function(e) {

            const feeAmount = document.getElementById('paymentAmount').value;

            const totalAmount = parseFloat(feeAmount.replace('₹', ''));

            const paidAmount = parseFloat(document.querySelector('.alert-info')?.innerHTML.match(/Already Paid: ₹([\d,.]+)/)?.[1] || '0');

            const dueAmount = totalAmount - paidAmount;

            

            if (dueAmount <= 0) {

                e.preventDefault();

                alert('This fee has already been fully paid. No additional payments can be made.');

                return false;

            }

        });

    }

});

// PDF Export Function
function exportFeesPDF() {
    // Show loading message
    const loadingDiv = document.createElement('div');
    loadingDiv.className = 'alert alert-info';
    loadingDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating report...';
    
    // Insert loading message at the top of the page
    const container = document.querySelector('.col-md-9.col-lg-10');
    container.insertBefore(loadingDiv, container.firstChild);
    
    // Get fees data from the current page table
    const table = document.querySelector('.table');
    if (!table) {
        loadingDiv.remove();
        const errorDiv = document.createElement('div');
        errorDiv.className = 'alert alert-danger';
        errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Could not find fees table';
        container.insertBefore(errorDiv, container.firstChild);
        return;
    }
    
    // Extract data from table
    const rows = table.querySelectorAll('tbody tr');
    let feesData = [];
    
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        if (cells.length >= 6) {
            feesData.push({
                student_name: cells[0].textContent.trim(),
                amount: cells[1].textContent.trim(),
                due_date: cells[2].textContent.trim(),
                status: cells[3].textContent.trim(),
                paid_amount: cells[4].textContent.trim(),
                payment_date: cells[5].textContent.trim()
            });
        }
    });
    
    // Generate HTML report
    const html = generateReportHTML(feesData);
    
    // Remove loading message
    loadingDiv.remove();
    
    // Create and download the file
    const blob = new Blob([html], { type: 'text/html' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'fees_report_' + new Date().toISOString().split('T')[0] + '.html';
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);
    
    // Show success message
    const successDiv = document.createElement('div');
    successDiv.className = 'alert alert-success';
    successDiv.innerHTML = `
        <i class="fas fa-check-circle me-2"></i>
        Report generated and downloaded successfully! 
        <strong>Note:</strong> This is an HTML report. Use Ctrl+P to save as PDF if needed.
    `;
    container.insertBefore(successDiv, container.firstChild);
    
    // Remove success message after 10 seconds
    setTimeout(() => {
        successDiv.remove();
    }, 10000);
}

function generateReportHTML(feesData) {
    // Calculate summary
    let totalAmount = 0;
    let totalPaid = 0;
    
    feesData.forEach(fee => {
        // Extract numbers from amount strings
        const amount = parseFloat(fee.amount.replace(/[^0-9.]/g, '')) || 0;
        const paid = parseFloat(fee.paid_amount.replace(/[^0-9.]/g, '')) || 0;
        totalAmount += amount;
        totalPaid += paid;
    });
    
    const totalDue = totalAmount - totalPaid;
    const collectionRate = totalAmount > 0 ? ((totalPaid / totalAmount) * 100).toFixed(1) : 0;
    
    let html = `<!DOCTYPE html>
<html>
<head>
    <title>Fees Report - Smart Hostel</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #6D5DF6; text-align: center; border-bottom: 3px solid #6D5DF6; padding-bottom: 10px; margin-bottom: 5px; }
        h2 { text-align: center; color: #666; margin-top: 0; }
        .date { text-align: center; color: #888; margin-bottom: 30px; }
        .summary { background: linear-gradient(135deg, #f8f9ff 0%, #e8ecff 100%); padding: 20px; border-radius: 8px; margin: 20px 0; border: 1px solid #6D5DF6; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .summary-item { background: white; padding: 15px; border-radius: 6px; text-align: center; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .summary-item h3 { margin: 0 0 5px 0; color: #6D5DF6; font-size: 1.8em; }
        .summary-item p { margin: 0; color: #666; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); color: white; font-weight: bold; }
        tr:nth-child(even) { background: #f9f9f9; }
        tr:hover { background: #f5f5ff; }
        .amount { font-weight: bold; color: #2e7d32; }
        .status-paid { color: #10B981; font-weight: bold; }
        .status-partial { color: #F59E0B; font-weight: bold; }
        .status-unpaid { color: #EF4444; font-weight: bold; }
        .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; }
        @media print { body { margin: 10px; } }
    </style>
</head>
<body>
    <div class="container">
        <h1>Smart Hostel Management System</h1>
        <h2>Fees Report</h2>
        <div class="date">Generated: ${new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</div>
        
        <div class="summary">
            <h3 style="margin: 0 0 15px 0; color: #6D5DF6; text-align: center;">Summary Statistics</h3>
            <div class="summary-grid">
                <div class="summary-item">
                    <h3>Rs. ${totalAmount.toFixed(2)}</h3>
                    <p>Total Fees</p>
                </div>
                <div class="summary-item">
                    <h3>Rs. ${totalPaid.toFixed(2)}</h3>
                    <p>Collected</p>
                </div>
                <div class="summary-item">
                    <h3>Rs. ${totalDue.toFixed(2)}</h3>
                    <p>Pending</p>
                </div>
                <div class="summary-item">
                    <h3>${collectionRate}%</h3>
                    <p>Collection Rate</p>
                </div>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Total Amount</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Paid Amount</th>
                    <th>Payment Date</th>
                </tr>
            </thead>
            <tbody>`;
    
    feesData.forEach(fee => {
        let statusClass = '';
        if (fee.status.includes('PAID')) {
            statusClass = 'status-paid';
        } else if (fee.status.includes('PARTIALLY')) {
            statusClass = 'status-partial';
        } else {
            statusClass = 'status-unpaid';
        }
        
        html += `<tr>
            <td>${fee.student_name}</td>
            <td class="amount">${fee.amount}</td>
            <td>${fee.due_date}</td>
            <td class="${statusClass}">${fee.status}</td>
            <td class="amount">${fee.paid_amount}</td>
            <td>${fee.payment_date}</td>
        </tr>`;
    });
    
    html += `</tbody>
        </table>
        
        <div class="footer">
            <p><strong>Smart Hostel Management System</strong></p>
            <p>This is a computer-generated report. Generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</p>
            <p>Total Records: ${feesData.length} fees</p>
        </div>
    </div>
</body>
</html>`;
    
    return html;
}

</script>



<?php

$db->close();

?>

