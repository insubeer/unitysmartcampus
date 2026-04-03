<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
require_once '../controllers/StudentController.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$studentCtrl = new StudentController();

$page_title = "Manage All Students";
require_once '../views/layouts/header.php';

$search = isset($_GET['search']) ? $db->real_escape_string($_GET['search']) : '';
$show_deleted = isset($_GET['view']) && $_GET['view'] === 'deleted';
$students = $studentCtrl->getAllStudents($show_deleted);

if ($search) {
    $students = array_filter($students, function($s) use ($search) {
        return stripos($s['name'], $search) !== false || 
               stripos($s['student_id'], $search) !== false ||
               stripos($s['faculty_name'], $search) !== false;
    });
}

$faculties = $db->query("SELECT * FROM faculties WHERE is_deleted = 0")->fetch_all(MYSQLI_ASSOC);
$semesters = $db->query("SELECT * FROM semesters")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Global Student Management</h2>
        <p class="text-sm text-gray-500">View and manage all registered students across the university.</p>
    </div>
    <div class="flex items-center gap-3 w-full md:w-auto">
        <?php if($show_deleted): ?>
            <a href="manage_students.php" class="px-6 py-2.5 bg-white dark:bg-white/5 border border-gray-100 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Active
            </a>
        <?php else: ?>
            <button onclick="fullWipe()" class="px-6 py-2.5 bg-rose-500 hover:bg-rose-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-rose-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2 shrink-0">
                <i class="fa-solid fa-fire"></i> Wipe Database
            </button>
            <button id="bulkDeleteBtn" onclick="bulkDelete()" class="px-6 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-amber-200 dark:shadow-none transition-all active:scale-95 hidden items-center gap-2 shrink-0">
                <i class="fa-solid fa-trash-sweep"></i> Delete Selected
            </button>
            <a href="?view=deleted" class="px-6 py-2.5 bg-white dark:bg-white/5 border border-gray-100 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2 group">
                <i class="fa-solid fa-trash-clock"></i> Recycle Bin
            </a>
            <form action="" method="GET" class="relative flex-1 md:w-64">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search students..." 
                       class="w-full pl-10 pr-4 py-2.5 bg-white dark:bg-gemini-card border border-gray-100 dark:border-white/[0.05] rounded-xl text-sm outline-none focus:ring-2 focus:ring-brand-500/50 transition-all">
            </form>
            <button onclick="openAddModal()" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2 shrink-0">
                <i class="fa-solid fa-plus"></i> Add Student
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-fade-in">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50/20 dark:bg-white/[0.01] border-b border-gray-100 dark:border-white/[0.05]">
                    <th class="p-6 pl-10 w-10">
                        <input type="checkbox" id="selectAll" onclick="toggleAll(this)" class="w-4 h-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    </th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">Student</th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">ID / Email</th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">Faculty</th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest">Academic Context</th>
                    <th class="p-6 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                <?php if(empty($students)): ?>
                <tr>
                    <td colspan="5" class="p-20 text-center">
                        <div class="flex flex-col items-center gap-3">
                            <i class="fa-solid fa-users-viewfinder text-5xl text-gray-200 dark:text-gray-800"></i>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">No Students Found</p>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach($students as $s): ?>
                    <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-all">
                        <td class="p-6 pl-10">
                            <input type="checkbox" name="student_ids[]" value="<?= $s['id'] ?>" onclick="updateBulkUI()" class="student-checkbox w-4 h-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-brand-50/50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center font-bold text-sm ring-1 ring-brand-100 dark:ring-brand-500/20">
                                    <?= substr($s['name'] ?? 'S', 0, 1) ?>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($s['name']) ?></p>
                                    <p class="text-[10px] text-gray-400 font-medium"><?= htmlspecialchars($s['phone'] ?: 'No Phone') ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="p-6">
                            <p class="text-[12px] font-mono font-bold text-gray-700 dark:text-gray-300"><?= htmlspecialchars($s['student_id']) ?></p>
                            <p class="text-[11px] text-gray-400"><?= htmlspecialchars($s['email'] ?: 'No Email') ?></p>
                        </td>
                        <td class="p-6">
                            <span class="px-3 py-1 bg-gray-50 dark:bg-white/5 rounded-lg text-[10px] font-bold text-gray-500 uppercase tracking-tight"><?= htmlspecialchars($s['faculty_name']) ?></span>
                        </td>
                        <td class="p-6">
                            <div class="flex flex-col gap-1">
                                <span class="text-[11px] font-bold text-gray-600 dark:text-gray-400">Semester <?= $s['semester_number'] ?></span>
                                <div class="flex items-center gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[9px] font-black text-gray-400 uppercase capitalize"><?= htmlspecialchars($s['shift']) ?></span>
                                </div>
                                </div>
                            </div>
                        </td>
                        <td class="p-6">
                            <div class="flex justify-center gap-2">
                                <?php if($show_deleted): ?>
                                    <button onclick="restoreStudent(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name']) ?>')" class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 hover:bg-emerald-100 transition-all flex items-center justify-center" title="Restore">
                                        <i class="fa-solid fa-trash-can-arrow-up text-sm"></i>
                                    </button>
                                    <button onclick="permanentDeleteStudent(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name']) ?>')" class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-600 hover:bg-rose-100 transition-all flex items-center justify-center" title="Delete Permanently">
                                        <i class="fa-solid fa-skull-crossbones text-sm"></i>
                                    </button>
                                <?php else: ?>
                                    <button onclick='openEditModal(<?= json_encode($s) ?>)' class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-blue-50 dark:hover:bg-blue-500/10 text-gray-400 hover:text-blue-500 transition-all flex items-center justify-center">
                                        <i class="fa-solid fa-pen text-sm"></i>
                                    </button>
                                    <button onclick="deleteStudent(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name']) ?>')" class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-red-50 dark:hover:bg-red-500/10 text-gray-400 hover:text-red-500 transition-all flex items-center justify-center">
                                        <i class="fa-solid fa-trash-can text-sm"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Logic -->
