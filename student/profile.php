<?php
$page_title = "My Profile";
require_once '../config/config.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';
require_once '../config/image_upload.php';

requireStudent();

$db = new Database();
$conn = $db->getConnection();
$student_id = $_SESSION['user_id'];

$message = '';
$error = '';

// Get student details first
$student = $conn->prepare("SELECT * FROM students WHERE id = ?");
$student->bind_param("i", $student_id);
$student->execute();
$student_data = $student->get_result()->fetch_assoc();

// Check and create profile_photo column if missing
$check_column = $conn->query("SHOW COLUMNS FROM students LIKE 'profile_photo'");
if ($check_column && $check_column->num_rows == 0) {
    $alter_sql = "ALTER TABLE students ADD COLUMN profile_photo VARCHAR(255) NULL";
    $conn->query($alter_sql);
}

if (!$student_data) {
    die("Student not found or session expired.");
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    try {
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        
        // Update profile without photo
        $stmt = $conn->prepare("UPDATE students SET name = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $phone, $address, $student_id);
        
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $name;
            // Refresh student data
            $student = $conn->prepare("SELECT * FROM students WHERE id = ?");
            $student->bind_param("i", $student_id);
            $student->execute();
            $student_data = $student->get_result()->fetch_assoc();
            $message = "Profile updated successfully";
        } else {
            $error = "Failed to update profile: " . $conn->error;
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}


// Handle profile photo update using secure helper
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_photo'])) {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
        $upload_result = ImageUploadHelper::uploadProfilePhoto($_FILES['profile_photo'], $student_id);
        
        if ($upload_result['success']) {
            // Delete old photo if it's not default
            ImageUploadHelper::deleteOldPhoto($student_data['profile_photo']);
            
            $stmt = $conn->prepare("UPDATE students SET profile_photo = ? WHERE id = ?");
            $stmt->bind_param("si", $upload_result['filename'], $student_id);
            
            if ($stmt->execute()) {
                $message = "Profile photo updated successfully";
                // Refresh student data
                $student = $conn->prepare("SELECT * FROM students WHERE id = ?");
                $student->bind_param("i", $student_id);
                $student->execute();
                $student_data = $student->get_result()->fetch_assoc();
            } else {
                $error = "Failed to update photo: " . $conn->error;
            }
        } else {
            $error = $upload_result['error'];
        }
    } else {
        $error = "Please select a photo to upload";
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    $stmt = $conn->prepare("SELECT password FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $current_hashed = $stmt->get_result()->fetch_assoc()['password'];
    
    if (!password_verify($current_password, $current_hashed)) {
        $error = "Current password is incorrect";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long";
    } else {
        $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE students SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $new_hashed, $student_id);
        
        if ($stmt->execute()) {
            $message = "Password changed successfully";
        } else {
            $error = "Failed to change password: " . $conn->error;
        }
    }
}

$db->close();
?>

<div class="col-md-9 col-lg-10 col-12">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Profile</h2>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Profile Photo -->
        <div class="col-12 col-lg-4 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Profile Photo</h5>
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <?php 
                        if (isset($student_data['profile_photo']) && !empty($student_data['profile_photo']) && file_exists('../uploads/students/' . $student_data['profile_photo'])) {
                            echo '<img src="../uploads/students/' . htmlspecialchars($student_data['profile_photo']) . '" 
                                 alt="Profile Photo" class="img-fluid rounded-circle" style="max-width: 150px; height: 150px; object-fit: cover; border: 3px solid #E5E7EB;">';
                        } else {
                            echo '<img src="../uploads/students/default.svg" 
                                 alt="Default Profile" class="img-fluid rounded-circle" style="max-width: 150px; height: 150px; object-fit: cover; border: 3px solid #E5E7EB;">';
                        }
                        ?>
                    </div>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="profile_photo" class="form-label">Change Photo</label>
                            <input type="file" class="form-control" id="profile_photo" name="profile_photo" accept="image/jpeg,image/jpg,image/png">
                            <small class="text-muted">JPG, JPEG, PNG (Max <?php echo round(MAX_FILE_SIZE / 1024 / 1024, 1); ?>MB)</small>
                        </div>
                        <button type="submit" name="update_photo" class="btn btn-primary btn-sm w-100">
                            <i class="fas fa-camera"></i> Update Photo
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Profile Information -->
        <div class="col-12 col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Profile Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($student_data['name']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($student_data['email']); ?>" readonly>
                            <small class="text-muted">Email cannot be changed</small>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($student_data['phone']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3" required><?php echo htmlspecialchars($student_data['address']); ?></textarea>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary w-100">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Change Password -->
        <div class="col-12 col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                        </div>
                        <button type="submit" name="change_password" class="btn btn-primary">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Account Status -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Account Status</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-6">
                    <p><strong>Account Status:</strong> 
                        <span class="badge bg-<?php echo $student_data['status'] == 'active' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($student_data['status']); ?>
                        </span>
                    </p>
                    <p><strong>Member Since:</strong> <?php echo date('M d, Y', strtotime($student_data['created_at'])); ?></p>
                </div>
                <div class="col-12 col-md-6">
                    <p><strong>Student ID:</strong> <?php echo $student_data['id']; ?></p>
                    <p><strong>Account Type:</strong> Student</p>
                </div>
            </div>
            
            <?php if ($student_data['status'] == 'pending'): ?>
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle"></i> Your account is pending approval. Please wait for admin to activate your account.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
