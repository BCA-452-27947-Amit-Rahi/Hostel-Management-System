<?php

// Simple PDF Report Generation API for Fees
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in output

// Enable error logging
ini_set('log_errors', 1);
ini_set('error_log', '../logs/api_errors.log');

try {
    require_once '../config/db.php';
    
    header('Content-Type: application/json');
    
    $db = new Database();
    $conn = $db->getConnection();
    
    if (!$conn) {
        throw new Exception("Database connection failed");
    }
    
    $action = $_GET['action'] ?? '';
    
    if ($action === 'fees_report') {
        generateFeesReport($conn);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    // Log the error
    error_log("PDF API Error: " . $e->getMessage());
    
    // Return JSON error response
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function generateFeesReport($conn) {
    try {
        // Get fees data with student details
        $fees_query = "SELECT f.*, s.name as student_name, s.email as student_email, s.phone as student_phone,
                       COALESCE(SUM(p.amount), 0) as total_paid,
                       MAX(p.payment_date) as last_payment_date
                       FROM fees f
                       JOIN students s ON f.student_id = s.id
                       LEFT JOIN payments p ON f.id = p.fee_id
                       GROUP BY f.id
                       ORDER BY f.due_date DESC";
        
        $result = $conn->query($fees_query);
        if (!$result) {
            throw new Exception("Database query failed: " . $conn->error);
        }
        
        $fees_data = $result->fetch_all(MYSQLI_ASSOC);
        
        // Calculate statistics
        $total_fees = array_sum(array_column($fees_data, 'amount'));
        $collected_fees = array_sum(array_column($fees_data, 'total_paid'));
        $pending_fees = $total_fees - $collected_fees;
        $collection_rate = $total_fees > 0 ? round(($collected_fees / $total_fees) * 100, 1) : 0;
        
        // Generate HTML content
        $html = generateFeesReportHTML($fees_data, $total_fees, $collected_fees, $pending_fees, $collection_rate);
        
        // Create PDF directory if it doesn't exist
        $pdf_dir = '../uploads/pdfs/';
        if (!file_exists($pdf_dir)) {
            if (!mkdir($pdf_dir, 0777, true)) {
                throw new Exception("Failed to create PDF directory");
            }
        }
        
        // Save HTML file
        $filename = 'fees_report_' . date('Y-m-d_H-i-s') . '.html';
        $filepath = $pdf_dir . $filename;
        
        if (file_put_contents($filepath, $html) === false) {
            throw new Exception("Failed to save report file");
        }
        
        // Return relative path for web access
        $web_path = 'uploads/pdfs/' . $filename;
        echo json_encode(['success' => true, 'file' => $web_path]);
        
    } catch (Exception $e) {
        throw new Exception("Failed to generate report: " . $e->getMessage());
    }
}

function generateFeesReportHTML($fees_data, $total_fees, $collected_fees, $pending_fees, $collection_rate) {
    $html = '<!DOCTYPE html>
<html>
<head>
    <title>Fees Report - Smart Hostel</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px; 
            line-height: 1.6;
        }
        .header { 
            text-align: center; 
            border-bottom: 3px solid #6D5DF6; 
            padding-bottom: 20px; 
            margin-bottom: 30px;
        }
        .header h1 { 
            color: #6D5DF6; 
            margin: 0;
            font-size: 2.5em;
        }
        .header p { 
            color: #666; 
            margin: 5px 0;
        }
        .summary { 
            background: linear-gradient(135deg, #f8f9ff 0%, #e8ecff 100%); 
            padding: 20px; 
            border-radius: 10px; 
            margin-bottom: 30px;
            border: 1px solid #6D5DF6;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .summary-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .summary-item h3 {
            margin: 0 0 10px 0;
            color: #6D5DF6;
            font-size: 2em;
        }
        .summary-item p {
            margin: 0;
            color: #666;
            font-weight: bold;
        }
        .fees-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 20px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .fees-table th, .fees-table td { 
            border: 1px solid #ddd; 
            padding: 12px; 
            text-align: left;
        }
        .fees-table th { 
            background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); 
            color: white; 
            font-weight: bold;
            text-transform: uppercase;
        }
        .fees-table tr:nth-child(even) { 
            background-color: #f9f9f9; 
        }
        .fees-table tr:hover { 
            background-color: #f5f5ff; 
        }
        .status-paid { 
            color: #10B981; 
            font-weight: bold;
        }
        .status-partial { 
            color: #F59E0B; 
            font-weight: bold;
        }
        .status-unpaid { 
            color: #EF4444; 
            font-weight: bold;
        }
        .amount { 
            font-weight: bold; 
            color: #1f2937;
        }
        .footer { 
            margin-top: 40px; 
            text-align: center; 
            font-size: 12px; 
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        .page-break {
            page-break-before: always;
        }
        @media print {
            body { margin: 10px; }
            .header { page-break-after: avoid; }
            .fees-table { page-break-inside: auto; }
            .fees-table tr { page-break-inside: avoid; page-break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Smart Hostel Management System</h1>
        <h2>Fees Report</h2>
        <p>Generated on: ' . date('d M Y, h:i A') . '</p>
    </div>
    
    <div class="summary">
        <h3 style="margin: 0 0 20px 0; color: #6D5DF6;">Summary Statistics</h3>
        <div class="summary-grid">
            <div class="summary-item">
                <h3>Rs. ' . number_format($total_fees, 2) . '</h3>
                <p>Total Fees</p>
            </div>
            <div class="summary-item">
                <h3>Rs. ' . number_format($collected_fees, 2) . '</h3>
                <p>Collected</p>
            </div>
            <div class="summary-item">
                <h3>Rs. ' . number_format($pending_fees, 2) . '</h3>
                <p>Pending</p>
            </div>
            <div class="summary-item">
                <h3>' . $collection_rate . '%</h3>
                <p>Collection Rate</p>
            </div>
        </div>
    </div>
    
    <h3 style="color: #6D5DF6; margin-bottom: 15px;">Fee Details</h3>
    <table class="fees-table">
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Total Amount</th>
                <th>Paid Amount</th>
                <th>Due Amount</th>
                <th>Due Date</th>
                <th>Last Payment</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>';
    
    foreach ($fees_data as $fee) {
        $due_amount = $fee['amount'] - $fee['total_paid'];
        $status_class = '';
        $status_text = '';
        
        if ($fee['total_paid'] >= $fee['amount']) {
            $status_class = 'status-paid';
            $status_text = 'PAID';
        } elseif ($fee['total_paid'] > 0) {
            $status_class = 'status-partial';
            $status_text = 'PARTIALLY PAID';
        } else {
            $status_class = 'status-unpaid';
            $status_text = 'UNPAID';
        }
        
        $html .= '<tr>
            <td>' . htmlspecialchars($fee['student_name']) . '</td>
            <td>' . htmlspecialchars($fee['student_email']) . '</td>
            <td>' . htmlspecialchars($fee['student_phone']) . '</td>
            <td class="amount">Rs. ' . number_format($fee['amount'], 2) . '</td>
            <td class="amount">Rs. ' . number_format($fee['total_paid'], 2) . '</td>
            <td class="amount">Rs. ' . number_format($due_amount, 2) . '</td>
            <td>' . date('d M Y', strtotime($fee['due_date'])) . '</td>
            <td>' . ($fee['last_payment_date'] ? date('d M Y', strtotime($fee['last_payment_date'])) : 'Not paid') . '</td>
            <td class="' . $status_class . '">' . $status_text . '</td>
        </tr>';
    }
    
    $html .= '</tbody>
    </table>
    
    <div class="footer">
        <p><strong>Smart Hostel Management System</strong></p>
        <p>This is a computer-generated report. Generated on ' . date('d M Y, h:i A') . '</p>
        <p>Total Records: ' . count($fees_data) . ' fees</p>
    </div>
</body>
</html>';
    
    return $html;
}
?>
