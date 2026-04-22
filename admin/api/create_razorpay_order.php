<?php

// API endpoint for Razorpay order creation
require_once '../config/db.php';
require_once '../includes/payment_gateway.php';

header('Content-Type: application/json');

$gateway = new PaymentGateway();
$db = new Database();
$conn = $db->getConnection();

$amount = $_POST['amount'] ?? 0;
$student_id = $_POST['student_id'] ?? 0;
$fee_id = $_POST['fee_id'] ?? 0;
$notes = $_POST['notes'] ?? '';

if ($amount <= 0 || $student_id <= 0 || $fee_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

try {
    // Create Razorpay order
    $order_data = $gateway->createRazorpayOrder($amount, 'INR', 'fee_' . $fee_id, [
        'student_id' => $student_id,
        'fee_id' => $fee_id,
        'notes' => $notes
    ]);
    
    if (isset($order_data['id'])) {
        echo json_encode([
            'success' => true,
            'order_id' => $order_data['id'],
            'amount' => $order_data['amount'],
            'currency' => $order_data['currency'],
            'key_id' => $gateway->config['razorpay']['key_id']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to create order']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
