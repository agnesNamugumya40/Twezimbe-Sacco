<?php
session_start();

// Check if user is logged in as officer
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_officer']) || !$_SESSION['is_officer']) {
    header("Location: login.php");
    exit();
}

require_once 'db_config.php';
    die("Database connection failed: " . $conn->connect_error);


// Handle form submission
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $account_number = trim($_POST['account_number']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email']);
    
    // Validate inputs
    if (empty($name) || empty($account_number) || empty($password) || empty($contact)) {
        $error_message = "All required fields must be filled.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error_message = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error_message = "Password must contain at least one lowercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error_message = "Password must contain at least one number.";
    } else {
        // Check if account number already exists
        $check_sql = "SELECT id FROM users WHERE account_number = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $account_number);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error_message = "Account number already exists. Please choose a different one.";
        } else {
            // Hash password securely
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new officer
            $sql = "INSERT INTO users (account_number, first_name, last_name, email, phone, password, is_officer, has_online_access, email_verified) 
                    VALUES (?, ?, ?, ?, ?, ?, TRUE, TRUE, TRUE)";
            $stmt = $conn->prepare($sql);
            
            // Split name into first and last name
            $name_parts = explode(' ', $name, 2);
            $first_name = $name_parts[0];
            $last_name = isset($name_parts[1]) ? $name_parts[1] : '';
            
            $stmt->bind_param("ssssss", $account_number, $first_name, $last_name, $email, $contact, $hashed_password);
            
            if ($stmt->execute()) {
                $success_message = "Officer account created successfully! The officer can now login using their account number and password.";
                // Clear form
                $_POST = array();
            } else {
                $error_message = "Failed to create officer account. Please try again.";
            }
            $stmt->close();
        }
        $check_stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Officer - Twezimbe Microfinance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .main-content {
            padding: 30px;
            background-color: #f8f9fa;
            min-height: calc(100vh - 76px);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--primary) 100%);
            color: white;
            border-bottom: none;
            padding: 25px;
            border-radius: 15px 15px 0 0 !important;
        }
        
        .btn-primary {
            background: var(--secondary);
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--secondary);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
        }
        
        .password-strength {
            height: 5px;
            background: #e9ecef;
            border-radius: 3px;
            margin: 10px 0;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s;
        }
        
        .strength-weak { background: var(--danger); width: 33%; }
        .strength-medium { background: var(--warning); width: 66%; }
        .strength-strong { background: var(--success); width: 100%; }
        
        .requirement-list {
            list-style: none;
            padding: 0;
            margin: 10px 0;
        }
        
        .requirement-list li {
            padding: 5px 0;
            font-size: 0.9rem;
        }
        
        .requirement-met {
            color: var(--success);
        }
        
        .requirement-not-met {
            color: var(--danger);
        }
        
        .password-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid var(--secondary);
        }
        
        .login-info {
            background: #e8f4fd;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="officer_dashboard.php">
                <i class="fas fa-hand-holding-usd me-2"></i>Twezimbe Microfinance
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" 
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle me-1"></i>
                        <?php echo htmlspecialchars($_SESSION['first_name'] ?? 'Officer'); ?>
                        <span class="badge bg-light text-dark ms-1">Officer</span>
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                        <li><a class="dropdown-item" href="officer_dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a></li>
                        <li><a class="dropdown-item" href="officer_loans.php">
                            <i class="fas fa-file-invoice-dollar me-2"></i>Loan Management
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header text-center">
                            <h2 class="mb-0"><i class="fas fa-user-plus me-2"></i>Create New Officer Account</h2>
                            <p class="mb-0 mt-2">Create login credentials for a new system officer</p>
                        </div>
                        
                        <div class="card-body p-4">
                            <!-- Display Messages -->
                            <?php if ($success_message): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($error_message): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" id="officerForm">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="name" class="form-label">
                                                <i class="fas fa-user me-1"></i>Full Name *
                                                <i></i>
                                            </label>
                                            <input type="text" class="form-control" id="name" name="name" 
                                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                                   placeholder="Enter officer's full name" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="account_number" class="form-label">
                                                <i class="fas fa-id-card me-1"></i>Officer Account Number *
                                            </label>
                                            <input type="text" class="form-control" id="account_number" name="account_number" 
                                                   value="<?php echo htmlspecialchars($_POST['account_number'] ?? ''); ?>"
                                                   placeholder="e.g., OFF1001" required>
                                            <div class="form-text">Unique identifier for the officer</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="contact" class="form-label">
                                                <i class="fas fa-phone me-1"></i>Contact Number *
                                            </label>
                                            <input type="tel" class="form-control" id="contact" name="contact" 
                                                   value="<?php echo htmlspecialchars($_POST['contact'] ?? ''); ?>"
                                                   placeholder="+256 XXX XXX XXX" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">
                                                <i class="fas fa-envelope me-1"></i>Email Address
                                            </label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                                   placeholder="officer@twezimbe.com">
                                        </div>
                                    </div>
                                </div>

                                <!-- Password Section with Emphasis -->
                                <div class="password-section">
                                    <h5 class="mb-3"><i class="fas fa-lock me-2"></i>Login Password</h5>
                                    <p class="text-muted mb-3"><strong>Important:</strong> This password will be used by the officer to login to the system.</p>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="password" class="form-label">Create Password *</label>
                                                <input type="password" class="form-control" id="password" name="password" 
                                                       placeholder="Enter secure password" required>
                                                <div class="password-strength">
                                                    <div class="strength-bar" id="passwordStrength"></div>
                                                </div>
                                                <div id="passwordFeedback" class="form-text"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                       placeholder="Confirm your password" required>
                                                <div id="passwordMatch" class="form-text"></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Password Requirements -->
                                    <div class="requirement-list">
                                        <h6>Password Requirements:</h6>
                                        <ul>
                                            <li id="req-length"><i class="fas fa-circle me-2"></i>At least 8 characters</li>
                                            <li id="req-uppercase"><i class="fas fa-circle me-2"></i>One uppercase letter</li>
                                            <li id="req-lowercase"><i class="fas fa-circle me-2"></i>One lowercase letter</li>
                                            <li id="req-number"><i class="fas fa-circle me-2"></i>One number</li>
                                        </ul>
                                    </div>
                                </div>

                                <!-- Login Information -->
                                <div class="login-info">
                                    <h6><i class="fas fa-info-circle me-2"></i>Login Information:</h6>
                                    <p class="mb-1"><strong>Account Number:</strong> <span id="loginAccountNumber" class="text-primary">[Enter account number]</span></p>
                                    <p class="mb-0"><strong>Password:</strong> [The password created above]</p>
                                </div>

                                <div class="d-grid gap-2 mt-4">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-user-plus me-2"></i>Create Officer Account
                                    </button>
                                    <a href="admin.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password strength checker
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('confirm_password');
            const strengthBar = document.getElementById('passwordStrength');
            const feedback = document.getElementById('passwordFeedback');
            const matchText = document.getElementById('passwordMatch');
            const accountNumberDisplay = document.getElementById('loginAccountNumber');
            const accountNumberInput = document.getElementById('account_number');

            // Update login account number display
            accountNumberInput.addEventListener('input', function() {
                accountNumberDisplay.textContent = this.value || '[Enter account number]';
            });

            // Password strength validation
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                let strength = 0;
                let feedbackText = '';
                
                // Check requirements
                const hasLength = password.length >= 8;
                const hasUppercase = /[A-Z]/.test(password);
                const hasLowercase = /[a-z]/.test(password);
                const hasNumber = /[0-9]/.test(password);

                // Update requirement indicators
                document.getElementById('req-length').className = hasLength ? 'requirement-met' : 'requirement-not-met';
                document.getElementById('req-uppercase').className = hasUppercase ? 'requirement-met' : 'requirement-not-met';
                document.getElementById('req-lowercase').className = hasLowercase ? 'requirement-met' : 'requirement-not-met';
                document.getElementById('req-number').className = hasNumber ? 'requirement-met' : 'requirement-not-met';

                // Calculate strength
                if (hasLength) strength++;
                if (hasUppercase) strength++;
                if (hasLowercase) strength++;
                if (hasNumber) strength++;

                // Update strength bar
                strengthBar.className = 'strength-bar';
                if (strength <= 1) {
                    strengthBar.classList.add('strength-weak');
                    feedbackText = 'Weak password';
                } else if (strength <= 3) {
                    strengthBar.classList.add('strength-medium');
                    feedbackText = 'Medium strength password';
                } else {
                    strengthBar.classList.add('strength-strong');
                    feedbackText = 'Strong password';
                }
                
                feedback.textContent = feedbackText;
                checkPasswordMatch();
            });

            // Password match validation
            confirmInput.addEventListener('input', checkPasswordMatch);

            function checkPasswordMatch() {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (confirm.length === 0) {
                    matchText.textContent = '';
                    matchText.className = '';
                } else if (password === confirm) {
                    matchText.textContent = '✓ Passwords match';
                    matchText.className = 'text-success';
                } else {
                    matchText.textContent = '✗ Passwords do not match';
                    matchText.className = 'text-danger';
                }
            }

            // Form submission validation
            document.getElementById('officerForm').addEventListener('submit', function(e) {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (password.length < 8) {
                    e.preventDefault();
                    alert('Password must be at least 8 characters long');
                    return;
                }
                
                if (!/[A-Z]/.test(password)) {
                    e.preventDefault();
                    alert('Password must contain at least one uppercase letter');
                    return;
                }
                
                if (!/[a-z]/.test(password)) {
                    e.preventDefault();
                    alert('Password must contain at least one lowercase letter');
                    return;
                }
                
                if (!/[0-9]/.test(password)) {
                    e.preventDefault();
                    alert('Password must contain at least one number');
                    return;
                }
                
                if (password !== confirm) {
                    e.preventDefault();
                    alert('Please make sure passwords match');
                    return;
                }
            });
        });
    </script>
</body>
</html>