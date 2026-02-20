<?php
session_start();

// Redirect logged-in users
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['is_officer']) && $_SESSION['is_officer']) {
        header("Location: officer.php");
    } else {
        header("Location: client.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQs | Twezimbe Microfinance</title>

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
    </style>
</head>

<body class="bg-brand-dark text-white min-h-screen w-full flex flex-col bg-mesh relative">

    <!-- NAVBAR -->
    <nav class="w-full px-6 md:px-12 py-6 flex justify-between items-center z-50">
        <div class="flex items-center gap-3 w-44">
            <img src="images/logo.png" alt="Logo" class="h-11 md:h-13">
            <span class="font-bold text-xl text-white">
                Twezimbe<span class="text-brand-accent">.</span>
            </span>
        </div>

        <div class="hidden md:flex items-center gap-8 bg-white/5 px-8 py-3 rounded-full border border-white/5 backdrop-blur-sm">
            <a href="index.php" class="text-sm font-medium text-blue-400 hover:text-white transition-colors">
                Home
            </a>
            <a href="about.php" class="text-sm font-medium text-blue-400 hover:text-white transition-colors">
                About Us
            </a>
            <a href="faqs.php" class="text-sm font-bold text-brand-accent border-b-2 border-brand-accent pb-0.5">
                FAQs
            </a>
        </div>

        <div class="flex items-center gap-4 w-44 justify-end">
            <a href="register.php" class="px-6 py-2.5 text-sm font-bold text-brand-dark bg-brand-accent rounded-full hover:bg-white transition-all">
                Register
            </a>
        </div>
    </nav>

    <!-- FAQ CONTENT -->
    <main class="flex-1 px-6 md:px-12 py-20 flex justify-center">
        <div class="max-w-4xl w-full">
            <h1 class="text-4xl md:text-6xl font-extrabold text-center mb-12">
                Frequently Asked <span class="text-brand-primary">Questions</span>
            </h1>

            <div class="space-y-6">
                <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
                    <h3 class="font-bold text-lg text-brand-accent mb-2">
                        Who can apply for a loan?
                    </h3>
                    <p class="text-slate-300 text-sm">
                        Any registered Twezimbe member with active online access and no outstanding
                        defaulted loans can apply.
                    </p>
                </div>

                <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
                    <h3 class="font-bold text-lg text-brand-accent mb-2">
                        How long does loan approval take?
                    </h3>
                    <p class="text-slate-300 text-sm">
                        Loan applications are reviewed by an officer and usually approved within
                        24–72 hours.
                    </p>
                </div>

                <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
                    <h3 class="font-bold text-lg text-brand-accent mb-2">
                        Can I apply for more than one loan?
                    </h3>
                    <p class="text-slate-300 text-sm">
                        No. A member must first clear an active loan before applying for another.
                    </p>
                </div>

                <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
                    <h3 class="font-bold text-lg text-brand-accent mb-2">
                        How do I repay my loan?
                    </h3>
                    <p class="text-slate-300 text-sm">
                        Repayments are made through the loan repayment section after logging into
                        your account.
                    </p>
                </div>

                <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
                    <h3 class="font-bold text-lg text-brand-accent mb-2">
                        What happens if I default?
                    </h3>
                    <p class="text-slate-300 text-sm">
                        Defaulted loans may attract penalties and restrict access to future loans
                        until resolved.
                    </p>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="w-full py-6 px-8 text-center text-xs text-slate-500 border-t border-white/5">
        © 2026 Twezimbe Microfinance. All rights reserved.
    </footer>

</body>
</html>
