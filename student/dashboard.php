<?php
$page_title = "Student Dashboard";
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireStudent();

$db = new Database();
$conn = $db->getConnection();
$student_id = $_SESSION['user_id'];

// Get student details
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

// Get room allocation
$room_allocation = $conn->prepare("
    SELECT r.*, ra.allocated_at 
    FROM room_allocations ra 
    JOIN rooms r ON ra.room_id = r.id 
    WHERE ra.student_id = ? AND ra.status = 'active'
");
$room_allocation->bind_param("i", $student_id);
$room_allocation->execute();
$room_data = $room_allocation->get_result()->fetch_assoc();

// Get fee status using proper schema
$total_fees = $conn->prepare("SELECT SUM(amount) as total FROM fees WHERE student_id = ?");
$total_fees->bind_param("i", $student_id);
$total_fees->execute();
$total_fees_amount = $total_fees->get_result()->fetch_assoc()['total'];

$paid_fees = $conn->prepare("SELECT SUM(paid_amount) as total FROM fees WHERE student_id = ?");
$paid_fees->bind_param("i", $student_id);
$paid_fees->execute();
$paid_fees_amount = $paid_fees->get_result()->fetch_assoc()['total'];

$pending_fees = $conn->prepare("SELECT SUM(due_amount) as total FROM fees WHERE student_id = ?");
$pending_fees->bind_param("i", $student_id);
$pending_fees->execute();
$pending_fees_amount = $pending_fees->get_result()->fetch_assoc()['total'];

// Get recent notices
$notices = $conn->query("
    SELECT * FROM notices 
    WHERE (expires_at IS NULL OR expires_at >= NOW()) 
    ORDER BY created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Get complaint status
$complaints = $conn->prepare("SELECT COUNT(*) as total, SUM(status = 'pending') as pending FROM complaints WHERE student_id = ?");
$complaints->bind_param("i", $student_id);
$complaints->execute();
$complaint_stats = $complaints->get_result()->fetch_assoc();

$db->close();
?>

<div class="col-md-9 col-lg-10 col-12">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Student Dashboard</h2>
        <div>
            <span class="text-muted">Welcome, <?php echo $_SESSION['user_name']; ?></span>
        </div>
    </div>

    <!-- Profile Summary -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Profile Summary</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 col-md-8">
                    <div class="d-flex align-items-center mb-3">
                        <?php 
                        if (isset($student_data['profile_photo']) && !empty($student_data['profile_photo'])) {
                            echo '<img src="../uploads/students/' . htmlspecialchars($student_data['profile_photo']) . '" 
                                 alt="Profile" class="rounded-circle me-3" style="width: 80px; height: 80px; object-fit: cover; border: 3px solid #E5E7EB;">';
                        } else {
                            echo '<div class="alert alert-warning me-3">Profile photo not available</div>';
                        }
                        ?>
                        <div>
                            <h5 class="mb-1"><?php echo htmlspecialchars($student_data['name']); ?></h5>
                            <p class="text-muted mb-0"><?php echo htmlspecialchars($student_data['email']); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <p><strong>Status:</strong> 
                        <span class="badge bg-<?php echo $student_data['status'] == 'active' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($student_data['status']); ?>
                        </span>
                    </p>
                    <p><strong>Joined:</strong> <?php echo date('M d, Y', strtotime($student_data['created_at'])); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-12 col-sm-6 col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $room_data ? htmlspecialchars($room_data['room_number']) : 'Not Allocated'; ?></div>
                <div class="stat-label">Room Number</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($pending_fees_amount, 2); ?></div>
                <div class="stat-label">Pending Fees</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $complaint_stats['total']; ?></div>
                <div class="stat-label">Total Complaints</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $complaint_stats['pending']; ?></div>
                <div class="stat-label">Pending Complaints</div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Room Details -->
        <div class="col-12 col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Room Details</h5>
                </div>
                <div class="card-body">
                    <?php if ($room_data): ?>
                        <p><strong>Room Number:</strong> <?php echo htmlspecialchars($room_data['room_number']); ?></p>
                        <p><strong>Type:</strong> <?php echo ucfirst($room_data['type']); ?></p>
                        <p><strong>Capacity:</strong> <?php echo $room_data['capacity']; ?></p>
                        <p><strong>Monthly Rent:</strong> ₹<?php echo number_format($room_data['rent'], 2); ?></p>
                        <p><strong>Allocated on:</strong> <?php echo date('M d, Y', strtotime($room_data['allocated_at'])); ?></p>
                    <?php else: ?>
                        <p class="text-muted">No room allocated yet. Please contact admin.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Fee Status -->
        <div class="col-12 col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Fee Status</h5>
                </div>
                <div class="card-body">
                    <p><strong>Total Fees:</strong> ₹<?php echo number_format($total_fees_amount, 2); ?></p>
                    <p><strong>Paid Fees:</strong> ₹<?php echo number_format($paid_fees_amount, 2); ?></p>
                    <p><strong>Pending Fees:</strong> ₹<?php echo number_format($pending_fees_amount, 2); ?></p>
                    <div class="progress mb-2">
                        <?php $percentage = $total_fees_amount > 0 ? ($paid_fees_amount / $total_fees_amount) * 100 : 0; ?>
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $percentage; ?>%">
                            <?php echo round($percentage, 1); ?>%
                        </div>
                    </div>
                    <small class="text-muted">Payment Progress</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Latest Notices -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Latest Notices</h5>
        </div>
        <div class="card-body">
            <?php foreach ($notices as $notice): ?>
                <div class="alert alert-<?php echo $notice['type'] == 'urgent' ? 'danger' : ($notice['type'] == 'fee' ? 'warning' : 'info'); ?> mb-3">
                    <h6 class="alert-heading">
                        <?php echo htmlspecialchars($notice['title']); ?>
                        <small class="float-end"><?php echo date('M d, Y', strtotime($notice['created_at'])); ?></small>
                    </h6>
                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($notice['message'])); ?></p>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($notices)): ?>
                <p class="text-muted">No notices available.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
