<?php
$page_title = "Notice Management";
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Handle notice operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_notice'])) {
        $title = $_POST['title'];
        $message_content = $_POST['message'];
        $type = $_POST['type'];
        $expires_at = $_POST['expires_at'] ?: null;
        
        $stmt = $conn->prepare("INSERT INTO notices (title, message, type, expires_at) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $message_content, $type, $expires_at);
        
        if ($stmt->execute()) {
            $message = "Notice added successfully";
        } else {
            $error = "Failed to add notice";
        }
    }
    
    if (isset($_POST['edit_notice'])) {
        $notice_id = $_POST['notice_id'];
        $title = $_POST['title'];
        $message_content = $_POST['message'];
        $type = $_POST['type'];
        $expires_at = $_POST['expires_at'] ?: null;
        
        $stmt = $conn->prepare("UPDATE notices SET title = ?, message = ?, type = ?, expires_at = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $title, $message_content, $type, $expires_at, $notice_id);
        
        if ($stmt->execute()) {
            $message = "Notice updated successfully";
        } else {
            $error = "Failed to update notice";
        }
    }
    
    if (isset($_POST['delete_notice'])) {
        $notice_id = $_POST['notice_id'];
        
        $stmt = $conn->prepare("DELETE FROM notices WHERE id = ?");
        $stmt->bind_param("i", $notice_id);
        
        if ($stmt->execute()) {
            $message = "Notice deleted successfully";
        } else {
            $error = "Failed to delete notice";
        }
    }
}

