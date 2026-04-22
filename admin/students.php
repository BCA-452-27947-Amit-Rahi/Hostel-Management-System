<?php
$page_title = "Student Management";

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Handle student status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $student_id = $_POST['student_id'];
    $action = $_POST['action'];
    
    if ($action == 'activate') {
        $stmt = $conn->prepare("UPDATE students SET status = 'active' WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        if ($stmt->execute()) {
            $message = "Student activated successfully";
        }
    } elseif ($action == 'deactivate') {
        $stmt = $conn->prepare("UPDATE students SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        if ($stmt->execute()) {
            $message = "Student deactivated successfully";
        }
    } elseif ($action == 'delete') {
        $conn->begin_transaction();
        
        try {
            // Get the room allocation for this student
            $get_allocation_stmt = $conn->prepare("SELECT id, room_id FROM room_allocations WHERE student_id = ? AND status = 'active'");
            $get_allocation_stmt->bind_param("i", $student_id);
            $get_allocation_stmt->execute();
            $allocation = $get_allocation_stmt->get_result()->fetch_assoc();
            
            if ($allocation) {
                // Update room allocation to deallocated
                $deallocate_stmt = $conn->prepare("UPDATE room_allocations SET status = 'deallocated', deallocated_at = NOW() WHERE id = ?");
                $deallocate_stmt->bind_param("i", $allocation['id']);
                $deallocate_stmt->execute();
                
                // Update room status to available
                $update_room_stmt = $conn->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                $update_room_stmt->bind_param("i", $allocation['room_id']);
                $update_room_stmt->execute();
            }
            
            // Now delete the student
            $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
            $stmt->bind_param("i", $student_id);
            
            if ($stmt->execute()) {
                $conn->commit();
                $message = "Student deleted successfully";
            } else {
                throw new Exception("Failed to delete student");
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to delete student: " . $e->getMessage();
        }
    } elseif ($action == 'edit_student') {
        $student_id = $_POST['student_id'];
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $address = $_POST['address'];
        $email = $_POST['email'];
        $status = $_POST['status'];
        
        // Handle photo upload if provided
        $profile_photo = null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK && $_FILES['profile_photo']['size'] > 0) {
            try {
                // Validate file
                $file = $_FILES['profile_photo'];
                
                // Check file size (2MB max)
                if ($file['size'] > 2 * 1024 * 1024) {
                    $error = "Photo file size must be less than 2MB";
                } 
                // Check file type
                elseif (!in_array($file['type'], ['image/jpeg', 'image/jpg', 'image/png'])) {
                    $error = "Only JPG, JPEG, and PNG files are allowed";
                }
                // File is valid, proceed with upload
                else {
                    // Ensure upload directory exists
                    $upload_dir = '../uploads/students/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    require_once '../config/image_upload.php';
                    $upload_result = ImageUploadHelper::uploadProfilePhoto($file, $student_id);
                    
                    if ($upload_result['success']) {
                        $profile_photo = $upload_result['filename'];
                        
                        // Delete old photo if exists (only if column exists)
                        $check_column = $conn->query("SHOW COLUMNS FROM students LIKE 'profile_photo'");
                        if ($check_column && $check_column->num_rows > 0) {
                            // Column doesn't exist, skip photo deletion
                        } else {
                            $stmt_old = $conn->prepare("SELECT profile_photo FROM students WHERE id = ?");
                            if ($stmt_old) {
                                $stmt_old->bind_param("i", $student_id);
                                $stmt_old->execute();
                                $old_photo = $stmt_old->get_result()->fetch_assoc()['profile_photo'];
                                
                                if ($old_photo && file_exists("../uploads/students/" . $old_photo)) {
                                    unlink("../uploads/students/" . $old_photo);
                                }
                            }
                        }
                    } else {
                        $error = $upload_result['error'];
                    }
                }
            } catch (Exception $e) {
                $error = "Photo upload failed: " . $e->getMessage();
            }
        }
        
        if (empty($error)) {
            // Check if profile_photo column exists, create if missing
            $check_column = $conn->query("SHOW COLUMNS FROM students LIKE 'profile_photo'");
            if ($check_column && $check_column->num_rows == 0) {
                // Create the missing column
                $alter_sql = "ALTER TABLE students ADD COLUMN profile_photo VARCHAR(255) NULL";
                if ($conn->query($alter_sql)) {
                    // Column created successfully
                }
            }
            
            $column_exists = $check_column && $check_column->num_rows > 0;
            
            if ($profile_photo && $column_exists) {
                $stmt = $conn->prepare("UPDATE students SET name = ?, phone = ?, address = ?, email = ?, status = ?, profile_photo = ? WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("sssssi", $name, $phone, $address, $email, $status, $profile_photo, $student_id);
                    if ($stmt->execute()) {
                        $message = "Student updated successfully";
                    } else {
                        $error = "Failed to update student: " . $conn->error;
                    }
                } else {
                    $error = "Failed to prepare update query: " . $conn->error;
                }
            } else {
                $stmt = $conn->prepare("UPDATE students SET name = ?, phone = ?, address = ?, email = ?, status = ? WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("sssssi", $name, $phone, $address, $email, $status, $student_id);
                    if ($stmt->execute()) {
                        $message = "Student updated successfully";
                    } else {
                        $error = "Failed to update student: " . $conn->error;
                    }
                } else {
                    $error = "Failed to prepare update query: " . $conn->error;
                }
            }
        }
    }
}

