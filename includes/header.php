<?php
require_once '../config/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Smart Hostel'; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/theme-modern.css">
    <link rel="stylesheet" href="../assets/css/3d-effect.css">
    <style>
        :root {
            --bg-color: #FFFFFF;
            --card-bg: #FFFFFF;
            --text-color: #1F2937;
            --muted-text: #6B7280;
            --border-color: #E5E7EB;
            --button-bg: #6D5DF6;
            --button-hover: #8B5CF6;
            --accent-color: #A78BFA;
            --success-color: #22C55E;
            --warning-color: #FACC15;
            --danger-color: #EF4444;
            --info-color: #6366F1;
            --gradient-primary: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%);
            --gradient-secondary: linear-gradient(135deg, #7C7CF9 0%, #A78BFA 100%);
            --gradient-success: linear-gradient(135deg, #22C55E 0%, #16A34A 100%);
            --gradient-warning: linear-gradient(135deg, #FACC15 0%, #EAB308 100%);
            --gradient-danger: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            --gradient-info: linear-gradient(135deg, #6366F1 0%, #4F46E5 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
        }
        
        .navbar {
            background-color: #1E293B;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            padding: 1rem 0;
            border-bottom: 2px solid #6D5DF6;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: #FFFFFF !important;
            font-size: 1.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .navbar-nav .nav-link {
            color: #E5E7EB !important;
            font-weight: 500;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
            border-radius: 6px;
            padding: 0.5rem 1rem !important;
        }
        
        .navbar-nav .nav-link:hover,
        .navbar-nav .nav-link.active {
            color: #FFFFFF !important;
            background-color: #6D5DF6;
            box-shadow: 0 2px 8px rgba(109, 93, 246, 0.3);
        }
        
        .main-content {
            margin-top: 80px;
            padding: 2rem;
            min-height: calc(100vh - 80px);
        }
        
        .card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
        }
        
        .card-header {
            background-color: var(--card-bg);
            border-bottom: 1px solid var(--border-color);
            font-weight: 700;
            padding: 1.25rem 1.5rem;
            color: var(--text-color);
        }
        
        .card-body {
            padding: 1.5rem;
            color: var(--text-color);
        }
        
        .alert {
            border-radius: 8px;
            border: none;
            font-weight: 500;
            padding: 1rem 1.5rem;
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(34, 197, 94, 0.05));
            color: var(--success-color);
            border: 1px solid rgba(34, 197, 94, 0.3);
        }
        
        .alert-danger {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(239, 68, 68, 0.05));
            color: var(--danger-color);
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .alert-warning {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.15), rgba(245, 158, 11, 0.05));
            color: var(--warning-color);
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        
        .alert-info {
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.15), rgba(56, 189, 248, 0.05));
            color: var(--info-color);
            border: 1px solid rgba(56, 189, 248, 0.3);
        }
        
        .btn-primary {
            background: var(--gradient-primary);
            border: 1px solid var(--button-bg);
            color: white;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: var(--gradient-secondary);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.4);
            color: white;
            border-color: var(--button-hover);
        }
        
        .btn-primary:focus {
            background: var(--gradient-primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.3);
            color: white;
        }
        
        .btn-secondary {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            color: var(--text-color);
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
        }
        
        .btn-secondary:hover {
            background-color: var(--border-color);
            color: var(--text-color);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        
        .btn-success {
            background: var(--gradient-success);
            border: 1px solid var(--success-color);
            color: white;
            font-weight: 600;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, #16A34A 0%, #15803D 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
        }
        
        .btn-danger {
            background: var(--gradient-danger);
            border: 1px solid var(--danger-color);
            color: white;
            font-weight: 600;
        }
        
        .btn-danger:hover {
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }
        
        .btn-warning {
            background: var(--gradient-warning);
            border: 1px solid var(--warning-color);
            color: white;
            font-weight: 600;
        }
        
        .btn-warning:hover {
            background: linear-gradient(135deg, #D97706 0%, #B45309 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
        }
        
        .table {
            background-color: var(--card-bg);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: var(--text-color);
            background-color: #1E293B;
            padding: 1rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-top: 1px solid var(--border-color);
            color: var(--text-color);
        }
        
        .table tbody tr:nth-child(even) {
            background-color: rgba(30, 41, 59, 0.2);
        }
        
        .table tbody tr:hover {
            background-color: rgba(37, 99, 235, 0.08);
        }
        
        .table-striped > tbody > tr:nth-of-type(odd) > td,
        .table-striped > tbody > tr:nth-of-type(odd) > th {
            background-color: rgba(30, 41, 59, 0.1);
        }
        
        .form-control {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.75rem;
            color: var(--text-color);
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
            background-color: var(--card-bg);
            color: var(--text-color);
        }
        
        .form-control::placeholder {
            color: var(--muted-text);
        }
        
        .badge {
            padding: 0.5em 1em;
            font-weight: 600;
            border-radius: 50px;
            font-size: 0.875rem;
        }
        
        .badge.bg-success {
            background: var(--gradient-success) !important;
            color: white !important;
        }
        
        .badge.bg-warning {
            background: var(--gradient-warning) !important;
            color: white !important;
        }
        
        .badge.bg-danger {
            background: var(--gradient-danger) !important;
            color: white !important;
        }
        
        .badge.bg-info {
            background: var(--gradient-info) !important;
            color: white !important;
        }
        
        .badge.bg-primary {
            background: var(--gradient-primary) !important;
            color: white !important;
        }
        
        .sidebar {
            background: linear-gradient(135deg, #6D5DF6, #8B5CF6);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            min-height: calc(100vh - 80px);
            padding: 1rem 0;
            box-shadow: 2px 0 8px rgba(109, 93, 246, 0.2);
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.9);
            padding: 1rem 1.5rem;
            border-radius: 0;
            transition: all 0.3s ease;
            font-weight: 500;
            border-left: 4px solid transparent;
            position: relative;
            margin: 0.25rem 0;
        }
        
        .sidebar .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: white;
        }
        
        .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.15);
            color: white;
            border-left-color: white;
            font-weight: 600;
            box-shadow: inset 4px 0 0 white;
        }
        
        .sidebar .nav-link i {
            margin-right: 0.75rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            width: 20px;
            text-align: center;
        }
        
        .sidebar .nav-link:hover i,
        .sidebar .nav-link.active i {
            color: white;
        }
        
        .stat-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-color);
        }
        
        .stat-label {
            color: var(--muted-text);
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
                margin-top: 70px;
            }
            
            .sidebar {
                min-height: auto;
                margin-bottom: 1rem;
            }
            
            .navbar-brand {
                font-size: 1.2rem !important;
            }
            
            .navbar-nav .nav-link {
                padding: 0.5rem 0.8rem !important;
                margin: 0.2rem 0.3rem;
                font-size: 0.9rem;
            }
            
            .stat-card {
                padding: 1rem;
                margin-bottom: 1rem;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
            
            .card {
                margin-bottom: 1rem;
            }
            
            .btn {
                padding: 0.6rem 1.2rem;
                font-size: 0.9rem;
            }
            
            .table {
                font-size: 0.85rem;
            }
            
            .table th,
            .table td {
                padding: 0.5rem;
            }
        }
        
        @media (max-width: 576px) {
            .main-content {
                padding: 0.5rem;
            }
            
            .navbar-brand {
                font-size: 1rem !important;
            }
            
            .stat-number {
                font-size: 1.2rem;
            }
            
            .stat-label {
                font-size: 0.8rem;
            }
            
            .btn {
                padding: 0.5rem 1rem;
                font-size: 0.85rem;
                width: 100%;
                margin-bottom: 0.5rem;
            }
            
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .form-control {
                font-size: 16px; /* Prevents zoom on iOS */
            }
        }
        
        /* Touch-friendly improvements */
        .btn, .nav-link, .form-control {
            min-height: 44px; /* iOS touch target minimum */
        }
        
        /* Mobile table scrolling */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        /* Mobile sidebar improvements */
        @media (max-width: 992px) {
            .sidebar {
                position: static;
                width: 100%;
                min-height: auto;
                margin-bottom: 1rem;
            }
            
            .sidebar .nav-link {
                padding: 0.8rem 1rem;
                border-radius: 8px;
                margin: 0.2rem 0;
            }
        }
        
        /* 3D Navigation Menu Animations */
        .navbar {
            background: linear-gradient(135deg, #1E293B 0%, #334155 100%) !important;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3) !important;
            border-bottom: 2px solid #6D5DF6 !important;
            transform-style: preserve-3d;
            perspective: 1000px;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: #FFFFFF !important;
            font-size: 1.5rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            transform-style: preserve-3d;
            cursor: grab;
        }
        
        .navbar-brand:active {
            cursor: grabbing;
        }
        
        .navbar-brand:hover {
            transform: translateY(-3px) rotateX(10deg);
            text-shadow: 0 4px 8px rgba(34, 197, 94, 0.4);
            background: linear-gradient(135deg, #22C55E, #16A34A);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .navbar-nav .nav-link {
            color: #E5E7EB !important;
            font-weight: 500;
            margin: 0 0.5rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 8px;
            padding: 0.6rem 1.2rem !important;
            position: relative;
            transform-style: preserve-3d;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
            border: 1px solid rgba(255, 255, 255, 0.1);
            cursor: grab;
            overflow: hidden;
        }
        
        .navbar-nav .nav-link:active {
            cursor: grabbing;
        }
        
        /* Drag effect with single color transition */
        .navbar-nav .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent 0%, 
                rgba(34, 197, 94, 0.4) 25%, 
                rgba(34, 197, 94, 0.6) 50%, 
                rgba(34, 197, 94, 0.4) 75%, 
                transparent 100%);
            transition: all 0.6s ease;
            z-index: 1;
        }
        
        .navbar-nav .nav-link::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, #22C55E, #16A34A);
            border-radius: 8px;
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            transform: translateZ(-20px);
            z-index: -1;
        }
        
        .navbar-nav .nav-link:hover {
            color: #FFFFFF !important;
            transform: translateY(-2px) translateZ(10px) rotateX(5deg);
            box-shadow: 0 8px 25px rgba(34, 197, 94, 0.4);
            border-color: #22C55E;
        }
        
        .navbar-nav .nav-link:hover::before {
            left: 100%;
        }
        
        .navbar-nav .nav-link:hover::after {
            opacity: 1;
            transform: translateZ(0px);
        }
        
        .navbar-nav .nav-link.active {
            color: #FFFFFF !important;
            background: linear-gradient(135deg, #22C55E, #16A34A);
            transform: translateY(-1px) translateZ(5px);
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.3);
            border-color: #22C55E;
        }
        
        .navbar-nav .nav-link i {
            margin-right: 0.5rem;
            transition: all 0.3s ease;
            transform-style: preserve-3d;
        }
        
        .navbar-nav .nav-link:hover i {
            transform: rotateY(360deg) scale(1.2);
            background: linear-gradient(135deg, #22C55E, #16A34A);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .dropdown-menu {
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.95), rgba(51, 65, 85, 0.95)) !important;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(109, 93, 246, 0.3);
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            transform-style: preserve-3d;
            transform: perspective(1000px) rotateX(-10deg);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .dropdown-menu.show {
            transform: perspective(1000px) rotateX(0deg);
        }
        
        .dropdown-item {
            color: #E5E7EB !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 8px;
            margin: 4px 8px;
            transform-style: preserve-3d;
            position: relative;
            overflow: hidden;
            cursor: grab;
        }
        
        .dropdown-item:active {
            cursor: grabbing;
        }
        
        /* Drag effect for dropdown items */
        .dropdown-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent 0%, 
                rgba(34, 197, 94, 0.3) 25%, 
                rgba(34, 197, 94, 0.4) 50%, 
                rgba(34, 197, 94, 0.3) 75%, 
                transparent 100%);
            transition: all 0.5s ease;
            z-index: 1;
        }
        
        .dropdown-item:hover {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.3), rgba(22, 163, 74, 0.3)) !important;
            color: #FFFFFF !important;
            transform: translateX(8px) translateZ(5px);
        }
        
        .dropdown-item:hover::before {
            left: 100%;
        }
        
        .dropdown-toggle::after {
            transition: all 0.3s ease;
            transform-style: preserve-3d;
        }
        
        .dropdown-toggle:hover::after {
            transform: rotate(180deg);
        }
        
        /* 3D floating animation for navbar */
        @keyframes navbar-float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-2px);
            }
        }
        
        .navbar {
            animation: navbar-float 6s ease-in-out infinite;
        }
        
        /* 3D pulse effect for brand icon */
        @keyframes brand-pulse {
            0%, 100% {
                transform: scale(1) rotateZ(0deg);
            }
            50% {
                transform: scale(1.05) rotateZ(5deg);
            }
        }
        
        .navbar-brand i {
            animation: brand-pulse 4s ease-in-out infinite;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#" style="font-size: 1.5rem; color: white !important; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
                <i class="fas fa-bed animate-pulse" style="color: white;"></i> 
                <span class="fw-bold">Smart Hostel</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if (isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/students.php">Students</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/rooms.php">Rooms</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/fees.php">Fees</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/complaints.php">Complaints</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../admin/notices.php">Notices</a>
                        </li>
                    <?php elseif (isStudent()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../student/dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../student/profile.php">Profile</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../student/fees.php">Fees</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../student/complaints.php">Complaints</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../student/notices.php">Notices</a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../auth/logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid main-content">
        <div class="row">
