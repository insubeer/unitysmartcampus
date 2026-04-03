<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
if (isset($_SESSION['role']) && $_SESSION['role'] === 'lecturer') {
    header("Location: lecturer/courses.php");
    exit();
}
AuthMiddleware::checkRole(['super_admin', 'admin']);

$page_title = "Courses";
require_once 'views/layouts/header.php';
require_once 'config/Database.php';
$db = (new Database())->conn;
$faculties = $db->query("SELECT * FROM faculties")->fetch_all(MYSQLI_ASSOC);
$semesters = $db->query("SELECT * FROM semesters")->fetch_all(MYSQLI_ASSOC);
$lecturers = $db->query("SELECT id, name FROM users WHERE role = 'lecturer' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<div class="flex flex-col md:flex-row gap-4 justify-between items-center mb-8">
    <div class="relative w-full md:w-[400px]">
        <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input type="text" placeholder="Search courses..." class="w-full pl-11 pr-5 py-3 bg-white dark:bg-gemini-card border border-gray-200/50 dark:border-white/[0.05] rounded-xl outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition-all text-[13px] font-medium text-gray-800 dark:text-white shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
    </div>
    
    <button onclick="openAddModal()" class="px-5 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-[13px] font-semibold shadow-[0_4px_15px_rgba(236,72,153,0.3)] dark:shadow-none transition-all active:scale-95 flex items-center justify-center gap-2">
        <i class="fa-solid fa-plus text-xs"></i> Add Course
    </button>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 animate-fade-in">
    <?php 
    require_once 'controllers/CourseController.php';
    $courseCtrl = new CourseController();
    $courses = $courseCtrl->getAllCourses();
    
    $colors = ['brand', 'emerald', 'blue', 'purple', 'orange', 'indigo', 'rose'];
    
    if (empty($courses)): ?>
        <div class="col-span-full p-20 text-center bg-white dark:bg-gemini-card rounded-2xl border border-dashed border-gray-200/50 dark:border-white/[0.05]">
            <i class="fa-solid fa-book-open text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
            <p class="text-[13px] font-medium text-gray-400">No courses registered yet.</p>
        </div>
    <?php else:
    foreach($courses as $idx => $course): 
        $color = $colors[$idx % count($colors)];
    ?>
    <div class="bg-white dark:bg-gemini-card rounded-[1.25rem] p-5 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-200/50 dark:border-white/[0.05] relative group hover:shadow-md dark:hover:border-white/10 transition-all duration-300">
            <button onclick='openAssignModal(<?= json_encode($course) ?>)' class="w-8 h-8 rounded-lg bg-white dark:bg-gemini-input border border-gray-200/50 dark:border-white/[0.05] text-gray-400 hover:text-brand-500 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors flex justify-center items-center" title="Assign Lecturer"><i class="fa-solid fa-user-plus text-[11px]"></i></button>
            <button onclick='openEditModal(<?= json_encode($course) ?>)' class="w-8 h-8 rounded-lg bg-white dark:bg-gemini-input border border-gray-200/50 dark:border-white/[0.05] text-gray-400 hover:text-blue-500 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors flex justify-center items-center"><i class="fa-solid fa-pen text-[11px]"></i></button>
            <button onclick="deleteCourse(<?= $course['id'] ?>)" class="w-8 h-8 rounded-lg bg-white dark:bg-gemini-input border border-gray-200/50 dark:border-white/[0.05] text-gray-400 hover:text-red-500 hover:bg-gray-50 dark:hover:bg-white/5 transition-colors flex justify-center items-center"><i class="fa-solid fa-trash text-[11px]"></i></button>
        </div>
        
        <div class="w-12 h-12 rounded-[0.8rem] bg-<?=$color?>-50 dark:bg-<?=$color?>-500/10 text-<?=$color?>-500 flex items-center justify-center text-lg mb-4 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-<?=$color?>-100/50 dark:border-<?=$color?>-500/20">
            <i class="fa-solid fa-book-open"></i>
        </div>
        
        <div class="mb-5 pr-12">
            <span class="px-2 py-0.5 bg-gray-50 border border-gray-200/50 dark:border-transparent dark:bg-white/[0.03] text-gray-500 dark:text-gray-400 rounded-md text-[9px] font-bold tracking-[0.15em] uppercase mb-2 inline-block"><?= $course['course_code'] ?></span>
            <h3 class="text-base font-semibold text-gray-900 dark:text-white leading-tight line-clamp-2"><?= $course['course_name'] ?></h3>
        </div>
        
        <div class="flex items-center gap-3 text-sm border-t border-gray-200/50 dark:border-white/[0.05] pt-4 mt-auto">
            <div class="flex items-center gap-2 text-gray-500">
                <i class="fa-solid fa-graduation-cap text-gray-400 text-[11px]"></i>
                <span class="text-[12px] font-medium truncate"><?= $course['faculty_name'] ?? 'General' ?></span>
            </div>
            <div class="flex items-center gap-2 text-gray-500 ml-auto bg-gray-50 dark:bg-white/[0.03] px-2.5 py-1 rounded-lg border border-gray-200/50 dark:border-transparent">
                <span class="text-[10px] font-bold tracking-[0.05em] uppercase text-gray-600 dark:text-gray-400">Sem <?= $course['semester_number'] ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>

<!-- Assign Lecturer Modal -->
<div id="assignModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-sm rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Assign Lecturer</h3>
            <button onclick="closeAssignModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="p-6 space-y-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Select a lecturer for <span id="assignCourseName" class="font-bold text-gray-900 dark:text-white"></span></p>
            <input type="hidden" id="assign_course_id">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Lecturer</label>
                <select id="lecturer_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <?php foreach($lecturers as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= $l['name'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeAssignModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button onclick="submitAssignment()" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex items-center gap-2">
                    <span id="assignBtnText">Assign</span>
                    <i class="fa-solid fa-circle-notch fa-spin hidden" id="assignSpinner"></i>
                </button>
            </div>
        </div>
    </div>
</div>
<div id="courseModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 id="modalTitle" class="text-xl font-bold text-gray-900 dark:text-white">Add New Course</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="courseForm" class="p-6 space-y-4">
            <input type="hidden" id="course_id_internal">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Course Name</label>
                <input type="text" id="course_name" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Course Code</label>
                <input type="text" id="course_code" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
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
            
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex items-center gap-2">
                    <span id="submitBtnText">Save Course</span>
                    <i class="fa-solid fa-circle-notch fa-spin hidden" id="submitSpinner"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('courseModal');
    const form = document.getElementById('courseForm');
    let currentAction = 'add';

    function openAddModal() {
        currentAction = 'add';
        document.getElementById('modalTitle').innerText = 'Add New Course';
        document.getElementById('submitBtnText').innerText = 'Save Course';
        form.reset();
        modal.classList.remove('hidden');
    }

    function openEditModal(course) {
        currentAction = 'update';
        document.getElementById('modalTitle').innerText = 'Edit Course';
        document.getElementById('submitBtnText').innerText = 'Update Course';
        document.getElementById('course_id_internal').value = course.id;
        document.getElementById('course_name').value = course.course_name;
        document.getElementById('course_code').value = course.course_code;
        document.getElementById('faculty_id').value = course.faculty_id;
        document.getElementById('semester_id').value = course.semester_id;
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
            id: document.getElementById('course_id_internal').value,
            course_name: document.getElementById('course_name').value,
            course_code: document.getElementById('course_code').value,
            faculty_id: document.getElementById('faculty_id').value,
            semester_id: document.getElementById('semester_id').value
        };

        fetch('api/manage_courses.php', {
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

    function deleteCourse(id) {
        if (confirm('Are you sure you want to delete this course? All related marks and schedules will be deleted!')) {
            fetch('api/manage_courses.php', {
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
    const assignModal = document.getElementById('assignModal');

    function openAssignModal(course) {
        document.getElementById('assignCourseName').innerText = course.course_name;
        document.getElementById('assign_course_id').value = course.id;
        assignModal.classList.remove('hidden');
    }

    function closeAssignModal() {
        assignModal.classList.add('hidden');
    }

    function submitAssignment() {
        const btnText = document.getElementById('assignBtnText');
        const spinner = document.getElementById('assignSpinner');
        btnText.classList.add('opacity-0');
        spinner.classList.remove('hidden');

        const data = {
            course_id: document.getElementById('assign_course_id').value,
            lecturer_id: document.getElementById('lecturer_id').value
        };

        fetch('api/manage_lecturer_courses.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                alert('Lecturer assigned successfully!');
                closeAssignModal();
            } else {
                alert('Error: ' + result.message);
            }
            btnText.classList.remove('opacity-0');
            spinner.classList.add('hidden');
        });
    }
</script>

<?php require_once 'views/layouts/footer.php'; ?>
