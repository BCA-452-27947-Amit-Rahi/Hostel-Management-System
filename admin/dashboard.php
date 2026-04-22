<?php
$page_title = "Admin Dashboard";
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireAdmin();

$db = new Database();
$conn = $db->getConnection();

// Get statistics
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];
$available_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE status = 'available'")->fetch_assoc()['count'];

// Get statistics using correct schema
$total_fees_result = $conn->query("SELECT SUM(amount) as total FROM fees")->fetch_assoc();
$total_fees_amount = $total_fees_result['total'] ?? 0;

$collected_fees_result = $conn->query("SELECT SUM(paid_amount) as total FROM fees")->fetch_assoc();
$collected_fees = $collected_fees_result['total'] ?? 0;

$pending_fees_result = $conn->query("SELECT SUM(due_amount) as total FROM fees")->fetch_assoc();
$pending_fees = $pending_fees_result['total'] ?? 0;


// Get recent activities
$recent_students = $conn->query("SELECT name, email, profile_photo, created_at FROM students ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$recent_complaints = $conn->query("SELECT c.subject, s.name, c.created_at FROM complaints c JOIN students s ON c.student_id = s.id ORDER BY c.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$db->close();
?>

<div class="col-md-9 col-lg-10 col-12">
    <div class="d-flex justify-content-between align-items-center mb-4 p-4 rounded-3 shadow-lg" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); border: 1px solid rgba(255, 255, 255, 0.2);">
        <h2 class="text-white fw-bold mb-0" style="font-size: 2rem; text-transform: uppercase; letter-spacing: 2px; text-shadow: 3px 3px 6px rgba(0,0,0,0.2);">
            <i class="fas fa-tachometer-alt me-3 animate-pulse" style="color: white;"></i>
            Admin Dashboard
            <i class="fas fa-chart-pie ms-3 animate-pulse" style="color: white;"></i>
        </h2>
        <div class="text-white">
            <div class="px-5 py-3 rounded-pill shadow-lg animate-pulse" style="background: linear-gradient(135deg, #7C7CF9 0%, #A78BFA 100%); box-shadow: 0 4px 20px rgba(124, 124, 249, 0.4);">
                <i class="fas fa-user-circle me-2 text-white" style="font-size: 1.2rem;"></i>
                <span class="fw-bold" style="font-size: 1.1rem; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">Welcome, <?php echo $_SESSION['user_name']; ?></span>
                <i class="fas fa-star ms-2 animate-spin" style="font-size: 0.9rem; color: #FACC15;"></i>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-12 col-sm-6 col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_students; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_rooms; ?></div>
                <div class="stat-label">Total Rooms</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-number"><?php echo $available_rooms; ?></div>
                <div class="stat-label">Available Rooms</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-number">₹<?php echo number_format($collected_fees, 2); ?></div>
                <div class="stat-label">Fees Collected</div>
            </div>
        </div>
    </div>


    <!-- Recent Activities -->
    <div class="row">
        <div class="col-12 col-lg-6 mb-3">
            <div class="card shadow-lg border-0 overflow-hidden" style="background: var(--card-bg); border: 1px solid var(--border-color);">
                <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); box-shadow: 0 4px 15px rgba(109, 93, 246, 0.4);">
                    <h5 class="mb-0 text-center" style="font-size: 1rem;">
                        <i class="fas fa-user-graduate me-2 animate-pulse"></i>
                        <span class="bg-white text-primary px-3 py-1 rounded-pill">Recent Students</span>
                        <i class="fas fa-graduation-cap ms-2 animate-pulse"></i>
                    </h5>
                </div>
                <div class="card-body p-0" style="background: var(--card-bg);">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-gradient" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); color: white;">
                                <tr>
                                    <th class="border-0 text-warning"><i class="fas fa-image me-1"></i>Profile</th>
                                    <th class="border-0 text-success"><i class="fas fa-user me-1"></i>Name</th>
                                    <th class="border-0 text-info"><i class="fas fa-envelope me-1"></i>Email</th>
                                    <th class="border-0 text-warning"><i class="fas fa-calendar-plus me-1"></i>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_students as $index => $student): ?>
                                <tr class="<?php echo $index % 2 == 0 ? 'bg-light bg-opacity-10' : 'bg-white'; ?>" style="border-left: 4px solid #3B82F6;">
                                    <td class="text-center">
                                        <?php 
                                        $profile_photo = $student['profile_photo'] ?? 'default.svg';
                                        $profile_path = '../uploads/students/' . $profile_photo;
                                        if (file_exists($profile_path) && $profile_photo !== 'default.svg') {
                                            echo '<img src="' . $profile_path . '" alt="Profile" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover; border: 2px solid #3B82F6;">';
                                        } else {
                                            echo '<div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: linear-gradient(135deg, #3B82F6 0%, #8B5CF6 100%); color: white; font-weight: bold; font-size: 14px;">' . strtoupper(substr($student['name'], 0, 1)) . '</div>';
                                        }
                                        ?>
                                    </td>
                                    <td style="color: #000000;">
                                        <i class="fas fa-user-circle me-2 text-primary"></i>
                                        <?php echo htmlspecialchars($student['name']); ?>
                                    </td>
                                    <td class="text-info">
                                        <i class="fas fa-at me-1"></i>
                                        <?php echo htmlspecialchars($student['email']); ?>
                                    </td>
                                    <td style="color: #94A3B8;">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('M d, Y', strtotime($student['created_at'])); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6 mb-3">
            <div class="card shadow-lg border-0 overflow-hidden" style="background: var(--card-bg); border: 1px solid var(--border-color);">
                <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #EF4444 0%, #F59E0B 100%); box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4);">
                    <h5 class="mb-0 text-center" style="font-size: 1rem;">
                        <i class="fas fa-exclamation-triangle me-2 animate-pulse"></i>
                        <span class="bg-white text-danger px-3 py-1 rounded-pill">Recent Complaints</span>
                        <i class="fas fa-comment-dots ms-2 animate-pulse"></i>
                    </h5>
                </div>
                <div class="card-body p-0" style="background: var(--card-bg);">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-gradient" style="background: linear-gradient(135deg, #EF4444 0%, #F59E0B 100%); color: white;">
                                <tr>
                                    <th class="border-0 text-warning"><i class="fas fa-user me-1"></i>Student</th>
                                    <th class="border-0 text-success"><i class="fas fa-comment me-1"></i>Subject</th>
                                    <th class="border-0 text-info"><i class="fas fa-calendar-alt me-1"></i>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_complaints as $index => $complaint): ?>
                                <tr class="<?php echo $index % 2 == 0 ? 'bg-light bg-opacity-10' : 'bg-white'; ?>" style="border-left: 4px solid #EF4444;">
                                    <td style="color: #F1F5F9;">
                                        <i class="fas fa-user-circle me-2 text-danger"></i>
                                        <?php echo htmlspecialchars($complaint['name']); ?>
                                    </td>
                                    <td class="text-warning">
                                        <i class="fas fa-exclamation-circle me-1"></i>
                                        <?php echo htmlspecialchars($complaint['subject']); ?>
                                    </td>
                                    <td style="color: #94A3B8;">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php echo date('M d, Y', strtotime($complaint['created_at'])); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

