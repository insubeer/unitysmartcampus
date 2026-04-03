<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
require_once '../controllers/StudentController.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$class_id) {
    header("Location: classes.php");
    exit();
}

// Fetch class info
$class_query = "SELECT c.*, f.faculty_name, sem.semester_number 
                FROM classes c 
                LEFT JOIN faculties f ON c.faculty_id = f.id 
                LEFT JOIN semesters sem ON c.semester_id = sem.id 
                WHERE c.id = $class_id";
$class = $db->query($class_query)->fetch_assoc();

if (!$class) {
    header("Location: classes.php");
    exit();
}

$page_title = $class['class_name'] . " - Class Details";
require_once '../views/layouts/header.php';

// Fetch students of this class
$students_query = "SELECT * FROM students WHERE class_id = $class_id AND is_deleted = 0 ORDER BY name";
$students = $db->query($students_query)->fetch_all(MYSQLI_ASSOC);

// Faculty & Semesters for modals
$faculties = $db->query("SELECT * FROM faculties WHERE is_deleted = 0")->fetch_all(MYSQLI_ASSOC);
$semesters = $db->query("SELECT * FROM semesters")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div class="flex items-center gap-4">
        <a href="classes.php" class="w-10 h-10 rounded-xl bg-white dark:bg-gemini-card border border-gray-100 dark:border-white/[0.05] flex items-center justify-center text-gray-400 hover:text-brand-500 transition-all">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-[10px] font-black text-brand-500 uppercase tracking-widest">CLASS</span>
                <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-gray-700"></span>
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest"><?= htmlspecialchars($class['shift_type'] ?? 'N/A') ?></span>
                <span class="px-2 py-0.5 bg-gray-50 dark:bg-white/5 rounded text-[9px] font-bold text-gray-500 uppercase ml-2">Semester <?= $class['semester_number'] ?></span>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($class['class_name']) ?></h2>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <button onclick="openAddModal()" class="px-5 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold hover:bg-gray-50 transition-all flex items-center gap-2">
            <i class="fa-solid fa-user-plus text-brand-500"></i> Add Student
        </button>
        <a href="attendance.php?class_id=<?= $class_id ?>" class="px-5 py-2.5 bg-brand-500 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex items-center gap-2">
            <i class="fa-solid fa-calendar-check"></i> Take Attendance
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
    <!-- Stats Sidebar -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Class Overview</h3>
            <div class="space-y-4">
                <div class="flex justify-between items-center p-3 rounded-2xl bg-gray-50 dark:bg-white/5">
                    <span class="text-xs text-gray-500">Total Students</span>
                    <span class="text-xs font-black text-gray-900 dark:text-white"><?= count($students) ?></span>
                </div>
                <div class="flex justify-between items-center p-3 rounded-2xl bg-gray-50 dark:bg-white/5">
                    <span class="text-xs text-gray-500">Shift</span>
                    <span class="text-xs font-black text-brand-500 uppercase"><?= htmlspecialchars($class['shift_type'] ?? 'None') ?></span>
                </div>
                <div class="flex justify-between items-center p-3 rounded-2xl bg-gray-50 dark:bg-white/5">
                    <span class="text-xs text-gray-500">Faculty</span>
                    <span class="text-xs font-black text-gray-900 dark:text-white truncate max-w-[100px]"><?= htmlspecialchars($class['faculty_name']) ?></span>
                </div>
            </div>
        </div>

        <!-- Absence Alerts Box -->
        <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm relative overflow-hidden">
            <div class="absolute top-0 right-0 p-3 opacity-10"><i class="fa-solid fa-triangle-exclamation text-4xl text-amber-500"></i></div>
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Critical Absences</h3>
            <p class="text-[10px] text-gray-400 mb-4 font-medium uppercase tracking-tighter">Students with 5+ absences</p>
            <div class="space-y-3">
                <?php
                // Fetch students with more than 5 absences in THIS specific class across ALL subjects
                $absent_query = "SELECT s.name, COUNT(*) as absences 
                                FROM attendance a 
                                JOIN students s ON a.student_id = s.id 
                                WHERE a.class_id = $class_id AND a.status = 'A' 
                                GROUP BY a.student_id 
                                HAVING absences >= 5
                                ORDER BY absences DESC LIMIT 5";
                $alerts = $db->query($absent_query)->fetch_all(MYSQLI_ASSOC);
                
                if (empty($alerts)): ?>
                    <div class="py-4 text-center">
                        <i class="fa-solid fa-circle-check text-emerald-500/20 text-3xl mb-2"></i>
                        <p class="text-[11px] text-gray-400 italic">No critical absences yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($alerts as $alert): ?>
                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl border border-amber-100 dark:border-amber-500/20 bg-amber-50/30">
                        <span class="text-[11px] font-bold text-gray-700 dark:text-gray-300 truncate"><?= htmlspecialchars($alert['name']) ?></span>
                        <span class="px-1.5 py-0.5 rounded-lg bg-red-500 text-white text-[9px] font-black"><?= $alert['absences'] ?> ABS</span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="lg:col-span-3">
        <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] border border-gray-100 dark:border-white/[0.05] shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/30">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Students List</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50/50 dark:bg-white/[0.02] border-b border-gray-200/50 dark:border-white/[0.05]">
                            <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest pl-8">Student Name</th>
                            <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest">ID</th>
                            <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center">Total Absences</th>
                            <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest text-right pr-8">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                        <?php if(empty($students)): ?>
                        <tr><td colspan="4" class="p-10 text-center text-gray-400 text-sm">No students in this class.</td></tr>
                        <?php endif; ?>
                        <?php foreach($students as $s): 
                             // Get aggregate absences for this student in this class
                             $abs_res = $db->query("SELECT COUNT(*) FROM attendance WHERE student_id = {$s['id']} AND class_id = $class_id AND status = 'A'")->fetch_row()[0];
                        ?>
                        <tr class="group hover:bg-gray-50 dark:hover:bg-white/5 transition-all">
                            <td class="p-4 pl-8">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center font-bold text-[11px] ring-1 ring-brand-100/50">
                                        <?= substr($s['name'], 0, 1) ?>
                                    </div>
                                    <span class="text-[13px] font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($s['name']) ?></span>
                                </div>
                            </td>
                            <td class="p-4 text-[12px] font-mono text-gray-500"><?= htmlspecialchars($s['student_id']) ?></td>
                            <td class="p-4 text-center">
                                <span class="px-2 py-0.5 rounded-md <?= $abs_res > 5 ? 'bg-red-50 text-red-500' : 'bg-gray-50 text-gray-500' ?> text-[10px] font-black"><?= $abs_res ?></span>
                            </td>
                            <td class="p-4 text-right pr-8">
                                <div class="flex items-center justify-end gap-2">
                                    <button onclick='openEditModal(<?= json_encode($s) ?>)' class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-blue-50 text-gray-400 hover:text-blue-500 transition-all flex items-center justify-center">
                                        <i class="fa-solid fa-pen text-[10px]"></i>
                                    </button>
                                    <button onclick="deleteStudent(<?= $s['id'] ?>)" class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-red-50 text-gray-400 hover:text-red-500 transition-all flex items-center justify-center">
                                        <i class="fa-solid fa-trash text-[10px]"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="p-4 bg-gray-50/50 dark:bg-white/5 border-t border-gray-100 dark:border-white/5 text-center">
                <a href="attendance.php?class_id=<?= $class_id ?>" class="text-[11px] font-black text-brand-500 uppercase tracking-widest hover:underline">Manage All Attendance</a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Logic Same as Students Page but restricted to this class context -->
