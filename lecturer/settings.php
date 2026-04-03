<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'update_profile') {
    $name = $db->real_escape_string($_POST['name']);
    $email = $db->real_escape_string($_POST['email']);
    $db->query("UPDATE users SET name = '$name', email = '$email' WHERE id = $user_id");
    $_SESSION['name'] = $name;
    header("Location: settings.php?success=profile");
    exit();
}

$page_title = "My Settings";
require_once '../views/layouts/header.php';

// Fetch current user info
$user = $db->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Account Settings</h2>
    <p class="text-sm text-gray-500">Manage your profile and security preferences.</p>
</div>

<div class="max-w-4xl animate-fade-in">
    <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] border border-gray-100 dark:border-white/[0.05] shadow-sm overflow-hidden mb-8">
        <div class="p-8 border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/30">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-user-circle text-brand-500"></i> Profile Information
            </h3>
        </div>
        <form action="" method="POST" class="p-8 space-y-6">
            <input type="hidden" name="action" value="update_profile">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Full Name</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required 
                           class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Email Address</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required 
                           class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-8 py-3.5 bg-brand-500 text-white rounded-2xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all">Save Profile Changes</button>
            </div>
        </form>
    </div>

    <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] border border-gray-100 dark:border-white/[0.05] shadow-sm overflow-hidden" id="security">
        <div class="p-8 border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/30">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-3">
                <i class="fa-solid fa-key text-brand-500"></i> Change Password
            </h3>
        </div>
        <div class="p-8">
            <p class="text-sm text-gray-500 mb-6">Keep your account secure by using a strong password.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Current Password</label>
                    <input type="password" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">New Password</label>
                    <input type="password" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
            </div>
            <div class="flex justify-end mt-6">
                <button disabled title="Currently disabled for demo" class="px-8 py-3.5 bg-gray-100 dark:bg-white/5 text-gray-400 rounded-2xl font-bold text-sm cursor-not-allowed">Update Password</button>
            </div>
        </div>
    </div>
</div>

<?php require_once '../views/layouts/footer.php'; ?>
