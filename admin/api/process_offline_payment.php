<?php

// API endpoint for offline payment processing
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
$payment_method = $_POST['payment_method'] ?? 'offline';

if ($amount <= 0 || $student_id <= 0 || $fee_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

try {
    // Process offline payment
    $result = $gateway->processPayment($student_id, $fee_id, $amount, $payment_method, [
        'transaction_id' => 'OFFLINE_' . time(),
        'payment_method' => 'offline',
        'notes' => $notes
    ]);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'payment_id' => $result['payment_id'],
            'message' => 'Offline payment processed successfully'
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => $result['error']]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
