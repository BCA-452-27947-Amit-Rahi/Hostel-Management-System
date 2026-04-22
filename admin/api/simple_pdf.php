<?php
// Minimal PDF API - avoid all potential issues
header('Content-Type: application/json');

// Clean any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

try {
    // Check if database connection works
    $host = "localhost";
    $username = "root";
    $password = "";
    $dbname = "smart_hostel";
    
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed");
    }
    
    // Simple query to get fees data
    $sql = "SELECT f.id, f.amount, f.due_date, f.paid_amount, s.name as student_name 
            FROM fees f 
            JOIN students s ON f.student_id = s.id 
            ORDER BY f.due_date DESC 
            LIMIT 10";
    
    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }
    
    $fees = [];
    while ($row = $result->fetch_assoc()) {
        $fees[] = $row;
    }
    
    // Create simple HTML
    $html = '<!DOCTYPE html>
<html>
<head>
    <title>Fees Report</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h1>Fees Report</h1>
    <p>Generated: ' . date('Y-m-d H:i:s') . '</p>
    <table>
        <tr>
            <th>Student Name</th>
            <th>Amount</th>
            <th>Paid</th>
            <th>Due Date</th>
        </tr>';
    
    foreach ($fees as $fee) {
        $html .= '<tr>
            <td>' . htmlspecialchars($fee['student_name']) . '</td>
            <td>Rs. ' . number_format($fee['amount'], 2) . '</td>
            <td>Rs. ' . number_format($fee['paid_amount'], 2) . '</td>
            <td>' . $fee['due_date'] . '</td>
        </tr>';
    }
    
    $html .= '</table>
</body>
</html>';
    
    // Create directory if needed
    $dir = '../../uploads/pdfs/';
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
    
    // Save file
    $filename = 'fees_report_' . date('Y-m-d_H-i-s') . '.html';
    $filepath = $dir . $filename;
    
    if (file_put_contents($filepath, $html)) {
        echo json_encode([
            'success' => true,
            'file' => 'uploads/pdfs/' . $filename,
            'count' => count($fees)
        ]);
    } else {
        throw new Exception("Failed to save file");
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
