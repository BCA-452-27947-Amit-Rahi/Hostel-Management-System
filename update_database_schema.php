<?php

// Database Schema Update Script
// Run this script to update your database with the latest schema improvements

$host = "localhost";
$username = "root";
$password = "";
$dbname = "smart_hostel";

// Create connection
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Select database
$conn->select_db($dbname);

echo "<h2>Smart Hostel - Database Schema Update</h2>";
echo "<h3>Starting database schema updates...</h3>";

// Schema updates array
$updates = [
    
    // 1. Add missing indexes for better performance
    "CREATE INDEX IF NOT EXISTS idx_students_email ON students(email)",
    "CREATE INDEX IF NOT EXISTS idx_students_status ON students(status)",
    "CREATE INDEX IF NOT EXISTS idx_fees_student_id ON fees(student_id)",
    "CREATE INDEX IF NOT EXISTS idx_fees_due_date ON fees(due_date)",
    "CREATE INDEX IF NOT EXISTS idx_fees_status ON fees(status)",
    "CREATE INDEX IF NOT EXISTS idx_payments_student_id ON payments(student_id)",
    "CREATE INDEX IF NOT EXISTS idx_payments_fee_id ON payments(fee_id)",
    "CREATE INDEX IF NOT EXISTS idx_payments_payment_date ON payments(payment_date)",
    "CREATE INDEX IF NOT EXISTS idx_complaints_student_id ON complaints(student_id)",
    "CREATE INDEX IF NOT EXISTS idx_complaints_status ON complaints(status)",
    "CREATE INDEX IF NOT EXISTS idx_room_allocations_student_id ON room_allocations(student_id)",
    "CREATE INDEX IF NOT EXISTS idx_room_allocations_room_id ON room_allocations(room_id)",
    "CREATE INDEX IF NOT EXISTS idx_rooms_status ON rooms(status)",
    "CREATE INDEX IF NOT EXISTS idx_notices_type ON notices(type)",
    "CREATE INDEX IF NOT EXISTS idx_notices_created_at ON notices(created_at)",
    
    // 2. Add new columns to students table for better tracking
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS date_of_birth DATE NULL AFTER address",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS gender ENUM('male', 'female', 'other') NULL AFTER date_of_birth",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS blood_group VARCHAR(10) NULL AFTER gender",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS emergency_contact VARCHAR(100) NULL AFTER blood_group",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS emergency_phone VARCHAR(20) NULL AFTER emergency_contact",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS course VARCHAR(100) NULL AFTER emergency_phone",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS admission_number VARCHAR(50) NULL AFTER course",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS admission_date DATE NULL AFTER admission_number",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    
    // 3. Enhance fees table with better tracking
    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS fee_type ENUM('tuition', 'hostel', 'mess', 'library', 'exam', 'other') DEFAULT 'tuition' AFTER student_id",
    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS description VARCHAR(255) NULL AFTER fee_type",
    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS academic_year VARCHAR(20) NULL AFTER description",
    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS semester VARCHAR(20) NULL AFTER academic_year",
    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS late_fee DECIMAL(10,2) DEFAULT 0.00 AFTER due_amount",
    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) DEFAULT 0.00 AFTER late_fee",
    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    
    // 4. Enhance payments table with better tracking
    "ALTER TABLE payments ADD COLUMN IF NOT EXISTS payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'completed' AFTER transaction_id",
    "ALTER TABLE payments ADD COLUMN IF NOT EXISTS payment_gateway VARCHAR(50) NULL AFTER payment_status",
    "ALTER TABLE payments ADD COLUMN IF NOT EXISTS receipt_number VARCHAR(100) NULL AFTER payment_gateway",
    "ALTER TABLE payments ADD COLUMN IF NOT EXISTS notes TEXT NULL AFTER receipt_number",
    "ALTER TABLE payments ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    
    // 5. Enhance room allocations table
    "ALTER TABLE room_allocations ADD COLUMN IF NOT EXISTS academic_year VARCHAR(20) NULL AFTER status",
    "ALTER TABLE room_allocations ADD COLUMN IF NOT EXISTS semester VARCHAR(20) NULL AFTER academic_year",
    "ALTER TABLE room_allocations ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER deallocated_at",
    
    // 6. Enhance rooms table
    "ALTER TABLE rooms ADD COLUMN IF NOT EXISTS floor_number INT NULL AFTER capacity",
    "ALTER TABLE rooms ADD COLUMN IF NOT EXISTS block_name VARCHAR(50) NULL AFTER floor_number",
    "ALTER TABLE rooms ADD COLUMN IF NOT EXISTS room_features TEXT NULL AFTER rent",
    "ALTER TABLE rooms ADD COLUMN IF NOT EXISTS is_mess_included BOOLEAN DEFAULT FALSE AFTER room_features",
    "ALTER TABLE rooms ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    
    // 7. Enhance complaints table
    "ALTER TABLE complaints ADD COLUMN IF NOT EXISTS category ENUM('maintenance', 'food', 'cleanliness', 'security', 'other') DEFAULT 'other' AFTER message",
    "ALTER TABLE complaints ADD COLUMN IF NOT EXISTS priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium' AFTER category",
    "ALTER TABLE complaints ADD COLUMN IF NOT EXISTS assigned_to INT NULL AFTER priority",
    "ALTER TABLE complaints ADD COLUMN IF NOT EXISTS resolution_notes TEXT NULL AFTER resolved_at",
    "ALTER TABLE complaints ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER resolved_at",
    
    // 8. Enhance notices table
    "ALTER TABLE notices ADD COLUMN IF NOT EXISTS author_id INT NULL AFTER type",
    "ALTER TABLE notices ADD COLUMN IF NOT EXISTS target_audience ENUM('all', 'students', 'staff', 'admin') DEFAULT 'all' AFTER message",
    "ALTER TABLE notices ADD COLUMN IF NOT EXISTS attachment_url VARCHAR(255) NULL AFTER target_audience",
    "ALTER TABLE notices ADD COLUMN IF NOT EXISTS is_active BOOLEAN DEFAULT TRUE AFTER expires_at",
    "ALTER TABLE notices ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER expires_at",
    
    // 9. Add foreign key constraints for new columns
    "ALTER TABLE complaints ADD CONSTRAINT fk_complaints_assigned_to FOREIGN KEY (assigned_to) REFERENCES admins(id) ON DELETE SET NULL",
    "ALTER TABLE notices ADD CONSTRAINT fk_notices_author_id FOREIGN KEY (author_id) REFERENCES admins(id) ON DELETE SET NULL",
    
    // 10. Create new tables for better functionality
    "CREATE TABLE IF NOT EXISTS fee_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        date DATE NOT NULL,
        status ENUM('present', 'absent', 'late', 'leave') DEFAULT 'present',
        check_in_time TIME NULL,
        check_out_time TIME NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        INDEX idx_attendance_student_id (student_id),
        INDEX idx_attendance_date (date),
        INDEX idx_attendance_status (status)
    )",
    
    "CREATE TABLE IF NOT EXISTS mess_menu (
        id INT AUTO_INCREMENT PRIMARY KEY,
        date DATE NOT NULL,
        meal_type ENUM('breakfast', 'lunch', 'dinner', 'snacks') NOT NULL,
        menu_items TEXT NOT NULL,
        calories_per_serving INT NULL,
        is_vegetarian BOOLEAN DEFAULT FALSE,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_mess_menu_date (date),
        INDEX idx_mess_menu_meal_type (meal_type)
    )",
    
    "CREATE TABLE IF NOT EXISTS inventory (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(200) NOT NULL,
        category VARCHAR(100) NOT NULL,
        description TEXT NULL,
        quantity INT NOT NULL DEFAULT 0,
        unit VARCHAR(50) NOT NULL DEFAULT 'pieces',
        unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_value DECIMAL(10,2) GENERATED ALWAYS AS (quantity * unit_price) STORED,
        minimum_stock INT DEFAULT 10,
        supplier_name VARCHAR(200) NULL,
        purchase_date DATE NULL,
        expiry_date DATE NULL,
        status ENUM('in_stock', 'low_stock', 'out_of_stock', 'expired') DEFAULT 'in_stock',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_inventory_category (category),
        INDEX idx_inventory_status (status),
        INDEX idx_inventory_expiry_date (expiry_date)
    )",
    
    "CREATE TABLE IF NOT EXISTS visitors (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        visitor_name VARCHAR(100) NOT NULL,
        visitor_phone VARCHAR(20) NULL,
        visitor_address TEXT NULL,
        relationship VARCHAR(50) NULL,
        purpose_of_visit VARCHAR(200) NULL,
        check_in_time TIMESTAMP NOT NULL,
        check_out_time TIMESTAMP NULL,
        id_proof_type ENUM('aadhar', 'driving_license', 'passport', 'other') NULL,
        id_proof_number VARCHAR(100) NULL,
        approved_by INT NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (approved_by) REFERENCES admins(id) ON DELETE SET NULL,
        INDEX idx_visitors_student_id (student_id),
        INDEX idx_visitors_check_in_time (check_in_time)
    )",
    
    "CREATE TABLE IF NOT EXISTS maintenance_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NULL,
        room_id INT NULL,
        title VARCHAR(200) NOT NULL,
        description TEXT NOT NULL,
        category ENUM('electrical', 'plumbing', 'furniture', 'cleaning', 'security', 'other') DEFAULT 'other',
        priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
        status ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending',
        assigned_to INT NULL,
        estimated_cost DECIMAL(10,2) NULL,
        actual_cost DECIMAL(10,2) NULL,
        completion_date DATE NULL,
        work_done_summary TEXT NULL,
        student_rating ENUM('1', '2', '3', '4', '5') NULL,
        feedback TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
        FOREIGN KEY (assigned_to) REFERENCES admins(id) ON DELETE SET NULL,
        INDEX idx_maintenance_student_id (student_id),
        INDEX idx_maintenance_room_id (room_id),
        INDEX idx_maintenance_status (status),
        INDEX idx_maintenance_priority (priority)
    )",
    
    // 11. Fix existing trigger bug
    "DROP TRIGGER IF EXISTS update_fee_due_amount",
    
    "CREATE TRIGGER update_fee_due_amount 
    AFTER INSERT ON payments
    FOR EACH ROW
    BEGIN
        UPDATE fees 
        SET paid_amount = (
            SELECT COALESCE(SUM(amount), 0) 
            FROM payments 
            WHERE fee_id = NEW.fee_id
        ),
        due_amount = amount - (
            SELECT COALESCE(SUM(amount), 0) 
            FROM payments 
            WHERE fee_id = NEW.fee_id
        )
        WHERE id = NEW.fee_id;
    END",
    
    "CREATE TRIGGER update_fee_due_amount_on_update 
    AFTER UPDATE ON payments
    FOR EACH ROW
    BEGIN
        UPDATE fees 
        SET paid_amount = (
            SELECT COALESCE(SUM(amount), 0) 
            FROM payments 
            WHERE fee_id = NEW.fee_id
        ),
        due_amount = amount - (
            SELECT COALESCE(SUM(amount), 0) 
            FROM payments 
            WHERE fee_id = NEW.fee_id
        )
        WHERE id = NEW.fee_id;
    END",
    
    // 12. Add views for better reporting
    "CREATE OR REPLACE VIEW student_fee_summary AS
    SELECT 
        s.id as student_id,
        s.name as student_name,
        s.email as student_email,
        s.phone as student_phone,
        COUNT(DISTINCT f.id) as total_fees,
        COALESCE(SUM(f.amount), 0) as total_amount,
        COALESCE(SUM(f.paid_amount), 0) as total_paid,
        COALESCE(SUM(f.due_amount), 0) as total_due,
        COUNT(DISTINCT CASE WHEN f.status = 'paid' THEN f.id END) as paid_fees,
        COUNT(DISTINCT CASE WHEN f.status = 'partial' THEN f.id END) as partial_fees,
        COUNT(DISTINCT CASE WHEN f.status = 'unpaid' THEN f.id END) as unpaid_fees
    FROM students s
    LEFT JOIN fees f ON s.id = f.student_id
    GROUP BY s.id, s.name, s.email, s.phone",
    
    "CREATE OR REPLACE VIEW payment_summary AS
    SELECT 
        p.id as payment_id,
        p.student_id,
        s.name as student_name,
        p.fee_id,
        f.amount as fee_amount,
        p.amount as payment_amount,
        p.payment_date,
        p.payment_method,
        p.payment_gateway,
        p.transaction_id,
        p.receipt_number,
        p.payment_status,
        p.notes,
        CASE 
            WHEN p.amount >= f.amount THEN 'full_payment'
            ELSE 'partial_payment'
        END as payment_type
    FROM payments p
    INNER JOIN students s ON p.student_id = s.id
    INNER JOIN fees f ON p.fee_id = f.id"
];

