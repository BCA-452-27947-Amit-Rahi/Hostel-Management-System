# Smart Hostel Management System - Database Schema Documentation

## Overview
This document describes the complete database schema for the Smart Hostel Management System, including all tables, columns, indexes, and relationships.

## Database Configuration
- **Database Name**: `smart_hostel`
- **Character Set**: UTF-8
- **Storage Engine**: InnoDB

## Tables

### 1. `admins`
Stores administrator user accounts and credentials.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| name | VARCHAR(100) NOT NULL | Admin full name |
| email | VARCHAR(100) UNIQUE NOT NULL | Admin email (unique) |
| password | VARCHAR(255) NOT NULL | Hashed password |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Account creation timestamp |

**Indexes:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY (email)`

---

### 2. `students`
Stores student information and personal details.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| name | VARCHAR(100) NOT NULL | Student full name |
| email | VARCHAR(100) UNIQUE NOT NULL | Student email (unique) |
| password | VARCHAR(255) NOT NULL | Hashed password |
| phone | VARCHAR(20) | Contact phone number |
| address | TEXT | Residential address |
| profile_photo | VARCHAR(255) DEFAULT 'default.png' | Profile photo filename |
| status | ENUM('active', 'inactive', 'pending') DEFAULT 'pending' | Account status |
| date_of_birth | DATE | Date of birth |
| gender | ENUM('male', 'female', 'other') | Gender |
| blood_group | VARCHAR(10) | Blood group |
| emergency_contact | VARCHAR(100) | Emergency contact person |
| emergency_phone | VARCHAR(20) | Emergency contact phone |
| course | VARCHAR(100) | Course of study |
| admission_number | VARCHAR(50) | Admission number |
| admission_date | DATE | Admission date |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Record creation |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Indexes:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY (email)`
- `INDEX idx_students_status (status)`

---

### 3. `rooms`
Stores room information and availability.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| room_number | VARCHAR(10) UNIQUE NOT NULL | Room number |
| type | ENUM('single', 'double', 'dorm') NOT NULL | Room type |
| capacity | INT NOT NULL | Maximum occupancy |
| rent | DECIMAL(10,2) NOT NULL | Monthly rent amount |
| floor_number | INT | Floor number |
| block_name | VARCHAR(50) | Block/building name |
| room_features | TEXT | Room features and amenities |
| is_mess_included | BOOLEAN DEFAULT FALSE | Mess facility included |
| status | ENUM('available', 'occupied') DEFAULT 'available' | Availability status |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Record creation |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Indexes:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY (room_number)`
- `INDEX idx_rooms_status (status)`

---

### 4. `room_allocations`
Manages room allocation to students.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| student_id | INT NOT NULL | Student reference |
| room_id | INT NOT NULL | Room reference |
| allocated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Allocation date |
| deallocated_at | TIMESTAMP NULL | Deallocation date |
| status | ENUM('active', 'deallocated') DEFAULT 'active' | Allocation status |
| academic_year | VARCHAR(20) | Academic year |
| semester | VARCHAR(20) | Semester |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Foreign Keys:**
- `FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE`
- `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE`

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_room_allocations_student_id (student_id)`
- `INDEX idx_room_allocations_room_id (room_id)`

---

### 5. `fees`
Stores fee information and payment status.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| student_id | INT NOT NULL | Student reference |
| fee_type | ENUM('tuition', 'hostel', 'mess', 'library', 'exam', 'other') DEFAULT 'tuition' | Fee category |
| description | VARCHAR(255) | Fee description |
| amount | DECIMAL(10,2) NOT NULL | Total fee amount |
| paid_amount | DECIMAL(10,2) DEFAULT 0.00 | Amount paid |
| due_amount | DECIMAL(10,2) DEFAULT 0.00 | Amount due |
| late_fee | DECIMAL(10,2) DEFAULT 0.00 | Late payment charges |
| discount_amount | DECIMAL(10,2) DEFAULT 0.00 | Discount applied |
| academic_year | VARCHAR(20) | Academic year |
| semester | VARCHAR(20) | Semester |
| due_date | DATE NOT NULL | Payment due date |
| status | ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid' | Payment status |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Record creation |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Foreign Keys:**
- `FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE`

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_fees_student_id (student_id)`
- `INDEX idx_fees_due_date (due_date)`
- `INDEX idx_fees_status (status)`

---

### 6. `payments`
Stores individual payment transactions.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| student_id | INT NOT NULL | Student reference |
| fee_id | INT NOT NULL | Fee reference |
| amount | DECIMAL(10,2) NOT NULL | Payment amount |
| payment_date | DATE NOT NULL | Payment date |
| payment_method | VARCHAR(50) | Payment method |
| payment_gateway | VARCHAR(50) | Payment gateway used |
| transaction_id | VARCHAR(100) | Transaction ID |
| receipt_number | VARCHAR(100) | Receipt number |
| payment_status | ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'completed' | Payment status |
| notes | TEXT | Payment notes |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Record creation |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Foreign Keys:**
- `FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE`
- `FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE`

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_payments_student_id (student_id)`
- `INDEX idx_payments_fee_id (fee_id)`
- `INDEX idx_payments_payment_date (payment_date)`

