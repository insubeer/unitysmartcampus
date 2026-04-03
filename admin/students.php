<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
require_once '../controllers/CourseController.php';
AuthMiddleware::checkFolderAccess();

$page_title = "Students & Classes";
require_once '../views/layouts/header.php';

$db = (new Database())->conn;
$classes = $db->query("SELECT c.*, f.faculty_name, sem.semester_number, u.name as lecturer_name 
                      FROM classes c 
                      LEFT JOIN faculties f ON c.faculty_id = f.id 
                      LEFT JOIN semesters sem ON c.semester_id = sem.id 
                      LEFT JOIN lecturer_classes lc ON c.id = lc.class_id
                      LEFT JOIN users u ON lc.lecturer_id = u.id
                      ORDER BY c.class_name ASC")->fetch_all(MYSQLI_ASSOC);

$search = isset($_GET['search']) ? $db->real_escape_string($_GET['search']) : '';
if ($search) {
    $classes = array_filter($classes, function($c) use ($search) {
        return stripos($c['class_name'], $search) !== false || 
               stripos($c['faculty_name'], $search) !== false;
    });
}

$colors = ['blue', 'indigo', 'purple', 'emerald', 'teal', 'cyan', 'sky'];
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Classes Management</h2>
        <p class="text-sm text-gray-500">Select a class to manage students and view attendance reports.</p>
    </div>
    <div class="flex items-center gap-3 w-full md:w-auto">
        <form action="" method="GET" class="relative flex-1 md:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search classes..." 
                   class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-gemini-card border border-gray-100 dark:border-white/[0.05] rounded-xl text-sm outline-none focus:ring-2 focus:ring-brand-500/50 transition-all">
        </form>
        <a href="../api/export_students.php" class="px-6 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2 group">
            <i class="fa-solid fa-file-excel text-emerald-500 group-hover:scale-110 transition-transform"></i> Export List
        </a>
        <button onclick="openImportModal()" class="px-6 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2 group">
            <i class="fa-solid fa-file-import text-brand-500"></i> Bulk Import
        </button>
        <button onclick="window.location.href='manage_students.php'" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-users-gear"></i> Manage Students
        </button>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 animate-fade-in">
    <?php if(empty($classes)): ?>
        <div class="col-span-full p-20 text-center bg-white dark:bg-gemini-card rounded-3xl border border-dashed border-gray-200 dark:border-white/[0.05]">
            <i class="fa-solid fa-users-viewfinder text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
            <p class="text-[13px] font-medium text-gray-400">No classes found.</p>
        </div>
    <?php else: ?>
        <?php foreach($classes as $idx => $c): 
            $color = $colors[$idx % count($colors)];
            // Fetch student count for this class
            $st_count_query = "SELECT COUNT(*) FROM students WHERE class_id = {$c['id']} AND is_deleted = 0";
            $st_count = $db->query($st_count_query)->fetch_row()[0];
        ?>
        <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] p-6 shadow-sm border border-gray-100 dark:border-white/[0.05] relative group hover:shadow-xl hover:-translate-y-1 transition-all duration-500 overflow-hidden cursor-pointer" onclick="window.location.href='class_details.php?id=<?= $c['id'] ?>'">
            <div class="absolute -bottom-10 -left-10 w-32 h-32 bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/5 rounded-full blur-3xl group-hover:scale-150 transition-transform duration-700"></div>
            
            <div class="relative z-10">
                <div class="flex items-center justify-between mb-6">
                    <div class="px-3 py-1 bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/10 text-<?= $color ?>-600 dark:text-<?= $color ?>-400 rounded-lg text-[10px] font-black uppercase tracking-widest border border-<?= $color ?>-100 dark:border-<?= $color ?>-500/20">
                        Class Detail
                    </div>
                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                        Sem <?= htmlspecialchars($c['semester_number']) ?>
                    </div>
                </div>

                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2 group-hover:text-brand-500 transition-colors line-clamp-1"><?= htmlspecialchars($c['class_name']) ?></h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium mb-6"><?= htmlspecialchars($c['faculty_name']) ?></p>

                <div class="flex items-center gap-3 mb-6">
                    <div class="flex -space-x-2">
                        <div class="w-7 h-7 rounded-full bg-gray-100 dark:bg-white/10 border-2 border-white dark:border-gemini-card flex items-center justify-center text-[10px] font-bold text-gray-500">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div class="w-7 h-7 rounded-full bg-brand-100 dark:bg-brand-500/20 border-2 border-white dark:border-gemini-card flex items-center justify-center text-[10px] font-bold text-brand-500">
                            <?= $st_count ?>
                        </div>
                    </div>
                    <span class="text-[11px] font-bold text-gray-400 italic">Students Enrolled</span>
                </div>

                <div class="flex items-center gap-2 pt-4 border-t border-gray-100 dark:border-white/[0.05]">
                    <div class="w-8 h-8 rounded-lg bg-gray-50 dark:bg-white/5 flex items-center justify-center text-gray-400">
                        <i class="fa-solid fa-user-tie text-[10px]"></i>
                    </div>
                    <span class="text-[11px] font-medium text-gray-600 dark:text-gray-400 truncate"><?= htmlspecialchars($c['lecturer_name'] ?? 'No Lecturer') ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</div>

