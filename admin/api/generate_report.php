<?php

// PDF Report Generation API
require_once '../config/db.php';
require_once '../includes/pdf_generator.php';

header('Content-Type: application/json');

$pdfGen = new PDFReportGenerator();
$db = new Database();
$conn = $db->getConnection();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'student_report':
        $student_id = $_GET['student_id'] ?? 0;
        $semester = $_GET['semester'] ?? null;
        
        if ($student_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid student ID']);
            exit;
        }
        
        $result = $pdfGen->generateStudentReportCard($student_id, $semester);
        if ($result) {
            echo json_encode(['success' => true, 'file' => $result]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to generate report']);
        }
        break;
        
    case 'fee_receipt':
        $payment_id = $_GET['payment_id'] ?? 0;
        
        if ($payment_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid payment ID']);
            exit;
        }
        
        $result = $pdfGen->generateFeeReceipt($payment_id);
        if ($result) {
            echo json_encode(['success' => true, 'file' => $result]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to generate receipt']);
        }
        break;
        
    case 'occupancy_report':
        $date_range = $_GET['date_range'] ?? null;
        
        $result = $pdfGen->generateOccupancyReport($date_range);
        if ($result) {
            echo json_encode(['success' => true, 'file' => $result]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to generate report']);
        }
        break;
        
    case 'financial_report':
        $start_date = $_GET['start_date'] ?? null;
        $end_date = $_GET['end_date'] ?? null;
        
        $result = $pdfGen->generateFinancialReport($start_date, $end_date);
        if ($result) {
            echo json_encode(['success' => true, 'file' => $result]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to generate report']);
        }
        break;
        
    case 'attendance_report':
        $student_id = $_GET['student_id'] ?? null;
        $month = $_GET['month'] ?? null;
        
        $result = $pdfGen->generateAttendanceReport($student_id, $month);
        if ($result) {
            echo json_encode(['success' => true, 'file' => $result]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to generate report']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
?>
