<?php
session_start();

// 1. Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['is_officer']) && $_SESSION['is_officer']) {
        header("Location: officer.php");
    } else {
        header("Location: client.php");
    }
    exit();
}

// 2. Database Configuration
require_once 'db_config.php';

$error_message = '';
$success_message = '';

if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success_message = "Registration successful! Please login.";
}

// 3. Handle Login Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accountNumber = trim($_POST['accountNumber']);
    $password = $_POST['password'];
    
    if (empty($accountNumber) || empty($password)) {
        $error_message = "Please enter both account number and password.";
    } else {
        // ADMIN Hardcoded Login
        if ($accountNumber === 'AD000001' && $password === 'Ifnotyou2003?') {
            $_SESSION['user_id'] = 0;
            $_SESSION['account_number'] = 'AD000001';
            $_SESSION['is_admin'] = true;
            $_SESSION['is_officer'] = true;
            header("Location: admin.php");
            exit();
        }
        
        // Database User Check
        $sql = "SELECT id, account_number, first_name, last_name, password, is_officer 
                FROM users WHERE account_number = ? AND has_online_access = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $accountNumber);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['account_number'] = $user['account_number'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['is_officer'] = $user['is_officer'] ?? false;
                
                header("Location: " . ($_SESSION['is_officer'] ? "officer.php" : "client.php"));
                exit();
            } else {
                $error_message = "Invalid account number or password.";
            }
        } else {
            $error_message = "Account not found or online access disabled.";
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
    <title>Twezimbe Microfinance - Welcome</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">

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
                    },
                    dropShadow: {
                        'glow': '0 0 20px rgba(37, 99, 235, 0.5)',
                        'text': '0 2px 10px rgba(0,0,0,0.8)' 
                    }
                }
            }
        }
    </script>

    <style>
        body { overflow: hidden; }
        .letter { display: inline-block; opacity: 0; transform: translateY(-50px); transition: all 0.6s cubic-bezier(0.16, 1, 0.3, 1); }
        .letter.dropped { opacity: 1; transform: translateY(0); }
        .bg-mesh {
            background-color: #0B1120;
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(37, 99, 235, 0.15), transparent 35%),
                radial-gradient(circle at 85% 30%, rgba(250, 204, 21, 0.05), transparent 35%);
        }
        .modal-glass, .mobile-menu-glass {
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="bg-brand-dark text-white h-screen w-full flex flex-col bg-mesh relative selection:bg-brand-accent selection:text-brand-dark">

    <div id="loginModal" class="<?= !empty($error_message) ? 'visible opacity-100' : 'invisible opacity-0' ?> fixed inset-0 z-[100] flex items-center justify-center p-4 transition-all duration-300">
        <div class="absolute inset-0 bg-black/70" onclick="toggleModal('loginModal')"></div>
        <div class="modal-glass w-full max-w-md p-8 rounded-3xl shadow-2xl relative z-10 transform transition-all duration-300 <?= !empty($error_message) ? 'scale-100' : 'scale-95' ?>" id="loginContent">
            
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Secure Portal</h2>
                <button onclick="toggleModal('loginModal')" class="text-slate-400 hover:text-white">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <?php if ($error_message): ?>
                <div class="mb-5 p-3 bg-red-500/10 border border-red-500/50 rounded-xl text-red-400 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/></svg>
                    <?= $error_message ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="space-y-5">
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Account Number</label>
                    <input type="text" name="accountNumber" required value="<?= htmlspecialchars($_POST['accountNumber'] ?? '') ?>" class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 outline-none focus:border-brand-accent transition-all text-white" placeholder="Enter account number">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Password</label>
                    <input type="password" name="password" required class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 outline-none focus:border-brand-accent transition-all text-white" placeholder="••••••••">
                </div>
                <button type="submit" class="w-full py-4 bg-brand-primary hover:bg-blue-600 rounded-xl font-bold transition-all shadow-lg shadow-blue-600/20">Login to Dashboard</button>
            </form>
            
            <div class="mt-6 flex justify-between text-xs text-slate-500">
                <a href="register.php" class="hover:text-brand-accent transition-colors">Register Account</a>
                <a href="forgot-password.php" class="hover:text-brand-accent transition-colors">Forgot Password?</a>
            </div>
        </div>
    </div>

    <div id="mobileMenu" class="invisible opacity-0 fixed inset-0 z-[60] flex flex-col items-center justify-center p-8 transition-all duration-300 mobile-menu-glass">
        <button onclick="toggleModal('mobileMenu')" class="absolute top-8 right-8 text-white">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
        <div class="flex flex-col gap-8 text-center">
            <a href="#" class="text-3xl font-bold text-brand-accent">Home</a>
            <a href="about.php" class="text-2xl font-medium text-blue-400">About Us</a>
            <a href="#" class="text-2xl font-medium text-blue-400">FAQs</a>
            <hr class="border-white/10 my-4">
            <button onclick="toggleModal('mobileMenu'); toggleModal('loginModal');" class="text-2xl font-semibold text-white">Login</button>
        </div>
    </div>

    <nav class="w-full px-6 md:px-12 py-6 flex justify-between items-center z-50">
        <div class="flex items-center gap-3 w-44">
            <img src="images/logo.png" alt="Logo" class="h-11 md:h-13" onerror="this.style.display='none'; document.getElementById('logo-text').style.display='block'">
            <span id="logo-text" class="hidden font-bold text-xl text-white">Twezimbe<span class="text-brand-accent">.</span></span>
        </div>

        <div class="hidden md:flex items-center gap-8 bg-white/5 px-8 py-3 rounded-full border border-white/5 backdrop-blur-sm">
            <a href="#" class="text-sm font-bold text-brand-accent border-b-2 border-brand-accent pb-0.5">Home</a>
            <a href="about.php" class="text-sm font-medium text-blue-400 hover:text-white transition-colors">About Us</a>
            <a href="#" class="text-sm font-medium text-blue-400 hover:text-white transition-colors">FAQs</a>
        </div>

        <div class="flex items-center gap-4 w-44 justify-end">
            <button onclick="toggleModal('mobileMenu')" class="md:hidden p-2 text-white"><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg></button>
            <button onclick="toggleModal('loginModal')" class="hidden md:block px-5 py-2 text-sm font-medium text-slate-300 hover:text-white transition-colors">Login</button>
            <a href="register.php" class="hidden sm:block px-6 py-2.5 text-sm font-bold text-brand-dark bg-brand-accent rounded-full hover:bg-white transition-all transform hover:-translate-y-0.5">Register</a>
        </div>
    </nav>

    <main class="flex-1 flex flex-col justify-center items-center relative z-10 px-4">
        <div class="max-w-5xl w-full text-center">
            <p class="text-blue-400 font-bold tracking-widest uppercase text-[10px] md:text-xs mb-6 opacity-0 animate-fade-in" style="animation-delay: 1s; animation-fill-mode: forwards;">Trusted Financial Growth</p>
            <h1 class="text-4xl md:text-8xl font-extrabold tracking-tight mb-7 leading-tight drop-shadow-text">
                <span class="word-animation text-white">Grow</span> 
                <span class="word-animation text-white">Together</span><br class="hidden md:block">
                <span class="word-animation text-brand-primary">With</span> 
                <span class="word-animation text-white">Twezimbe</span>
            </h1>
            <p class="text-base md:text-xl text-slate-300 max-w-2xl mx-auto mb-10 leading-relaxed font-light opacity-0 animate-fade-in" style="animation-delay: 1.2s; animation-fill-mode: forwards;">
                Empowering your future with secure, accessible, and community-driven microfinance solutions.
            </p>
            <div class="flex flex-col sm:flex-row gap-5 justify-center items-center opacity-0 animate-fade-in" style="animation-delay: 1.4s; animation-fill-mode: forwards;">
                <a href="register.php" class="w-full sm:w-auto px-10 py-4 bg-brand-primary text-white font-bold rounded-full hover:bg-blue-600 shadow-xl shadow-blue-600/30 transition-all text-center">Get Started Now</a>
                <button class="px-8 py-4 text-slate-300 font-medium hover:text-white flex items-center gap-2 transition-colors">
                    <div class="w-8 h-8 rounded-full border border-slate-600 flex items-center justify-center"><svg class="w-3 h-3 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></div> See how it works
                </button>
            </div>
        </div>
    </main>

    <footer class="w-full py-6 px-8 flex flex-col md:flex-row justify-between items-center text-[10px] md:text-xs text-slate-500 border-t border-white/5 gap-4">
        <div>© 2026 Twezimbe Microfinance. Regulated.</div>
        <div class="flex gap-6"><a href="#" class="hover:text-brand-accent transition-colors">Privacy</a> <a href="#" class="hover:text-brand-accent transition-colors">Terms</a></div>
    </footer>

    <script>
        function toggleModal(id) {
            const el = document.getElementById(id);
            const content = document.getElementById('loginContent');
            if (el.classList.contains('invisible')) {
                el.classList.remove('invisible', 'opacity-0');
                if(id === 'loginModal') content.classList.add('scale-100');
            } else {
                el.classList.add('invisible', 'opacity-0');
                if(id === 'loginModal') content.classList.remove('scale-100');
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const wordContainers = document.querySelectorAll('.word-animation');
            wordContainers.forEach(container => {
                const text = container.innerText;
                container.innerHTML = ''; 
                text.split('').forEach(char => {
                    const span = document.createElement('span');
                    span.innerText = char === ' ' ? '\u00A0' : char;
                    span.className = 'letter';
                    container.appendChild(span);
                });
            });
            const letters = document.querySelectorAll('.letter');
            letters.forEach((letter, index) => {
                setTimeout(() => { letter.classList.add('dropped'); }, 40 * index);
            });
            const style = document.createElement('style');
            style.innerHTML = `@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } } .animate-fade-in { animation: fadeIn 0.8s ease-out forwards; }`;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>