<!-- Import Modal -->
<div id="importModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-[2.5rem] shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-8 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/20 dark:bg-white/[0.01]">
            <div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white">Import Students</h3>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Upload CSV and set context</p>
            </div>
            <button onclick="closeImportModal()" class="w-10 h-10 rounded-full hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400 dark:text-gray-500 transition-all">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="importForm" class="p-8 space-y-5">
            <div class="space-y-2">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Class Context</label>
                <select name="class_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-white/5 border-transparent rounded-xl text-sm font-bold outline-none focus:bg-white transition-all">
                    <option value="" disabled selected>Select Class...</option>
                    <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="space-y-2">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">CSV File (Name, Student ID, Email, Phone)</label>
                <div class="relative group">
                    <input type="file" name="csv_file" accept=".csv" class="hidden" id="csv_file_input" onchange="updateFileName(this)">
                    <label for="csv_file_input" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-100 dark:border-white/10 rounded-3xl cursor-pointer hover:border-brand-500/50 hover:bg-brand-50/10 transition-all group-hover:scale-[0.99] active:scale-95">
                        <i class="fa-solid fa-cloud-arrow-up text-3xl text-gray-300 group-hover:text-brand-500 mb-2 transition-colors"></i>
                        <span id="file_name_display" class="text-xs font-bold text-gray-400 tracking-tight">Click to upload or drag & drop</span>
                        <span class="text-[9px] text-gray-400 mt-1 italic">Supports Name-only entries</span>
                    </label>
                </div>
            </div>

            <button type="submit" class="w-full py-4 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl font-bold tracking-tight shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center justify-center gap-3">
                <i class="fa-solid fa-file-import"></i> Process Import
            </button>
        </form>
    </div>
</div>

<script>
    function openImportModal() { document.getElementById('importModal').classList.remove('hidden'); }
    function closeImportModal() { document.getElementById('importModal').classList.add('hidden'); }
    function updateFileName(input) {
        document.getElementById('file_name_display').innerText = input.files[0] ? input.files[0].name : 'Click to upload or drag & drop';
    }

    document.getElementById('importForm').onsubmit = function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        // Explicity append CSRF token rather than relying on fetch headers,
        // because setting raw headers on fetch drops the multipart/form-data boundary.
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        formData.append('csrf_token', csrfToken);

        const btn = this.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Importing...';

        fetch('../api/import_students.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            alert(res.message);
            if (res.success) location.reload();
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    };
</script>
<?php require_once '../views/layouts/footer.php'; ?>