---

### 7. `complaints`
Stores student complaints and issues.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| student_id | INT NOT NULL | Student reference |
| subject | VARCHAR(200) NOT NULL | Complaint subject |
| message | TEXT NOT NULL | Complaint details |
| category | ENUM('maintenance', 'food', 'cleanliness', 'security', 'other') DEFAULT 'other' | Complaint category |
| priority | ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium' | Priority level |
| status | ENUM('pending', 'resolved') DEFAULT 'pending' | Resolution status |
| assigned_to | INT | Admin assigned to |
| resolved_at | TIMESTAMP NULL | Resolution timestamp |
| resolution_notes | TEXT | Resolution details |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Record creation |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Foreign Keys:**
- `FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE`
- `FOREIGN KEY (assigned_to) REFERENCES admins(id) ON DELETE SET NULL`

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_complaints_student_id (student_id)`
- `INDEX idx_complaints_status (status)`

---

### 8. `notices`
Stores system notices and announcements.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| title | VARCHAR(200) NOT NULL | Notice title |
| message | TEXT NOT NULL | Notice content |
| type | ENUM('general', 'urgent', 'fee') DEFAULT 'general' | Notice type |
| author_id | INT | Admin author |
| target_audience | ENUM('all', 'students', 'staff', 'admin') DEFAULT 'all' | Target audience |
| attachment_url | VARCHAR(255) | Attachment URL |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Creation timestamp |
| expires_at | TIMESTAMP NULL | Expiration timestamp |
| is_active | BOOLEAN DEFAULT TRUE | Active status |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Foreign Keys:**
- `FOREIGN KEY (author_id) REFERENCES admins(id) ON DELETE SET NULL`

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_notices_type (type)`
- `INDEX idx_notices_created_at (created_at)`

---

### 9. `fee_categories` (New)
Stores fee categories for better organization.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| name | VARCHAR(100) NOT NULL UNIQUE | Category name |
| description | TEXT | Category description |
| is_active | BOOLEAN DEFAULT TRUE | Active status |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Indexes:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY (name)`

---

### 10. `attendance` (New)
Tracks student attendance.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| student_id | INT NOT NULL | Student reference |
| date | DATE NOT NULL | Attendance date |
| status | ENUM('present', 'absent', 'late', 'leave') DEFAULT 'present' | Attendance status |
| check_in_time | TIME | Check-in time |
| check_out_time | TIME | Check-out time |
| notes | TEXT | Additional notes |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Foreign Keys:**
- `FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE`

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_attendance_student_id (student_id)`
- `INDEX idx_attendance_date (date)`
- `INDEX idx_attendance_status (status)`

---

### 11. `mess_menu` (New)
Stores mess menu and food information.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| date | DATE NOT NULL | Menu date |
| meal_type | ENUM('breakfast', 'lunch', 'dinner', 'snacks') NOT NULL | Meal type |
| menu_items | TEXT NOT NULL | Menu items description |
| calories_per_serving | INT | Calories per serving |
| is_vegetarian | BOOLEAN DEFAULT FALSE | Vegetarian option |
| is_active | BOOLEAN DEFAULT TRUE | Active status |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_mess_menu_date (date)`
- `INDEX idx_mess_menu_meal_type (meal_type)`

---

### 12. `inventory` (New)
Manages hostel inventory and supplies.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| item_name | VARCHAR(200) NOT NULL | Item name |
| category | VARCHAR(100) NOT NULL | Item category |
| description | TEXT | Item description |
| quantity | INT NOT NULL DEFAULT 0 | Available quantity |
| unit | VARCHAR(50) NOT NULL DEFAULT 'pieces' | Measurement unit |
| unit_price | DECIMAL(10,2) NOT NULL DEFAULT 0.00 | Price per unit |
| total_value | DECIMAL(10,2) GENERATED ALWAYS AS (quantity * unit_price) STORED | Total value |
| minimum_stock | INT DEFAULT 10 | Minimum stock level |
| supplier_name | VARCHAR(200) | Supplier information |
| purchase_date | DATE | Purchase date |
| expiry_date | DATE | Expiry date |
| status | ENUM('in_stock', 'low_stock', 'out_of_stock', 'expired') DEFAULT 'in_stock' | Stock status |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_inventory_category (category)`
- `INDEX idx_inventory_status (status)`
- `INDEX idx_inventory_expiry_date (expiry_date)`

---

