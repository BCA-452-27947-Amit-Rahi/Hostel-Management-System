<?php

// Payment processing page
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';
require_once '../includes/payment_gateway.php';

requireAdmin();

$db = new Database();
$conn = $db->getConnection();
$gateway = new PaymentGateway();

// Get student and fee information
$student_id = $_GET['student_id'] ?? null;
$fee_id = $_GET['fee_id'] ?? null;

if (!$student_id || !$fee_id) {
    header('Location: fees.php');
    exit;
}

// Get student details
$student_query = "SELECT * FROM students WHERE id = ?";
$stmt = $conn->prepare($student_query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

// Get fee details
$fee_query = "SELECT * FROM fees WHERE id = ?";
$stmt = $conn->prepare($fee_query);
$stmt->bind_param("i", $fee_id);
$stmt->execute();
$fee = $stmt->get_result()->fetch_assoc();

if (!$student || !$fee) {
    header('Location: fees.php');
    exit;
}

$payment_methods = $gateway->getPaymentMethods();
?>

<div class="col-md-9 col-lg-10 col-12">
    <div class="d-flex justify-content-between align-items-center mb-4 p-4 rounded-3 shadow-lg" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%);">
        <h2 class="text-white fw-bold mb-0">
            <i class="fas fa-credit-card me-3"></i>
            Process Payment
        </h2>
    </div>

    <div class="row">
        <!-- Payment Details -->
        <div class="col-12 col-lg-6 mb-4">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-user me-2"></i>Student Details</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Name:</strong></td>
                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Email:</strong></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Phone:</strong></td>
                            <td><?php echo htmlspecialchars($student['phone']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Room:</strong></td>
                            <td><?php echo htmlspecialchars($student['room_number'] ?? 'Not allocated'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6 mb-4">
            <div class="card shadow-lg">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-file-invoice-dollar me-2"></i>Fee Details</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Total Amount:</strong></td>
                            <td>₹<?php echo number_format($fee['amount'], 2); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Paid Amount:</strong></td>
                            <td>₹<?php echo number_format($fee['paid_amount'], 2); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Due Amount:</strong></td>
                            <td class="text-danger fw-bold">₹<?php echo number_format($fee['due_amount'], 2); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Due Date:</strong></td>
                            <td><?php echo date('d M Y', strtotime($fee['due_date'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Methods -->
    <div class="card shadow-lg">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="fas fa-wallet me-2"></i>Select Payment Method</h5>
        </div>
        <div class="card-body">
            <form id="paymentForm">
                <input type="hidden" id="student_id" value="<?php echo $student_id; ?>">
                <input type="hidden" id="fee_id" value="<?php echo $fee_id; ?>">
                <input type="hidden" id="due_amount" value="<?php echo $fee['due_amount']; ?>">
                
                <div class="row">
                    <?php foreach ($payment_methods as $method_key => $method): ?>
                        <?php if ($method['enabled']): ?>
                            <div class="col-12 col-md-6 col-lg-4 mb-3">
                                <div class="card payment-method-card h-100" data-method="<?php echo $method_key; ?>">
                                    <div class="card-body text-center">
                                        <div class="payment-icon mb-3">
                                            <?php if ($method_key == 'razorpay'): ?>
                                                <i class="fas fa-mobile-alt fa-3x text-primary"></i>
                                            <?php elseif ($method_key == 'stripe'): ?>
                                                <i class="fab fa-stripe fa-3x text-purple"></i>
                                            <?php elseif ($method_key == 'paypal'): ?>
                                                <i class="fab fa-paypal fa-3x text-info"></i>
                                            <?php else: ?>
                                                <i class="fas fa-money-bill-wave fa-3x text-success"></i>
                                            <?php endif; ?>
                                        </div>
                                        <h6 class="card-title"><?php echo htmlspecialchars($method['name']); ?></h6>
                                        <p class="card-text small"><?php echo htmlspecialchars($method['description']); ?></p>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" 
                                                   id="<?php echo $method_key; ?>" value="<?php echo $method_key; ?>">
                                            <label class="form-check-label" for="<?php echo $method_key; ?>">
                                                Select
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="fas fa-calculator me-2"></i>Payment Amount</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <label for="payment_amount" class="form-label">Enter Amount (₹)</label>
                                        <input type="number" class="form-control" id="payment_amount" 
                                               min="1" max="<?php echo $fee['due_amount']; ?>" 
                                               value="<?php echo $fee['due_amount']; ?>" step="0.01" required>
                                        <small class="text-muted">Maximum payable: ₹<?php echo number_format($fee['due_amount'], 2); ?></small>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="payment_notes" class="form-label">Notes (Optional)</label>
                                        <textarea class="form-control" id="payment_notes" rows="3" 
                                                  placeholder="Add any notes about this payment..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-12 text-center">
                        <button type="submit" class="btn btn-success btn-lg px-5" id="processPaymentBtn">
                            <i class="fas fa-lock me-2"></i>Process Secure Payment
                        </button>
                        <a href="fees.php" class="btn btn-secondary btn-lg px-5 ms-2">
                            <i class="fas fa-arrow-left me-2"></i>Back
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Payment Processing Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Processing Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="paymentContent">
                    <!-- Payment content will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.payment-method-card {
    cursor: pointer;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.payment-method-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.payment-method-card.selected {
    border-color: #007bff;
    background-color: #f8f9ff;
}

.payment-icon {
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.form-check-input:checked + .form-check-label {
    font-weight: bold;
    color: #007bff;
}
</style>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script src="https://js.stripe.com/v3/"></script>
<script src="https://www.paypal.com/sdk/js?client-id=YOUR_PAYPAL_CLIENT_ID&currency=USD"></script>

<script>
$(document).ready(function() {
    // Payment method selection
    $('.payment-method-card').click(function() {
        $('.payment-method-card').removeClass('selected');
        $(this).addClass('selected');
        $(this).find('input[type="radio"]').prop('checked', true);
    });

    // Form submission
    $('#paymentForm').submit(function(e) {
        e.preventDefault();
        
        const selectedMethod = $('input[name="payment_method"]:checked').val();
        const amount = $('#payment_amount').val();
        const studentId = $('#student_id').val();
        const feeId = $('#fee_id').val();
        const notes = $('#payment_notes').val();
        
        if (!selectedMethod) {
            alert('Please select a payment method');
            return;
        }
        
        if (amount <= 0) {
            alert('Please enter a valid amount');
            return;
        }
        
        processPayment(selectedMethod, amount, studentId, feeId, notes);
    });

    function processPayment(method, amount, studentId, feeId, notes) {
        const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
        modal.show();
        
        $('#paymentContent').html(`
            <div class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Initializing payment gateway...</p>
            </div>
        `);

        setTimeout(() => {
            switch(method) {
                case 'razorpay':
                    initRazorpay(amount, studentId, feeId, notes);
                    break;
                case 'stripe':
                    initStripe(amount, studentId, feeId, notes);
                    break;
                case 'paypal':
                    initPayPal(amount, studentId, feeId, notes);
                    break;
                case 'offline':
                    processOfflinePayment(amount, studentId, feeId, notes);
                    break;
            }
        }, 1000);
    }

    function initRazorpay(amount, studentId, feeId, notes) {
        $('#paymentContent').html(`
            <div class="text-center">
                <i class="fas fa-mobile-alt fa-3x text-primary mb-3"></i>
                <h5>Razorpay Payment</h5>
                <p>Amount: ₹${amount}</p>
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Connecting to Razorpay...</p>
            </div>
        `);

        // Create order via AJAX
        $.post('api/create_razorpay_order.php', {
            amount: amount,
            student_id: studentId,
            fee_id: feeId,
            notes: notes
        }, function(response) {
            if (response.success) {
                const options = {
                    key: response.key_id,
                    amount: response.amount,
                    currency: response.currency,
                    name: 'Smart Hostel',
                    description: 'Fee Payment',
                    order_id: response.order_id,
                    handler: function (razorpayResponse) {
                        verifyRazorpayPayment(razorpayResponse, amount, studentId, feeId);
                    },
                    prefill: {
                        name: $('#student_name').val(),
                        email: $('#student_email').val(),
                        contact: $('#student_phone').val()
                    },
                    theme: {
                        color: '#3399cc'
                    }
                };
                
                const rzp = new Razorpay(options);
                rzp.open();
                
                bootstrap.Modal.getInstance(document.getElementById('paymentModal')).hide();
            } else {
                $('#paymentContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error: ${response.error}
                    </div>
                `);
            }
        });
    }

    function initStripe(amount, studentId, feeId, notes) {
        $('#paymentContent').html(`
            <div class="text-center">
                <i class="fab fa-stripe fa-3x text-purple mb-3"></i>
                <h5>Stripe Payment</h5>
                <p>Amount: ₹${amount}</p>
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Connecting to Stripe...</p>
            </div>
        `);

        // Create payment intent via AJAX
        $.post('api/create_stripe_payment.php', {
            amount: amount,
            student_id: studentId,
            fee_id: feeId,
            notes: notes
        }, function(response) {
            if (response.success) {
                const stripe = Stripe('pk_test_XXXXXXXXXXXXXXXXXXXXXXXX');
                stripe.confirmCardPayment(response.client_secret, {
                    payment_method: {
                        card: {
                            // Card elements would be here in a real implementation
                        }
                    }
                }).then(function(result) {
                    if (result.error) {
                        $('#paymentContent').html(`
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Payment failed: ${result.error.message}
                            </div>
                        `);
                    } else {
                        processStripePayment(result.paymentIntent, amount, studentId, feeId);
                    }
                });
            } else {
                $('#paymentContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error: ${response.error}
                    </div>
                `);
            }
        });
    }

    function initPayPal(amount, studentId, feeId, notes) {
        $('#paymentContent').html(`
            <div class="text-center">
                <i class="fab fa-paypal fa-3x text-info mb-3"></i>
                <h5>PayPal Payment</h5>
                <p>Amount: ₹${amount}</p>
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3">Connecting to PayPal...</p>
            </div>
        `);

        // PayPal integration would go here
        // For now, show a placeholder
        setTimeout(() => {
            $('#paymentContent').html(`
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    PayPal integration requires additional setup. Please use offline payment or contact support.
                </div>
            `);
        }, 2000);
    }

    function processOfflinePayment(amount, studentId, feeId, notes) {
        $('#paymentContent').html(`
            <div class="text-center">
                <i class="fas fa-money-bill-wave fa-3x text-success mb-3"></i>
                <h5>Offline Payment</h5>
                <p>Amount: ₹${amount}</p>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    Please visit the hostel office to complete this payment.
                </div>
                <div class="mt-3">
                    <strong>Payment Details:</strong><br>
                    Student ID: ${studentId}<br>
                    Fee ID: ${feeId}<br>
                    Amount: ₹${amount}<br>
                    Notes: ${notes || 'None'}
                </div>
                <button class="btn btn-success mt-3" onclick="confirmOfflinePayment()">
                    <i class="fas fa-check me-2"></i>Mark as Paid
                </button>
            </div>
        `);
    }

    function confirmOfflinePayment() {
        const amount = $('#payment_amount').val();
        const studentId = $('#student_id').val();
        const feeId = $('#fee_id').val();
        const notes = $('#payment_notes').val();
        
        $.post('api/process_offline_payment.php', {
            amount: amount,
            student_id: studentId,
            fee_id: feeId,
            notes: notes,
            payment_method: 'offline'
        }, function(response) {
            if (response.success) {
                $('#paymentContent').html(`
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        Payment processed successfully!
                    </div>
                    <div class="mt-3">
                        <strong>Payment ID:</strong> ${response.payment_id}<br>
                        <strong>Amount:</strong> ₹${amount}<br>
                        <strong>Status:</strong> Completed
                    </div>
                    <button class="btn btn-primary mt-3" onclick="window.location.href='fees.php'">
                        <i class="fas fa-arrow-left me-2"></i>Back to Fees
                    </button>
                `);
            } else {
                $('#paymentContent').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Error: ${response.error}
                    </div>
                `);
            }
        });
    }

    function verifyRazorpayPayment(razorpayResponse, amount, studentId, feeId) {
        $.post('api/verify_razorpay_payment.php', {
            razorpay_order_id: razorpayResponse.razorpay_order_id,
            razorpay_payment_id: razorpayResponse.razorpay_payment_id,
            razorpay_signature: razorpayResponse.razorpay_signature,
            amount: amount,
            student_id: studentId,
            fee_id: feeId
        }, function(response) {
            if (response.success) {
                alert('Payment successful! Payment ID: ' + response.payment_id);
                window.location.href = 'fees.php';
            } else {
                alert('Payment verification failed: ' + response.error);
            }
        });
    }
});
</script>

<?php require_once '../includes/footer.php'; ?>