// Get notices
$notices = $conn->query("SELECT * FROM notices ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

$db->close();
?>

<div class="col-md-9 col-lg-10">
    <div class="d-flex justify-content-between align-items-center mb-4 p-4 rounded-3 shadow-lg" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); border: 1px solid rgba(255, 255, 255, 0.2);">
        <h2 class="text-white fw-bold mb-0" style="font-size: 1.8rem; text-transform: uppercase; letter-spacing: 1px; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
            <i class="fas fa-bullhorn me-2" style="color: white;"></i>
            Notice Management
            <i class="fas fa-newspaper ms-2" style="color: white;"></i>
        </h2>
        <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addNoticeModal">
            <i class="fas fa-plus"></i> Add Notice
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Notices List -->
    <div class="card shadow-lg border-0 overflow-hidden" style="background: var(--card-bg); border: 1px solid var(--border-color); box-shadow: var(--shadow-lg);">
        <div class="card-header bg-gradient text-white border-0 py-3" style="background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%); box-shadow: 0 4px 20px rgba(109, 93, 246, 0.6); border-bottom: 2px solid #6D5DF6;">
            <h5 class="mb-0 text-center fw-bold" style="font-size: 1.3rem; text-transform: uppercase; letter-spacing: 1px; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);">
                <i class="fas fa-newspaper me-2 animate-pulse" style="color: #FFFFFF;"></i>
                <span class="bg-white text-primary px-3 py-1 rounded-pill">Notices</span>
                <i class="fas fa-bullhorn ms-2 animate-pulse" style="color: #FFFFFF;"></i>
            </h5>
        </div>
        <div class="card-body p-0 bg-white">
            <div class="p-3" style="max-height: 70vh; overflow-y: auto;">
                <?php foreach ($notices as $notice): ?>
                    <div class="card mb-3 shadow-sm border-0 <?php echo $notice['type'] == 'urgent' ? 'border-start border-4 border-danger' : ($notice['type'] == 'fee' ? 'border-start border-4 border-warning' : 'border-start border-4 border-info'); ?>" style="background: <?php echo $notice['type'] == 'urgent' ? 'rgba(239, 68, 68, 0.1)' : ($notice['type'] == 'fee' ? 'rgba(245, 158, 11, 0.1)' : 'rgba(6, 182, 212, 0.1)'); ?>;">
                        <div class="card-header d-flex justify-content-between align-items-center border-0 py-3" style="background: var(--card-bg);">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-2">
                                    <h5 class="mb-0 me-3 fw-bold" style="color: #000000; font-size: 1.2em; font-weight: 600;">
                                        <i class="fas fa-<?php echo $notice['type'] == 'urgent' ? 'exclamation-triangle' : ($notice['type'] == 'fee' ? 'rupee-sign' : 'info-circle'); ?> me-2" style="color: <?php echo $notice['type'] == 'urgent' ? '#F87171' : ($notice['type'] == 'fee' ? '#FBBF24' : '#6D5DF6'); ?>;"></i>
                                        <?php echo htmlspecialchars($notice['title']); ?>
                                    </h5>
                                    <span class="badge px-3 py-2" style="background: linear-gradient(135deg, <?php echo $notice['type'] == 'urgent' ? '#EF4444 0%, #DC2626 100%' : ($notice['type'] == 'fee' ? '#F59E0B 0%, #D97706 100%' : '#6D5DF6 0%, #8B5CF6 100%'); ?>);">
                                        <?php echo ucfirst($notice['type']); ?>
                                    </span>
                                </div>
                                <div class="d-flex align-items-center" style="color: #000000; font-size: 0.9em; font-weight: normal;">
                                    <span class="me-3">
                                        <i class="fas fa-calendar-plus me-1" style="color: #6B7280;"></i>
                                        Posted: <?php echo date('M d, Y H:i', strtotime($notice['created_at'])); ?>
                                    </span>
                                    <?php if ($notice['expires_at']): ?>
                                        <span class="me-3">
                                            <i class="fas fa-calendar-times me-1" style="color: #6B7280;"></i>
                                            Expires: <?php echo date('M d, Y', strtotime($notice['expires_at'])); ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="<?php echo $notice['expires_at'] && strtotime($notice['expires_at']) < time() ? 'text-danger fw-bold' : ''; ?>" style="color: <?php echo $notice['expires_at'] && strtotime($notice['expires_at']) < time() ? '#F87171' : '#FCD34D'; ?>;">
                                        <i class="fas fa-clock me-1"></i>
                                        <?php 
                                        if ($notice['expires_at']) {
                                            $days_left = ceil((strtotime($notice['expires_at']) - time()) / (60 * 60 * 24));
                                            if ($days_left < 0) {
                                                echo 'Expired';
                                            } elseif ($days_left == 0) {
                                                echo 'Expires today';
                                            } elseif ($days_left == 1) {
                                                echo 'Expires tomorrow';
                                            } else {
                                                echo $days_left . ' days left';
                                            }
                                        } else {
                                            echo 'No expiry';
                                        }
                                        ?>
                                    </span>
                                </div>
                            </div>
                            <div>
                                <button class="btn btn-sm btn-outline-primary me-2 edit-notice-btn" title="Edit Notice" data-bs-toggle="modal" data-bs-target="#editNoticeModal" 
                                        data-id="<?php echo $notice['id']; ?>" 
                                        data-title="<?php echo htmlspecialchars($notice['title']); ?>" 
                                        data-message="<?php echo htmlspecialchars($notice['message']); ?>" 
                                        data-type="<?php echo $notice['type']; ?>" 
                                        data-expires="<?php echo $notice['expires_at']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="delete_notice" value="1">
                                    <input type="hidden" name="notice_id" value="<?php echo $notice['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Notice" onclick="return confirm('Are you sure you want to delete this notice?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="card-body" style="background: var(--card-bg);">
                            <div class="notice-content" style="font-size: 1rem; line-height: 1.6; color: #000000; font-weight: normal;">
                                <?php echo nl2br(htmlspecialchars($notice['message'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($notices)): ?>
                    <div class="text-center py-5" style="background: var(--card-bg);">
                        <i class="fas fa-bullhorn fa-3x mb-2" style="color: #94A3B8;"></i>
                        <p class="text-muted fs-5" style="color: #94A3B8;">No notices found</p>
                        <p class="text-muted" style="color: #94A3B8;">Create your first notice to keep students informed.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Notice Modal -->
<div class="modal fade" id="addNoticeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Notice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea class="form-control" name="message" rows="5" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select class="form-control" name="type" required>
                            <option value="general">General</option>
                            <option value="urgent">Urgent</option>
                            <option value="fee">Fee Related</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Expiry Date (Optional)</label>
                        <input type="date" class="form-control" name="expires_at">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_notice" class="btn btn-primary">Add Notice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Notice Modal -->
<div class="modal fade" id="editNoticeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Notice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="editNoticeId" name="notice_id">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" id="editTitle" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea class="form-control" id="editMessage" name="message" rows="5" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select class="form-control" id="editType" name="type" required>
                            <option value="general">General</option>
                            <option value="urgent">Urgent</option>
                            <option value="fee">Fee Related</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Expiry Date (Optional)</label>
                        <input type="date" class="form-control" id="editExpiresAt" name="expires_at">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_notice" class="btn btn-primary">Update Notice</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle edit notice button clicks
    document.addEventListener('click', function(e) {
        if (e.target.closest('.edit-notice-btn')) {
            e.preventDefault();
            const button = e.target.closest('.edit-notice-btn');
            
            const id = button.dataset.id;
            const title = button.dataset.title;
            const message = button.dataset.message;
            const type = button.dataset.type;
            const expires = button.dataset.expires;
            
            console.log('Edit button clicked:', {id, title, message, type, expires});
            
            document.getElementById('editNoticeId').value = id;
            document.getElementById('editTitle').value = title;
            document.getElementById('editMessage').value = message;
            document.getElementById('editType').value = type;
            document.getElementById('editExpiresAt').value = expires;
            
            const modal = new bootstrap.Modal(document.getElementById('editNoticeModal'));
            modal.show();
        }
    });
});
</script>
