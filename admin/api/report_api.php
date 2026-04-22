<?php
// Ultra-simple PDF API - save file in accessible location
header('Content-Type: application/json');

// Clean any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

try {
    // Database connection
    $host = "localhost";
    $username = "root";
    $password = "";
    $dbname = "smart_hostel";
    
    $conn = new mysqli($host, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        throw new Exception("Database connection failed");
    }
    
    // Get fees data
    $sql = "SELECT f.id, f.amount, f.due_date, f.paid_amount, s.name as student_name 
            FROM fees f 
            JOIN students s ON f.student_id = s.id 
            ORDER BY f.due_date DESC 
            LIMIT 20";
    
    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }
    
    $fees = [];
    while ($row = $result->fetch_assoc()) {
        $fees[] = $row;
    }
    
    // Create HTML content
    $html = '<!DOCTYPE html>
<html>
<head>
    <title>Fees Report - Smart Hostel</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #6D5DF6; text-align: center; border-bottom: 3px solid #6D5DF6; padding-bottom: 10px; }
        .summary { background: #f8f9ff; padding: 15px; border-radius: 5px; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #6D5DF6; color: white; font-weight: bold; }
        tr:nth-child(even) { background: #f9f9f9; }
        .amount { font-weight: bold; color: #2e7d32; }
        .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Smart Hostel Management System</h1>
        <h2 style="text-align: center; color: #666;">Fees Report</h2>
        <p style="text-align: center; color: #888;">Generated: ' . date('d M Y, h:i A') . '</p>
        
        <div class="summary">
            <h3>Summary</h3>
            <p><strong>Total Records:</strong> ' . count($fees) . ' fees</p>
            <p><strong>Total Amount:</strong> Rs. ' . number_format(array_sum(array_column($fees, 'amount')), 2) . '</p>
            <p><strong>Total Paid:</strong> Rs. ' . number_format(array_sum(array_column($fees, 'paid_amount')), 2) . '</p>
        </div>
        
        <table>
            <tr>
                <th>Student Name</th>
                <th>Total Amount</th>
                <th>Paid Amount</th>
                <th>Due Amount</th>
                <th>Due Date</th>
            </tr>';
    
    foreach ($fees as $fee) {
        $due_amount = $fee['amount'] - $fee['paid_amount'];
        $html .= '<tr>
            <td>' . htmlspecialchars($fee['student_name']) . '</td>
            <td class="amount">Rs. ' . number_format($fee['amount'], 2) . '</td>
            <td class="amount">Rs. ' . number_format($fee['paid_amount'], 2) . '</td>
            <td class="amount">Rs. ' . number_format($due_amount, 2) . '</td>
            <td>' . date('d M Y', strtotime($fee['due_date'])) . '</td>
        </tr>';
    }
    
    $html .= '</table>
        
        <div class="footer">
            <p><strong>Smart Hostel Management System</strong></p>
            <p>This is a computer-generated report. Page 1 of 1</p>
        </div>
    </div>
</body>
</html>';
    
    // Save file in current directory (admin folder)
    $filename = 'fees_report_' . date('Y-m-d_H-i-s') . '.html';
    $filepath = $filename;
    
    if (file_put_contents($filepath, $html)) {
        echo json_encode([
            'success' => true,
            'file' => $filename, // Just the filename since it's in the same directory
            'count' => count($fees),
            'message' => 'Report saved in admin directory'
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