// Get students with filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT s.*, 
                (SELECT COUNT(*) FROM room_allocations ra WHERE ra.student_id = s.id AND ra.status = 'active') as allocated_room,
                (SELECT COUNT(*) FROM fees f WHERE f.student_id = s.id AND f.status = 'pending') as pending_fees,
                (SELECT COUNT(*) FROM fees f WHERE f.student_id = s.id AND f.status = 'paid') as paid_fees,
                s.created_at as student_created_at
         FROM students s WHERE 1=1";

$params = [];
$types = '';

if ($status_filter) {
    $query .= " AND s.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if ($search) {
    $query .= " AND (s.name LIKE ? OR s.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

$query .= " ORDER BY s.created_at DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $students = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
}

$db->close();
?>

<div class="col-md-9 col-lg-10">
    <div class="d-flex justify-content-between align-items-center mb-4 p-4 rounded-3 shadow-lg" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); border: 1px solid rgba(255, 255, 255, 0.2);">
        <h2 class="text-white fw-bold mb-0" style="font-size: 1.8rem; text-transform: uppercase; letter-spacing: 1px; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
            <i class="fas fa-users me-2" style="color: white;"></i>
            Student Management
            <i class="fas fa-user-graduate ms-2" style="color: white;"></i>
        </h2>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="students.php" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search" placeholder="Search by name or email" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select class="form-control" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <a href="students.php" class="btn btn-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Students Table -->
    <div class="card shadow-lg border-0" style="background: var(--card-bg); border: 1px solid var(--border-color); box-shadow: var(--shadow-lg);">
        <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); box-shadow: 0 4px 20px rgba(109, 93, 246, 0.6); border-bottom: 2px solid #6D5DF6;">
            <h5 class="mb-0 text-center fw-bold" style="font-size: 1.2rem; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);">
                <i class="fas fa-users me-2 animate-pulse" style="color: #F59E0B;"></i>
                <span class="bg-white text-primary px-4 py-2 rounded-pill fw-bold">Students List</span>
                <i class="fas fa-user-graduate ms-2 animate-pulse" style="color: #F59E0B;"></i>
            </h5>
        </div>
        <div class="card-body p-0" style="background: var(--card-bg);">
            <div class="table-responsive" style="max-height: 70vh; overflow-y: auto;">
                <table class="table table-hover table-striped mb-0" style="font-size: 0.9rem; min-width: 1200px; background: var(--card-bg);">
                    <thead class="bg-gradient sticky-top" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); color: white; z-index: 10; border-bottom: 2px solid #6D5DF6;">
                        <tr style="height: 60px;">
                            <th class="border-0 text-warning text-center" style="width: 80px;"><i class="fas fa-camera me-1"></i>Photo</th>
                            <th class="border-0 text-info" style="width: 150px;"><i class="fas fa-user me-1"></i>Name</th>
                            <th class="border-0 text-success" style="width: 200px;"><i class="fas fa-envelope me-1"></i>Email</th>
                            <th class="border-0 text-warning" style="width: 120px;"><i class="fas fa-phone me-1"></i>Phone</th>
                            <th class="border-0 text-light" style="width: 200px;"><i class="fas fa-home me-1"></i>Address</th>
                            <th class="border-0 text-light text-center" style="width: 100px;"><i class="fas fa-toggle-on me-1"></i>Status</th>
                            <th class="border-0 text-info text-center" style="width: 100px;"><i class="fas fa-door-open me-1"></i>Room</th>
                            <th class="border-0 text-success text-center" style="width: 120px;"><i class="fas fa-credit-card me-1"></i>Payment</th>
                            <th class="border-0 text-warning text-center" style="width: 100px;"><i class="fas fa-calendar-plus me-1"></i>Joined</th>
                            <th class="border-0 text-light text-center" style="width: 180px;"><i class="fas fa-cogs me-1"></i>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                        <tr style="height: 70px; vertical-align: middle;" style="border-left: 4px solid <?php echo $student['status'] == 'active' ? 'var(--success-color)' : ($student['status'] == 'pending' ? 'var(--warning-color)' : 'var(--danger-color)'); ?>; background: <?php echo $student['status'] == 'active' ? 'rgba(34, 197, 94, 0.08)' : ($student['status'] == 'pending' ? 'rgba(250, 204, 21, 0.08)' : 'rgba(239, 68, 68, 0.08)'); ?>;">
                            <td class="text-center align-middle">
                                <?php 
                                // Check if profile_photo column exists and has value
                                $has_photo = isset($student['profile_photo']) && !empty($student['profile_photo']);
                                if ($has_photo && file_exists('../uploads/students/' . $student['profile_photo'])) {
                                    echo '<img src="../uploads/students/' . htmlspecialchars($student['profile_photo']) . '" 
                                         alt="Profile" class="rounded-circle shadow-sm" 
                                         style="width: 45px; height: 45px; object-fit: cover; border: 2px solid #6D5DF6;">';
                                } else {
                                    echo '<div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background: var(--gradient-primary); color: white; font-weight: bold; font-size: 14px;">' . strtoupper(substr($student['name'], 0, 1)) . '</div>';
                                }
                                ?>
                            </td>
                            <td class="align-middle">
                                <div class="fw-semibold" style="color: var(--text-color); font-size: 1.05em;"><?php echo htmlspecialchars($student['name']); ?></div>
                            </td>
                            <td class="align-middle">
                                <div style="color: #000000; font-size: 1em;"><?php echo htmlspecialchars($student['email']); ?></div>
                            </td>
                            <td class="align-middle">
                                <div style="color: #000000; font-size: 1em;"><?php echo htmlspecialchars($student['phone']); ?></div>
                            </td>
                            <td class="align-middle">
                                <div style="color: #000000; font-size: 0.95em;"><?php echo htmlspecialchars($student['address']); ?></div>
                            </td>
                            <td class="text-center align-middle">
                                <span class="badge bg-<?php echo $student['status'] == 'active' ? 'success' : ($student['status'] == 'pending' ? 'warning' : 'danger'); ?> px-2 py-1">
                                    <?php echo ucfirst($student['status']); ?>
                                </span>
                            </td>
                            <td class="text-center align-middle">
                                <?php if (isset($student['allocated_room']) && $student['allocated_room'] > 0): ?>
                                    <span class="badge bg-info px-2 py-1">Allocated</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary px-2 py-1">Free</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center align-middle">
                                <?php 
                                $pending_fees = isset($student['pending_fees']) ? $student['pending_fees'] : 0;
                                $paid_fees = isset($student['paid_fees']) ? $student['paid_fees'] : 0;
                                
                                if ($pending_fees > 0) {
                                    echo '<span class="badge bg-danger px-2 py-1">Pending (' . $pending_fees . ')</span>';
                                } elseif ($paid_fees > 0) {
                                    echo '<span class="badge bg-success px-2 py-1">Paid</span>';
                                } else {
                                    echo '<span class="badge bg-secondary px-2 py-1">None</span>';
                                }
                                ?>
                            </td>
                            <td class="text-center align-middle">
                                <div style="color: #000000; font-size: 1em;"><?php echo date('M d, Y', strtotime($student['created_at'])); ?></div>
                            </td>
                            <td class="text-center align-middle">
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="view-student.php?id=<?php echo $student['id']; ?>" class="btn btn-sm btn-info" title="View Full Profile">
                                        <i class="fas fa-user"></i>
                                    </a>
                                    
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $student['id']; ?>" title="Quick View">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $student['id']; ?>" title="Edit Student">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    
                                    <?php if ($student['status'] == 'pending'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="activate">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($student['status'] == 'active'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="deactivate">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-warning" title="Deactivate" onclick="return confirm('Are you sure?')">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this student?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($students)): ?>
                    <div class="text-center py-5" style="background: var(--card-bg);">
                        <i class="fas fa-users fa-3x text-muted mb-3" style="color: var(--muted-text);"></i>
                        <p class="text-muted fs-5" style="color: var(--muted-text);">No students found</p>
                        <p class="text-muted" style="color: var(--muted-text);">Try adjusting your filters or add new students to get started.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- View Student Modal -->
<?php foreach ($students as $student): ?>
<div class="modal fade" id="viewModal<?php echo $student['id']; ?>" tabindex="-1" aria-labelledby="viewModalLabel<?php echo $student['id']; ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewModalLabel<?php echo $student['id']; ?>">Student Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 text-center mb-3">
                        <?php 
                        // Check if profile_photo column exists and has value
                        $has_photo = isset($student['profile_photo']) && !empty($student['profile_photo']);
                        if ($has_photo && file_exists('../uploads/students/' . $student['profile_photo'])) {
                            echo '<img src="../uploads/students/' . htmlspecialchars($student['profile_photo']) . '" 
                                 alt="Profile Photo" class="img-fluid rounded-circle" style="max-width: 150px; height: 150px; object-fit: cover; border: 3px solid #E5E7EB;">';
                        } else {
                            echo '<div class="alert alert-warning">No Photo Uploaded</div>';
                        }
                        ?>
                    </div>
                    <div class="col-md-8">
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Student ID:</strong></td>
                                <td><?php echo $student['id']; ?></td>
                            </tr>
                            <tr>
                                <td><strong>Full Name:</strong></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Phone:</strong></td>
                                <td><?php echo htmlspecialchars($student['phone']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Address:</strong></td>
                                <td><?php echo htmlspecialchars($student['address']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="badge bg-<?php echo $student['status'] == 'active' ? 'success' : ($student['status'] == 'pending' ? 'warning' : 'danger'); ?>">
                                        <?php echo ucfirst($student['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Room Status:</strong></td>
                                <td>
                                    <?php if ($student['allocated_room'] > 0): ?>
                                        <span class="badge bg-info">Allocated</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Not Allocated</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Member Since:</strong></td>
                                <td><?php echo date('M d, Y', strtotime($student['created_at'])); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<!-- Edit Student Modal -->
<?php foreach ($students as $student): ?>
<div class="modal fade" id="editModal<?php echo $student['id']; ?>" tabindex="-1" aria-labelledby="editModalLabel<?php echo $student['id']; ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel<?php echo $student['id']; ?>">Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="students.php">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_student">
                    <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_name<?php echo $student['id']; ?>" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="edit_name<?php echo $student['id']; ?>" name="name" 
                                   value="<?php echo htmlspecialchars($student['name']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_email<?php echo $student['id']; ?>" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="edit_email<?php echo $student['id']; ?>" name="email" 
                                   value="<?php echo htmlspecialchars($student['email']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_phone<?php echo $student['id']; ?>" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" id="edit_phone<?php echo $student['id']; ?>" name="phone" 
                                   value="<?php echo htmlspecialchars($student['phone']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit_status<?php echo $student['id']; ?>" class="form-label">Status</label>
                            <select class="form-control" id="edit_status<?php echo $student['id']; ?>" name="status">
                                <option value="pending" <?php echo $student['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="active" <?php echo $student['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $student['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_address<?php echo $student['id']; ?>" class="form-label">Address</label>
                        <textarea class="form-control" id="edit_address<?php echo $student['id']; ?>" name="address" rows="3" required><?php echo htmlspecialchars($student['address']); ?></textarea>
                    </div>
                    
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>



<?php 
error_log("Students page completed successfully");
require_once '../includes/footer.php'; 
?>
