<?php
session_start();
require_once 'config/Database.php';
require_once 'middleware/AuthMiddleware.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$saved_username = isset($_POST['username']) ? htmlspecialchars($_POST['username']) : "";
$error = "";
$success_msg = "";

$db = new Database();

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = time();
}

$lockout_time = 15 * 60;
if ($_SESSION['login_attempts'] >= 5) {
    if (time() - $_SESSION['last_attempt_time'] < $lockout_time) {
        $error = "Too many login attempts. Please try again later.";
    } else {
        $_SESSION['login_attempts'] = 0;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid CSRF token.";
    }

    if (isset($_POST['login']) && empty($error)) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        $stmt = $db->conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result && $result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                if (password_verify($password, $user['password'])) {
                    AuthMiddleware::loginUser($user['id'], $user['role']);
                    $_SESSION['login_attempts'] = 0;
                    
                    if (isset($_POST['remember'])) {
                        AuthMiddleware::createRememberMeToken($user['id']);
                    }
                    if ($user['role'] == 'super_admin') header("Location: admin/dashboard.php");
                    elseif ($user['role'] == 'admin') header("Location: admin/dashboard.php");
                    else header("Location: lecturer/dashboard.php");
                    exit();
                } else {
                    $error = "Invalid username or password";
                    error_log("Login failed: Password mismatch for user '$username'.");
                    $_SESSION['login_attempts']++;
                    $_SESSION['last_attempt_time'] = time();
                }
            } else {
                $error = "Invalid username or password";
                error_log("Login failed: User '$username' not found.");
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt_time'] = time();
            }
            $stmt->close();
        } else {
            $error = "Database system error.";
            error_log("Login error: Failed to prepare statement.");
        }
    }
    
    if (isset($_POST['forgot_password']) && empty($error)) {
        $success_msg = "If your account exists, a password reset request has been sent to the Admin.";
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login | Unity SmartCampus</title>
    <link rel="icon" type="image/png" href="logo.png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'] },
                    colors: {
                        brand: { 50: '#fdf2f8', 100: '#fce7f3', 200: '#fbcfe8', 500: '#ec4899', 600: '#db2777' },
                        gemini: { bg: '#131314', card: '#1e1f20', input: '#28292a' }
                    }
                }
            }
        }
    </script>

    <style>
        body { transition: background-color 0.5s ease; }
        #logo-container { transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        #logo-container:hover { transform: rotate(0deg) scale(1.1); }
        
        @media (max-width: 480px) {
            .login-card { padding: 2rem !important; border-radius: 2rem !important; }
            h1 { font-size: 1.5rem !important; }
        }

        input:focus { box-shadow: 0 0 0 4px rgba(236, 72, 153, 0.1); }
    </style>
</head>

