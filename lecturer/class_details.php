<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
require_once '../controllers/StudentController.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$course_id) {
    header("Location: students.php");
    exit();
}

// Security: Check if lecturer is assigned to this course
$assign_check = $db->query("SELECT * FROM lecturer_courses WHERE lecturer_id = $user_id AND course_id = $course_id");
if($assign_check->num_rows === 0) {
    $page_title = "Access Denied";
    require_once '../views/layouts/header.php';
    echo '<div class="min-h-[60vh] flex flex-col items-center justify-center p-8 animate-fade-in">';
    echo '  <div class="bg-white dark:bg-gemini-card w-full max-w-md p-10 rounded-[2.5rem] shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-none border border-gray-100 dark:border-white/[0.05] text-center relative overflow-hidden group hover:shadow-[0_8px_40px_rgb(225,29,72,0.12)] transition-shadow duration-500">';
    echo '      <div class="absolute inset-0 bg-gradient-to-b from-rose-50/50 to-transparent dark:from-rose-500/5 opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>';
    echo '      <div class="w-24 h-24 bg-gray-50 dark:bg-white/[0.02] rounded-3xl mb-8 mx-auto flex items-center justify-center shadow-inner group-hover:scale-110 transition-transform duration-500">';
    echo '          <i class="fa-solid fa-lock text-4xl text-gray-300 dark:text-gray-600 group-hover:text-rose-500 transition-colors duration-300"></i>';
    echo '      </div>';
    echo '      <h3 class="text-2xl font-black text-gray-900 dark:text-white mb-3 tracking-tight">Access Denied</h3>';
    echo '      <p class="text-[13px] font-medium text-gray-500 dark:text-gray-400 leading-relaxed mb-8 max-w-[260px] mx-auto">You do not have the required permissions or assignments to access this class record.</p>';
    echo '      <a href="dashboard.php" class="inline-flex items-center justify-center bg-gray-900 dark:bg-white text-white dark:text-gray-900 px-8 py-3.5 rounded-2xl text-sm font-bold shadow-lg shadow-gray-200 dark:shadow-white/10 hover:bg-rose-500 dark:hover:bg-rose-500 hover:text-white transition-all duration-300 active:scale-95 group/btn gap-2">';
    echo '          <i class="fa-solid fa-arrow-left group-hover/btn:-translate-x-1 transition-transform"></i> Return to Dashboard';
    echo '      </a>';
    echo '  </div>';
    echo '</div>';
    require_once '../views/layouts/footer.php';
    exit();
}

// Fetch class/course info
$class_query = "SELECT c.*, f.faculty_name, sem.semester_number, u.name as lecturer_name 
                FROM courses c 
                LEFT JOIN faculties f ON c.faculty_id = f.id 
                LEFT JOIN semesters sem ON c.semester_id = sem.id 
                LEFT JOIN lecturer_courses lc ON c.id = lc.course_id
                LEFT JOIN users u ON lc.lecturer_id = u.id
                WHERE c.id = $course_id";
$class = $db->query($class_query)->fetch_assoc();

$page_title = $class['course_name'] . " - Manage Students";
require_once '../views/layouts/header.php';

// Fetch students of this class
$students_query = "SELECT * FROM students WHERE faculty_id = {$class['faculty_id']} AND semester_id = {$class['semester_id']} AND section = '{$class['section']}' ORDER BY name";
$students = $db->query($students_query)->fetch_all(MYSQLI_ASSOC);

$faculties = $db->query("SELECT * FROM faculties")->fetch_all(MYSQLI_ASSOC);
$semesters = $db->query("SELECT * FROM semesters")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div class="flex items-center gap-4">
        <a href="attendance.php?course_id=<?= $course_id ?>" class="w-10 h-10 rounded-xl bg-white dark:bg-gemini-card border border-gray-100 dark:border-white/[0.05] flex items-center justify-center text-gray-400 hover:text-brand-500 transition-all">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-[10px] font-black text-brand-500 uppercase tracking-widest"><?= htmlspecialchars($class['course_code']) ?></span>
                <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-gray-700"></span>
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest"><?= htmlspecialchars($class['section'] ?? 'N/A') ?></span>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($class['course_name']) ?></h2>
        </div>
    </div>
    <div class="flex items-center gap-2">
        <button onclick="openAddModal()" class="px-5 py-2.5 bg-brand-500 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex items-center gap-2">
            <i class="fa-solid fa-user-plus"></i> Add Student
        </button>
    </div>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2.5rem] border border-gray-100 dark:border-white/[0.05] shadow-sm overflow-hidden">
    <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/30">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Assigned Students</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50/50 dark:bg-white/[0.02] border-b border-gray-200/50 dark:border-white/[0.05]">
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest pl-8">Student Name</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest">ID</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest text-right pr-8">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                <?php if(empty($students)): ?>
                <tr><td colspan="3" class="p-10 text-center text-gray-400 text-sm">No students found in this class context.</td></tr>
                <?php endif; ?>
                <?php foreach($students as $s): ?>
                <tr class="group hover:bg-gray-50 dark:hover:bg-white/5 transition-all">
                    <td class="p-4 pl-8">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center font-bold text-[11px]">
                                <?= substr($s['name'], 0, 1) ?>
                            </div>
                            <span class="text-[13px] font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($s['name']) ?></span>
                        </div>
                    </td>
                    <td class="p-4 text-[12px] font-mono text-gray-500"><?= htmlspecialchars($s['student_id']) ?></td>
                    <td class="p-4 text-right pr-8">
                        <div class="flex items-center justify-end gap-2">
                            <button onclick='openEditModal(<?= json_encode($s) ?>)' class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-blue-50 text-gray-400 hover:text-blue-500 transition-all flex items-center justify-center">
                                <i class="fa-solid fa-pen text-[10px]"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="studentModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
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
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Student ID</label>
                    <input type="text" id="student_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Shift</label>
                    <select id="shift" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="morning">Morning</option>
                        <option value="afternoon">Afternoon</option>
                        <option value="evening">Evening</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Section</label>
                    <input type="text" id="section" value="<?= htmlspecialchars($class['section'] ?? '') ?>" readonly class="w-full px-4 py-3 bg-gray-200 dark:bg-white/5 border-none rounded-xl outline-none text-sm font-bold text-gray-500">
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
        document.getElementById('section').value = '<?= $class['section'] ?>';
        modal.classList.remove('hidden');
    }

    function openEditModal(student) {
        document.getElementById('modalTitle').innerText = 'Edit Student';
        document.getElementById('student_id_internal').value = student.id;
        document.getElementById('name').value = student.name;
        document.getElementById('student_id').value = student.student_id;
        document.getElementById('shift').value = student.shift;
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
            faculty_id: <?= $class['faculty_id'] ?>,
            semester_id: <?= $class['semester_id'] ?>,
            shift: document.getElementById('shift').value,
            section: '<?= $class['section'] ?>',
            email: '',
            phone: ''
        };

        fetch('../api/manage_students.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        }).then(res => res.json()).then(res => {
            if (res.success) location.reload();
            else alert(res.message);
        });
    });
</script>

<?php require_once '../views/layouts/footer.php'; ?>