### 13. `visitors` (New)
Tracks visitor information and gate passes.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| student_id | INT NOT NULL | Student reference |
| visitor_name | VARCHAR(100) NOT NULL | Visitor name |
| visitor_phone | VARCHAR(20) | Visitor phone |
| visitor_address | TEXT | Visitor address |
| relationship | VARCHAR(50) | Relationship to student |
| purpose_of_visit | VARCHAR(200) | Visit purpose |
| check_in_time | TIMESTAMP NOT NULL | Check-in timestamp |
| check_out_time | TIMESTAMP NULL | Check-out timestamp |
| id_proof_type | ENUM('aadhar', 'driving_license', 'passport', 'other') | ID proof type |
| id_proof_number | VARCHAR(100) | ID proof number |
| approved_by | INT | Admin who approved |
| notes | TEXT | Additional notes |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Foreign Keys:**
- `FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE`
- `FOREIGN KEY (approved_by) REFERENCES admins(id) ON DELETE SET NULL`

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_visitors_student_id (student_id)`
- `INDEX idx_visitors_check_in_time (check_in_time)`

---

### 14. `maintenance_requests` (New)
Manages maintenance and repair requests.

| Column | Type | Constraints | Description |
|---------|-------|-------------|-----------|
| id | INT AUTO_INCREMENT PRIMARY KEY | Unique identifier |
| student_id | INT | Student who requested |
| room_id | INT | Room requiring maintenance |
| title | VARCHAR(200) NOT NULL | Request title |
| description | TEXT NOT NULL | Problem description |
| category | ENUM('electrical', 'plumbing', 'furniture', 'cleaning', 'security', 'other') DEFAULT 'other' | Issue category |
| priority | ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium' | Priority level |
| status | ENUM('pending', 'in_progress', 'completed', 'cancelled') DEFAULT 'pending' | Request status |
| assigned_to | INT | Staff assigned to |
| estimated_cost | DECIMAL(10,2) | Estimated repair cost |
| actual_cost | DECIMAL(10,2) | Actual repair cost |
| completion_date | DATE | Completion date |
| work_done_summary | TEXT | Work summary |
| student_rating | ENUM('1', '2', '3', '4', '5') | Student satisfaction rating |
| feedback | TEXT | Student feedback |
| created_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP | Creation timestamp |
| updated_at | TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update |

**Foreign Keys:**
- `FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE`
- `FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL`
- `FOREIGN KEY (assigned_to) REFERENCES admins(id) ON DELETE SET NULL`

**Indexes:**
- `PRIMARY KEY (id)`
- `INDEX idx_maintenance_student_id (student_id)`
- `INDEX idx_maintenance_room_id (room_id)`
- `INDEX idx_maintenance_status (status)`
- `INDEX idx_maintenance_priority (priority)`

---

## Database Views

### 1. `student_fee_summary`
Provides summarized fee information per student.

```sql
CREATE VIEW student_fee_summary AS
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
GROUP BY s.id, s.name, s.email, s.phone
```

### 2. `payment_summary`
Provides detailed payment information.

```sql
CREATE VIEW payment_summary AS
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
INNER JOIN fees f ON p.fee_id = f.id
```

---

## Database Triggers

### 1. `update_fee_due_amount`
Automatically updates fee amounts when payments are inserted or updated.

```sql
CREATE TRIGGER update_fee_due_amount 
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
END
```

```sql
CREATE TRIGGER update_fee_due_amount_on_update 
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
END
```

---

## Performance Optimizations

### Indexes
All frequently queried columns are indexed for better performance:
- Foreign key columns
- Date columns for range queries
- Status columns for filtering
- Email and phone columns for lookups

### Generated Columns
- `total_value` in inventory table for calculated total values
- Reduces computational overhead for frequent calculations

---

## Data Integrity

### Foreign Key Constraints
- Ensures referential integrity between related tables
- CASCADE deletes maintain data consistency
- SET NULL prevents orphaned records where appropriate

### ENUM Constraints
- Limits values to predefined options
- Ensures data consistency
- Provides better validation at database level

---

## Security Considerations

### Password Storage
- All passwords are hashed using PHP's `password_hash()`
- Uses `PASSWORD_DEFAULT` algorithm
- No plain text passwords stored

### Sensitive Data
- Consider encrypting sensitive columns like phone numbers
- Implement proper access controls
- Regular security audits recommended

---

## Backup and Maintenance

### Regular Backups
- Daily automated backups recommended
- Store backups in secure location
- Test backup restoration procedures

### Performance Monitoring
- Monitor slow queries
- Regular index maintenance
- Optimize tables periodically

---

## Migration Notes

### Version Updates
- Use the `update_database_schema.php` script for updates
- Always backup before running updates
- Test updates in development environment first

### Compatibility
- Schema designed for MySQL 5.7+
- Uses standard SQL syntax
- Compatible with MariaDB 10.2+

---

## Usage Examples

### Common Queries

```sql
-- Get student with all fees
SELECT s.*, f.*, p.payment_date, p.amount as payment_amount
FROM students s
LEFT JOIN fees f ON s.id = f.student_id
LEFT JOIN payments p ON f.id = p.fee_id
WHERE s.id = ?;

-- Get overdue fees
SELECT * FROM fees 
WHERE due_date < CURDATE() AND status != 'paid';

-- Get room occupancy
SELECT r.*, COUNT(ra.student_id) as occupied
FROM rooms r
LEFT JOIN room_allocations ra ON r.id = ra.room_id AND ra.status = 'active'
GROUP BY r.id;
```

---

*Last Updated: April 2026*
*Version: 2.0*
