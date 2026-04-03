<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'update_settings') {
    foreach($_POST['settings'] as $key => $value) {
        $k = $db->real_escape_string($key);
        $v = $db->real_escape_string($value);
        $db->query("INSERT INTO system_settings (setting_key, setting_value) VALUES ('$k', '$v') ON DUPLICATE KEY UPDATE setting_value = '$v'");
    }
    header("Location: settings.php?success=updated");
    exit();
}

$page_title = "Global Settings";
require_once '../views/layouts/header.php';

// Fetch current settings
$res = $db->query("SELECT * FROM system_settings");
$settings = [];
while($row = $res->fetch_assoc()) $settings[$row['setting_key']] = $row['setting_value'];

$university_name = $settings['university_name'] ?? 'Unity SmartCampus';
$current_semester = $settings['current_semester'] ?? '1';
$attendance_threshold = $settings['attendance_threshold'] ?? '75';
?>

<div class="mb-8">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">System Settings</h2>
    <p class="text-sm text-gray-500">Global configurations for the Unity SmartCampus system.</p>
</div>

<div class="max-w-4xl animate-fade-in">
    <form action="" method="POST" class="space-y-6">
        <input type="hidden" name="action" value="update_settings">
        
        <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] border border-gray-100 dark:border-white/[0.05] shadow-sm overflow-hidden">
            <div class="p-8 border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/30">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-3">
                    <i class="fa-solid fa-university text-brand-500"></i> General Information
                </h3>
            </div>
            <div class="p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">University Name</label>
                        <input type="text" name="settings[university_name]" value="<?= htmlspecialchars($university_name) ?>" required 
                               class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Current Active Semester</label>
                        <select name="settings[current_semester]" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                            <?php for($i=1;$i<=10;$i++): ?>
                                <option value="<?= $i ?>" <?= $current_semester == $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] border border-gray-100 dark:border-white/[0.05] shadow-sm overflow-hidden">
            <div class="p-8 border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/30">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-3">
                    <i class="fa-solid fa-shield-halved text-brand-500"></i> Academic Policies
                </h3>
            </div>
            <div class="p-8 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-1.5">
                        <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Attendance Warning Threshold (%)</label>
                        <div class="relative">
                            <input type="number" name="settings[attendance_threshold]" value="<?= htmlspecialchars($attendance_threshold) ?>" min="0" max="100" 
                                   class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 font-bold">%</span>
                        </div>
                        <p class="text-[10px] text-gray-400 italic mt-1">Students below this percentage will be flagged in reports.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-rose-50/50 dark:bg-rose-500/5 rounded-[2.5rem] border border-rose-100 dark:border-rose-500/10 shadow-sm overflow-hidden">
            <div class="p-8 border-b border-rose-100 dark:border-rose-500/10 bg-rose-100/20">
                <h3 class="text-lg font-bold text-rose-600 dark:text-rose-400 flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation"></i> Danger Zone
                </h3>
            </div>
            <div class="p-8 space-y-4">
                <p class="text-sm text-rose-600 dark:text-rose-400 font-medium">Resetting the system will permanently delete all students, courses, attendance, reports, and submitted files. Admin accounts and semesters will be preserved.</p>
                <div class="flex items-center gap-4">
                    <input type="text" id="reset_confirm" placeholder="Type 'RESET_ALL_DATA' to confirm" 
                           class="flex-1 px-4 py-3 bg-white dark:bg-gemini-input border border-rose-200 dark:border-rose-500/20 rounded-xl outline-none focus:ring-2 focus:ring-rose-500/50 text-sm font-medium text-rose-600">
                    <button type="button" onclick="confirmReset()" class="px-8 py-3 bg-rose-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-rose-200 dark:shadow-none hover:bg-rose-600 transition-all active:scale-95">
                        Reset System
                    </button>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4">
            <button type="reset" class="px-8 py-4 text-gray-500 font-bold text-sm">Reset Changes</button>
            <button type="submit" class="px-10 py-4 bg-brand-500 text-white rounded-2xl font-bold text-sm shadow-xl shadow-brand-200 dark:shadow-none hover:bg-brand-600 hover:-translate-y-1 transition-all active:scale-95">
                Save Global Settings
            </button>
        </div>
    </form>
</div>

<script>
function confirmReset() {
    const text = document.getElementById('reset_confirm').value;
    if (text !== 'RESET_ALL_DATA') {
        alert('Please type exactly "RESET_ALL_DATA" to confirm.');
        return;
    }
    
    if (confirm('CRITICAL ACTION: Are you absolutely sure you want to reset the entire system? This cannot be undone.')) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/reset_system.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({ confirm_text: text })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        });
    }
}
</script>

<?php require_once '../views/layouts/footer.php'; ?>
