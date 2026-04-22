<?php
$page_title = "Notices";
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
require_once '../config/db.php';

requireStudent();

$db = new Database();
$conn = $db->getConnection();

// Get notices (only active and non-expired)
$notices = $conn->query("
    SELECT * FROM notices 
    WHERE (expires_at IS NULL OR expires_at >= NOW()) 
    ORDER BY created_at DESC
")->fetch_all(MYSQLI_ASSOC);

// Get notice statistics
$total_notices = count($notices);
$urgent_notices = count(array_filter($notices, fn($n) => $n['type'] == 'urgent'));
$fee_notices = count(array_filter($notices, fn($n) => $n['type'] == 'fee'));

$db->close();
?>

<div class="col-md-9 col-lg-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Notices</h2>
    </div>

    <!-- Notice Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_notices; ?></div>
                <div class="stat-label">Total Notices</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $urgent_notices; ?></div>
                <div class="stat-label">Urgent Notices</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $fee_notices; ?></div>
                <div class="stat-label">Fee Notices</div>
            </div>
        </div>
    </div>

    <!-- Urgent Notices First -->
    <?php if (!empty($notices)): ?>
        <?php 
        $urgent_notices_list = array_filter($notices, fn($n) => $n['type'] == 'urgent');
        if (!empty($urgent_notices_list)): 
        ?>
            <div class="card mb-4 border-danger">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-exclamation-triangle"></i> Urgent Notices
                    </h5>
                </div>
                <div class="card-body">
                    <?php foreach ($urgent_notices_list as $notice): ?>
                        <div class="alert alert-danger mb-3">
                            <h6 class="alert-heading">
                                <?php echo htmlspecialchars($notice['title']); ?>
                                <small class="float-end"><?php echo date('M d, Y', strtotime($notice['created_at'])); ?></small>
                            </h6>
                            <p class="mb-2"><?php echo nl2br(htmlspecialchars($notice['message'])); ?></p>
                            <small class="text-muted">
                                Posted on <?php echo date('M d, Y H:i', strtotime($notice['created_at'])); ?>
                                <?php if ($notice['expires_at']): ?>
                                    | Expires on <?php echo date('M d, Y', strtotime($notice['expires_at'])); ?>
                                <?php endif; ?>
                            </small>
                        </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

        <!-- All Other Notices -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">All Notices</h5>
            </div>
            <div class="card-body">
                <?php 
                $other_notices = array_filter($notices, fn($n) => $n['type'] != 'urgent');
                if (!empty($other_notices)): 
                    foreach ($other_notices as $notice): 
                ?>
                        <div class="card mb-3">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">
                                        <?php echo htmlspecialchars($notice['title']); ?>
                                        <span class="badge bg-<?php echo $notice['type'] == 'fee' ? 'warning' : 'info'; ?> ms-2">
                                            <?php echo ucfirst($notice['type']); ?>
                                        </span>
                                    </h6>
                                    <small class="text-muted">
                                        <?php echo date('M d, Y', strtotime($notice['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                            <div class="card-body">
                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($notice['message'])); ?></p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar"></i> Posted on <?php echo date('M d, Y H:i', strtotime($notice['created_at'])); ?>
                                    <?php if ($notice['expires_at']): ?>
                                        | <i class="fas fa-clock"></i> Expires on <?php echo date('M d, Y', strtotime($notice['expires_at'])); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-4">
                        <p class="text-muted">No additional notices available.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No Notices Available</h5>
                <p class="text-muted">There are currently no notices to display. Check back later for updates.</p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Notice Categories -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0">Notice Categories</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="badge bg-danger p-3 mb-2">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                        </div>
                        <h6>Urgent Notices</h6>
                        <p class="text-muted small">Important announcements requiring immediate attention</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="badge bg-warning p-3 mb-2">
                            <i class="fas fa-rupee-sign fa-2x"></i>
                        </div>
                        <h6>Fee Notices</h6>
                        <p class="text-muted small">Information about fees, payments, and deadlines</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center">
                        <div class="badge bg-info p-3 mb-2">
                            <i class="fas fa-info-circle fa-2x"></i>
                        </div>
                        <h6>General Notices</h6>
                        <p class="text-muted small">General information and announcements</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