<div id="studentModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 id="modalTitle" class="text-xl font-bold text-gray-900 dark:text-white">Add Student</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="studentForm" class="p-6 space-y-4">
            <input type="hidden" id="student_id_internal">
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Student Name</label>
                    <input type="text" id="name" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Student ID (Optional)</label>
                    <input type="text" id="student_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium" placeholder="Auto-generated if empty">
                </div>
            </div>
            <!-- Auto-filled based on class context but hidden/disabled -->
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Faculty</label>
                    <input type="text" value="<?= htmlspecialchars($class['faculty_name']) ?>" readonly class="w-full px-4 py-3 bg-gray-100 dark:bg-white/5 border-none rounded-xl outline-none text-sm font-bold text-gray-500">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Semester</label>
                    <input type="text" value="Semester <?= $class['semester_number'] ?>" readonly class="w-full px-4 py-3 bg-gray-100 dark:bg-white/5 border-none rounded-xl outline-none text-sm font-bold text-gray-500">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Shift</label>
                    <input type="text" id="shift_display" value="<?= ucfirst($class['shift_type']) ?>" readonly class="w-full px-4 py-3 bg-gray-100 dark:bg-white/5 border-none rounded-xl outline-none text-sm font-bold text-gray-500">
                    <input type="hidden" id="shift" value="<?= $class['shift_type'] ?>">
                </div>
            </div>
            
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all">Save Student</button>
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
        document.getElementById('shift_display').value = '<?= ucfirst($class['shift_type']) ?>';
        document.getElementById('shift').value = '<?= $class['shift_type'] ?>';
        modal.classList.remove('hidden');
    }

    function openEditModal(student) {
        document.getElementById('modalTitle').innerText = 'Edit Student';
        document.getElementById('student_id_internal').value = student.id;
        document.getElementById('name').value = student.name;
        document.getElementById('student_id').value = student.student_id;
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
            class_id: <?= $class_id ?>,
            faculty_id: <?= $class['faculty_id'] ?>,
            semester_id: <?= $class['semester_id'] ?>,
            shift: '<?= $class['shift_type'] ?>',
            section: 'S1', // Fixed as per general class addition
            email: '',
            phone: ''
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

    function deleteStudent(id) {
        if (confirm('Delete student and history?')) {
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
</script>

<?php require_once '../views/layouts/footer.php'; ?>
