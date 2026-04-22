<?php
require_once '../config/config.php';
require_once '../config/db.php';
require_once '../config/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $user_type = sanitizeInput($_POST['user_type']);
    
    $db = new Database();
    $conn = $db->getConnection();
    
    if ($user_type == 'admin') {
        $stmt = $conn->prepare("SELECT id, name, email, password FROM admins WHERE email = ?");
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, status FROM students WHERE email = ?");
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        if ($user_type == 'student' && $user['status'] != 'active') {
            $error = "Your account is not active. Please contact admin.";
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user_type;
            
            if ($user_type == 'admin') {
                header("Location: " . getAbsoluteUrl('admin/dashboard.php'));
            } else {
                header("Location: " . getAbsoluteUrl('student/dashboard.php'));
            }
            exit();
        } else {
            $error = "Invalid email or password";
        }
    } else {
        $error = "Invalid email or password";
    }
    
    $db->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Smart Hostel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
        
        @keyframes shimmer {
            0% {
                background-position: -1000px 0;
            }
            100% {
                background-position: 1000px 0;
            }
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
            cursor: none;
        }
        
        .cursor-light {
            position: fixed;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0.05) 30%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 9999;
            transform: translate(-50%, -50%);
            transition: opacity 0.3s ease;
            mix-blend-mode: screen;
        }
        
        .cursor-dot {
            position: fixed;
            width: 8px;
            height: 8px;
            background: rgba(255,255,255,0.8);
            border-radius: 50%;
            pointer-events: none;
            z-index: 10000;
            transform: translate(-50%, -50%);
            transition: transform 0.1s ease;
            box-shadow: 0 0 10px rgba(255,255,255,0.5);
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,138.7C960,139,1056,117,1152,106.7C1248,96,1344,96,1392,96L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
            animation: fadeInUp 1s ease-out;
        }
        
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }
        
        .shape {
            position: absolute;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        
        .shape1 {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }
        
        .shape2 {
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 30%;
            top: 60%;
            right: 10%;
            animation-delay: 2s;
        }
        
        .shape3 {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            bottom: 20%;
            left: 20%;
            animation-delay: 4s;
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
            }
        }
        
        .login-container {
            background: #FFFFFF;
            border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            z-index: 10;
            animation: fadeInUp 0.8s ease-out;
            transition: transform 0.3s ease;
        }
        
        .login-container:hover {
            transform: translateY(-5px);
        }
        
        .login-header {
            background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%);
            color: white;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .login-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            animation: shimmer 3s infinite;
        }
        
        .login-header h4 {
            margin-bottom: 0.5rem;
            animation: slideInLeft 0.6s ease-out;
            position: relative;
            z-index: 1;
        }
        
        .login-header p {
            margin: 0;
            opacity: 0.9;
            animation: slideInLeft 0.8s ease-out;
            position: relative;
            z-index: 1;
        }
        
        .login-header i {
            animation: pulse 2s infinite;
            margin-right: 0.5rem;
        }
        
        .login-body {
            padding: 2.5rem 2rem;
            background: #FFFFFF;
            animation: fadeInUp 1s ease-out 0.2s both;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            animation: fadeInUp 1s ease-out;
            animation-fill-mode: both;
        }
        
        .form-group:nth-child(1) { animation-delay: 0.3s; }
        .form-group:nth-child(2) { animation-delay: 0.4s; }
        .form-group:nth-child(3) { animation-delay: 0.5s; }
        
        .form-control {
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            padding: 0.875rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #FAFBFC;
        }
        
        .form-control:focus {
            border-color: #4F46E5;
            box-shadow: 0 0 0 0.25rem rgba(79, 70, 229, 0.15);
            background-color: #FFFFFF;
            transform: translateY(-2px);
        }
        
        .form-label {
            color: #374151;
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: block;
            transition: color 0.3s ease;
        }
        
        .form-group:focus-within .form-label {
            color: #4F46E5;
        }
        
        .btn-login {
            background: linear-gradient(135deg, #6D5DF6 0%, #8B5CF6 100%);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 1rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 1s ease-out 0.6s both;
        }
        
        .btn-login::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        
        .btn-login:hover::before {
            width: 300px;
            height: 300px;
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, #8B5CF6 0%, #A78BFA 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(109, 93, 246, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(-1px);
        }
        
        .alert {
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border: none;
            animation: slideInLeft 0.5s ease-out;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #FEE2E2 0%, #FECACA 100%);
            color: #991B1B;
            border-left: 4px solid #EF4444;
        }
        
        .nav-link {
            color: #4F46E5;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            animation: fadeInUp 1s ease-out 0.7s both;
        }
        
        .nav-link:hover {
            color: #7C3AED;
            transform: translateY(-2px);
        }
        
        .text-center {
            animation: fadeInUp 1s ease-out 0.8s both;
        }
        
        select.form-control {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%234F46E5' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 12px;
            padding-right: 2.5rem;
            appearance: none;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 1rem;
                align-items: flex-start;
                padding-top: 2rem;
            }
            
            .login-container {
                max-width: 100%;
                margin: 0 auto;
            }
            
            .login-header {
                padding: 2rem 1.5rem;
            }
            
            .login-header h4 {
                font-size: 1.5rem;
            }
            
            .login-body {
                padding: 2rem 1.5rem;
            }
            
            .form-control {
                font-size: 16px; /* Prevents zoom on iOS */
                padding: 1rem;
            }
            
            .btn-login {
                padding: 1rem;
                font-size: 1rem;
            }
            
            /* Hide cursor effects on mobile */
            .cursor-light,
            .cursor-dot {
                display: none;
            }
            
            body {
                cursor: auto;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 0.5rem;
            }
            
            .login-header {
                padding: 1.5rem 1rem;
            }
            
            .login-header h4 {
                font-size: 1.3rem;
            }
            
            .login-body {
                padding: 1.5rem 1rem;
            }
            
            .form-group {
                margin-bottom: 1rem;
            }
            
            .form-control {
                padding: 0.875rem;
            }
        }
        
        /* Touch-friendly improvements */
        .form-control, .btn-login {
            min-height: 44px; /* iOS touch target minimum */
        }
    </style>
