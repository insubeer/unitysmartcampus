<?php
require_once __DIR__ . '/../../config/Database.php';

$page_title = $page_title ?? 'Dashboard';
$role = $_SESSION['role'] ?? 'lecturer';
$user_id = $_SESSION['user_id'] ?? 0;
$user_name = $_SESSION['name'] ?? 'User';
$profile_image = $_SESSION['profile_image'] ?? null;

// Determine base path for links
$is_admin = ($role === 'super_admin' || $role === 'admin');
$base_folder = $is_admin ? 'admin' : 'lecturer';

// Check if we are already in the correct folder to avoid double prefixes
$current_uri = $_SERVER['REQUEST_URI'];
$root_path = (strpos($current_uri, '/admin/') !== false || strpos($current_uri, '/lecturer/') !== false) ? '../' : '';

// Fetch Notifications with per-user read tracking
$db_obj = new Database();
$conn = $db_obj->conn;

$notif_query = "SELECT n.*, (CASE WHEN nr.id IS NOT NULL THEN 1 ELSE 0 END) as is_read_per_user 
                FROM notifications n 
                LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
                WHERE (n.user_id = ? OR n.target_role = ? OR n.target_role = 'all') 
                ORDER BY n.created_at DESC LIMIT 10";
$stmt = $conn->prepare($notif_query);
$stmt->bind_param("iis", $user_id, $user_id, $role);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$unread_count = 0;
foreach($notifications as $n) {
    if(!$n['is_read_per_user']) $unread_count++;
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($page_title) ?> | Unity SmartCampus</title>
    <link rel="icon" type="image/png" href="<?= $root_path ?>logo.png">
    <meta name="csrf-token" content="<?= AuthMiddleware::generateCSRFToken() ?>">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Poppins', 'sans-serif'] },
                    colors: {
                        brand: { 50: '#fdf2f8', 100: '#fce7f3', 200: '#fbcfe8', 500: '#ec4899', 600: '#db2777' },
                        gemini: { bg: '#131314', card: '#1e1f20', input: '#28292a', border: '#333435' }
                    }
                }
            }
        }
    </script>
    <style>
        body { 
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(203, 213, 225, 0.4); border-radius: 10px; }
        .dark ::-webkit-scrollbar-thumb { background: rgba(71, 85, 105, 0.4); }
        ::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.6); }
        .dark ::-webkit-scrollbar-thumb:hover { background: rgba(100, 116, 139, 0.6); }
        
        /* Premium Nav Item Styling */
        .nav-item { position: relative; overflow: hidden; }
        .nav-item::before {
            content: ''; position: absolute; left: 0; top: 0; height: 100%; width: 3px;
            background: #ec4899; transform: scaleY(0); transition: transform 0.2s ease;
            border-radius: 0 4px 4px 0;
        }
        .nav-item.active { 
            background: linear-gradient(90deg, rgba(236,72,153,0.08) 0%, transparent 100%);
            color: #ec4899; font-weight: 600; 
        }
        .dark .nav-item.active { background: linear-gradient(90deg, rgba(236,72,153,0.15) 0%, transparent 100%); }
        .nav-item.active::before { transform: scaleY(1); }
    </style>
    <script>
        // Apply theme immediately to prevent flash
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
                document.getElementById('theme-icon')?.classList.replace('fa-sun', 'fa-moon');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
                document.getElementById('theme-icon')?.classList.replace('fa-moon', 'fa-sun');
            }
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            if (document.documentElement.classList.contains('dark')) {
                document.getElementById('theme-icon')?.classList.replace('fa-moon', 'fa-sun');
            }
        });
    </script>
    <style>
        /* Fallback background to prevent white-flash before Tailwind CDN loads */
        html, html body { background-color: #fafafa !important; color: #1f2937 !important; transition: background-color 0.3s ease; }
        html.dark, html.dark body { background-color: #131314 !important; color: #e5e7eb !important; }
    </style>
</head>
<body class="bg-[#fafafa] dark:bg-gemini-bg min-h-screen font-sans text-gray-800 dark:text-gray-200 overflow-x-hidden flex selection:bg-brand-500/20 selection:text-brand-600 dark:selection:text-brand-400">

<?php if (!isset($hide_sidebar) || !$hide_sidebar): ?>
    <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden lg:hidden backdrop-blur-sm transition-opacity"></div>

    <aside id="sidebar" class="fixed lg:static top-0 left-0 h-screen w-[280px] bg-white/70 dark:bg-[#18191a]/70 backdrop-blur-2xl shadow-[4px_0_24px_rgba(0,0,0,0.02)] border-r border-gray-200/50 dark:border-white/[0.05] z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 flex flex-col">
        
        <div class="h-20 flex items-center px-6 border-b border-gray-200/50 dark:border-white/[0.05] shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-brand-50 dark:bg-brand-500/10 rounded-xl flex items-center justify-center -rotate-6 shadow-sm border border-brand-100 dark:border-brand-500/20">
                    <img src="<?= $root_path ?>logo.png" alt="Logo" class="w-5 h-5 object-contain">
                </div>
                <div>
                    <h1 class="text-base font-bold text-gray-900 dark:text-white leading-tight tracking-tight">Unity</h1>
                    <p class="text-[9px] font-bold text-brand-500 uppercase tracking-[0.2em]">SmartCampus</p>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="ml-auto lg:hidden w-8 h-8 rounded-lg bg-gray-50 dark:bg-gemini-input flex items-center justify-center text-gray-500 hover:text-brand-500 transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto py-6 px-4 space-y-1">
            <p class="px-4 text-[9px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em] mb-4">Main Menu</p>
            
            <?php
            $nav_items = [
                ['icon' => 'fa-solid fa-house', 'title' => 'Dashboard', 'url' => 'dashboard.php', 'roles' => ['super_admin', 'admin', 'lecturer']],
                ['icon' => 'fa-regular fa-calendar-check', 'title' => 'Attendance', 'url' => 'attendance.php', 'roles' => ['super_admin', 'admin', 'lecturer']],
                ['icon' => 'fa-solid fa-calculator', 'title' => 'Coursework', 'url' => 'marks.php', 'roles' => ['lecturer']],
                ['icon' => 'fa-solid fa-users', 'title' => 'Users', 'url' => 'users.php', 'roles' => ['super_admin', 'admin']],
                ['icon' => 'fa-solid fa-id-card-clip', 'title' => 'Assignments', 'url' => 'lecturer_assignments.php', 'roles' => ['super_admin', 'admin']],
                ['icon' => 'fa-solid fa-graduation-cap', 'title' => 'Students', 'url' => 'students.php', 'roles' => ['super_admin', 'admin']],
                ['icon' => 'fa-solid fa-chalkboard-user', 'title' => 'Classes', 'url' => 'classes.php', 'roles' => ['super_admin', 'admin']],
                ['icon' => 'fa-solid fa-clock', 'title' => 'Schedule', 'url' => 'schedule.php', 'roles' => ['super_admin', 'admin', 'lecturer']],
                ['icon' => 'fa-solid fa-building-columns', 'title' => 'Faculties', 'url' => 'faculties.php', 'roles' => ['super_admin', 'admin']],
                ['icon' => 'fa-solid fa-chart-pie', 'title' => 'Reports', 'url' => 'reports.php', 'roles' => ['super_admin', 'admin', 'lecturer']],
                ['icon' => 'fa-solid fa-folder-open', 'title' => 'Submissions', 'url' => 'submissions.php', 'roles' => ['super_admin', 'admin', 'lecturer']],
                ['icon' => 'fa-solid fa-bullhorn', 'title' => 'Announcements', 'url' => 'announcements.php', 'roles' => ['super_admin', 'admin', 'lecturer']],
                ['icon' => 'fa-solid fa-trash-can', 'title' => 'Recycle Bin', 'url' => 'recycle_bin.php', 'roles' => ['super_admin', 'admin']],
                ['icon' => 'fa-solid fa-gear', 'title' => 'Settings', 'url' => 'settings.php', 'roles' => ['super_admin', 'admin', 'lecturer']],
            ];

            $current_file = basename($_SERVER['PHP_SELF']);
            
            foreach ($nav_items as $item):
                if (in_array($role, $item['roles'])):
                    // Calculate link
                    $link = ($root_path === '' ? $base_folder . '/' : '') . $item['url'];
                    $isActive = ($current_file == $item['url']) ? 'active' : '';
            ?>
                <a href="<?= $link ?>" class="nav-item <?= $isActive ?> flex items-center gap-3.5 px-4 py-3 rounded-xl text-[13px] text-gray-500 dark:text-gray-400 hover:bg-gray-100/50 dark:hover:bg-white/[0.03] hover:text-gray-900 dark:hover:text-gray-200 transition-all duration-200 group">
                    <i class="<?= $item['icon'] ?> text-base w-5 text-center transition-colors <?= $isActive ? 'text-brand-500' : 'group-hover:text-gray-700 dark:group-hover:text-gray-300' ?>"></i>
                    <span class="<?= $isActive ? 'font-semibold' : 'font-medium' ?>"><?= $item['title'] ?></span>
                </a>
            <?php 
                endif; 
            endforeach; 
            ?>
        </nav>

        <div class="p-4 border-t border-gray-200/50 dark:border-white/[0.05] shrink-0">
            <a href="<?= $root_path ?>logout.php" class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-[13px] font-medium text-red-500/80 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-600 transition-all duration-200 group">
                <i class="fa-solid fa-arrow-right-from-bracket text-base w-5 text-center"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-h-screen overflow-hidden">
        
        <header class="h-20 bg-white/70 dark:bg-gemini-bg/70 backdrop-blur-2xl border-b border-gray-200/50 dark:border-white/[0.05] shrink-0 flex items-center justify-between px-6 lg:px-10 sticky top-0 z-30 transition-colors duration-300">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()" class="lg:hidden w-9 h-9 rounded-xl bg-gray-100/50 dark:bg-white/[0.03] flex items-center justify-center text-gray-500 hover:text-brand-500 transition-colors focus:outline-none">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h2 class="text-lg lg:text-xl font-semibold text-gray-900 dark:text-white tracking-tight capitalize"><?= htmlspecialchars($page_title) ?></h2>
            </div>

            <!-- Right Side Actions -->
            <div class="flex items-center gap-2 lg:gap-5">
                <!-- Notifications -->
                <div class="relative" id="notification-area">
                    <button onclick="toggleDropdown('notification-dropdown')" class="relative w-10 h-10 rounded-xl bg-gray-50/50 dark:bg-white/[0.03] flex items-center justify-center text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100/50 dark:hover:bg-white/[0.03] transition-all duration-200 focus:outline-none group">
                        <i class="fa-regular fa-bell"></i>
                        <span id="notification-badge" class="<?= $unread_count > 0 ? '' : 'hidden' ?> absolute top-2.5 right-2.5 w-1.5 h-1.5 rounded-full bg-brand-500 shadow-[0_0_8px_rgba(236,72,153,0.8)]"></span>
                    </button>
                    
                    <!-- Notification Menu -->
                    <div id="notification-dropdown" class="absolute right-0 mt-3 w-80 bg-white dark:bg-gemini-card rounded-2xl shadow-[0_10px_40px_-10px_rgba(0,0,0,0.1)] dark:shadow-none border border-gray-200/50 dark:border-white/[0.05] overflow-hidden hidden z-50 transform origin-top-right transition-all">
                        <div class="p-4 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/50 dark:bg-white/[0.02]">
                            <h3 class="text-[13px] font-bold text-gray-900 dark:text-white flex items-center gap-2">Notifications <?php if($unread_count > 0): ?><span class="px-1.5 py-0.5 rounded-md bg-brand-50 dark:bg-brand-500/10 text-brand-500 text-[9px]"><?= $unread_count ?> New</span><?php endif; ?></h3>
                            <div class="flex gap-3">
                                <?php if($unread_count > 0): ?>
                                    <button onclick="markAllRead()" class="text-[11px] font-semibold text-brand-500 hover:text-brand-600 transition-colors">Mark Read</button>
                                <?php endif; ?>
                                <button onclick="clearAllNotifications()" class="text-[11px] font-semibold text-gray-400 hover:text-red-500 transition-colors">Clear All</button>
                            </div>
                        </div>
                        <div class="max-h-80 overflow-y-auto" id="notification-list">
                            <?php if(empty($notifications)): ?>
                                <div class="p-8 text-center text-sm text-gray-400 flex flex-col items-center gap-2">
                                    <i class="fa-regular fa-bell-slash text-2xl opacity-50"></i>
                                    <p>No new notifications</p>
                                </div>
                            <?php else: ?>
                                <div class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                                    <?php foreach($notifications as $n): ?>
                                        <a href="<?= $n['link'] ? htmlspecialchars($n['link']) : '#' ?>" class="block p-4 hover:bg-gray-50 dark:hover:bg-white/[0.02] transition-colors <?= !$n['is_read_per_user'] ? 'bg-brand-50/30 dark:bg-brand-500/5 relative' : '' ?>">
                                            <?php if(!$n['is_read_per_user']): ?>
                                                <div class="absolute left-0 top-0 bottom-0 w-0.5 bg-brand-500"></div>
                                            <?php endif; ?>
                                            <p class="text-[12px] font-semibold text-gray-900 dark:text-white mb-1"><?= htmlspecialchars($n['title']) ?></p>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed mb-1.5"><?= htmlspecialchars($n['message']) ?></p>
                                            <p class="text-[9px] font-medium text-gray-400 uppercase tracking-widest"><?= date('M j, h:i A', strtotime($n['created_at'])) ?></p>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-3 border-t border-gray-100 dark:border-white/[0.05] text-center bg-gray-50/50 dark:bg-white/[0.02]">
                            <a href="<?= $root_path . $base_folder ?>/announcements.php" class="text-[11px] font-bold text-gray-400 uppercase tracking-[0.1em] hover:text-brand-500 transition-colors">View All Announcements</a>
                        </div>
                    </div>
                </div>

                <!-- System Style Utility -->
                <style>
                    .system-message-card {
                        background: white;
                        border-radius: 2rem;
                        padding: 5rem 2rem;
                        text-align: center;
                        border: 1px dashed #e2e8f0;
                        margin: 2rem auto;
                        max-width: 600px;
                    }
                    .dark .system-message-card {
                        background: #1e1f20;
                        border-color: rgba(255,255,255,0.05);
                    }
                </style>

                <!-- Theme Toggle -->
                <button onclick="toggleTheme()" class="w-9 h-9 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100/50 dark:hover:bg-white/[0.03] transition-all duration-200 focus:outline-none">
                    <i id="theme-icon" class="fa-solid fa-moon"></i>
                </button>

                <!-- Profile Dropdown -->
                <div class="relative" id="profile-container">
                    <div onclick="toggleDropdown('profile-dropdown')" class="flex items-center gap-3 pl-3 lg:pl-5 border-l border-gray-200/50 dark:border-white/[0.05] cursor-pointer group">
                        <div class="text-right hidden md:block">
                            <p class="text-[13px] font-semibold text-gray-900 dark:text-white leading-tight mb-0.5 whitespace-nowrap overflow-hidden text-ellipsis max-w-[120px]"><?= htmlspecialchars($user_name) ?></p>
                            <p class="text-[10px] font-medium text-gray-500 dark:text-gray-400 capitalize"><?= htmlspecialchars(str_replace('_', ' ', $role)) ?></p>
                        </div>
                        <div class="w-9 h-9 rounded-full bg-gradient-to-br from-brand-100 to-brand-50 dark:from-brand-500/20 dark:to-brand-500/5 text-brand-500 flex items-center justify-center font-bold border border-brand-200/50 dark:border-brand-500/20 ring-2 ring-transparent group-hover:ring-brand-500/30 transition-all duration-300 overflow-hidden">
                            <?php if($profile_image): ?>
                                <img src="<?= htmlspecialchars($profile_image) ?>" alt="Profile" class="w-full h-full object-cover">
                            <?php else: ?>
                                <i class="fa-solid fa-user text-sm"></i>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Profile Menu -->
                    <div id="profile-dropdown" class="absolute right-0 mt-2 w-64 bg-white dark:bg-gemini-card rounded-2xl shadow-[0_10px_40px_-10px_rgba(0,0,0,0.1)] dark:shadow-none border border-gray-200/50 dark:border-white/[0.05] overflow-hidden hidden z-50 transform origin-top-right transition-all">
                        <div class="p-5 border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/50 dark:bg-white/[0.02]">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-full overflow-hidden bg-brand-50 dark:bg-brand-500/20 flex items-center justify-center text-brand-500 shrink-0">
                                    <?php if($profile_image): ?>
                                        <img src="<?= htmlspecialchars($profile_image) ?>" alt="Profile" class="w-full h-full object-cover">
                                    <?php else: ?>
                                        <i class="fa-solid fa-user text-xl"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="overflow-hidden">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white truncate"><?= htmlspecialchars($user_name) ?></p>
                                    <p class="text-[11px] font-medium text-gray-400 truncate"><?= htmlspecialchars($_SESSION['email'] ?? '') ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="p-2">
                            <a href="settings.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/[0.04] hover:text-brand-500 dark:hover:text-brand-400 transition-colors">
                                <i class="fa-regular fa-id-card w-4 text-center"></i> Edit Profile
                            </a>
                            <a href="settings.php#security" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/[0.04] hover:text-brand-500 dark:hover:text-brand-400 transition-colors">
                                <i class="fa-solid fa-shield-halved w-4 text-center"></i> Security Settings
                            </a>
                            <div class="my-1 border-t border-gray-100 dark:border-white/[0.05]"></div>
                            <a href="<?= $root_path ?>logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13px] font-medium text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                                <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i> Sign Out
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex-1 overflow-y-auto px-6 py-8 lg:px-10 lg:py-8 bg-[#fafafa] dark:bg-gemini-bg transition-colors duration-300 relative">
<?php endif; ?>

<script>
    // Global Dropdown Handlers
    function toggleDropdown(id) {
        const dropdown = document.getElementById(id);
        const allDropdowns = ['notification-dropdown', 'profile-dropdown'];
        
        allDropdowns.forEach(d => {
            if (d !== id) {
                const el = document.getElementById(d);
                if (el && !el.classList.contains('hidden')) {
                    el.classList.add('hidden');
                }
            }
        });
        
        dropdown.classList.toggle('hidden');
    }

    // Close Dropdowns on outside click
    document.addEventListener('click', function(event) {
        const notifContainer = document.getElementById('notification-container');
        const profContainer = document.getElementById('profile-container');
        
        if (notifContainer && !notifContainer.contains(event.target)) {
            document.getElementById('notification-dropdown')?.classList.add('hidden');
        }
        if (profContainer && !profContainer.contains(event.target)) {
            document.getElementById('profile-dropdown')?.classList.add('hidden');
        }
    });

    // Global CSRF Interceptor for Fetch
    const originalFetch = window.fetch;
    window.fetch = function() {
        let [resource, config] = arguments;
        if (config && (config.method === 'POST' || config.method === 'PUT' || config.method === 'DELETE')) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (token) {
                if (!config.headers) config.headers = {};
                if (config.headers instanceof Headers) {
                    config.headers.set('X-CSRF-Token', token);
                } else {
                    config.headers['X-CSRF-Token'] = token;
                }
                
                // Also add to JSON body if it's a JSON request
                if (typeof config.body === 'string') {
                    try {
                        let body = JSON.parse(config.body);
                        body.csrf_token = token;
                        config.body = JSON.stringify(body);
                    } catch(e) {}
                }
            }
        }
        return originalFetch(resource, config);
    };

    // Mark Notifications as Read
    function markAllRead() {
        fetch('<?= $root_path ?>api/mark_notifications_read.php', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        });
    }

    function clearAllNotifications() {
        if (confirm('Permanently clear all notifications?')) {
            fetch('<?= $root_path ?>api/clear_notifications.php', { method: 'POST' })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
    }

    // Heartbeat & Notification Polling
    function runHeartbeat() {
        fetch('<?= $root_path ?>api/heartbeat.php')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const badge = document.getElementById('notification-badge');
                if (data.unread_count > 0) {
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
                
                // Update online count if on admin dashboard
                const onlineEl = document.getElementById('online-lecturers-count');
                if (onlineEl && data.online_count !== undefined) {
                    onlineEl.innerText = data.online_count;
                }
                
                // Real-time synchronization (force reload if admin changed stuff)
                if (data.latest_update) {
                    if (window.lastKnownUpdate === undefined) {
                        window.lastKnownUpdate = data.latest_update;
                    } else if (window.lastKnownUpdate !== data.latest_update) {
                        console.log("System data updated. Reloading...");
                        location.reload();
                    }
                }
            }
        }).catch(err => console.debug('Heartbeat failed'));
    }

    // Run every 30 seconds
    setInterval(runHeartbeat, 30000);
    // Also run on load
    document.addEventListener('DOMContentLoaded', runHeartbeat);
</script>
