<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
require_once 'config/Database.php';
AuthMiddleware::checkAuthenticated();

$page_title = "Settings";
$user_id = $_SESSION['user_id'];
$db_obj = new Database();
$db = $db_obj->conn;

$msg = '';
$err = '';

// Handle Avatar Upload / Remove
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // ---- Avatar Logic ----
    if ($_POST['action'] === 'upload_avatar' && isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $allowed = ['jpg','jpeg','png','gif'];
        $filename = $_FILES['avatar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed) && $_FILES['avatar']['size'] <= 819200) { // 800KB max
            if(!is_dir('uploads/profiles')) mkdir('uploads/profiles', 0777, true);
            $new_name = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $dest = 'uploads/profiles/' . $new_name;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                $stmt = $db->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                $stmt->bind_param("si", $dest, $user_id);
                $stmt->execute();
                $_SESSION['profile_image'] = $dest;
                $msg = "Profile image updated successfully.";
            } else {
                $err = "Failed to upload image.";
            }
        } else {
            $err = "Invalid file type or size too large (max 800KB).";
        }
    }
    
    if ($_POST['action'] === 'remove_avatar') {
        $stmt = $db->prepare("SELECT profile_image FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        
        if($res && $res['profile_image']) {
            if(file_exists($res['profile_image'])) unlink($res['profile_image']);
            $db->query("UPDATE users SET profile_image = NULL WHERE id = $user_id");
            $_SESSION['profile_image'] = null;
            $msg = "Profile image removed.";
        }
    }
    
    // ---- Profile Details Logic ----
    if ($_POST['action'] === 'update_profile') {
        $name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        
        $stmt = $db->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $email, $user_id);
        if($stmt->execute()) {
            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            $msg = "Profile details updated successfully.";
        } else {
            $err = "Failed to update profile.";
        }
    }
    
    // ---- Security / Password Logic ----
    if ($_POST['action'] === 'update_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if ($new !== $confirm) {
            $err = "New passwords do not match.";
        } else {
            $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $hash = $stmt->get_result()->fetch_assoc()['password'];
            
            if (password_verify($current, $hash)) {
                $new_hash = password_hash($new, PASSWORD_DEFAULT);
                $u_stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $u_stmt->bind_param("si", $new_hash, $user_id);
                if($u_stmt->execute()) {
                    $msg = "Password updated securely.";
                } else {
                    $err = "Database error updating password.";
                }
            } else {
                $err = "Incorrect current password.";
            }
        }
    }
}

// Fetch Current User Details
$s_stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$s_stmt->bind_param("i", $user_id);
$s_stmt->execute();
$current_user = $s_stmt->get_result()->fetch_assoc();

require_once 'views/layouts/header.php';
?>

