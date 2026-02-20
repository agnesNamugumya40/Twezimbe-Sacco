<?php
// Database configuration
require_once 'db_config.php';

// Initialize variables
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accountNumber = trim($_POST['accountNumber']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    
    // Validate inputs
    if (empty($accountNumber) || empty($email) || empty($password)) {
        $error_message = "All fields are required.";
    } elseif ($password !== $confirmPassword) {
        $error_message = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // Check if account number and email match in database
        $sql = "SELECT id, account_number, first_name, last_name, email, has_online_access 
                FROM users 
                WHERE account_number = ? AND email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $accountNumber, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Check if user already has online access
            if ($user['has_online_access']) {
                $error_message = "This account already has online access. Please login instead.";
            } else {
                // Hash password and grant online access
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                $update_sql = "UPDATE users 
                              SET password = ?, has_online_access = 1, email_verified = 1 
                              WHERE account_number = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("ss", $hashedPassword, $accountNumber);
                
                if ($update_stmt->execute()) {
                    // Registration successful - redirect to index.php (which now handles login)
                    header("Location: index.php?registered=1&account=" . urlencode($accountNumber));
                    exit();
                } else {
                    $error_message = "Registration failed. Please try again.";
                }
                $update_stmt->close();
            }
        } else {
            $error_message = "Account number and email combination not found. Please check your details.";
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Access - Twezimbe Microfinance</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        brand: {
                            dark: '#0B1120',
                            primary: '#2563EB',
                            accent: '#FACC15',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        .bg-mesh {
            background-color: #0B1120;
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(37, 99, 235, 0.15), transparent 35%),
                radial-gradient(circle at 85% 30%, rgba(250, 204, 21, 0.05), transparent 35%);
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="bg-mesh min-h-screen text-white font-sans flex items-center justify-center p-6">

    <div class="w-full max-w-lg">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-extrabold tracking-tight">Twezimbe<span class="text-brand-accent">.</span></h1>
            <p class="text-slate-400 text-sm mt-2">Activate your online banking portal</p>
        </div>

        <div class="glass-card rounded-3xl overflow-hidden shadow-2xl">
            <div class="bg-white/5 p-8 border-b border-white/10 flex justify-between items-center">
                <div>
                    <h2 class="text-xl font-bold">Register Access</h2>
                    <p class="text-xs text-slate-400 mt-1">Step 1 of 1: Verification</p>
                </div>
                <div class="h-10 w-10 bg-brand-primary/20 rounded-full flex items-center justify-center text-brand-primary">
                    <i class="fas fa-user-shield"></i>
                </div>
            </div>

            <div class="p-8">
                <?php if ($error_message): ?>
                    <div class="mb-6 p-4 bg-red-500/10 border border-red-500/50 rounded-2xl text-red-400 text-sm flex items-start gap-3">
                        <i class="fas fa-circle-exclamation mt-1"></i>
                        <span><?php echo $error_message; ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" id="registrationForm" class="space-y-5">
                    <div>
                        <label for="accountNumber" class="block text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2 ml-1">Account Number</label>
                        <div class="relative">
                            <i class="fas fa-id-card absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
                            <input type="text" id="accountNumber" name="accountNumber" 
                                   value="<?php echo isset($_POST['accountNumber']) ? htmlspecialchars($_POST['accountNumber']) : ''; ?>"
                                   class="w-full bg-white/5 border border-white/10 rounded-xl py-3.5 pl-11 pr-4 outline-none focus:border-brand-accent transition-all placeholder:text-slate-600" 
                                   placeholder="e.g. AD000001" required>
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2 ml-1">Registered Email</label>
                        <div class="relative">
                            <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                   class="w-full bg-white/5 border border-white/10 rounded-xl py-3.5 pl-11 pr-4 outline-none focus:border-brand-accent transition-all placeholder:text-slate-600" 
                                   placeholder="name@example.com" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="password" class="block text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2 ml-1">Create Password</label>
                            <input type="password" id="password" name="password" 
                                   class="w-full bg-white/5 border border-white/10 rounded-xl py-3.5 px-4 outline-none focus:border-brand-accent transition-all placeholder:text-slate-600" 
                                   placeholder="••••••••" required minlength="6">
                        </div>
                        <div>
                            <label for="confirmPassword" class="block text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2 ml-1">Confirm</label>
                            <input type="password" id="confirmPassword" name="confirmPassword" 
                                   class="w-full bg-white/5 border border-white/10 rounded-xl py-3.5 px-4 outline-none focus:border-brand-accent transition-all placeholder:text-slate-600" 
                                   placeholder="••••••••" required>
                        </div>
                    </div>
                    
                    <div id="passwordMatch" class="text-[11px] font-medium transition-all ml-1 mt-1"></div>

                    <button type="submit" class="w-full py-4 bg-brand-primary hover:bg-blue-600 text-white font-bold rounded-xl shadow-lg shadow-blue-600/20 transition-all transform hover:-translate-y-0.5 active:scale-95 mt-2">
                        Activate Online Access
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-white/5 text-center">
                    <p class="text-slate-400 text-sm">Already have access?</p>
                    <a href="login.php" class="text-brand-accent font-semibold hover:underline mt-1 inline-block">Login to your dashboard</a>
                </div>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-4">
            <div class="p-4 bg-white/5 rounded-2xl border border-white/5">
                <h4 class="text-[10px] uppercase tracking-widest text-brand-primary font-bold mb-1">Verify Account</h4>
                <p class="text-[11px] text-slate-400">Use the account number provided by our office staff.</p>
            </div>
            <div class="p-4 bg-white/5 rounded-2xl border border-white/5">
                <h4 class="text-[10px] uppercase tracking-widest text-brand-primary font-bold mb-1">Secure Encryption</h4>
                <p class="text-[11px] text-slate-400">Your password is encrypted with industry-standard hashing.</p>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('confirmPassword');
            const matchText = document.getElementById('passwordMatch');
            
            function checkPasswordMatch() {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (confirm.length === 0) {
                    matchText.textContent = '';
                } else if (password === confirm) {
                    matchText.textContent = '✓ Passwords match';
                    matchText.className = 'text-[11px] font-medium text-emerald-400 ml-1';
                } else {
                    matchText.textContent = '✗ Passwords do not match';
                    matchText.className = 'text-[11px] font-medium text-red-400 ml-1';
                }
            }
            
            confirmInput.addEventListener('input', checkPasswordMatch);
            passwordInput.addEventListener('input', checkPasswordMatch);
            
            document.getElementById('registrationForm').addEventListener('submit', function(e) {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (password.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long');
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