<div id="studentModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-[2.5rem] shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-8 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/20 dark:bg-white/[0.01]">
            <h3 id="modalTitle" class="text-xl font-bold text-gray-900 dark:text-white">Add New Student</h3>
            <button onclick="closeModal()" class="w-10 h-10 rounded-full hover:bg-gray-100 dark:hover:bg-white/5 text-gray-400 dark:text-gray-500 transition-all">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form id="studentForm" class="p-8 space-y-4">
            <input type="hidden" id="student_id_internal">
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Student Name</label>
                    <input type="text" id="name" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Student ID</label>
                    <input type="text" id="student_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Assign to Class</label>
                <select id="class_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="" disabled selected>Select Class --</option>
                    <?php 
                    $classes_dropdown = $db->query("SELECT id, class_name FROM classes ORDER BY class_name ASC")->fetch_all(MYSQLI_ASSOC);
                    foreach($classes_dropdown as $c): 
                    ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Email</label>
                    <input type="email" id="email" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Phone</label>
                    <input type="text" id="phone" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
            </div>
            
            <div class="pt-6 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-10 py-4 bg-brand-500 text-white rounded-2xl font-bold shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all active:scale-95">Save Student Details</button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('studentModal');
    const form = document.getElementById('studentForm');

    function openAddModal() {
        document.getElementById('modalTitle').innerText = 'Add New Student';
        document.getElementById('student_id_internal').value = '';
        form.reset();
        modal.classList.remove('hidden');
    }

    function openEditModal(s) {
        document.getElementById('modalTitle').innerText = 'Edit Student';
        document.getElementById('student_id_internal').value = s.id;
        document.getElementById('name').value = s.name;
        document.getElementById('student_id').value = s.student_id;
        document.getElementById('class_id').value = s.class_id || '';
        document.getElementById('email').value = s.email || '';
        document.getElementById('phone').value = s.phone || '';
        modal.classList.remove('hidden');
    }

    function closeModal() { modal.classList.add('hidden'); }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('student_id_internal').value;
        const data = {
            action: id ? 'update' : 'add',
            id: id,
            name: document.getElementById('name').value,
            student_id: document.getElementById('student_id').value,
            class_id: document.getElementById('class_id').value,
            email: document.getElementById('email').value,
            phone: document.getElementById('phone').value
        };

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_students.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(data)
        }).then(res => res.json()).then(res => {
            if (res.success) location.reload();
            else alert(res.message);
        });
    });

    function deleteStudent(id, name) {
        if (confirm(`Move "${name}" to recycle bin?`)) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_students.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ action: 'delete', id: id })
            }).then(res => res.json()).then(res => {
                if (res.success) location.reload();
                else alert(res.message);
            });
        }
    }

    function restoreStudent(id, name) {
        if (confirm(`Restore student "${name}"?`)) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_students.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ action: 'restore', id: id })
            }).then(res => res.json()).then(res => {
                if (res.success) location.reload();
                else alert(res.message);
            });
        }
    }

    function permanentDeleteStudent(id, name) {
        if (confirm(`CRITICAL: Permanently delete student "${name}"? This will erase all their academic records forever.`)) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_students.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ action: 'permanent_delete', id: id })
            }).then(res => res.json()).then(res => {
                if (res.success) location.reload();
                else alert(res.message);
            });
        }
    }

    function toggleAll(master) {
        document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = master.checked);
        updateBulkUI();
    }

    function updateBulkUI() {
        const selected = document.querySelectorAll('.student-checkbox:checked').length;
        const btn = document.getElementById('bulkDeleteBtn');
        if (selected > 0) {
            btn.classList.remove('hidden');
            btn.classList.add('flex');
            btn.innerHTML = `<i class="fa-solid fa-trash-sweep"></i> Delete ${selected} Selected`;
        } else {
            btn.classList.add('hidden');
            btn.classList.remove('flex');
        }
    }

    function bulkDelete() {
        const ids = Array.from(document.querySelectorAll('.student-checkbox:checked')).map(cb => cb.value);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        if (confirm(`Move ${ids.length} students to recycle bin?`)) {
            fetch('../api/manage_students.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ action: 'bulk_delete', ids: ids })
            }).then(res => res.json()).then(res => {
                if (res.success) location.reload();
                else alert(res.message);
            });
        }
    }

    function fullWipe() {
        const code = Math.floor(1000 + Math.random() * 9000);
        const input = prompt(`CRITICAL ACTION: This will erase ALL students, schedules, attendance and marks.\n\nTo confirm, type the security code: ${code}`);
        if (input === code.toString()) {
            if (confirm("FINAL WARNING: This action cannot be undone. Are you absolutely sure?")) {
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                fetch('../api/manage_students.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({ action: 'full_wipe' })
                }).then(res => res.json()).then(res => {
                    if (res.success) {
                        alert("Database wiped successfully. The system is now clean.");
                        location.reload();
                    } else {
                        alert(res.message);
                    }
                });
            }
        }
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