<div class="max-w-4xl max-auto animate-fade-in">
    <div class="bg-white dark:bg-gemini-card rounded-[2rem] shadow-sm border border-gray-100 dark:border-gemini-border overflow-hidden">
        
        <div class="flex border-b border-gray-100 dark:border-gemini-border px-8 overflow-x-auto">
            <button onclick="switchTab('profile', this)" class="tab-btn py-5 px-4 text-sm font-bold text-brand-500 border-b-2 border-brand-500 whitespace-nowrap">Profile Details</button>
            <button onclick="switchTab('security', this)" class="tab-btn py-5 px-4 text-sm font-bold text-gray-500 hover:text-gray-900 dark:hover:text-white whitespace-nowrap transition-colors">Security</button>
            <button onclick="switchTab('preferences', this)" class="tab-btn py-5 px-4 text-sm font-bold text-gray-500 hover:text-gray-900 dark:hover:text-white whitespace-nowrap transition-colors">Preferences</button>
        </div>
        
        <div class="px-8 pb-8">
            
            <?php if ($msg): ?>
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-100 dark:border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-sm font-semibold flex items-center gap-2 animate-fade-in">
                    <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($msg) ?>
                </div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-100 dark:border-red-500/20 text-red-600 dark:text-red-400 text-sm font-semibold flex items-center gap-2 animate-fade-in">
                    <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?>
                </div>
            <?php endif; ?>

            <!-- Profile Section -->
            <div id="section-profile" class="settings-section">
                <div class="flex items-center gap-6 mb-8 pb-8 border-b border-gray-100 dark:border-gemini-border">
                    <div class="w-24 h-24 rounded-[1.5rem] bg-brand-50 dark:bg-brand-900/20 text-brand-500 flex items-center justify-center text-3xl font-black shadow-inner relative group border border-brand-100 dark:border-brand-500/20 overflow-hidden">
                        <?php if($current_user['profile_image']): ?>
                            <img src="<?= htmlspecialchars($current_user['profile_image']) ?>" alt="Avatar" class="w-full h-full object-cover">
                        <?php else: ?>
                            <i class="fa-solid fa-user"></i>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-1">Update Avatar</h3>
                        <p class="text-sm font-medium text-gray-500 mb-3">JPG, GIF or PNG. Max size of 800K</p>
                        <div class="flex gap-2">
                            <form method="POST" enctype="multipart/form-data" class="inline">
                                <input type="hidden" name="action" value="upload_avatar">
                                <label class="cursor-pointer px-4 py-2 inline-block bg-brand-50 hover:bg-brand-100 text-brand-600 dark:bg-brand-900/20 dark:text-brand-400 dark:hover:bg-brand-900/30 rounded-xl text-xs font-bold transition-colors">
                                    Browse & Upload
                                    <input type="file" name="avatar" class="hidden" onchange="this.form.submit()" accept="image/jpeg,image/png,image/gif">
                                </label>
                            </form>
                            <?php if($current_user['profile_image']): ?>
                            <form method="POST" class="inline">
                                <input type="hidden" name="action" value="remove_avatar">
                                <button type="submit" class="px-4 py-2 bg-gray-50 hover:bg-gray-100 text-red-500 dark:bg-gemini-input dark:hover:bg-gemini-border rounded-xl text-xs font-bold transition-colors">Remove</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block ml-1 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Full Name</label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($current_user['name']) ?>" required class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border border-gray-100 dark:border-transparent rounded-2xl outline-none focus:border-brand-500 transition-all text-gray-800 dark:text-white font-medium">
                        </div>
                        <div class="space-y-2">
                            <label class="block ml-1 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Email Address</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($current_user['email'] ?? '') ?>" class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border border-gray-100 dark:border-transparent rounded-2xl outline-none focus:border-brand-500 transition-all text-gray-800 dark:text-white font-medium">
                        </div>
                    </div>
                    
                    <div class="pt-4 flex justify-end gap-3 border-t border-gray-100 dark:border-gemini-border mt-8">
                        <button type="submit" class="px-8 py-3.5 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl text-sm font-bold shadow-[0_4px_15px_rgba(236,72,153,0.3)] dark:shadow-none transition-transform active:scale-95">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Preferences Section -->
            <div id="section-preferences" class="settings-section hidden">
                <div class="space-y-8">
                    <div>
                        <h3 class="text-sm font-black text-gray-400 uppercase tracking-widest mb-4">Notification Settings</h3>
                        <div class="space-y-4">
                            <label class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gemini-input rounded-2xl cursor-pointer group hover:bg-gray-100 dark:hover:bg-gemini-border transition-colors">
                                <div class="flex items-center gap-4">
                                    <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-900/20 text-blue-500 flex items-center justify-center">
                                        <i class="fa-solid fa-bell"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900 dark:text-white">Email Notifications</p>
                                        <p class="text-xs text-gray-500">Receive system updates via email</p>
                                    </div>
                                </div>
                                <input type="checkbox" checked class="w-5 h-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                            </label>
                            
                            <label class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gemini-input rounded-2xl cursor-pointer group hover:bg-gray-100 dark:hover:bg-gemini-border transition-colors">
                                <div class="flex items-center gap-4">
                                    <div class="w-10 h-10 rounded-xl bg-pink-50 dark:bg-pink-900/20 text-brand-500 flex items-center justify-center">
                                        <i class="fa-solid fa-comment-dots"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900 dark:text-white">Announcement Alerts</p>
                                        <p class="text-xs text-gray-500">Notify me when new announcements are posted</p>
                                    </div>
                                </div>
                                <input type="checkbox" checked class="w-5 h-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                            </label>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-black text-gray-400 uppercase tracking-widest mb-4">System Language</h3>
                        <select class="w-full max-w-xs px-5 py-4 bg-gray-50 dark:bg-gemini-input border border-gray-100 dark:border-transparent rounded-2xl outline-none focus:border-brand-500 transition-all text-gray-800 dark:text-white font-medium">
                            <option value="en">English (United States)</option>
                            <option value="so">Somali</option>
                            <option value="ar">Arabic</option>
                        </select>
                    </div>
                </div>
                
                <div class="pt-4 flex justify-end gap-3 border-t border-gray-100 dark:border-gemini-border mt-8">
                    <button type="button" onclick="showLockedMessage('Preferences saved locally')" class="px-8 py-3.5 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl text-sm font-bold shadow-[0_4px_15px_rgba(236,72,153,0.3)] dark:shadow-none transition-transform active:scale-95">
                        Save Preferences
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function switchTab(tabId, el) {
    // Hide all sections
    document.querySelectorAll('.settings-section').forEach(section => {
        section.classList.add('hidden');
    });
    // Show target section
    document.getElementById('section-' + tabId).classList.remove('hidden');
    
    // Update button styles
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('text-brand-500', 'border-b-2', 'border-brand-500');
        btn.classList.add('text-gray-500');
    });
    
    // Highlight active button
    if(el) {
        el.classList.remove('text-gray-500');
        el.classList.add('text-brand-500', 'border-b-2', 'border-brand-500');
    }
    
    // Update URL Hash for direct linking
    history.pushState(null, null, '#' + tabId);
}

// Check URL Hash on page load to open the right tab
document.addEventListener('DOMContentLoaded', () => {
    const hash = window.location.hash.replace('#', '');
    if (hash === 'security') {
        const securityBtn = document.querySelectorAll('.tab-btn')[1];
        switchTab('security', securityBtn);
    } else if (hash === 'preferences') {
        const prefBtn = document.querySelectorAll('.tab-btn')[2];
        switchTab('preferences', prefBtn);
    }
});
</script>

<?php require_once 'views/layouts/footer.php'; ?>