// Apply all updates
$success_count = 0;
$error_count = 0;

foreach ($updates as $update_sql) {
    if ($conn->query($update_sql) === TRUE) {
        echo "<div style='color: green;'>✓ Update applied successfully</div>";
        $success_count++;
    } else {
        echo "<div style='color: red; font-weight: bold;'>✗ Error: " . $conn->error . "</div>";
        $error_count++;
    }
    echo "<br>";
}

// Insert default fee categories
$fee_categories = [
    ['Tuition Fee', 'Regular academic tuition fees'],
    ['Hostel Fee', 'Hostel accommodation charges'],
    ['Mess Fee', 'Mess and food charges'],
    ['Library Fee', 'Library and study material charges'],
    ['Exam Fee', 'Examination fees'],
    ['Lab Fee', 'Laboratory charges'],
    ['Sports Fee', 'Sports and extracurricular activities'],
    ['Transport Fee', 'Transportation charges'],
    ['Other', 'Miscellaneous charges']
];

foreach ($fee_categories as $category) {
    $check_category = "SELECT id FROM fee_categories WHERE name = ?";
    $stmt = $conn->prepare($check_category);
    $stmt->bind_param("s", $category[0]);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        $insert_category = "INSERT INTO fee_categories (name, description) VALUES (?, ?)";
        $stmt = $conn->prepare($insert_category);
        $stmt->bind_param("ss", $category[0], $category[1]);
        if ($stmt->execute()) {
            echo "<div style='color: green;'>✓ Fee category '$category[0]' added</div>";
        }
    }
    $stmt->close();
}

