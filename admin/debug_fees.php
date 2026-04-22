<?php
// Debug script to check fees table structure
require_once '../config/db.php';

$db = new Database();
$conn = $db->getConnection();

echo "<h2>Fees Table Structure:</h2>";
$result = $conn->query("DESCRIBE fees");
while ($row = $result->fetch_assoc()) {
    echo "<pre>" . print_r($row, true) . "</pre>";
}

echo "<h2>Sample Fees Data:</h2>";
$result = $conn->query("SELECT * FROM fees LIMIT 3");
while ($row = $result->fetch_assoc()) {
    echo "<pre>" . print_r($row, true) . "</pre>";
}

echo "<h2>Payments Table Structure:</h2>";
$result = $conn->query("DESCRIBE payments");
while ($row = $result->fetch_assoc()) {
    echo "<pre>" . print_r($row, true) . "</pre>";
}

echo "<h2>Sample Payments Data:</h2>";
$result = $conn->query("SELECT * FROM payments LIMIT 3");
while ($row = $result->fetch_assoc()) {
    echo "<pre>" . print_r($row, true) . "</pre>";
}

$conn->close();
?>
