<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
require_once '../controllers/CourseController.php';
AuthMiddleware::checkFolderAccess();

$page_title = "Courses Management";
require_once '../views/layouts/header.php';

$db = (new Database())->conn;
$courseCtrl = new CourseController();

$search = isset($_GET['search']) ? $db->real_escape_string($_GET['search']) : '';
$show_deleted = isset($_GET['view']) && $_GET['view'] === 'deleted';
$courses = $courseCtrl->getAllCourses($show_deleted);

if ($search) {
    $courses = array_filter($courses, function($c) use ($search) {
        return stripos($c['course_name'], $search) !== false || 
               stripos($c['course_code'], $search) !== false ||
               stripos($c['faculty_name'], $search) !== false;
    });
}

$faculties = $db->query("SELECT * FROM faculties")->fetch_all(MYSQLI_ASSOC);
$semesters = $db->query("SELECT * FROM semesters")->fetch_all(MYSQLI_ASSOC);
$lecturers = $db->query("SELECT id, name FROM users WHERE role = 'lecturer' AND is_deleted = 0 ORDER BY name")->fetch_all(MYSQLI_ASSOC);

$colors = ['brand', 'blue', 'emerald', 'purple', 'amber', 'rose', 'indigo'];
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Courses Management</h2>
        <p class="text-sm text-gray-500">View and manage university courses and their schedules.</p>
    </div>
    <div class="flex items-center gap-3 w-full md:w-auto">
        <?php if($show_deleted): ?>
            <a href="courses.php" class="px-6 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Active
            </a>
        <?php else: ?>
            <a href="?view=deleted" class="px-6 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2 group">
                <i class="fa-solid fa-trash-clock"></i> Recycle Bin
            </a>
            <button onclick="openAddModal()" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2 shrink-0">
                <i class="fa-solid fa-plus"></i> Add Course
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-fade-in">
    <?php if(empty($courses)): ?>
        <div class="col-span-full p-20 text-center bg-white dark:bg-gemini-card rounded-3xl border border-dashed border-gray-200 dark:border-white/[0.05]">
            <i class="fa-solid fa-book-open text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
            <p class="text-[13px] font-medium text-gray-400">No courses found matching your criteria.</p>
        </div>
    <?php else: ?>
        <?php foreach($courses as $idx => $c): 
            $color = $colors[$idx % count($colors)];
        ?>
        <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-6 shadow-sm border border-gray-100 dark:border-white/[0.05] relative group hover:shadow-xl hover:-translate-y-1 transition-all duration-500 overflow-hidden">
            <!-- Background Decoration -->
            <div class="absolute -top-10 -right-10 w-32 h-32 bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/5 rounded-full blur-3xl group-hover:scale-150 transition-transform duration-700"></div>
            
            <div class="relative z-10">
                <div class="flex items-start justify-between mb-5">
                    <div class="w-12 h-12 rounded-2xl bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/10 text-<?= $color ?>-500 flex items-center justify-center text-xl border border-<?= $color ?>-100 dark:border-<?= $color ?>-500/20 shadow-sm">
                        <i class="fa-solid fa-book"></i>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php if($show_deleted): ?>
                            <div class="flex items-center gap-1">
                                <button onclick="restoreCourse(<?= $c['id'] ?>, '<?= htmlspecialchars($c['course_name']) ?>')" class="w-8 h-8 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-600 dark:bg-emerald-500/10 transition-all flex items-center justify-center" title="Restore">
                                    <i class="fa-solid fa-trash-can-arrow-up text-[10px]"></i>
                                </button>
                                <button onclick="permanentDeleteCourse(<?= $c['id'] ?>, '<?= htmlspecialchars($c['course_name']) ?>')" class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-500/10 transition-all flex items-center justify-center" title="Delete Permanently">
                                    <i class="fa-solid fa-skull-crossbones text-[10px]"></i>
                                </button>
                            </div>
                        <?php else: ?>
                            <button onclick='openAssignModal(<?= json_encode($c) ?>)' class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-brand-50 text-gray-400 hover:text-brand-500 dark:bg-white/[0.03] dark:hover:bg-brand-900/20 transition-all flex items-center justify-center" title="Assign Lecturer">
                                <i class="fa-solid fa-user-plus text-[10px]"></i>
                            </button>
                            <button onclick='openEditModal(<?= json_encode($c) ?>)' class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-blue-50 text-gray-400 hover:text-blue-500 dark:bg-white/[0.03] dark:hover:bg-blue-900/20 transition-all flex items-center justify-center">
                                <i class="fa-solid fa-pen text-[10px]"></i>
                            </button>
                            <button onclick="deleteCourse(<?= $c['id'] ?>, '<?= htmlspecialchars($c['course_name']) ?>')" class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-red-50 text-gray-400 hover:text-red-500 dark:bg-white/[0.03] dark:hover:bg-red-900/20 transition-all flex items-center justify-center">
                                <i class="fa-solid fa-trash text-[10px]"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-5">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-[10px] font-black text-<?= $color ?>-500 uppercase tracking-widest"><?= htmlspecialchars($c['course_code']) ?></span>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white line-clamp-1"><?= htmlspecialchars($c['course_name']) ?></h3>
                </div>

                <div class="space-y-3 mb-6">
                    <div class="flex items-center gap-3 text-[12px]">
                        <div class="w-5 h-5 rounded-full bg-gray-50 dark:bg-white/[0.03] flex items-center justify-center text-gray-400">
                            <i class="fa-solid fa-building-columns text-[10px]"></i>
                        </div>
                        <span class="text-gray-600 dark:text-gray-400 font-medium"><?= htmlspecialchars($c['faculty_name']) ?></span>
                    </div>
                    <div class="flex items-center gap-3 text-[12px]">
                        <div class="w-5 h-5 rounded-full bg-gray-50 dark:bg-white/[0.03] flex items-center justify-center text-gray-400">
                            <i class="fa-solid fa-user-tie text-[10px]"></i>
                        </div>
                        <span class="text-gray-600 dark:text-gray-400 font-medium"><?= htmlspecialchars($c['lecturer_name'] ?? 'Not Assigned') ?></span>
                    </div>
                    <div class="flex items-center gap-3 text-[12px]">
                        <div class="w-5 h-5 rounded-full bg-gray-50 dark:bg-white/[0.03] flex items-center justify-center text-gray-400">
                            <i class="fa-solid fa-calendar-days text-[10px]"></i>
                        </div>
                        <span class="text-gray-600 dark:text-gray-400 font-medium"><?= htmlspecialchars($c['schedule_type'] ?? 'No Schedule') ?></span>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-gray-100 dark:border-white/[0.05] pt-4">
                    <span class="px-3 py-1 bg-gray-50 dark:bg-white/[0.03] rounded-lg text-[10px] font-black text-gray-500 uppercase tracking-tighter">Semester <?= $c['semester_number'] ?></span>
                    <a href="attendance.php?course_id=<?= $c['id'] ?>" class="text-[11px] font-bold text-brand-500 hover:text-brand-600 transition-colors flex items-center gap-1">
                        View Details <i class="fa-solid fa-arrow-right-long"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Course Modal -->