// Summary
echo "<h3>Update Summary:</h3>";
echo "<div style='background: #f0f0f0; padding: 15px; border-radius: 5px;'>";
echo "<strong>Total Updates Applied:</strong> $success_count<br>";
echo "<strong>Total Errors:</strong> $error_count<br>";
echo "<strong>Success Rate:</strong> " . round(($success_count / ($success_count + $error_count)) * 100, 2) . "%<br>";
echo "</div>";

if ($error_count == 0) {
    echo "<div style='color: green; font-size: 18px; font-weight: bold; text-align: center; margin-top: 20px;'>";
    echo "🎉 Database schema updated successfully! 🎉";
    echo "</div>";
} else {
    echo "<div style='color: red; font-size: 16px; font-weight: bold; text-align: center; margin-top: 20px;'>";
    echo "⚠️ Some updates failed. Please check the errors above. ⚠️";
    echo "</div>";
}

echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Test all existing functionality to ensure compatibility</li>";
echo "<li>Update your application code to use new columns and tables</li>";
echo "<li>Run performance tests with the new indexes</li>";
echo "<li>Update your backup procedures to include new tables</li>";
echo "</ol>";

echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 5px; margin-top: 20px;'>";
echo "<strong>Important:</strong> This script updates your database schema. Make sure to backup your database before running this script.";
echo "</div>";

$conn->close();
?>