</head>
<body>
    <div class="cursor-light"></div>
    <div class="cursor-dot"></div>
    
    <div class="floating-shapes">
        <div class="shape shape1"></div>
        <div class="shape shape2"></div>
        <div class="shape shape3"></div>
    </div>
    
    <div class="login-container">
        <div class="login-header">
            <h4><i class="fas fa-bed"></i> Smart Hostel</h4>
            <p class="mb-0">Login to your account</p>
        </div>
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="user_type" class="form-label">Login As</label>
                    <select class="form-control" id="user_type" name="user_type" required>
                        <option value="">Select User Type</option>
                        <option value="admin">Admin</option>
                        <option value="student">Student</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-login mb-3">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
            
            <div class="text-center">
                <a href="register.php" class="nav-link">New Student? Register Here</a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Cursor lighting effect
        const cursorLight = document.querySelector('.cursor-light');
        const cursorDot = document.querySelector('.cursor-dot');
        let mouseX = 0, mouseY = 0;
        let currentX = 0, currentY = 0;
        let dotX = 0, dotY = 0;

        document.addEventListener('mousemove', (e) => {
            mouseX = e.clientX;
            mouseY = e.clientY;
        });

        // Smooth animation for cursor light
        function animateCursor() {
            // Smooth follow for light effect
            currentX += (mouseX - currentX) * 0.1;
            currentY += (mouseY - currentY) * 0.1;
            
            // Faster follow for cursor dot
            dotX += (mouseX - dotX) * 0.3;
            dotY += (mouseY - dotY) * 0.3;
            
            cursorLight.style.left = currentX + 'px';
            cursorLight.style.top = currentY + 'px';
            
            cursorDot.style.left = dotX + 'px';
            cursorDot.style.top = dotY + 'px';
            
            requestAnimationFrame(animateCursor);
        }

        // Hide cursor when mouse leaves window
        document.addEventListener('mouseleave', () => {
            cursorLight.style.opacity = '0';
            cursorDot.style.opacity = '0';
        });

        document.addEventListener('mouseenter', () => {
            cursorLight.style.opacity = '1';
            cursorDot.style.opacity = '1';
        });

        // Add hover effect for interactive elements
        const interactiveElements = document.querySelectorAll('button, input, select, a');
        interactiveElements.forEach(element => {
            element.addEventListener('mouseenter', () => {
                cursorLight.style.width = '500px';
                cursorLight.style.height = '500px';
                cursorDot.style.transform = 'translate(-50%, -50%) scale(1.5)';
            });
            
            element.addEventListener('mouseleave', () => {
                cursorLight.style.width = '400px';
                cursorLight.style.height = '400px';
                cursorDot.style.transform = 'translate(-50%, -50%) scale(1)';
            });
        });

        // Start animation
        animateCursor();

        // Initialize cursor position
        document.addEventListener('DOMContentLoaded', () => {
            cursorLight.style.left = '50%';
            cursorLight.style.top = '50%';
            cursorDot.style.left = '50%';
            cursorDot.style.top = '50%';
        });
    </script>
</body>
</html>
