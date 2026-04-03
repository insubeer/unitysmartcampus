<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
if (isset($_SESSION['role']) && $_SESSION['role'] === 'lecturer') {
    header("Location: lecturer/students.php");
    exit();
}
AuthMiddleware::checkRole(['super_admin', 'admin']);

$page_title = "Students";
require_once 'views/layouts/header.php';
require_once 'config/Database.php';
$db = (new Database())->conn;
$faculties = $db->query("SELECT * FROM faculties")->fetch_all(MYSQLI_ASSOC);
$semesters = $db->query("SELECT * FROM semesters")->fetch_all(MYSQLI_ASSOC);
?>

<div class="flex flex-col md:flex-row gap-4 justify-between items-center mb-8">
    <div class="relative w-full md:w-[400px]">
        <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input type="text" placeholder="Search students by name or ID..." class="w-full pl-11 pr-5 py-3 bg-white dark:bg-gemini-card border border-gray-200/50 dark:border-white/[0.05] rounded-xl outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition-all text-[13px] font-medium text-gray-800 dark:text-white shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
    </div>
    
    <div class="flex items-center gap-3 w-full md:w-auto">
        <button class="px-5 py-3 bg-white dark:bg-white/[0.02] border border-gray-200/50 dark:border-white/[0.05] hover:bg-gray-50 dark:hover:bg-white/[0.05] text-gray-700 dark:text-gray-200 rounded-xl text-[13px] font-semibold transition-all shadow-[0_2px_10px_rgba(0,0,0,0.02)] flex items-center justify-center gap-2">
            <i class="fa-solid fa-file-import text-blue-500"></i> Import
        </button>
        <button onclick="openAddModal()" class="px-5 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-[13px] font-semibold shadow-[0_4px_15px_rgba(236,72,153,0.3)] dark:shadow-none transition-all active:scale-95 flex items-center justify-center gap-2">
            <i class="fa-solid fa-plus text-xs"></i> Add Student
        </button>
    </div>
</div>

<div class="bg-white dark:bg-gemini-card rounded-2xl shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-200/50 dark:border-white/[0.05] overflow-hidden animate-fade-in flex flex-col">
    <div class="overflow-x-auto w-full">
        <table class="w-full text-left border-collapse min-w-[800px]">
            <thead>
                <tr class="bg-gray-50/50 dark:bg-white/[0.02] border-b border-gray-200/50 dark:border-white/[0.05]">
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.2em] pl-6 w-[35%]">Student</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.2em]">ID</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.2em]">Type</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.2em]">Shift</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.2em]">Section</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.2em] text-right pr-6">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                <?php 
                require_once 'controllers/StudentController.php';
                $studentCtrl = new StudentController();
                $students = $studentCtrl->getAllStudents();

                if (empty($students)): ?>
                    <tr>
                        <td colspan="6" class="p-16 text-center">
                            <i class="fa-solid fa-users-slash text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
                            <p class="text-[13px] font-medium text-gray-500">No students found matching your criteria.</p>
                        </td>
                    </tr>
                <?php else:
                foreach($students as $student): ?>
                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors duration-200">
                    <td class="p-4 pl-6">
                        <div class="flex items-center gap-3.5">
                            <div class="w-9 h-9 rounded-full bg-brand-50 dark:bg-brand-500/10 text-brand-500 border border-brand-100/50 dark:border-brand-500/20 flex items-center justify-center font-bold text-[13px]">
                                <?= substr($student['name'], 0, 1) ?>
                            </div>
                            <div>
                                <p class="text-[13px] font-semibold text-gray-900 dark:text-white mb-0.5 leading-none"><?= $student['name'] ?></p>
                                <p class="text-[10px] font-medium text-gray-400 uppercase tracking-[0.1em]"><?= $student['faculty_name'] ?? 'General' ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="p-4 text-[13px] font-medium text-gray-600 dark:text-gray-400"><?= $student['student_id'] ?></td>
                    <td class="p-4">
                        <span class="inline-flex items-center px-2 py-1 bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400 text-[10px] font-bold uppercase tracking-[0.15em] rounded-md border border-emerald-100/50 dark:border-emerald-500/20">Sem <?= $student['semester_number'] ?></span>
                    </td>
                    <td class="p-4 text-[13px] font-medium text-gray-600 dark:text-gray-400"><?= ucfirst($student['shift']) ?></td>
                    <td class="p-4 text-[13px] font-medium text-gray-600 dark:text-gray-400"><?= $student['section'] ?></td>
                    <td class="p-4 pr-6 text-right">
                        <div class="flex items-center justify-end gap-1.5 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                            <button onclick='openEditModal(<?= json_encode($student) ?>)' class="w-8 h-8 rounded-lg text-gray-400 hover:text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-500/10 transition-colors flex items-center justify-center">
                                <i class="fa-solid fa-pen text-[13px]"></i>
                            </button>
                            <button onclick="deleteStudent(<?= $student['id'] ?>)" class="w-8 h-8 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors flex items-center justify-center">
                                <i class="fa-solid fa-trash text-[13px]"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="p-4 border-t border-gray-200/50 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/50 dark:bg-[#18191a]/30 mt-auto">
        <p class="text-[11px] font-medium text-gray-500">Showing 1 to 6 of 1,248 entries</p>
        <div class="flex items-center gap-1 text-[13px]">
            <button class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-brand-500 hover:bg-gray-100 dark:hover:bg-white/[0.05] disabled:opacity-50 transition-colors"><i class="fa-solid fa-chevron-left text-[11px]"></i></button>
            <button class="w-8 h-8 rounded-lg bg-brand-500 text-white font-semibold shadow-sm">1</button>
            <button class="w-8 h-8 rounded-lg text-gray-600 dark:text-gray-400 font-medium hover:bg-gray-100 dark:hover:bg-white/[0.05] transition-colors">2</button>
            <button class="w-8 h-8 rounded-lg text-gray-600 dark:text-gray-400 font-medium hover:bg-gray-100 dark:hover:bg-white/[0.05] transition-colors">3</button>
            <button class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-brand-500 hover:bg-gray-100 dark:hover:bg-white/[0.05] transition-colors"><i class="fa-solid fa-chevron-right text-[11px]"></i></button>
        </div>
    </div>
