<?php
$page_title = "Fee Details";
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireStudent();

$db = new Database();
$conn = $db->getConnection();
$student_id = $_SESSION['user_id'];

// Get fee records using proper schema
$fees = $conn->query("
    SELECT f.*, p.amount as payment_amount, p.payment_date, p.payment_method, p.transaction_id
    FROM fees f
    LEFT JOIN payments p ON f.id = p.fee_id
    WHERE f.student_id = $student_id
    ORDER BY f.due_date DESC, p.payment_date DESC
")->fetch_all(MYSQLI_ASSOC);

// Group fees by ID to handle multiple payments
$grouped_fees = [];
foreach ($fees as $fee) {
    if (!isset($grouped_fees[$fee['id']])) {
        $grouped_fees[$fee['id']] = [
            'id' => $fee['id'],
            'amount' => $fee['amount'],
            'paid_amount' => $fee['paid_amount'],
            'due_amount' => $fee['due_amount'],
            'due_date' => $fee['due_date'],
            'status' => $fee['status'],
            'payments' => []
        ];
    }
    
    if ($fee['payment_amount']) {
        $grouped_fees[$fee['id']]['payments'][] = [
            'amount' => $fee['payment_amount'],
            'payment_date' => $fee['payment_date'],
            'payment_method' => $fee['payment_method'],
            'transaction_id' => $fee['transaction_id']
        ];
    }
}

// Calculate statistics using proper schema
$total_fees = array_sum(array_column($grouped_fees, 'amount'));
$total_paid = array_sum(array_column($grouped_fees, 'paid_amount'));
$pending_fees = array_sum(array_column($grouped_fees, 'due_amount'));

$db->close();
?>

<div class="col-md-9 col-lg-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Fee Details</h2>
        <div>
            <button class="btn btn-danger me-2" onclick="exportPaymentPDF()">
                <i class="fas fa-file-pdf"></i> Export Payment Report
            </button>
        </div>
    </div>

    <!-- Fee Summary -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($total_fees, 2); ?></div>
                <div class="stat-label">Total Fees</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($total_paid, 2); ?></div>
                <div class="stat-label">Paid Amount</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($pending_fees, 2); ?></div>
                <div class="stat-label">Pending Amount</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_fees > 0 ? round(($total_paid / $total_fees) * 100, 1) : 0; ?>%</div>
                <div class="stat-label">Payment Progress</div>
            </div>
        </div>
    </div>

    <!-- Fee Records -->
    <div class="card shadow-lg border-0 overflow-hidden" style="background: linear-gradient(135deg, #ff6b6b 0%, #4ecdc4 50%, #45b7d1 100%);">
        <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #ff4757 0%, #ff6348 50%, #ff7675 100%); box-shadow: 0 4px 15px rgba(255, 71, 87, 0.4);">
            <h5 class="mb-0 text-center fw-bold" style="font-size: 1.5rem; text-transform: uppercase; letter-spacing: 2px; text-shadow: 2px 2px 4px rgba(0,0,0,0.3);">
                <i class="fas fa-file-invoice-dollar me-3 animate-pulse"></i>
                <span class="bg-white text-danger px-3 py-1 rounded-pill" style="color: #ff4757 !important;">Fee Records</span>
                <i class="fas fa-coins ms-3 animate-pulse"></i>
            </h5>
        </div>
        <div class="card-body p-0 bg-white">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-gradient" style="background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%); color: white;">
                        <tr>
                            <th class="border-0 text-warning"><i class="fas fa-hashtag me-1"></i>Fee ID</th>
                            <th class="border-0 text-success"><i class="fas fa-rupee-sign me-1"></i>Amount</th>
                            <th class="border-0 text-info"><i class="fas fa-calendar me-1"></i>Due Date</th>
                            <th class="border-0 text-warning"><i class="fas fa-info-circle me-1"></i>Status</th>
                            <th class="border-0 text-primary"><i class="fas fa-check-circle me-1"></i>Paid Amount</th>
                            <th class="border-0 text-danger"><i class="fas fa-balance-scale me-1"></i>Balance</th>
                            <th class="border-0 text-light"><i class="fas fa-cog me-1"></i>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grouped_fees as $fee): 
                            $paid_amount = $fee['paid_amount'];
                            $balance = $fee['due_amount'];
                            $is_overdue = $fee['status'] != 'paid' && strtotime($fee['due_date']) < time();
                        ?>
                        <tr class="<?php echo $is_overdue ? 'bg-danger bg-opacity-10' : 'bg-light bg-opacity-50'; ?>" style="border-left: 4px solid <?php echo $fee['status'] == 'paid' ? '#28a745' : ($is_overdue ? '#dc3545' : '#ffc107'); ?>;">
                            <td class="fw-bold" style="color: #6f42c1; font-size: 1.1em;">
                                <i class="fas fa-receipt me-1"></i>#<?php echo $fee['id']; ?>
                            </td>
                            <td class="fw-semibold" style="color: #198754; font-size: 1.05em;">
                                <i class="fas fa-money-bill-wave me-1"></i>₹<?php echo number_format($fee['amount'], 2); ?>
                            </td>
                            <td class="<?php echo $is_overdue ? 'text-danger fw-bold bg-danger bg-opacity-25' : 'text-dark'; ?> px-3 py-2">
                                <i class="fas fa-calendar-alt me-1"></i><?php echo date('M d, Y', strtotime($fee['due_date'])); ?>
                                <?php if ($is_overdue): ?>
                                    <br><span class="badge bg-danger mt-1"><i class="fas fa-exclamation-triangle me-1"></i>OVERDUE</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($fee['status'] == 'paid'): ?>
                                    <span class="badge fs-6" style="background: linear-gradient(135deg, #00ff00 0%, #00cc00 100%); color: #000; border: 2px solid #00aa00; box-shadow: 0 6px 20px rgba(0, 255, 0, 0.5); padding: 10px 18px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">
                                        <i class="fas fa-check-circle me-2"></i>PAID
                                    </span>
                                <?php elseif ($fee['status'] == 'partial'): ?>
                                    <span class="badge fs-6" style="background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); color: #000; padding: 8px 15px;">
                                        <i class="fas fa-hourglass-half me-1"></i>PARTIALLY PAID
                                    </span>
                                <?php elseif ($is_overdue): ?>
                                    <span class="badge bg-gradient fs-6 animate-pulse" style="background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); padding: 8px 15px;">
                                        <i class="fas fa-exclamation-circle me-1"></i>OVERDUE
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-gradient fs-6" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: #fff; padding: 8px 15px;">
                                        <i class="fas fa-clock me-1"></i>UNPAID
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold" style="color: #0d6efd; font-size: 1.05em;">
                                <i class="fas fa-hand-holding-usd me-1"></i>₹<?php echo number_format($paid_amount, 2); ?>
                            </td>
                            <td class="fw-bold" style="font-size: 1.1em; <?php echo $balance > 0 ? 'color: #dc3545; background: #dc354520; padding: 5px 10px; border-radius: 5px;' : 'color: #28a745; background: #28a74520; padding: 5px 10px; border-radius: 5px;'; ?>">
                                <i class="fas fa-<?php echo $balance > 0 ? 'exclamation-triangle' : 'check-circle'; ?> me-1"></i>
                                ₹<?php echo number_format($balance, 2); ?>
                            </td>
                            <td class="text-center">
                                <button class="btn btn-sm btn-info ui-3d" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); border: none; box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3); padding: 6px 15px;" onclick="viewPaymentDetails(<?php echo $fee['id']; ?>)">
                                    <i class="fas fa-eye me-1"></i> View
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($grouped_fees)): ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No fee records found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Payment Instructions -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0">Payment Instructions</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6>Payment Methods</h6>
                    <ul>
                        <li>Cash - Pay at the hostel office</li>
                        <li>Bank Transfer - Transfer to hostel bank account</li>
                        <li>Cheque - Submit cheque at the office</li>
                        <li>Online Payment - Use payment gateway</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Important Notes</h6>
                    <ul>
                        <li>Fees must be paid before the due date</li>
                        <li>Late payment charges may apply</li>
                        <li>Keep payment receipts for future reference</li>
                        <li>Contact admin for any payment issues</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Details Modal -->
