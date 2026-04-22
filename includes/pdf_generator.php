<?php

// PDF Report Generation Library
require_once 'config/db.php';

class PDFReportGenerator {
    private $db;
    private $conn;
    
    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }
    
    // Generate Student Report Card PDF
    public function generateStudentReportCard($student_id, $semester = null) {
        $student_query = "SELECT s.*, r.room_number, ra.allocated_at 
                         FROM students s 
                         LEFT JOIN room_allocations ra ON s.id = ra.student_id AND ra.status = 'active'
                         LEFT JOIN rooms r ON ra.room_id = r.id 
                         WHERE s.id = ?";
        $stmt = $this->conn->prepare($student_query);
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        
        if (!$student) {
            return false;
        }
        
        // Get academic records
        $academic_query = "SELECT * FROM academic_records WHERE student_id = ?";
        if ($semester) {
            $academic_query .= " AND semester = ?";
            $stmt = $this->conn->prepare($academic_query);
            $stmt->bind_param("is", $student_id, $semester);
        } else {
            $stmt = $this->conn->prepare($academic_query);
            $stmt->bind_param("i", $student_id);
        }
        $stmt->execute();
        $academic_records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        
        // Get fee status
        $fee_query = "SELECT SUM(amount) as total_fees, SUM(paid_amount) as paid_fees, SUM(due_amount) as due_fees 
                     FROM fees WHERE student_id = ?";
        $stmt = $this->conn->prepare($fee_query);
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $fee_status = $stmt->get_result()->fetch_assoc();
        
        // Generate HTML for PDF
        $html = $this->generateReportCardHTML($student, $academic_records, $fee_status);
        
        return $this->generatePDF($html, "Report_Card_{$student['name']}_" . date('Y-m-d'));
    }
    
    // Generate Fee Receipt PDF
    public function generateFeeReceipt($payment_id) {
        $payment_query = "SELECT p.*, s.name as student_name, s.email as student_email, 
                          f.amount as fee_amount, f.due_date 
                          FROM payments p 
                          JOIN students s ON p.student_id = s.id 
                          JOIN fees f ON p.fee_id = f.id 
                          WHERE p.id = ?";
        $stmt = $this->conn->prepare($payment_query);
        $stmt->bind_param("i", $payment_id);
        $stmt->execute();
        $payment = $stmt->get_result()->fetch_assoc();
        
        if (!$payment) {
            return false;
        }
        
        $html = $this->generateFeeReceiptHTML($payment);
        return $this->generatePDF($html, "Fee_Receipt_{$payment['id']}");
    }
    
    // Generate Hostel Occupancy Report
    public function generateOccupancyReport($date_range = null) {
        $query = "SELECT r.*, COUNT(ra.student_id) as occupied_count,
                 (r.capacity - COUNT(ra.student_id)) as available_count,
                 (COUNT(ra.student_id) * 100 / r.capacity) as occupancy_percentage
                 FROM rooms r
                 LEFT JOIN room_allocations ra ON r.id = ra.room_id AND ra.status = 'active'";
        
        if ($date_range) {
            // Add date filtering if needed
        }
        
        $query .= " GROUP BY r.id ORDER BY r.room_number";
        $result = $this->conn->query($query);
        $rooms = $result->fetch_all(MYSQLI_ASSOC);
        
        $html = $this->generateOccupancyReportHTML($rooms);
        return $this->generatePDF($html, "Occupancy_Report_" . date('Y-m-d'));
    }
    
    // Generate Financial Report
    public function generateFinancialReport($start_date = null, $end_date = null) {
        $query = "SELECT DATE_FORMAT(p.payment_date, '%Y-%m') as month,
                 SUM(p.amount) as total_collected,
                 COUNT(p.id) as total_transactions,
                 AVG(p.amount) as average_payment
                 FROM payments p";
        
        if ($start_date && $end_date) {
            $query .= " WHERE p.payment_date BETWEEN ? AND ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param("ss", $start_date, $end_date);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->conn->query($query);
        }
        
        $financial_data = $result->fetch_all(MYSQLI_ASSOC);
        
        $html = $this->generateFinancialReportHTML($financial_data);
        return $this->generatePDF($html, "Financial_Report_" . date('Y-m-d'));
    }
    
    // Generate Attendance Report
    public function generateAttendanceReport($student_id = null, $month = null) {
        $query = "SELECT a.*, s.name as student_name, s.roll_number
                 FROM attendance a
                 JOIN students s ON a.student_id = s.id
                 WHERE 1=1";
        
        $params = [];
        $types = "";
        
        if ($student_id) {
            $query .= " AND a.student_id = ?";
            $params[] = $student_id;
            $types .= "i";
        }
        
        if ($month) {
            $query .= " AND DATE_FORMAT(a.date, '%Y-%m') = ?";
            $params[] = $month;
            $types .= "s";
        }
        
        if (!empty($params)) {
            $stmt = $this->conn->prepare($query);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->conn->query($query);
        }
        
        $attendance_data = $result->fetch_all(MYSQLI_ASSOC);
        
        $html = $this->generateAttendanceReportHTML($attendance_data);
        return $this->generatePDF($html, "Attendance_Report_" . date('Y-m-d'));
    }
    
    // Generate HTML for Report Card
    private function generateReportCardHTML($student, $academic_records, $fee_status) {
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>Student Report Card</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .student-info { margin: 20px 0; }
        .info-table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        .info-table th, .info-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .info-table th { background-color: #f2f2f2; }
        .academic-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .academic-table th, .academic-table td { border: 1px solid #ddd; padding: 10px; text-align: center; }
        .academic-table th { background-color: #4CAF50; color: white; }
        .fee-status { background-color: #f9f9f9; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Student Report Card</h1>
        <h2>Smart Hostel Management System</h2>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    <div class="student-info">
        <h3>Student Information</h3>
        <table class="info-table">
            <tr><th>Name</th><td>' . htmlspecialchars($student['name']) . '</td></tr>
            <tr><th>Email</th><td>' . htmlspecialchars($student['email']) . '</td></tr>
            <tr><th>Phone</th><td>' . htmlspecialchars($student['phone']) . '</td></tr>
            <tr><th>Room Number</th><td>' . htmlspecialchars($student['room_number']) . '</td></tr>
            <tr><th>Course</th><td>' . htmlspecialchars($student['course']) . '</td></tr>
        </table>
    </div>
    
    <div class="academic-records">
        <h3>Academic Records</h3>
        <table class="academic-table">
            <tr>
                <th>Semester</th>
                <th>Year</th>
                <th>GPA</th>
                <th>Total Credits</th>
                <th>Earned Credits</th>
                <th>Status</th>
            </tr>';
        
        foreach ($academic_records as $record) {
            $html .= '<tr>
                <td>' . htmlspecialchars($record['semester']) . '</td>
                <td>' . htmlspecialchars($record['year']) . '</td>
                <td>' . htmlspecialchars($record['gpa']) . '</td>
                <td>' . htmlspecialchars($record['total_credits']) . '</td>
                <td>' . htmlspecialchars($record['earned_credits']) . '</td>
                <td>' . htmlspecialchars($record['status']) . '</td>
            </tr>';
        }
        
        $html .= '</table>
    </div>
    
    <div class="fee-status">
        <h3>Fee Status</h3>
        <table class="info-table">
            <tr><th>Total Fees</th><td>₹' . number_format($fee_status['total_fees'], 2) . '</td></tr>
            <tr><th>Paid Fees</th><td>₹' . number_format($fee_status['paid_fees'], 2) . '</td></tr>
            <tr><th>Due Fees</th><td>₹' . number_format($fee_status['due_fees'], 2) . '</td></tr>
        </table>
    </div>
    
    <div class="footer">
        <p>This is a computer-generated document. No signature required.</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    // Generate HTML for Fee Receipt
    private function generateFeeReceiptHTML($payment) {
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>Fee Receipt</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .receipt-info { margin: 20px 0; }
        .info-table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        .info-table th, .info-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .info-table th { background-color: #f2f2f2; }
        .amount { font-size: 18px; font-weight: bold; color: #2E7D32; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; }
        .watermark { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg); font-size: 72px; opacity: 0.1; color: #000; }
    </style>
</head>
<body>
    <div class="watermark">PAID</div>
    <div class="header">
        <h1>Fee Receipt</h1>
        <h2>Smart Hostel Management System</h2>
        <p>Receipt No: #' . str_pad($payment['id'], 6, '0', STR_PAD_LEFT) . '</p>
        <p>Date: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    <div class="receipt-info">
        <h3>Payment Details</h3>
        <table class="info-table">
            <tr><th>Student Name</th><td>' . htmlspecialchars($payment['student_name']) . '</td></tr>
            <tr><th>Student Email</th><td>' . htmlspecialchars($payment['student_email']) . '</td></tr>
            <tr><th>Payment Date</th><td>' . htmlspecialchars($payment['payment_date']) . '</td></tr>
            <tr><th>Payment Method</th><td>' . htmlspecialchars($payment['payment_method']) . '</td></tr>
            <tr><th>Transaction ID</th><td>' . htmlspecialchars($payment['transaction_id']) . '</td></tr>
            <tr><th>Amount Paid</th><td class="amount">₹' . number_format($payment['amount'], 2) . '</td></tr>
            <tr><th>Fee Amount</th><td>₹' . number_format($payment['fee_amount'], 2) . '</td></tr>
            <tr><th>Due Date</th><td>' . htmlspecialchars($payment['due_date']) . '</td></tr>
        </table>
    </div>
    
    <div class="footer">
        <p>Thank you for your payment!</p>
        <p>This is a computer-generated receipt. No signature required.</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    // Generate HTML for Occupancy Report
    private function generateOccupancyReportHTML($rooms) {
        $total_rooms = count($rooms);
        $total_capacity = array_sum(array_column($rooms, 'capacity'));
        $total_occupied = array_sum(array_column($rooms, 'occupied_count'));
        $overall_occupancy = $total_capacity > 0 ? ($total_occupied / $total_capacity) * 100 : 0;
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>Hostel Occupancy Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .summary { background-color: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table th, .summary-table td { padding: 10px; text-align: left; border: 1px solid #ddd; }
        .summary-table th { background-color: #2196F3; color: white; }
        .room-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .room-table th, .room-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .room-table th { background-color: #4CAF50; color: white; }
        .occupancy-high { color: #f44336; font-weight: bold; }
        .occupancy-medium { color: #ff9800; font-weight: bold; }
        .occupancy-low { color: #4CAF50; font-weight: bold; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Hostel Occupancy Report</h1>
        <h2>Smart Hostel Management System</h2>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    <div class="summary">
        <h3>Summary Statistics</h3>
        <table class="summary-table">
            <tr><th>Total Rooms</th><td>' . $total_rooms . '</td></tr>
            <tr><th>Total Capacity</th><td>' . $total_capacity . '</td></tr>
            <tr><th>Total Occupied</th><td>' . $total_occupied . '</td></tr>
            <tr><th>Total Available</th><td>' . ($total_capacity - $total_occupied) . '</td></tr>
            <tr><th>Overall Occupancy</th><td>' . number_format($overall_occupancy, 2) . '%</td></tr>
        </table>
    </div>
    
    <div class="room-details">
        <h3>Room-wise Occupancy Details</h3>
        <table class="room-table">
            <tr>
                <th>Room Number</th>
                <th>Type</th>
                <th>Capacity</th>
                <th>Occupied</th>
                <th>Available</th>
                <th>Occupancy %</th>
                <th>Status</th>
            </tr>';
        
        foreach ($rooms as $room) {
            $occupancy_class = '';
            if ($room['occupancy_percentage'] >= 90) {
                $occupancy_class = 'occupancy-high';
            } elseif ($room['occupancy_percentage'] >= 60) {
                $occupancy_class = 'occupancy-medium';
            } else {
                $occupancy_class = 'occupancy-low';
            }
            
            $html .= '<tr>
                <td>' . htmlspecialchars($room['room_number']) . '</td>
                <td>' . htmlspecialchars($room['type']) . '</td>
                <td>' . htmlspecialchars($room['capacity']) . '</td>
                <td>' . htmlspecialchars($room['occupied_count']) . '</td>
                <td>' . htmlspecialchars($room['available_count']) . '</td>
                <td class="' . $occupancy_class . '">' . number_format($room['occupancy_percentage'], 2) . '%</td>
                <td>' . htmlspecialchars($room['status']) . '</td>
            </tr>';
        }
        
        $html .= '</table>
    </div>
    
    <div class="footer">
        <p>This is a computer-generated report.</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    // Generate HTML for Financial Report
    private function generateFinancialReportHTML($financial_data) {
        $total_collected = array_sum(array_column($financial_data, 'total_collected'));
        $total_transactions = array_sum(array_column($financial_data, 'total_transactions'));
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>Financial Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .summary { background-color: #f5f5f5; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table th, .summary-table td { padding: 10px; text-align: left; border: 1px solid #ddd; }
        .summary-table th { background-color: #2196F3; color: white; }
        .financial-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .financial-table th, .financial-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .financial-table th { background-color: #4CAF50; color: white; }
        .amount { font-weight: bold; color: #2E7D32; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Financial Report</h1>
        <h2>Smart Hostel Management System</h2>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    <div class="summary">
        <h3>Summary Statistics</h3>
        <table class="summary-table">
            <tr><th>Total Collected</th><td class="amount">₹' . number_format($total_collected, 2) . '</td></tr>
            <tr><th>Total Transactions</th><td>' . $total_transactions . '</td></tr>
            <tr><th>Average Transaction</th><td>₹' . number_format($total_transactions > 0 ? $total_collected / $total_transactions : 0, 2) . '</td></tr>
        </table>
    </div>
    
    <div class="financial-details">
        <h3>Monthly Financial Details</h3>
        <table class="financial-table">
            <tr>
                <th>Month</th>
                <th>Total Collected</th>
                <th>Transactions</th>
                <th>Average Payment</th>
            </tr>';
        
        foreach ($financial_data as $data) {
            $html .= '<tr>
                <td>' . htmlspecialchars($data['month']) . '</td>
                <td class="amount">₹' . number_format($data['total_collected'], 2) . '</td>
                <td>' . htmlspecialchars($data['total_transactions']) . '</td>
                <td>₹' . number_format($data['average_payment'], 2) . '</td>
            </tr>';
        }
        
        $html .= '</table>
    </div>
    
    <div class="footer">
        <p>This is a computer-generated report.</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    // Generate HTML for Attendance Report
    private function generateAttendanceReportHTML($attendance_data) {
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>Attendance Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .attendance-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .attendance-table th, .attendance-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .attendance-table th { background-color: #4CAF50; color: white; }
        .present { color: #4CAF50; font-weight: bold; }
        .absent { color: #f44336; font-weight: bold; }
        .late { color: #ff9800; font-weight: bold; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Attendance Report</h1>
        <h2>Smart Hostel Management System</h2>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
    </div>
    
    <div class="attendance-details">
        <h3>Attendance Records</h3>
        <table class="attendance-table">
            <tr>
                <th>Student Name</th>
                <th>Roll Number</th>
                <th>Date</th>
                <th>Status</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Notes</th>
            </tr>';
        
        foreach ($attendance_data as $attendance) {
            $status_class = '';
            if ($attendance['status'] == 'present') {
                $status_class = 'present';
            } elseif ($attendance['status'] == 'absent') {
                $status_class = 'absent';
            } elseif ($attendance['status'] == 'late') {
                $status_class = 'late';
            }
            
            $html .= '<tr>
                <td>' . htmlspecialchars($attendance['student_name']) . '</td>
                <td>' . htmlspecialchars($attendance['roll_number']) . '</td>
                <td>' . htmlspecialchars($attendance['date']) . '</td>
                <td class="' . $status_class . '">' . htmlspecialchars($attendance['status']) . '</td>
                <td>' . htmlspecialchars($attendance['check_in_time']) . '</td>
                <td>' . htmlspecialchars($attendance['check_out_time']) . '</td>
                <td>' . htmlspecialchars($attendance['notes']) . '</td>
            </tr>';
        }
        
        $html .= '</table>
    </div>
    
    <div class="footer">
        <p>This is a computer-generated report.</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    // Generate PDF using DOMPDF (you'll need to install DOMPDF)
    private function generatePDF($html, $filename) {
        // For now, we'll save the HTML and return the file path
        // In production, you would use a PDF library like DOMPDF or TCPDF
        
        $pdf_dir = 'uploads/pdfs/';
        if (!file_exists($pdf_dir)) {
            mkdir($pdf_dir, 0777, true);
        }
        
        $filepath = $pdf_dir . $filename . '.html';
        file_put_contents($filepath, $html);
        
        return $filepath;
    }
}

// Example usage:
/*
$pdfGen = new PDFReportGenerator();

// Generate student report card
$report = $pdfGen->generateStudentReportCard(1);

// Generate fee receipt
$receipt = $pdfGen->generateFeeReceipt(1);

// Generate occupancy report
$occupancy = $pdfGen->generateOccupancyReport();

// Generate financial report
$financial = $pdfGen->generateFinancialReport('2024-01-01', '2024-12-31');

// Generate attendance report
$attendance = $pdfGen->generateAttendanceReport(1, '2024-01');
*/
?>