<body class="bg-[#f1f5f9] dark:bg-gemini-bg min-h-screen flex items-center justify-center p-4 font-sans overflow-x-hidden">
    
    <button onclick="toggleTheme()" class="fixed top-6 right-6 w-10 h-10 rounded-xl bg-white dark:bg-gemini-card shadow-md flex items-center justify-center text-gray-500 dark:text-brand-400 border border-gray-100 dark:border-white/5 z-50">
        <i id="theme-icon" class="fa-solid fa-moon"></i>
    </button>

    <div class="w-full max-w-[400px] animate-fade-in">
        <div class="login-card bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-2xl border border-white/10 p-10 relative overflow-hidden transition-all duration-500">
            
            <div class="text-center mb-10">
                <div id="logo-container" class="w-20 h-20 bg-brand-50 dark:bg-brand-900/10 rounded-3xl flex items-center justify-center mx-auto mb-5 -rotate-6 border border-brand-100 dark:border-brand-500/20">
                    <img src="logo.png" alt="Logo" class="w-12 h-12 object-contain">
                </div>
                <h1 class="text-2xl font-black text-gray-900 dark:text-white">Unity <span class="text-brand-500">SmartCampus</span></h1>
                <p class="text-gray-400 dark:text-gray-500 font-bold text-[10px] uppercase tracking-[0.2em] mt-1">Academic Management System</p>
            </div>

            <?php if($error): ?>
                <div class="mb-6 p-4 bg-red-50 dark:bg-red-900/20 border border-red-100 dark:border-red-500/30 rounded-xl text-red-600 dark:text-red-400 text-xs font-bold flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            <?php if($success_msg): ?>
                <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-100 dark:border-green-500/30 rounded-xl text-green-600 dark:text-green-400 text-xs font-bold flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i> <?= $success_msg ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" action="login.php" method="POST" class="space-y-6" onsubmit="return validateForm()">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                
                <div class="space-y-2">
                    <label class="block ml-1 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Username</label>
                    <input type="text" name="username" id="username" value="<?= $saved_username ?>" 
                           placeholder="Enter your username" required
                           class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border border-gray-100 dark:border-transparent rounded-2xl outline-none focus:border-brand-500 transition-all text-gray-800 dark:text-white font-medium">
                </div>

                <div class="space-y-2">
                    <label class="block ml-1 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Password</label>
                    <div class="relative">
                        <input type="password" name="password" id="password" 
                               placeholder="Enter your password" required
                               class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border border-gray-100 dark:border-transparent rounded-2xl outline-none focus:border-brand-500 transition-all text-gray-800 dark:text-white font-medium">
                        <button type="button" onclick="togglePassword()" class="absolute right-5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-brand-500 transition-colors">
                            <i id="eye-icon" class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" name="login" id="submitBtn"
                        class="w-full py-4 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all flex items-center justify-center gap-2 relative overflow-hidden group active:scale-95">
                    <div class="absolute inset-0 bg-white/10 translate-y-full group-hover:translate-y-0 transition-transform duration-300"></div>
                    <span id="btnText" class="relative z-10 flex items-center gap-2 font-black uppercase tracking-wider">
                        Sign In <i id="btnIcon" class="fa-solid fa-arrow-right-to-bracket"></i>
                    </span>
                    <div id="loader" class="hidden w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
                </button>

                <div class="flex items-center justify-between px-1">
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 accent-brand-500">
                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400 group-hover:text-brand-500 transition-colors">Remember me</span>
                    </label>
                    <button type="submit" name="forgot_password" formnovalidate class="text-xs font-bold text-gray-400 hover:text-brand-500 transition-colors focus:outline-none">Forgot Password?</button>
                </div>
            </form>

            <div class="mt-10 text-center">
                <p class="text-[9px] text-gray-400 dark:text-gray-600 font-black tracking-[0.4em]">UNITY SMARTCAMPUS &bull; 2026</p>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            if (passInput.type === 'password') {
                passInput.type = 'text';
                eyeIcon.className = 'fa-solid fa-eye-slash text-sm';
            } else {
                passInput.type = 'password';
                eyeIcon.className = 'fa-solid fa-eye text-sm';
            }
        }

        function toggleTheme() {
            const html = document.documentElement;
            const icon = document.getElementById('theme-icon');
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                icon.className = 'fa-solid fa-moon';
                localStorage.setItem('theme', 'light');
            } else {
                html.classList.add('dark');
                icon.className = 'fa-solid fa-sun';
                localStorage.setItem('theme', 'dark');
            }
        }

        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
            document.getElementById('theme-icon').className = 'fa-solid fa-sun';
        }

        function validateForm() {
            const user = document.getElementById('username').value;
            const pass = document.getElementById('password').value;
            const btnText = document.getElementById('btnText');
            const loader = document.getElementById('loader');

            if (user.length < 3 || pass.length < 4) {
                alert("Please check your credentials.");
                return false;
            }

            btnText.innerHTML = "Processing...";
            loader.classList.remove('hidden');
            return true;
        }
    </script>
</body>
</html>