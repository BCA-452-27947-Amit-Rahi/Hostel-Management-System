<?php
require_once '../config/db.php';
require_once '../config/auth.php';
require_once '../config/image_upload.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $phone = sanitizeInput($_POST['phone']);
    $address = sanitizeInput($_POST['address']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($phone) || empty($address)) {
        $error = "All fields are required";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long";
    } elseif (preg_match('/^[0-9]+$/', $password)) {
        $error = "Password cannot contain only numbers. Please include letters and symbols";
    } elseif (preg_match('/^[a-zA-Z]+$/', $password)) {
        $error = "Password cannot contain only letters. Please include numbers and symbols";
    } elseif (!preg_match('/^(?=.*[a-zA-Z])(?=.*\d).+$/', $password)) {
        $error = "Password must contain at least one letter and one number";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format. Please enter a valid email address";
    } elseif (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._%+-]{0,63}@[a-zA-Z0-9][a-zA-Z0-9.-]{0,255}\.[a-zA-Z]{2,}$/', $email)) {
        $error = "Invalid email format. Email must start with letter/number and have valid domain";
    } elseif (strlen($email) > 254) {
        $error = "Email address is too long (maximum 254 characters)";
    } elseif (!preg_match('/^[6-9]\d{9}$/', $phone)) {
        $error = "Phone number must be exactly 10 digits starting with 6, 7, 8, or 9";
    } elseif (!preg_match('/^[a-zA-Z\s\.]{2,50}$/', $name)) {
        $error = "Name must contain only letters, spaces, and dots (2-50 characters)";
    } elseif (!preg_match('/^[a-zA-Z0-9\s\,\.\-\#\/]{5,200}$/', $address)) {
        $error = "Address must contain only letters, numbers, spaces, and ,.-#/ (5-200 characters)";
    } else {
        // Handle photo upload using secure helper
        if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] != 0) {
            $error = "Profile photo is required. Please upload a photo to continue.";
        } else {
            $upload_result = ImageUploadHelper::uploadProfilePhoto($_FILES['profile_photo'], 0);
            
            if ($upload_result['success']) {
                $profile_photo = $upload_result['filename'];
            } else {
                $error = $upload_result['error'];
            }
        }
        
        if (empty($error)) {
            $db = new Database();
            $conn = $db->getConnection();
            
            // Check if email already exists
            $stmt = $conn->prepare("SELECT id FROM students WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Email already exists";
            } else {
                // Insert new student
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Check if profile_photo column exists
                $check_column = $conn->query("SHOW COLUMNS FROM students LIKE 'profile_photo'");
                $column_exists = $check_column && $check_column->num_rows > 0;
                
                if ($column_exists) {
                    // Column exists, include profile_photo
                    $stmt = $conn->prepare("INSERT INTO students (name, email, password, phone, address, profile_photo) VALUES (?, ?, ?, ?, ?, ?)");
                    if ($stmt === false) {
                        $error = "Database error: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssssss", $name, $email, $hashed_password, $phone, $address, $profile_photo);
                        if ($stmt->execute()) {
                            $success = "Registration successful! Please wait for admin approval.";
                        } else {
                            $error = "Registration failed. Please try again.";
                        }
                    }
                } else {
                    // Column doesn't exist, create it first
                    $alter_sql = "ALTER TABLE students ADD COLUMN profile_photo VARCHAR(255) NULL";
                    $conn->query($alter_sql);
                    
                    // Now insert with profile_photo
                    $stmt = $conn->prepare("INSERT INTO students (name, email, password, phone, address, profile_photo) VALUES (?, ?, ?, ?, ?, ?)");
                    if ($stmt === false) {
                        $error = "Database error: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssssss", $name, $email, $hashed_password, $phone, $address, $profile_photo);
                        if ($stmt->execute()) {
                            $success = "Registration successful! Please wait for admin approval.";
                        } else {
                            $error = "Registration failed. Please try again.";
                        }
                    }
                }
            }
            
            $db->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - Smart Hostel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #F9FAFB;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
        }
        .register-container {
            background: #FFFFFF;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
        }
        .register-header {
            background: #111827;
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .register-body {
            padding: 2rem;
        }
        .form-control {
            border: 1px solid #E5E7EB;
            border-radius: 5px;
            padding: 0.75rem;
            font-size: 0.95rem;
        }
        .form-control:focus {
            border-color: #111827;
            box-shadow: 0 0 0 0.2rem rgba(17, 24, 39, 0.25);
        }
        .btn-register {
            background: #111827;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 0.75rem;
            font-weight: 500;
            width: 100%;
            transition: background-color 0.3s;
        }
        .btn-register:hover {
            background: #1F2937;
            color: white;
        }
        .alert {
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        .nav-link {
            color: #6B7280;
            text-decoration: none;
            font-weight: 500;
        }
        .nav-link:hover {
            color: #111827;
        }
        .photo-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #E5E7EB;
            margin: 0 auto 1rem;
            display: block;
        }
        .photo-upload-area {
            text-align: center;
            margin-bottom: 1rem;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            body {
                padding: 1rem;
                align-items: flex-start;
                padding-top: 2rem;
            }
            
            .register-container {
                max-width: 100%;
                margin: 0 auto;
            }
            
            .register-header {
                padding: 1.5rem 1rem;
            }
            
            .register-header h4 {
                font-size: 1.3rem;
            }
            
            .register-body {
                padding: 1.5rem 1rem;
            }
            
            .form-control {
                font-size: 16px; /* Prevents zoom on iOS */
                padding: 0.875rem;
            }
            
            .btn-register {
                padding: 0.875rem;
                font-size: 1rem;
            }
            
            .photo-preview {
                width: 100px;
                height: 100px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 0.5rem;
            }
            
            .register-header {
                padding: 1rem 0.75rem;
            }
            
            .register-header h4 {
                font-size: 1.2rem;
            }
            
            .register-body {
                padding: 1rem 0.75rem;
            }
            
            .form-control {
                padding: 0.75rem;
            }
            
            .photo-preview {
                width: 80px;
                height: 80px;
            }
        }
        
        /* Touch-friendly improvements */
        .form-control, .btn-register {
            min-height: 44px; /* iOS touch target minimum */
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h4><i class="fas fa-bed"></i> Smart Hostel</h4>
            <p class="mb-0">Student Registration</p>
        </div>
        <div class="register-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <div class="text-center">
                    <a href="login.php" class="btn btn-register">Go to Login</a>
                </div>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data" id="registrationForm">
                    <div class="mb-3">
                        <label for="profile_photo" class="form-label">Profile Photo *</label>
                        <input type="file" class="form-control" id="profile_photo" name="profile_photo" accept="image/jpeg,image/jpg,image/png" required>
                        <small class="text-muted">JPG, JPEG, PNG (Max 2MB) - Required</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" required 
                               pattern="[A-Za-z\s\.]{2,50}" 
                               placeholder="Enter your full name"
                               oninput="this.value = this.value.replace(/[^a-zA-Z\s\.]/g, '')">
                        <small class="text-muted">Only letters, spaces, and dots allowed (2-50 characters)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required 
                               pattern="[a-zA-Z0-9][a-zA-Z0-9._%+-]{0,63}@[a-zA-Z0-9][a-zA-Z0-9.-]{0,255}\.[a-zA-Z]{2,}"
                               placeholder="Enter your email address"
                               oninput="this.value = this.value.replace(/[^a-zA-Z0-9._%+-@]/g, '')">
                        <small class="text-muted">Valid email format: user@domain.com (max 254 characters)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" required 
                               pattern="[6-9][0-9]{9}" maxlength="10" 
                               placeholder="Enter 10-digit mobile number"
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                        <small class="text-muted">10-digit mobile number starting with 6, 7, 8, or 9</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="3" required
                                  pattern="[a-zA-Z0-9\s\,\.\-\#\/]{5,200}"
                                  placeholder="Enter your complete address"
                                  oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s\,\.\-\#\/]/g, '')"></textarea>
                        <small class="text-muted">Only letters, numbers, spaces, and ,.-#/ allowed (5-200 characters)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required 
                               minlength="6" maxlength="50"
                               pattern="^(?=.*[a-zA-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{6,}$"
                               placeholder="Enter a strong password"
                               oninput="validatePassword(this)">
                        <small class="text-muted">Minimum 6 characters with at least 1 letter and 1 number</small>
                        <div id="passwordStrength" class="mt-2"></div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                               minlength="6" maxlength="50"
                               placeholder="Confirm your password"
                               oninput="checkPasswordMatch()">
                        <small class="text-muted">Re-enter your password</small>
                        <div id="passwordMatch" class="mt-2"></div>
                    </div>
                    
                    <button type="submit" class="btn btn-register mb-3">
                        <i class="fas fa-user-plus"></i> Register
                    </button>
                </form>
                
                <div class="text-center">
                    <a href="login.php" class="nav-link">Already have an account? Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const phoneInput = document.getElementById('phone');
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const addressInput = document.getElementById('address');
            const passwordInput = document.getElementById('password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const form = document.getElementById('registrationForm');
            
            // Real-time name validation
            nameInput.addEventListener('input', function() {
                const value = this.value.replace(/[^a-zA-Z\s\.]/g, ''); // Remove non-letters
                this.value = value;
                
                // Validate length and pattern
                if (value.length > 0) {
                    if (value.length < 2) {
                        this.setCustomValidity('Name must be at least 2 characters long');
                    } else if (value.length > 50) {
                        this.setCustomValidity('Name must be less than 50 characters');
                    } else if (!/^[a-zA-Z\s\.]+$/.test(value)) {
                        this.setCustomValidity('Name can only contain letters, spaces, and dots');
                    } else {
                        this.setCustomValidity('');
                    }
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Real-time email validation
            emailInput.addEventListener('input', function() {
                const value = this.value.replace(/[^a-zA-Z0-9._%+-@]/g, ''); // Remove invalid characters
                this.value = value;
                
                // Validate email format
                if (value.length > 0) {
                    if (value.length > 254) {
                        this.setCustomValidity('Email address is too long (maximum 254 characters)');
                    } else if (!/^[a-zA-Z0-9][a-zA-Z0-9._%+-]{0,63}@[a-zA-Z0-9][a-zA-Z0-9.-]{0,255}\.[a-zA-Z]{2,}$/.test(value)) {
                        this.setCustomValidity('Invalid email format. Email must start with letter/number and have valid domain');
                    } else {
                        this.setCustomValidity('');
                    }
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Real-time address validation
            addressInput.addEventListener('input', function() {
                const value = this.value.replace(/[^a-zA-Z0-9\s\,\.\-\#\/]/g, ''); // Remove invalid characters
                this.value = value;
                
                // Validate length and pattern
                if (value.length > 0) {
                    if (value.length < 5) {
                        this.setCustomValidity('Address must be at least 5 characters long');
                    } else if (value.length > 200) {
                        this.setCustomValidity('Address must be less than 200 characters');
                    } else if (!/^[a-zA-Z0-9\s\,\.\-\#\/]+$/.test(value)) {
                        this.setCustomValidity('Address can only contain letters, numbers, spaces, and ,.-#/');
                    } else {
                        this.setCustomValidity('');
                    }
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Real-time phone number validation
            phoneInput.addEventListener('input', function() {
                const value = this.value.replace(/[^0-9]/g, ''); // Remove non-digits
                this.value = value;
                
                // Validate length and pattern
                if (value.length > 0) {
                    if (value.length < 10) {
                        this.setCustomValidity('Phone number must be exactly 10 digits');
                    } else if (!/^[6-9]\d{9}$/.test(value)) {
                        this.setCustomValidity('Phone number must start with 6, 7, 8, or 9');
                    } else {
                        this.setCustomValidity('');
                    }
                } else {
                    this.setCustomValidity('');
                }
            });
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                const phone = phoneInput.value;
                const name = nameInput.value;
                const email = emailInput.value;
                const address = addressInput.value;
                const password = passwordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                // Validate name
                if (name.length < 2) {
                    e.preventDefault();
                    alert('Name must be at least 2 characters long');
                    nameInput.focus();
                    return false;
                }
                
                if (name.length > 50) {
                    e.preventDefault();
                    alert('Name must be less than 50 characters');
                    nameInput.focus();
                    return false;
                }
                
                if (!/^[a-zA-Z\s\.]+$/.test(name)) {
                    e.preventDefault();
                    alert('Name can only contain letters, spaces, and dots');
                    nameInput.focus();
                    return false;
                }
                
                // Validate email
                if (email.length > 254) {
                    e.preventDefault();
                    alert('Email address is too long (maximum 254 characters)');
                    emailInput.focus();
                    return false;
                }
                
                if (!/^[a-zA-Z0-9][a-zA-Z0-9._%+-]{0,63}@[a-zA-Z0-9][a-zA-Z0-9.-]{0,255}\.[a-zA-Z]{2,}$/.test(email)) {
                    e.preventDefault();
                    alert('Invalid email format. Email must start with letter/number and have valid domain');
                    emailInput.focus();
                    return false;
                }
                
                // Validate address
                if (address.length < 5) {
                    e.preventDefault();
                    alert('Address must be at least 5 characters long');
                    addressInput.focus();
                    return false;
                }
                
                if (address.length > 200) {
                    e.preventDefault();
                    alert('Address must be less than 200 characters');
                    addressInput.focus();
                    return false;
                }
                
                if (!/^[a-zA-Z0-9\s\,\.\-\#\/]+$/.test(address)) {
                    e.preventDefault();
                    alert('Address can only contain letters, numbers, spaces, and ,.-#/');
                    addressInput.focus();
                    return false;
                }
                
                // Validate phone
                if (phone.length !== 10) {
                    e.preventDefault();
                    alert('Phone number must be exactly 10 digits');
                    phoneInput.focus();
                    return false;
                }
                
                if (!/^[6-9]\d{9}$/.test(phone)) {
                    e.preventDefault();
                    alert('Phone number must start with 6, 7, 8, or 9');
                    phoneInput.focus();
                    return false;
                }
                
                // Validate password
                if (password.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long');
                    passwordInput.focus();
                    return false;
                }
                
                if (/^[0-9]+$/.test(password)) {
                    e.preventDefault();
                    alert('Password cannot contain only numbers. Please include letters and symbols');
                    passwordInput.focus();
                    return false;
                }
                
                if (/^[a-zA-Z]+$/.test(password)) {
                    e.preventDefault();
                    alert('Password cannot contain only letters. Please include numbers and symbols');
                    passwordInput.focus();
                    return false;
                }
                
                if (!/^(?=.*[a-zA-Z])(?=.*\d).+$/.test(password)) {
                    e.preventDefault();
                    alert('Password must contain at least one letter and one number');
                    passwordInput.focus();
                    return false;
                }
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Passwords do not match');
                    confirmPasswordInput.focus();
                    return false;
                }
            });
        });
        
        // Password validation functions
        function validatePassword(input) {
            const password = input.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthDiv.innerHTML = '';
                return;
            }
            
            let strength = 0;
            let feedback = [];
            
            // Length check
            if (password.length >= 6) strength++;
            else feedback.push('at least 6 characters');
            
            // Letter check
            if (/[a-zA-Z]/.test(password)) strength++;
            else feedback.push('at least 1 letter');
            
            // Number check
            if (/[0-9]/.test(password)) strength++;
            else feedback.push('at least 1 number');
            
            // Special character check
            if (/[@$!%*?&]/.test(password)) strength++;
            
            // Mixed case check
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            
            // Display strength
            let strengthText = '';
            let strengthColor = '';
            
            if (strength <= 2) {
                strengthText = 'Weak';
                strengthColor = '#dc3545';
            } else if (strength <= 3) {
                strengthText = 'Fair';
                strengthColor = '#ffc107';
            } else if (strength <= 4) {
                strengthText = 'Good';
                strengthColor = '#28a745';
            } else {
                strengthText = 'Strong';
                strengthColor = '#007bff';
            }
            
            if (feedback.length > 0) {
                strengthDiv.innerHTML = `<div class="progress" style="height: 5px;">
                    <div class="progress-bar" style="width: ${(strength/5)*100}%; background-color: ${strengthColor};"></div>
                </div>
                <small class="text-muted">Password strength: <span style="color: ${strengthColor}; font-weight: bold;">${strengthText}</span></small>
                <small class="text-danger d-block">Missing: ${feedback.join(', ')}</small>`;
            } else {
                strengthDiv.innerHTML = `<div class="progress" style="height: 5px;">
                    <div class="progress-bar" style="width: ${(strength/5)*100}%; background-color: ${strengthColor};"></div>
                </div>
                <small class="text-muted">Password strength: <span style="color: ${strengthColor}; font-weight: bold;">${strengthText}</span></small>`;
            }
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchDiv = document.getElementById('passwordMatch');
            
            if (confirmPassword.length === 0) {
                matchDiv.innerHTML = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchDiv.innerHTML = '<small class="text-success"><i class="fas fa-check-circle"></i> Passwords match</small>';
            } else {
                matchDiv.innerHTML = '<small class="text-danger"><i class="fas fa-times-circle"></i> Passwords do not match</small>';
            }
        }
    </script>
</body>
</html>
