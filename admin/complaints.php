<?php
$page_title = "Complaint Management";
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$message = '';

// Handle complaint status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $complaint_id = $_POST['complaint_id'];
    $status = $_POST['status'];
    
    if ($status == 'resolved') {
        $stmt = $conn->prepare("UPDATE complaints SET status = ?, resolved_at = NOW() WHERE id = ?");
        $stmt->bind_param("si", $status, $complaint_id);
    } else {
        $stmt = $conn->prepare("UPDATE complaints SET status = ?, resolved_at = NULL WHERE id = ?");
        $stmt->bind_param("si", $status, $complaint_id);
    }
    
    if ($stmt->execute()) {
        $message = "Complaint status updated successfully";
    }
}

// Get complaints with student details
$complaints = $conn->query("
    SELECT c.*, s.name as student_name, s.email as student_email, s.profile_photo
    FROM complaints c
    JOIN students s ON c.student_id = s.id
    ORDER BY c.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Get statistics
$total_complaints = count($complaints);
$pending_complaints = count(array_filter($complaints, fn($c) => $c['status'] == 'pending'));
$resolved_complaints = count(array_filter($complaints, fn($c) => $c['status'] == 'resolved'));

$db->close();
?>

<div class="col-md-9 col-lg-10">
    <div class="d-flex justify-content-between align-items-center mb-4 p-4 rounded-3 shadow-lg" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); border: 1px solid rgba(255, 255, 255, 0.2);">
        <h2 class="text-white fw-bold mb-0" style="font-size: 1.8rem; text-transform: uppercase; letter-spacing: 1px; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
            <i class="fas fa-exclamation-triangle me-2" style="color: white;"></i>
            Complaint Management
            <i class="fas fa-clipboard-check ms-2" style="color: white;"></i>
        </h2>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <!-- Complaint Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_complaints; ?></div>
                <div class="stat-label">Total Complaints</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $pending_complaints; ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $resolved_complaints; ?></div>
                <div class="stat-label">Resolved</div>
            </div>
        </div>
    </div>

    <!-- Complaints Table -->
    <div class="card shadow-lg border-0" style="background: var(--card-bg); border: 1px solid var(--border-color); box-shadow: var(--shadow-lg);">
        <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); box-shadow: 0 4px 20px rgba(109, 93, 246, 0.6); border-bottom: 2px solid #6D5DF6;">
            <h5 class="mb-0 text-center fw-bold" style="font-size: 1.2rem; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);">
                <i class="fas fa-exclamation-triangle me-2 animate-pulse" style="color: #F59E0B;"></i>
                <span class="bg-white text-primary px-4 py-2 rounded-pill fw-bold">Complaints List</span>
                <i class="fas fa-comment-dots ms-2 animate-pulse" style="color: #F59E0B;"></i>
            </h5>
        </div>
        <div class="card-body p-0" style="background: var(--card-bg);">
            <div class="table-responsive">
                <table class="table table-hover mb-0" style="background: var(--card-bg);">
                    <thead class="bg-gradient sticky-top" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); color: white; z-index: 10; border-bottom: 2px solid #6D5DF6;">
                        <tr style="height: 60px;">
                            <th class="border-0 text-warning"><i class="fas fa-hashtag me-1"></i>ID</th>
                            <th class="border-0 text-info"><i class="fas fa-user me-1"></i>Student</th>
                            <th class="border-0 text-warning"><i class="fas fa-exclamation-circle me-1"></i>Subject</th>
                            <th class="border-0 text-info"><i class="fas fa-comment me-1"></i>Message</th>
                            <th class="border-0 text-success"><i class="fas fa-info-circle me-1"></i>Status</th>
                            <th class="border-0 text-info"><i class="fas fa-calendar-plus me-1"></i>Created</th>
                            <th class="border-0 text-warning"><i class="fas fa-calendar-check me-1"></i>Resolved</th>
                            <th class="border-0 text-light"><i class="fas fa-cog me-1"></i>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $complaint): ?>
                        <tr style="height: 70px; vertical-align: middle;" style="border-left: 4px solid <?php echo $complaint['status'] == 'resolved' ? '#10B981' : '#F59E0B'; ?>; background: <?php echo $complaint['status'] == 'resolved' ? 'linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(16, 185, 129, 0.1))' : 'linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(245, 158, 11, 0.1))'; ?>;">
                            <td class="fw-bold" style="color: #F1F5F9; font-size: 1.1em;">
                                <i class="fas fa-hashtag me-1" style="color: #6D5DF6;"></i>
                                #<?php echo $complaint['id']; ?>
                            </td>
                            <td class="fw-semibold" style="color: #F1F5F9; font-size: 1.05em;">
                                <div class="d-flex align-items-center">
                                    <div class="me-3">
                                        <?php 
                                        if (isset($complaint['profile_photo']) && !empty($complaint['profile_photo'])) {
                                            echo '<img src="' . BASE_URL . 'uploads/students/' . htmlspecialchars($complaint['profile_photo']) . '" 
                                                 alt="Student Profile" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover; border: 2px solid #6D5DF6;">';
                                        } else {
                                            echo '<div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); color: white; font-weight: bold; font-size: 14px;">' . strtoupper(substr($complaint['student_name'], 0, 1)) . '</div>';
                                        }
                                        ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold">
                                            <i class="fas fa-user-circle me-1" style="color: #6D5DF6;"></i>
                                            <?php echo htmlspecialchars($complaint['student_name']); ?>
                                        </div>
                                        <small style="color: #94A3B8;">
                                            <i class="fas fa-envelope me-1"></i>
                                            <?php echo htmlspecialchars($complaint['student_email']); ?>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td class="fw-semibold" style="color: #FCD34D; font-size: 1.05em;">
                                <i class="fas fa-exclamation-circle me-1" style="color: #F59E0B;"></i>
                                <?php echo htmlspecialchars($complaint['subject']); ?>
                            </td>
                            <td class="text-info" style="color: #E0F2FE;">
                                <i class="fas fa-comment-alt me-1" style="color: #93C5FD;"></i>
                                <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($complaint['message']); ?>">
                                    <?php echo htmlspecialchars($complaint['message']); ?>
                                </div>
                            </td>
                            <td class="text-center">
                                <?php if ($complaint['status'] == 'resolved'): ?>
                                    <span class="badge fs-6" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); padding: 8px 12px; color: white; font-weight: bold;">
                                        <i class="fas fa-check-circle me-1"></i>Resolved
                                    </span>
                                <?php else: ?>
                                    <span class="badge fs-6 animate-pulse" style="background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); padding: 8px 12px; color: white; font-weight: bold;">
                                        <i class="fas fa-clock me-1"></i>Pending
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold" style="color: #E0F2FE; font-size: 1.05em;">
                                <i class="fas fa-calendar-alt me-1" style="color: #38BDF8;"></i>
                                <?php echo date('M d, Y H:i', strtotime($complaint['created_at'])); ?>
                            </td>
                            <td class="fw-semibold" style="color: #E0F2FE; font-size: 1.05em;">
                                <?php if ($complaint['resolved_at']): ?>
                                    <i class="fas fa-check-double me-1" style="color: #10B981;"></i>
                                    <?php echo date('M d, Y H:i', strtotime($complaint['resolved_at'])); ?>
                                <?php else: ?>
                                    <i class="fas fa-times-circle me-1" style="color: #94A3B8;"></i>
                                    <span style="color: #94A3B8;">Not resolved</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($complaint['status'] == 'pending'): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="update_status" value="1">
                                        <input type="hidden" name="complaint_id" value="<?php echo $complaint['id']; ?>">
                                        <input type="hidden" name="status" value="resolved">
                                        <button type="submit" class="btn btn-sm btn-success fw-bold rounded-pill shadow-sm hover-lift" style="padding: 8px 20px; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid #28a745; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white;" title="Mark as Resolved" onmouseover="this.style.transform='translateY(-2px) scale(1.05)'; this.style.boxShadow='0 6px 20px rgba(40, 167, 69, 0.4)'; this.style.background='linear-gradient(135deg, #20c997 0%, #28a745 100%)';" onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 4px 15px rgba(40, 167, 69, 0.3)'; this.style.background='linear-gradient(135deg, #28a745 0%, #20c997 100%)';">
                                            <i class="fas fa-check me-1"></i> Resolve
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="update_status" value="1">
                                        <input type="hidden" name="complaint_id" value="<?php echo $complaint['id']; ?>">
                                        <input type="hidden" name="status" value="pending">
                                        <button type="submit" class="btn btn-sm btn-warning fw-bold rounded-pill shadow-sm hover-lift" style="padding: 8px 20px; font-size: 0.9rem; transition: all 0.3s ease; border: 2px solid #ffc107; background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); color: #212529;" title="Reopen Complaint" onmouseover="this.style.transform='translateY(-2px) scale(1.05)'; this.style.boxShadow='0 6px 20px rgba(255, 193, 7, 0.4)'; this.style.background='linear-gradient(135deg, #fd7e14 0%, #ffc107 100%)';" onmouseout="this.style.transform='translateY(0) scale(1)'; this.style.boxShadow='0 4px 15px rgba(255, 193, 7, 0.3)'; this.style.background='linear-gradient(135deg, #ffc107 0%, #fd7e14 100%)';">
                                            <i class="fas fa-undo me-1"></i> Reopen
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($complaints)): ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No complaints found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