<div class="modal fade" id="paymentDetailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-receipt me-2"></i>Payment Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="paymentDetailsContent">
                    <!-- Payment details will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
function viewPaymentDetails(feeId) {
    const fees = <?php echo json_encode(array_values($grouped_fees)); ?>;
    const fee = fees.find(f => f.id == feeId);
    
    if (fee) {
        let paymentsHtml = '';
        if (fee.payments.length > 0) {
            paymentsHtml = `
                <h6 class="text-primary mb-3"><i class="fas fa-history me-2"></i>Payment History</h6>
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="bg-gradient" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%); color: white;">
                            <tr>
                                <th class="border-0 text-warning"><i class="fas fa-rupee-sign me-1"></i>Amount</th>
                                <th class="border-0 text-light"><i class="fas fa-calendar me-1"></i>Date</th>
                                <th class="border-0 text-info"><i class="fas fa-credit-card me-1"></i>Method</th>
                                <th class="border-0 text-warning"><i class="fas fa-hashtag me-1"></i>Transaction ID</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            fee.payments.forEach(payment => {
                paymentsHtml += `
                    <tr>
                        <td>₹${parseFloat(payment.amount).toFixed(2)}</td>
                        <td>${new Date(payment.payment_date).toLocaleDateString()}</td>
                        <td>${payment.payment_method}</td>
                        <td>${payment.transaction_id || '-'}</td>
                    </tr>
                `;
            });
            
            paymentsHtml += `
                        </tbody>
                    </table>
                </div>
            `;
        } else {
            paymentsHtml = '<p class="text-muted">No payments made yet.</p>';
        }
        
        document.getElementById('paymentDetailsContent').innerHTML = `
            <div class="mb-4 p-3 bg-light rounded">
                <h6 class="text-primary mb-3"><i class="fas fa-info-circle me-2"></i>Fee Information</h6>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-2"><i class="fas fa-hashtag text-muted me-2"></i><strong>Fee ID:</strong> #${fee.id}</p>
                        <p class="mb-2"><i class="fas fa-rupee-sign text-success me-2"></i><strong>Total Amount:</strong> <span class="text-success">₹${parseFloat(fee.amount).toFixed(2)}</span></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-2"><i class="fas fa-calendar-alt text-info me-2"></i><strong>Due Date:</strong> ${new Date(fee.due_date).toLocaleDateString()}</p>
                        <p class="mb-2"><i class="fas fa-toggle-on text-warning me-2"></i><strong>Status:</strong> <span class="badge bg-${fee.status == 'paid' ? 'success' : 'warning'}">${fee.status}</span></p>
                    </div>
                </div>
            </div>
            ${paymentsHtml}
        `;
        
        new bootstrap.Modal(document.getElementById('paymentDetailsModal')).show();
    }
}

// PDF Export Function
function exportPaymentPDF() {
    // Show loading message
    const loadingDiv = document.createElement('div');
    loadingDiv.className = 'alert alert-info';
    loadingDiv.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating payment report...';
    
    // Insert loading message at the top of the page
    const container = document.querySelector('.col-md-9.col-lg-10');
    container.insertBefore(loadingDiv, container.firstChild);
    
    // Get student name from session (you may need to adjust this)
    const studentName = '<?php echo isset($_SESSION["user_name"]) ? $_SESSION["user_name"] : "Student"; ?>';
    
    // Get fees data from the current page
    const fees = <?php echo json_encode(array_values($grouped_fees)); ?>;
    
    if (fees.length === 0) {
        loadingDiv.remove();
        const errorDiv = document.createElement('div');
        errorDiv.className = 'alert alert-warning';
        errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>No fee records found to export';
        container.insertBefore(errorDiv, container.firstChild);
        return;
    }
    
    // Calculate statistics
    let totalAmount = 0;
    let totalPaid = 0;
    let totalPending = 0;
    
    fees.forEach(fee => {
        totalAmount += parseFloat(fee.amount);
        totalPaid += parseFloat(fee.paid_amount);
        totalPending += parseFloat(fee.due_amount);
    });
    
    const collectionRate = totalAmount > 0 ? ((totalPaid / totalAmount) * 100).toFixed(1) : 0;
    
    // Generate HTML report
    const html = generatePaymentReportHTML(studentName, fees, totalAmount, totalPaid, totalPending, collectionRate);
    
    // Remove loading message
    loadingDiv.remove();
    
    // Create and download the file
    const blob = new Blob([html], { type: 'text/html' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'payment_report_' + new Date().toISOString().split('T')[0] + '.html';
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
        Payment report generated and downloaded successfully! 
        <strong>Note:</strong> This is an HTML report. Use Ctrl+P to save as PDF if needed.
    `;
    container.insertBefore(successDiv, container.firstChild);
    
    // Remove success message after 10 seconds
    setTimeout(() => {
        successDiv.remove();
    }, 10000);
}

function generatePaymentReportHTML(studentName, fees, totalAmount, totalPaid, totalPending, collectionRate) {
    let html = `<!DOCTYPE html>
<html>
<head>
    <title>Payment Report - Smart Hostel</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            background: #f8f9fa; 
            line-height: 1.6;
        }
        .container { 
            max-width: 1000px; 
            margin: 0 auto; 
            background: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
        }
        h1 { 
            color: #2c3e50; 
            text-align: center; 
            border-bottom: 3px solid #3498db; 
            padding-bottom: 10px; 
            margin-bottom: 5px; 
        }
        h2 { 
            text-align: center; 
            color: #34495e; 
            margin-top: 0; 
            font-size: 1.5em;
        }
        .student-info {
            background: #e8f4f8;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        .date { 
            text-align: center; 
            color: #7f8c8d; 
            margin-bottom: 30px; 
            font-size: 0.9em;
        }
        .summary { 
            background: linear-gradient(135deg, #f8f9ff 0%, #e8ecff 100%); 
            padding: 20px; 
            border-radius: 8px; 
            margin: 20px 0; 
            border: 1px solid #3498db; 
        }
        .summary-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 15px; 
        }
        .summary-item { 
            background: white; 
            padding: 15px; 
            border-radius: 6px; 
            text-align: center; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1); 
            border-left: 3px solid #3498db;
        }
        .summary-item h3 { 
            margin: 0 0 5px 0; 
            color: #2c3e50; 
            font-size: 1.8em; 
        }
        .summary-item p { 
            margin: 0; 
            color: #7f8c8d; 
            font-weight: bold; 
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 12px; 
            text-align: left; 
        }
        th { 
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); 
            color: white; 
            font-weight: bold; 
            text-transform: uppercase;
            font-size: 0.9em;
        }
        tr:nth-child(even) { background: #f9f9f9; }
        tr:hover { background: #f5f5ff; }
        .amount { 
            font-weight: bold; 
            color: #27ae60; 
        }
        .status-paid { 
            color: #27ae60; 
            font-weight: bold; 
            background: #d5f4e6;
            padding: 4px 8px;
            border-radius: 4px;
        }
        .status-partial { 
            color: #f39c12; 
            font-weight: bold; 
            background: #fef9e7;
            padding: 4px 8px;
            border-radius: 4px;
        }
        .status-unpaid { 
            color: #e74c3c; 
            font-weight: bold; 
            background: #fdeaea;
            padding: 4px 8px;
            border-radius: 4px;
        }
        .status-overdue {
            color: #c0392b;
            font-weight: bold;
            background: #fdeaea;
            padding: 4px 8px;
            border-radius: 4px;
        }
        .footer { 
            text-align: center; 
            margin-top: 30px; 
            color: #7f8c8d; 
            font-size: 12px; 
            border-top: 1px solid #ddd; 
            padding-top: 20px; 
        }
        .payment-details {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            margin: 5px 0;
            font-size: 0.85em;
        }
        @media print { 
            body { margin: 10px; } 
            .container { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-building"></i> Smart Hostel Management System</h1>
        <h2><i class="fas fa-file-invoice-dollar"></i> Payment Report</h2>
        
        <div class="student-info">
            <strong><i class="fas fa-user-graduate"></i> Student Name:</strong> ${studentName}<br>
            <strong><i class="fas fa-id-card"></i> Report Type:</strong> Complete Payment History
        </div>
        
        <div class="date">
            <i class="fas fa-calendar"></i> Generated: ${new Date().toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric', 
                hour: '2-digit', 
                minute: '2-digit' 
            })}
        </div>
        
        <div class="summary">
            <h3 style="margin: 0 0 15px 0; color: #2c3e50; text-align: center;">
                <i class="fas fa-chart-pie"></i> Payment Summary
            </h3>
            <div class="summary-grid">
                <div class="summary-item">
                    <h3>Rs. ${totalAmount.toFixed(2)}</h3>
                    <p>Total Fees</p>
                </div>
                <div class="summary-item">
                    <h3>Rs. ${totalPaid.toFixed(2)}</h3>
                    <p>Amount Paid</p>
                </div>
                <div class="summary-item">
                    <h3>Rs. ${totalPending.toFixed(2)}</h3>
                    <p>Pending Amount</p>
                </div>
                <div class="summary-item">
                    <h3>${collectionRate}%</h3>
                    <p>Payment Progress</p>
                </div>
            </div>
        </div>
        
        <h3 style="color: #2c3e50; margin-bottom: 15px;">
            <i class="fas fa-list"></i> Detailed Fee Records
        </h3>
        <table>
            <thead>
                <tr>
                    <th>Fee ID</th>
                    <th>Total Amount</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Paid Amount</th>
                    <th>Balance</th>
                    <th>Payment Details</th>
                </tr>
            </thead>
            <tbody>`;
    
    fees.forEach(fee => {
        const isOverdue = fee.status !== 'paid' && new Date(fee.due_date) < new Date();
        let statusClass = '';
        let statusText = fee.status.toUpperCase();
        
        if (fee.status === 'paid') {
            statusClass = 'status-paid';
        } else if (fee.status === 'partial') {
            statusClass = 'status-partial';
        } else if (isOverdue) {
            statusClass = 'status-overdue';
            statusText = 'OVERDUE';
        } else {
            statusClass = 'status-unpaid';
        }
        
        let paymentDetails = 'No payments made';
        if (fee.payments && fee.payments.length > 0) {
            paymentDetails = '<div class="payment-details">';
            fee.payments.forEach((payment, index) => {
                paymentDetails += `
                    <div style="margin-bottom: 5px;">
                        <strong>Payment ${index + 1}:</strong> Rs.${parseFloat(payment.amount).toFixed(2)} on 
                        ${new Date(payment.payment_date).toLocaleDateString()} via ${payment.payment_method}
                        ${payment.transaction_id ? ` (ID: ${payment.transaction_id})` : ''}
                    </div>
                `;
            });
            paymentDetails += '</div>';
        }
        
        html += `<tr>
            <td>#${fee.id}</td>
            <td class="amount">Rs.${parseFloat(fee.amount).toFixed(2)}</td>
            <td>${new Date(fee.due_date).toLocaleDateString()}</td>
            <td class="${statusClass}">${statusText}</td>
            <td class="amount">Rs.${parseFloat(fee.paid_amount).toFixed(2)}</td>
            <td style="font-weight: bold; color: ${fee.due_amount > 0 ? '#e74c3c' : '#27ae60'};">
                Rs.${parseFloat(fee.due_amount).toFixed(2)}
            </td>
            <td>${paymentDetails}</td>
        </tr>`;
    });
    
    html += `</tbody>
        </table>
        
        <div class="footer">
            <p><strong><i class="fas fa-building"></i> Smart Hostel Management System</strong></p>
            <p>This is a computer-generated report. Generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</p>
            <p>Total Records: ${fees.length} fee entries</p>
            <p><strong>Important:</strong> This report contains confidential payment information. Please handle with care.</p>
        </div>
    </div>
</body>
</html>`;
    
    return html;
}
</script>
