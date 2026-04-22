<?php
$page_title = "My Complaints";
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireStudent();

$db = new Database();
$conn = $db->getConnection();
$student_id = $_SESSION['user_id'];

$message = '';
$error = '';

// Handle new complaint submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_complaint'])) {
    $subject = $_POST['subject'];
    $message_content = $_POST['message'];
    
    $stmt = $conn->prepare("INSERT INTO complaints (student_id, subject, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $student_id, $subject, $message_content);
    
    if ($stmt->execute()) {
        $message = "Complaint submitted successfully";
    } else {
        $error = "Failed to submit complaint";
    }
}

// Get student's complaints
$complaints = $conn->prepare("
    SELECT * FROM complaints 
    WHERE student_id = ? 
    ORDER BY created_at DESC
");
$complaints->bind_param("i", $student_id);
$complaints->execute();
$complaints_list = $complaints->get_result()->fetch_all(MYSQLI_ASSOC);

// Get statistics
$total_complaints = count($complaints_list);
$pending_complaints = count(array_filter($complaints_list, fn($c) => $c['status'] == 'pending'));
$resolved_complaints = count(array_filter($complaints_list, fn($c) => $c['status'] == 'resolved'));

$db->close();
?>

<div class="col-md-9 col-lg-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>My Complaints</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addComplaintModal">
            <i class="fas fa-plus"></i> New Complaint
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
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

    <!-- Complaints List -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Complaint History</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                        <tr>
                            <th class="border-0 text-warning"><i class="fas fa-hashtag me-1"></i>Complaint ID</th>
                            <th class="border-0 text-info"><i class="fas fa-heading me-1"></i>Subject</th>
                            <th class="border-0 text-success"><i class="fas fa-comment me-1"></i>Message</th>
                            <th class="border-0 text-light"><i class="fas fa-toggle-on me-1"></i>Status</th>
                            <th class="border-0 text-warning"><i class="fas fa-calendar-plus me-1"></i>Submitted</th>
                            <th class="border-0 text-info"><i class="fas fa-calendar-check me-1"></i>Resolved</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints_list as $complaint): ?>
                        <tr>
                            <td>#<?php echo $complaint['id']; ?></td>
                            <td><?php echo htmlspecialchars($complaint['subject']); ?></td>
                            <td>
                                <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($complaint['message']); ?>">
                                    <?php echo htmlspecialchars($complaint['message']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $complaint['status'] == 'resolved' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($complaint['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($complaint['created_at'])); ?></td>
                            <td>
                                <?php if ($complaint['resolved_at']): ?>
                                    <?php echo date('M d, Y H:i', strtotime($complaint['resolved_at'])); ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <?php if (empty($complaints_list)): ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No complaints found</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addComplaintModal">
                            <i class="fas fa-plus"></i> Submit Your First Complaint
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Guidelines -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0">Complaint Guidelines</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h6>What to Include</h6>
                    <ul>
                        <li>Clear and descriptive subject</li>
                        <li>Detailed description of the issue</li>
                        <li>Location or room number (if applicable)</li>
                        <li>When the issue started</li>
                        <li>Any previous actions taken</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6>Response Time</h6>
                    <ul>
                        <li>Urgent issues: Within 24 hours</li>
                        <li>Normal issues: Within 48-72 hours</li>
                        <li>You will be notified when resolved</li>
                        <li>Contact admin for urgent matters</li>
                        <li>Keep your complaint ID for reference</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Complaint Modal -->
<div class="modal fade" id="addComplaintModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Submit New Complaint</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" class="form-control" name="subject" placeholder="Brief description of the issue" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea class="form-control" name="message" rows="5" placeholder="Provide detailed information about your complaint..." required></textarea>
                        <small class="text-muted">Please be as detailed as possible to help us resolve your issue quickly.</small>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> Your complaint will be reviewed by the admin team. You will be notified when it's resolved.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="submit_complaint" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit Complaint
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