</div>

<!-- Add/Edit Student Modal -->
<div id="studentModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 id="modalTitle" class="text-xl font-bold text-gray-900 dark:text-white">Add New Student</h3>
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
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Student ID (Official)</label>
                    <input type="text" id="student_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Faculty</label>
                    <select id="faculty_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <?php foreach($faculties as $f): ?>
                            <option value="<?= $f['id'] ?>"><?= $f['faculty_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Semester</label>
                    <select id="semester_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <?php foreach($semesters as $s): ?>
                            <option value="<?= $s['id'] ?>">Semester <?= $s['semester_number'] ?></option>
                        <?php endforeach; ?>
                    </select>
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
                    <select id="section" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="S1">S1</option>
                        <option value="S2">S2</option>
                    </select>
                </div>
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Email (Optional)</label>
                <input type="email" id="email" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex items-center gap-2">
                    <span id="submitBtnText">Save Student</span>
                    <i class="fa-solid fa-circle-notch fa-spin hidden" id="submitSpinner"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('studentModal');
    const form = document.getElementById('studentForm');
    let currentAction = 'add';

    function openAddModal() {
        currentAction = 'add';
        document.getElementById('modalTitle').innerText = 'Add New Student';
        document.getElementById('submitBtnText').innerText = 'Save Student';
        form.reset();
        modal.classList.remove('hidden');
    }

    function openEditModal(student) {
        currentAction = 'update';
        document.getElementById('modalTitle').innerText = 'Edit Student';
        document.getElementById('submitBtnText').innerText = 'Update Student';
        document.getElementById('student_id_internal').value = student.id;
        document.getElementById('name').value = student.name;
        document.getElementById('student_id').value = student.student_id;
        document.getElementById('faculty_id').value = student.faculty_id;
        document.getElementById('semester_id').value = student.semester_id;
        document.getElementById('shift').value = student.shift;
        document.getElementById('section').value = student.section;
        document.getElementById('email').value = student.email || '';
        modal.classList.remove('hidden');
    }

    function closeModal() {
        modal.classList.add('hidden');
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const btnText = document.getElementById('submitBtnText');
        const spinner = document.getElementById('submitSpinner');
        
        btnText.classList.add('opacity-0');
        spinner.classList.remove('hidden');
        
        const data = {
            action: currentAction,
            id: document.getElementById('student_id_internal').value,
            name: document.getElementById('name').value,
            student_id: document.getElementById('student_id').value,
            faculty_id: document.getElementById('faculty_id').value,
            semester_id: document.getElementById('semester_id').value,
            shift: document.getElementById('shift').value,
            section: document.getElementById('section').value,
            email: document.getElementById('email').value,
            phone: '' // Default blank for now
        };

        fetch('api/manage_students.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                location.reload();
            } else {
                alert('Error: ' + result.message);
                btnText.classList.remove('opacity-0');
                spinner.classList.add('hidden');
            }
        });
    });

    function deleteStudent(id) {
        if (confirm('Are you sure you want to delete this student? All attendance and marks history will be lost!')) {
            fetch('api/manage_students.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id: id })
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
    }
</script>

<?php require_once 'views/layouts/footer.php'; ?>
