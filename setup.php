<?php

// Database setup script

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



// Create database

$sql = "CREATE DATABASE IF NOT EXISTS $dbname";

if ($conn->query($sql) === TRUE) {

    echo "Database created successfully<br>";

} else {

    echo "Error creating database: " . $conn->error . "<br>";

}



// Select database

$conn->select_db($dbname);



// Create tables

$tables = [

    "CREATE TABLE IF NOT EXISTS admins (

        id INT AUTO_INCREMENT PRIMARY KEY,

        name VARCHAR(100) NOT NULL,

        email VARCHAR(100) UNIQUE NOT NULL,

        password VARCHAR(255) NOT NULL,

        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

    )",

    

    "CREATE TABLE IF NOT EXISTS students (

        id INT AUTO_INCREMENT PRIMARY KEY,

        name VARCHAR(100) NOT NULL,

        email VARCHAR(100) UNIQUE NOT NULL,

        password VARCHAR(255) NOT NULL,

        phone VARCHAR(20),

        address TEXT,

        profile_photo VARCHAR(255) DEFAULT 'default.png',

        status ENUM('active', 'inactive', 'pending') DEFAULT 'pending',

        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

    )",

    

    "CREATE TABLE IF NOT EXISTS rooms (

        id INT AUTO_INCREMENT PRIMARY KEY,

        room_number VARCHAR(10) UNIQUE NOT NULL,

        type ENUM('single', 'double', 'dorm') NOT NULL,

        capacity INT NOT NULL,

        rent DECIMAL(10,2) NOT NULL,

        status ENUM('available', 'occupied') DEFAULT 'available',

        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

    )",

    

    "CREATE TABLE IF NOT EXISTS room_allocations (

        id INT AUTO_INCREMENT PRIMARY KEY,

        student_id INT NOT NULL,

        room_id INT NOT NULL,

        allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

        deallocated_at TIMESTAMP NULL,

        status ENUM('active', 'deallocated') DEFAULT 'active',

        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,

        FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE

    )",

    

    "CREATE TABLE IF NOT EXISTS fees (

        id INT AUTO_INCREMENT PRIMARY KEY,

        student_id INT NOT NULL,

        amount DECIMAL(10,2) NOT NULL,

        paid_amount DECIMAL(10,2) DEFAULT 0.00,

        due_amount DECIMAL(10,2) DEFAULT 0.00,

        due_date DATE NOT NULL,

        status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid',

        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE

    )",

    

    "CREATE TABLE IF NOT EXISTS payments (

        id INT AUTO_INCREMENT PRIMARY KEY,

        student_id INT NOT NULL,

        fee_id INT NOT NULL,

        amount DECIMAL(10,2) NOT NULL,

        payment_date DATE NOT NULL,

        payment_method VARCHAR(50),

        transaction_id VARCHAR(100),

        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,

        FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE

    )",

    

    "CREATE TABLE IF NOT EXISTS complaints (

        id INT AUTO_INCREMENT PRIMARY KEY,

        student_id INT NOT NULL,

        subject VARCHAR(200) NOT NULL,

        message TEXT NOT NULL,

        status ENUM('pending', 'resolved') DEFAULT 'pending',

        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

        resolved_at TIMESTAMP NULL,

        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE

    )",

    

    "CREATE TABLE IF NOT EXISTS notices (

        id INT AUTO_INCREMENT PRIMARY KEY,

        title VARCHAR(200) NOT NULL,

        message TEXT NOT NULL,

        type ENUM('general', 'urgent', 'fee') DEFAULT 'general',

        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

        expires_at TIMESTAMP NULL

    )"

];



foreach ($tables as $sql) {

    if ($conn->query($sql) === TRUE) {

        echo "Table created successfully<br>";

    } else {

        echo "Error creating table: " . $conn->error . "<br>";

    }

}



// Add profile_photo column to existing students table if it doesn't exist

$alter_sql = "ALTER TABLE students 

ADD COLUMN IF NOT EXISTS profile_photo VARCHAR(255) DEFAULT 'default.png'";



if ($conn->query($alter_sql) === TRUE) {

    echo "profile_photo column added successfully<br>";

} else {

    echo "Error adding profile_photo column: " . $conn->error . "<br>";

}



