<?php
$page_title = "View Student";
require_once '../config/config.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';
require_once '../config/auth.php';

requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$student_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($student_id <= 0) {
    header("Location: " . getAbsoluteUrl('admin/students.php'));
    exit();
}

// Get student details with room allocation info
$stmt = $conn->prepare("
    SELECT s.*, 
           r.room_number, r.type as room_type, r.capacity, r.rent,
           ra.allocated_at
    FROM students s 
    LEFT JOIN room_allocations ra ON s.id = ra.student_id AND ra.status = 'active'
    LEFT JOIN rooms r ON ra.room_id = r.id
    WHERE s.id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    header("Location: " . getAbsoluteUrl('admin/students.php'));
    exit();
}

$db->close();
?>

<div class="col-md-9 col-lg-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Student Details</h2>
        <a href="students.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Students
        </a>
    </div>

    <div class="card shadow-lg border-0" style="background: var(--card-bg); border: 1px solid var(--border-color);">
        <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #3B82F6 0%, #8B5CF6 100%); box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);">
            <h5 class="mb-0 text-center fw-bold" style="font-size: 1.2rem;">
                <i class="fas fa-user-graduate me-2"></i>
                <?php echo htmlspecialchars($student['name']); ?>
            </h5>
        </div>
        <div class="card-body" style="background: var(--card-bg);">
            <div class="row">
                <!-- Profile Photo Section -->
                <div class="col-md-4 text-center mb-4">
                    <?php 
                    // Check if profile_photo column exists and has value
                    $has_photo = isset($student['profile_photo']) && !empty($student['profile_photo']);
                    if ($has_photo && file_exists('../uploads/students/' . $student['profile_photo'])) {
                        echo '<img src="../uploads/students/' . htmlspecialchars($student['profile_photo']) . '" 
                             alt="Profile Photo" class="img-fluid rounded-circle mb-3" style="max-width: 200px; height: 200px; object-fit: cover; border: 4px solid #3B82F6; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);">';
                    } else {
                        echo '<div class="rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 200px; height: 200px; background: linear-gradient(135deg, #3B82F6 0%, #8B5CF6 100%); color: white; font-weight: bold; font-size: 48px; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);">' . strtoupper(substr($student['name'], 0, 1)) . '</div>';
                    }
                    ?>
                </div>

                <!-- Student Information -->
                <div class="col-md-8">
                    <div class="card shadow-sm border-0" style="background: var(--card-bg); border: 1px solid var(--border-color);">
                        <div class="card-header bg-gradient text-white border-0 py-2" style="background: linear-gradient(135deg, #8B5CF6 0%, #3B82F6 100%);">
                            <h6 class="mb-0 text-center fw-bold">
                                <i class="fas fa-info-circle me-2"></i>
                                Personal Information
                            </h6>
                        </div>
                        <div class="card-body" style="background: var(--card-bg);">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Student ID:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;">#<?php echo $student['id']; ?></span>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Phone:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;"><?php echo htmlspecialchars($student['phone']); ?></span>
                                    </p>
                                </div>
                                <div class="col-md-12">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Address:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;"><?php echo htmlspecialchars($student['address']); ?></span>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Member Since:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;"><?php echo date('M d, Y', strtotime($student['created_at'])); ?></span>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Account Type:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;">Student</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($student['room_number']): ?>
                    <div class="card shadow-sm border-0 mt-3" style="background: var(--card-bg); border: 1px solid var(--border-color);">
                        <div class="card-header bg-gradient text-white border-0 py-2" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%);">
                            <h6 class="mb-0 text-center fw-bold">
                                <i class="fas fa-bed me-2"></i>
                                Room Information
                            </h6>
                        </div>
                        <div class="card-body" style="background: var(--card-bg);">
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Room Number:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;"><?php echo htmlspecialchars($student['room_number']); ?></span>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Room Type:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;"><?php echo ucfirst($student['room_type']); ?></span>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Capacity:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;"><?php echo $student['capacity']; ?> persons</span>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Monthly Rent:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;">₹<?php echo number_format($student['rent'], 2); ?></span>
                                    </p>
                                </div>
                                <div class="col-md-12">
                                    <p class="mb-3">
                                        <strong style="color: #000000; font-size: 1.1em;">Allocated On:</strong><br>
                                        <span style="color: #000000; font-size: 1.05em;"><?php echo date('M d, Y', strtotime($student['allocated_at'])); ?></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="card shadow-sm border-0 mt-3" style="background: var(--card-bg); border: 1px solid var(--border-color);">
                        <div class="card-body text-center" style="background: var(--card-bg);">
                            <p class="mb-0" style="color: #94A3B8;">
                                <i class="fas fa-bed fa-2x mb-2" style="color: #6B7280;"></i><br>
                                <span style="color: #000000; font-size: 1.1em;">No room allocated yet</span>
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="card shadow-lg border-0 mt-3" style="background: var(--card-bg); border: 1px solid var(--border-color);">
        <div class="card-header bg-gradient text-white border-0 py-2" style="background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);">
            <h6 class="mb-0 text-center fw-bold">
                <i class="fas fa-cogs me-2"></i>
                Actions
            </h6>
        </div>
        <div class="card-body" style="background: var(--card-bg);">
            <div class="row">
                <div class="col-md-6">
                    <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $student['id']; ?>">
                        <i class="fas fa-edit"></i> Edit Student
                    </button>
                </div>
                <div class="col-md-6">
                    <?php if ($student['status'] == 'pending'): ?>
                        <form method="POST" action="students.php">
                            <input type="hidden" name="action" value="activate">
                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-check"></i> Approve Student
                            </button>
                        </form>
                    <?php elseif ($student['status'] == 'active'): ?>
                        <form method="POST" action="students.php">
                            <input type="hidden" name="action" value="deactivate">
                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                            <button type="submit" class="btn btn-warning w-100" onclick="return confirm('Are you sure you want to deactivate this student?')">
                                <i class="fas fa-ban"></i> Deactivate
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Student Modal (same as from students.php) -->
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

<?php require_once '../includes/footer.php'; ?>