<div id="courseModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 id="modalTitle" class="text-xl font-bold text-gray-900 dark:text-white">Add New Course</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="courseForm" class="p-6 space-y-4">
            <input type="hidden" id="course_id">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Course Code</label>
                    <input type="text" id="course_code" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Course Name</label>
                <input type="text" id="course_name" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Faculty</label>
                    <select id="faculty_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="" disabled selected>Select --</option>
                        <?php foreach($faculties as $f): ?>
                            <option value="<?= $f['id'] ?>"><?= $f['faculty_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Semester</label>
                    <select id="semester_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="" disabled selected>Select --</option>
                        <?php foreach($semesters as $s): ?>
                            <option value="<?= $s['id'] ?>">Semester <?= $s['semester_number'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Schedule Type</label>
                <select id="schedule_type" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="" disabled selected>Select --</option>
                    <option value="Regular">Regular Schedule (Sat-Wed)</option>
                    <option value="Weekend">Weekend Schedule (Thu-Fri)</option>
                    <option value="Semester 8 & 9 - First">Sem 8/9 - First 3 Days (Sat-Mon)</option>
                    <option value="Semester 8 & 9 - Last">Sem 8/9 - Last 3 Days (Tue-Thu)</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Assigned Lecturer</label>
                <select id="course_lecturer_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="">Not Assigned</option>
                    <?php foreach($lecturers as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-start gap-4 p-5 bg-brand-50/50 dark:bg-brand-500/10 rounded-[1.5rem] border border-brand-100 dark:border-brand-500/20 transition-all hover:bg-brand-100/50 dark:hover:bg-brand-500/20">
                <div class="pt-1">
                    <input type="checkbox" id="assign_to_all" class="w-5 h-5 rounded-lg border-gray-300 dark:border-gray-600 text-brand-500 focus:ring-brand-500 cursor-pointer transition-all">
                </div>
                <label for="assign_to_all" class="cursor-pointer">
                    <span class="block text-xs font-black text-gray-900 dark:text-white uppercase tracking-tight">Assign Course to ALL Lecturers</span>
                    <span class="block text-[10px] text-gray-500 dark:text-gray-400 font-bold leading-tight mt-1 opacity-80">Use this for common curriculum courses shared by all assistant lecturers.</span>
                </label>
            </div>
            
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all">Save Course</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Lecturer Modal -->
<div id="assignModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-sm rounded-[2rem] shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Assign Lecturer</h3>
            <button onclick="closeAssignModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="p-6 space-y-4">
            <p class="text-xs text-gray-500 dark:text-gray-400">Select a lecturer for <span id="assignCourseName" class="font-bold text-gray-900 dark:text-white"></span></p>
            <input type="hidden" id="assign_course_id">
            <div class="space-y-1.5" id="singleLecturerDiv">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Lecturer</label>
                <select id="lecturer_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="">-- Unassign (No Lecturer) --</option>
                    <?php foreach($lecturers as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-white/[0.03] rounded-2xl border border-gray-100 dark:border-white/[0.05]">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-brand-500/10 text-brand-500 flex items-center justify-center">
                        <i class="fa-solid fa-users-gear text-xs"></i>
                    </div>
                    <span class="text-[11px] font-black text-gray-700 dark:text-gray-300 uppercase tracking-tight">Assign to All Lecturers</span>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" id="assign_all_toggle" class="sr-only peer" onchange="toggleSingleLecturer(this.checked)">
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-brand-500"></div>
                </label>
            </div>
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeAssignModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button onclick="submitAssignment()" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex items-center gap-2 relative overflow-hidden">
                    <span id="assignBtnText">Assign</span>
                    <i class="fa-solid fa-circle-notch fa-spin hidden" id="assignSpinner"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    const modal = document.getElementById('courseModal');
    const form = document.getElementById('courseForm');

    function openAddModal() {
        document.getElementById('modalTitle').innerText = 'Add New Course';
        document.getElementById('course_id').value = '';
        form.reset();
        modal.classList.remove('hidden');
    }

    function openEditModal(c) {
        document.getElementById('modalTitle').innerText = 'Edit Course';
        document.getElementById('course_id').value = c.id;
        document.getElementById('course_code').value = c.course_code;
        document.getElementById('course_name').value = c.course_name;
        document.getElementById('faculty_id').value = c.faculty_id;
        document.getElementById('semester_id').value = c.semester_id;
        document.getElementById('schedule_type').value = c.schedule_type || 'Regular';
        document.getElementById('course_lecturer_id').value = c.lecturer_id || '';
        modal.classList.remove('hidden');
    }

    function closeModal() { modal.classList.add('hidden'); }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('course_id').value;
        const data = {
            action: id ? 'update' : 'add',
            id: id,
            course_code: document.getElementById('course_code').value,
            course_name: document.getElementById('course_name').value,
            faculty_id: document.getElementById('faculty_id').value,
            semester_id: document.getElementById('semester_id').value,
            schedule_type: document.getElementById('schedule_type').value,
            lecturer_id: document.getElementById('course_lecturer_id').value,
            assign_to_all_lecturers: document.getElementById('assign_to_all').checked
        };
        console.log('Sending Course Data:', data);

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_courses.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(data)
        }).then(res => {
            if (!res.ok) throw new Error('Network response was not ok: ' + res.statusText);
            return res.json();
        }).then(res => {
            if (res.success) {
                location.reload();
            } else {
                console.error('API Error:', res);
                alert(res.message || 'Operation failed');
            }
        }).catch(err => {
            console.error('Fetch Error:', err);
            alert('System Error: ' + err.message);
        });
    });

    function deleteCourse(id, name) {
        if (confirm(`Move "${name}" to recycle bin? Data safety warning: Marks and attendance will be hidden but preserved.`)) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_courses.php', {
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

    function restoreCourse(id, name) {
        if (confirm(`Restore course "${name}"?`)) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_courses.php', {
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

    function permanentDeleteCourse(id, name) {
        if (confirm(`CRITICAL: Permanently delete "${name}"? This action cannot be undone.`)) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_courses.php', {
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

    const assignModal = document.getElementById('assignModal');
    
    function openAssignModal(c) {
        document.getElementById('assignCourseName').innerText = c.course_name;
        document.getElementById('assign_course_id').value = c.id;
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
            lecturer_id: document.getElementById('lecturer_id').value,
            assign_to_all: document.getElementById('assign_all_toggle').checked
        };

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_lecturer_courses.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                alert('Lecturer assigned successfully!');
                location.reload();
            } else {
                alert('Error: ' + result.message);
                btnText.classList.remove('opacity-0');
                spinner.classList.add('hidden');
            }
        });
    }

    function toggleSingleLecturer(checked) {
        const div = document.getElementById('singleLecturerDiv');
        if (checked) {
            div.classList.add('opacity-30', 'pointer-events-none');
        } else {
            div.classList.remove('opacity-30', 'pointer-events-none');
        }
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
