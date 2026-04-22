<?php

// API endpoint for Razorpay payment verification
require_once '../config/db.php';
require_once '../includes/payment_gateway.php';

header('Content-Type: application/json');

$gateway = new PaymentGateway();
$db = new Database();
$conn = $db->getConnection();

$razorpay_order_id = $_POST['razorpay_order_id'] ?? '';
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_signature = $_POST['razorpay_signature'] ?? '';
$amount = $_POST['amount'] ?? 0;
$student_id = $_POST['student_id'] ?? 0;
$fee_id = $_POST['fee_id'] ?? 0;

if (empty($razorpay_order_id) || empty($razorpay_payment_id) || empty($razorpay_signature)) {
    echo json_encode(['success' => false, 'error' => 'Missing payment details']);
    exit;
}

try {
    // Verify Razorpay signature
    $is_valid = $gateway->verifyRazorpayPayment($razorpay_order_id, $razorpay_payment_id, $razorpay_signature);
    
    if ($is_valid) {
        // Process payment in database
        $result = $gateway->processPayment($student_id, $fee_id, $amount, 'razorpay', [
            'transaction_id' => $razorpay_payment_id,
            'order_id' => $razorpay_order_id,
            'signature' => $razorpay_signature
        ]);
        
        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'payment_id' => $result['payment_id'],
                'message' => 'Payment verified and processed successfully'
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => $result['error']]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid payment signature']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
