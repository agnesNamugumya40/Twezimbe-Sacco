<?php
session_start();

// Redirect logged-in users (same behavior as home)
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
    <title>About Us | Twezimbe Microfinance</title>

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

    <!-- NAVBAR (same as home) -->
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
            <a href="about.php" class="text-sm font-bold text-brand-accent border-b-2 border-brand-accent pb-0.5">
                About Us
            </a>
            <a href="faqs.php" class="text-sm font-medium text-blue-400 hover:text-white transition-colors">
                FAQs
            </a>
        </div>

        <div class="flex items-center gap-4 w-44 justify-end">
            <a href="register.php" class="px-6 py-2.5 text-sm font-bold text-brand-dark bg-brand-accent rounded-full hover:bg-white transition-all">
                Register
            </a>
        </div>
    </nav>

    <!-- ABOUT CONTENT -->
    <main class="flex-1 px-6 md:px-12 py-20 flex items-center justify-center">
        <div class="max-w-4xl text-center">
            <h1 class="text-4xl md:text-6xl font-extrabold mb-6">
                About <span class="text-brand-primary">Twezimbe</span>
            </h1>

            <p class="text-slate-300 text-lg md:text-xl leading-relaxed mb-10">
                Twezimbe Microfinance is a community-driven financial institution dedicated to
                empowering individuals and small businesses through accessible, secure, and
                transparent financial services.
            </p>

            <div class="grid md:grid-cols-3 gap-8 mt-12">
                <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
                    <h3 class="font-bold text-lg mb-2 text-brand-accent">Our Mission</h3>
                    <p class="text-slate-400 text-sm">
                        To promote financial inclusion by offering fair and reliable microfinance
                        solutions.
                    </p>
                </div>

                <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
                    <h3 class="font-bold text-lg mb-2 text-brand-accent">Our Vision</h3>
                    <p class="text-slate-400 text-sm">
                        A financially empowered community where everyone can grow and thrive.
                    </p>
                </div>

                <div class="bg-white/5 p-6 rounded-2xl border border-white/10">
                    <h3 class="font-bold text-lg mb-2 text-brand-accent">Our Values</h3>
                    <p class="text-slate-400 text-sm">
                        Trust, transparency, accountability, and community development.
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
