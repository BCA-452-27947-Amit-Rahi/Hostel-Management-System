<?php
if (isAdmin()):
?>
<div class="col-md-3 col-lg-2 col-12 sidebar">
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="../admin/dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : ''; ?>" href="../admin/students.php">
                <i class="fas fa-users"></i> Students
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'rooms.php' ? 'active' : ''; ?>" href="../admin/rooms.php">
                <i class="fas fa-bed"></i> Rooms
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'fees.php' ? 'active' : ''; ?>" href="../admin/fees.php">
                <i class="fas fa-rupee-sign"></i> Fees
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'complaints.php' ? 'active' : ''; ?>" href="../admin/complaints.php">
                <i class="fas fa-exclamation-triangle"></i> Complaints
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'notices.php' ? 'active' : ''; ?>" href="../admin/notices.php">
                <i class="fas fa-bullhorn"></i> Notices
            </a>
        </li>
    </ul>
</div>
<?php elseif (isStudent()): ?>
<div class="col-md-3 col-lg-2 col-12 sidebar">
    <ul class="nav flex-column">
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="../student/dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>" href="../student/profile.php">
                <i class="fas fa-user"></i> Profile
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'fees.php' ? 'active' : ''; ?>" href="../student/fees.php">
                <i class="fas fa-rupee-sign"></i> Fees
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'complaints.php' ? 'active' : ''; ?>" href="../student/complaints.php">
                <i class="fas fa-exclamation-triangle"></i> Complaints
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'notices.php' ? 'active' : ''; ?>" href="../student/notices.php">
                <i class="fas fa-bullhorn"></i> Notices
            </a>
        </li>
    </ul>
</div>
<?php endif; ?>
