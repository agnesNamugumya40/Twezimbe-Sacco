<?php
session_start();

// 1. Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . (isset($_SESSION['is_officer']) && $_SESSION['is_officer'] ? "officer.php" : "client.php"));
    exit();
}

// 2. Database Configuration
require_once 'db_config.php';

$error_message = '';
$success_message = '';

// Check if redirected from registration
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success_message = "Registration successful! You can now login.";
}

// 3. Handle Login Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accountNumber = trim($_POST['accountNumber']);
    $password = $_POST['password'];
    
    if (empty($accountNumber) || empty($password)) {
        $error_message = "Please enter your credentials.";
    } else {
        // ADMIN Hardcoded Login
        if ($accountNumber === 'AD000001' && $password === 'Ifnotyou2003?') {
            $_SESSION['user_id'] = 0;
            $_SESSION['is_admin'] = true;
            header("Location: admin.php");
            exit();
        }
        
        $sql = "SELECT id, account_number, password, is_officer FROM users WHERE account_number = ? AND has_online_access = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $accountNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['account_number'] = $user['account_number'];
                $_SESSION['is_officer'] = $user['is_officer'];
                header("Location: " . ($user['is_officer'] ? "officer.php" : "client.php"));
                exit();
            } else { $error_message = "Invalid credentials."; }
        } else { $error_message = "Account not found or access denied."; }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Twezimbe Microfinance</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: { extend: { colors: { brand: { dark: '#0B1120', primary: '#2563EB', accent: '#FACC15' } } } }
        }
    </script>
    <style>
        .bg-mesh {
            background-color: #0B1120;
            background-image: radial-gradient(circle at 15% 50%, rgba(37, 99, 235, 0.15), transparent 35%),
                              radial-gradient(circle at 85% 30%, rgba(250, 204, 21, 0.05), transparent 35%);
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="bg-mesh min-h-screen flex items-center justify-center p-6 text-white font-sans">

    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <a href="index.php" class="text-3xl font-extrabold tracking-tight">Twezimbe<span class="text-brand-accent">.</span></a>
        </div>

        <div class="glass-card rounded-3xl overflow-hidden shadow-2xl">
            <div class="p-8">
                <h2 class="text-2xl font-bold mb-2">Member Login</h2>
                <p class="text-slate-400 text-sm mb-8">Access your financial dashboard</p>

                <?php if ($error_message): ?>
                    <div class="mb-6 p-4 bg-red-500/10 border border-red-500/50 rounded-xl text-red-400 text-sm italic">
                        <i class="fas fa-circle-exclamation mr-2"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="mb-6 p-4 bg-emerald-500/10 border border-emerald-500/50 rounded-xl text-emerald-400 text-sm italic">
                        <i class="fas fa-check-circle mr-2"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2">Account Number</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
                            <input type="text" name="accountNumber" required 
                                   class="w-full bg-white/5 border border-white/10 rounded-xl py-3.5 pl-11 pr-4 outline-none focus:border-brand-accent transition-all"
                                   placeholder="AD000001">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-400 uppercase tracking-widest mb-2">Password</label>
                        <div class="relative">
                            <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 text-sm"></i>
                            <input type="password" name="password" required 
                                   class="w-full bg-white/5 border border-white/10 rounded-xl py-3.5 pl-11 pr-4 outline-none focus:border-brand-accent transition-all"
                                   placeholder="••••••••">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-4 bg-brand-primary hover:bg-blue-600 rounded-xl font-bold shadow-lg shadow-blue-600/20 transition-all transform hover:-translate-y-0.5 active:scale-95">
                        Sign In
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-white/5 text-center flex flex-col gap-3">
                    <a href="register.php" class="text-slate-400 text-sm hover:text-brand-accent transition-colors">
                        Don't have online access? <span class="text-brand-accent font-bold">Register here</span>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-8">
            <a href="index.php" class="text-slate-500 text-xs hover:text-white transition-colors">
                <i class="fas fa-arrow-left mr-1"></i> Back to Homepage
            </a>
        </div>
    </div>

</body>
</html>