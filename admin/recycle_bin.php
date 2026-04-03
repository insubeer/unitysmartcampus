<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$page_title = "Recycle Bin";
require_once '../views/layouts/header.php';

$db = (new Database())->conn;

// Fetch counts for tabs
$counts = [
    'students' => $db->query("SELECT COUNT(*) FROM students WHERE is_deleted = 1")->fetch_row()[0],
    'courses' => $db->query("SELECT COUNT(*) FROM courses WHERE is_deleted = 1")->fetch_row()[0],
    'lecturers' => $db->query("SELECT COUNT(*) FROM users WHERE is_deleted = 1 AND role = 'lecturer'")->fetch_row()[0]
];

$active_tab = $_GET['tab'] ?? 'students';
?>

<div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Recycle Bin</h2>
        <p class="text-sm text-gray-500">Restore accidentally deleted records or permanently erase data.</p>
    </div>
    <div class="flex items-center gap-3">
        <div class="relative group">
            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm transition-colors group-focus-within:text-brand-500"></i>
            <input type="text" id="binSearch" placeholder="Search deleted records..." 
                   class="pl-11 pr-5 py-3 bg-white dark:bg-gemini-input border border-gray-100 dark:border-white/10 rounded-2xl text-sm font-medium outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500/50 transition-all w-64">
        </div>
        <button onclick="emptyBin('<?= $active_tab ?>')" class="px-6 py-3 bg-rose-500 hover:bg-rose-600 text-white rounded-2xl text-sm font-bold shadow-lg shadow-rose-200 dark:shadow-none transition-all flex items-center gap-2 active:scale-95">
            <i class="fa-solid fa-trash-can"></i> Empty <?= ucfirst($active_tab) ?> Bin
        </button>
    </div>
</div>

<!-- Tab Navigation -->
<div class="flex items-center gap-2 mb-6 p-1 bg-gray-100 dark:bg-white/5 rounded-2xl w-fit">
    <a href="?tab=students" class="px-6 py-2 rounded-xl text-sm font-bold transition-all <?= $active_tab === 'students' ? 'bg-white dark:bg-gemini-card text-brand-500 shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' ?>">
        Students <span class="ml-1.5 opacity-50 px-1.5 py-0.5 rounded-lg bg-gray-100 dark:bg-white/5 text-[10px]"><?= $counts['students'] ?></span>
    </a>
    <a href="?tab=courses" class="px-6 py-2 rounded-xl text-sm font-bold transition-all <?= $active_tab === 'courses' ? 'bg-white dark:bg-gemini-card text-brand-500 shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' ?>">
        Courses <span class="ml-1.5 opacity-50 px-1.5 py-0.5 rounded-lg bg-gray-100 dark:bg-white/5 text-[10px]"><?= $counts['courses'] ?></span>
    </a>
    <a href="?tab=lecturers" class="px-6 py-2 rounded-xl text-sm font-bold transition-all <?= $active_tab === 'lecturers' ? 'bg-white dark:bg-gemini-card text-brand-500 shadow-sm' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' ?>">
        Lecturers <span class="ml-1.5 opacity-50 px-1.5 py-0.5 rounded-lg bg-gray-100 dark:bg-white/5 text-[10px]"><?= $counts['lecturers'] ?></span>
    </a>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2rem] border border-gray-200/50 dark:border-white/[0.05] overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/50 dark:bg-white/[0.02]">
                    <th class="px-6 py-4 text-[11px] font-black text-gray-400 uppercase tracking-widest">Details</th>
                    <th class="px-6 py-4 text-[11px] font-black text-gray-400 uppercase tracking-widest">Deleted On</th>
                    <th class="px-6 py-4 text-[11px] font-black text-gray-400 uppercase tracking-widest text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/[0.02]">
                <?php
                $items = [];
                if ($active_tab === 'students') {
                    $items = $db->query("SELECT id, name as title, student_id as subtitle, deleted_at FROM students WHERE is_deleted = 1 ORDER BY deleted_at DESC")->fetch_all(MYSQLI_ASSOC);
                    $api_path = 'manage_students.php';
                } elseif ($active_tab === 'courses') {
                    $items = $db->query("SELECT id, course_name as title, course_code as subtitle, deleted_at FROM courses WHERE is_deleted = 1 ORDER BY deleted_at DESC")->fetch_all(MYSQLI_ASSOC);
                    $api_path = 'manage_courses.php';
                } else {
                    $items = $db->query("SELECT id, name as title, email as subtitle, deleted_at FROM users WHERE is_deleted = 1 AND role = 'lecturer' ORDER BY deleted_at DESC")->fetch_all(MYSQLI_ASSOC);
                    $api_path = 'manage_users.php';
                }

                if (empty($items)): ?>
                    <tr>
                        <td colspan="3" class="px-6 py-20 text-center">
                            <div class="flex flex-col items-center gap-3 opacity-20">
                                <i class="fa-solid fa-box-open text-5xl"></i>
                                <p class="text-sm font-bold">This bin is empty</p>
                            </div>
                        </td>
                    </tr>
                <?php else: 
                    foreach ($items as $item): ?>
                    <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($item['title']) ?></div>
                            <div class="text-[10px] text-gray-500 uppercase tracking-tighter"><?= htmlspecialchars($item['subtitle']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            <?= date('M j, Y H:i', strtotime($item['deleted_at'])) ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                                <button onclick="handleAction('restore', <?= $item['id'] ?>, '<?= $api_path ?>')" class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center hover:scale-110 active:scale-95 transition-all">
                                    <i class="fa-solid fa-rotate-left text-xs"></i>
                                </button>
                                <button onclick="handleAction('permanent_delete', <?= $item['id'] ?>, '<?= $api_path ?>')" class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center hover:scale-110 active:scale-95 transition-all">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Live Search Logic
document.getElementById('binSearch').addEventListener('input', function(e) {
    const term = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('tbody tr');
    let found = false;

    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        if (text.includes(term)) {
            row.style.display = '';
            found = true;
        } else {
            row.style.display = 'none';
        }
    });

    // Handle empty state visual if needed
});
async function handleAction(action, id, api) {
    const verb = action === 'restore' ? 'restore' : 'permanently delete';
    if (!confirm(`Are you sure you want to ${verb} this record?`)) return;

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const response = await fetch(`../api/${api}`, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({ action, id })
        });
        const data = await response.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Operation failed');
        }
    } catch (e) {
        alert('Network error');
    }
}

async function emptyBin(tab) {
    if (!confirm(`WARNING: This will PERMANENTLY erase all ${tab} in the recycling bin. This action cannot be undone. Proceed?`)) return;

    let api = '';
    if (tab === 'students') api = 'manage_students.php';
    else if (tab === 'courses') api = 'manage_courses.php';
    else api = 'manage_users.php';

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const response = await fetch(`../api/${api}`, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({ action: 'empty_bin' })
        });
        const data = await response.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Operation failed');
        }
    } catch (e) {
        alert('Network error');
    }
}
</script>

<?php require_once '../views/layouts/footer.php'; ?>