// Update existing fees table structure for proper payment tracking

$updates = [

    // Add paid_amount column if not exists

    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS paid_amount DECIMAL(10,2) DEFAULT 0.00 AFTER amount",

    

    // Add due_amount generated column if not exists (MySQL 5.7+)

    "ALTER TABLE fees ADD COLUMN IF NOT EXISTS due_amount DECIMAL(10,2) DEFAULT 0.00 AFTER paid_amount",

    

    // Update status enum to include correct values

    "ALTER TABLE fees MODIFY COLUMN status ENUM('unpaid', 'partial', 'paid') DEFAULT 'unpaid'",

    

    // Update existing paid_amount values based on payments

    "UPDATE fees f SET paid_amount = (

        SELECT COALESCE(SUM(p.amount), 0) 

        FROM payments p 

        WHERE p.fee_id = f.id

    )"

];



foreach ($updates as $update_sql) {

    if ($conn->query($update_sql) === TRUE) {

        echo "Database update applied successfully<br>";

    } else {

        echo "Error applying update: " . $conn->error . "<br>";

    }

}



// Update fee statuses based on current payment data

$update_status_sql = "

UPDATE fees f SET 

    status = CASE 

        WHEN f.paid_amount = 0 THEN 'unpaid'

        WHEN f.paid_amount < f.amount THEN 'partial'

        WHEN f.paid_amount >= f.amount THEN 'paid'

        ELSE 'unpaid'

    END

WHERE EXISTS (SELECT 1 FROM payments p WHERE p.fee_id = f.id)

";



if ($conn->query($update_status_sql) === TRUE) {

    echo "Fee statuses updated successfully<br>";

} else {

    echo "Error updating fee statuses: " . $conn->error . "<br>";

}



// Insert default admin

$admin_email = "amitrahi325@gmail.com";

$admin_password = password_hash("6204", PASSWORD_DEFAULT);



$check_admin = "SELECT id FROM admins WHERE email = ?";

$stmt = $conn->prepare($check_admin);

$stmt->bind_param("s", $admin_email);

$stmt->execute();

$result = $stmt->get_result();



if ($result->num_rows == 0) {

    $insert_admin = "INSERT INTO admins (name, email, password) VALUES (?, ?, ?)";

    $stmt = $conn->prepare($insert_admin);

    $admin_name = "Admin";

    $stmt->bind_param("sss", $admin_name, $admin_email, $admin_password);

    

    if ($stmt->execute()) {

        echo "Default admin created successfully<br>";

    } else {

        echo "Error creating admin: " . $stmt->error . "<br>";

    }

} else {

    echo "Admin already exists<br>";

}



// Insert sample rooms

$sample_rooms = [

    ['101', 'single', 1, 5000.00],

    ['102', 'single', 1, 5000.00],

    ['103', 'double', 2, 8000.00],

    ['104', 'double', 2, 8000.00],

    ['201', 'dorm', 4, 3000.00],

    ['202', 'dorm', 4, 3000.00]

];



foreach ($sample_rooms as $room) {

    $check_room = "SELECT id FROM rooms WHERE room_number = ?";

    $stmt = $conn->prepare($check_room);

    $stmt->bind_param("s", $room[0]);

    $stmt->execute();

    $result = $stmt->get_result();

    

    if ($result->num_rows == 0) {

        $insert_room = "INSERT INTO rooms (room_number, type, capacity, rent) VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($insert_room);

        $stmt->bind_param("ssid", $room[0], $room[1], $room[2], $room[3]);

        $stmt->execute();

    }

}



// Create trigger to automatically update due_amount

$trigger_sql = "

CREATE TRIGGER IF NOT EXISTS update_fee_due_amount 

AFTER INSERT ON payments

FOR EACH ROW

BEGIN

    UPDATE fees 

    SET paid_amount = paid_amount + NEW.amount,

        due_amount = amount - paid_amount

    WHERE id = NEW.fee_id;

END

";



if ($conn->multi_query($trigger_sql)) {

    echo "Trigger created successfully<br>";

} else {

    echo "Error creating trigger: " . $conn->error . "<br>";

}



// Clear any remaining results

while ($conn->more_results() && $conn->next_result()) {

    $conn->store_result();

}



echo "Setup completed successfully!";

$conn->close();

?>

