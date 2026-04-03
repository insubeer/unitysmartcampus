<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$page_title = "Classes Management";
require_once '../views/layouts/header.php';

$db = (new Database())->conn;
$search = isset($_GET['search']) ? $db->real_escape_string($_GET['search']) : '';

$query = "SELECT c.*, f.faculty_name, s.semester_number, 
                 GROUP_CONCAT(u.name SEPARATOR ', ') as lecturers
          FROM classes c
          LEFT JOIN faculties f ON c.faculty_id = f.id
          LEFT JOIN semesters s ON c.semester_id = s.id
          LEFT JOIN lecturer_classes lc ON c.id = lc.class_id
          LEFT JOIN users u ON lc.lecturer_id = u.id AND u.role = 'lecturer'
          GROUP BY c.id
          ORDER BY c.class_name ASC";
$classes = $db->query($query)->fetch_all(MYSQLI_ASSOC);

if ($search) {
    $classes = array_filter($classes, function($c) use ($search) {
        return stripos($c['class_name'], $search) !== false || 
               stripos($c['faculty_name'], $search) !== false;
    });
}

$faculties = $db->query("SELECT * FROM faculties WHERE is_deleted = 0")->fetch_all(MYSQLI_ASSOC);
$semesters = $db->query("SELECT * FROM semesters")->fetch_all(MYSQLI_ASSOC);
$lecturers = $db->query("SELECT id, name FROM users WHERE role = 'lecturer' AND is_deleted = 0 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$courses = $db->query("SELECT id, course_name FROM courses WHERE is_deleted = 0 ORDER BY course_name")->fetch_all(MYSQLI_ASSOC);

$colors = ['brand', 'blue', 'emerald', 'purple', 'amber', 'rose', 'indigo'];
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Classes Management</h2>
        <p class="text-sm text-gray-500">Manage student class groupings and assign multiple lecturers.</p>
    </div>
    <div class="flex items-center gap-3 w-full md:w-auto">
        <a href="courses.php" class="px-6 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2 group">
            <i class="fa-solid fa-book-open text-blue-500"></i> Manage Subjects
        </a>
        <button onclick="openAddModal()" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2 shrink-0">
            <i class="fa-solid fa-plus"></i> Add Class
        </button>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-fade-in">
    <?php if(empty($classes)): ?>
        <div class="col-span-full p-20 text-center bg-white dark:bg-gemini-card rounded-3xl border border-dashed border-gray-200 dark:border-white/[0.05]">
            <i class="fa-solid fa-chalkboard-user text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
            <p class="text-[13px] font-medium text-gray-400">No classes found matching your criteria.</p>
        </div>
    <?php else: ?>
        <?php foreach($classes as $idx => $c): 
            $color = $colors[$idx % count($colors)];
        ?>
        <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-6 shadow-sm border border-gray-100 dark:border-white/[0.05] relative group hover:shadow-xl hover:-translate-y-1 transition-all duration-500 overflow-hidden flex flex-col">
            <div class="absolute -top-10 -right-10 w-32 h-32 bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/5 rounded-full blur-3xl group-hover:scale-150 transition-transform duration-700"></div>
            
            <div class="relative z-10 flex-1 flex flex-col">
                <div class="flex items-start justify-between mb-5">
                    <div class="w-12 h-12 rounded-2xl bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/10 text-<?= $color ?>-500 flex items-center justify-center text-xl border border-<?= $color ?>-100 dark:border-<?= $color ?>-500/20 shadow-sm shrink-0">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button onclick='openAssignModal(<?= json_encode($c) ?>)' class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-brand-50 text-gray-400 hover:text-brand-500 dark:bg-white/[0.03] dark:hover:bg-brand-900/20 transition-all flex items-center justify-center" title="Assign Lecturer">
                            <i class="fa-solid fa-user-plus text-[10px]"></i>
                        </button>
                        <button onclick='openEditModal(<?= json_encode($c) ?>)' class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-blue-50 text-gray-400 hover:text-blue-500 dark:bg-white/[0.03] dark:hover:bg-blue-900/20 transition-all flex items-center justify-center">
                            <i class="fa-solid fa-pen text-[10px]"></i>
                        </button>
                        <button onclick='openOverrideModal(<?= json_encode($c) ?>)' class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-amber-50 text-gray-400 hover:text-amber-500 dark:bg-white/[0.03] dark:hover:bg-amber-900/20 transition-all flex items-center justify-center" title="Override Schedule">
                            <i class="fa-solid fa-calendar-check text-[10px]"></i>
                        </button>
                        <button onclick="deleteClass(<?= $c['id'] ?>, '<?= htmlspecialchars($c['class_name']) ?>')" class="w-8 h-8 rounded-lg bg-gray-50 hover:bg-red-50 text-gray-400 hover:text-red-500 dark:bg-white/[0.03] dark:hover:bg-red-900/20 transition-all flex items-center justify-center">
                            <i class="fa-solid fa-trash text-[10px]"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-5">
                    <div class="flex flex-wrap gap-2 mb-2">
                        <span class="px-2 py-1 bg-gray-50 dark:bg-white/[0.03] rounded-lg text-[9px] font-black text-gray-500 uppercase tracking-tighter border border-gray-100 dark:border-white/5">Sem <?= $c['semester_number'] ?></span>
                        <span class="px-2 py-1 bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/10 rounded-lg text-[9px] font-black text-<?= $color ?>-600 dark:text-<?= $color ?>-400 uppercase tracking-tighter border border-<?= $color ?>-100 dark:border-<?= $color ?>-500/20"><?= htmlspecialchars($c['shift_type']) ?></span>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white line-clamp-1"><?= htmlspecialchars($c['class_name']) ?></h3>
                </div>

                <div class="space-y-3 mb-6 flex-1">
                    <div class="flex items-center gap-3 text-[12px]">
                        <div class="w-6 h-6 rounded-full bg-gray-50 dark:bg-white/[0.03] flex items-center justify-center text-gray-400 shrink-0">
                            <i class="fa-solid fa-building-columns text-[10px]"></i>
                        </div>
                        <span class="text-gray-600 dark:text-gray-400 font-medium truncate"><?= htmlspecialchars($c['faculty_name'] ?? 'Not Assigned') ?></span>
                    </div>
                    <div class="flex items-start gap-3 text-[12px]">
                        <div class="w-6 h-6 rounded-full bg-gray-50 dark:bg-white/[0.03] flex items-center justify-center text-gray-400 shrink-0">
                            <i class="fa-solid fa-user-tie text-[10px]"></i>
                        </div>
                        <span class="text-gray-600 dark:text-gray-400 font-medium leading-relaxed">
                            <?php if(empty($c['lecturers'])): ?>
                                <em class="text-gray-400">No lecturers assigned</em>
                            <?php else: ?>
                                <?= htmlspecialchars($c['lecturers']) ?>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="flex items-center justify-end border-t border-gray-100 dark:border-white/[0.05] pt-4 mt-auto">
                    <a href="attendance.php?class_id=<?= $c['id'] ?>" class="text-[11px] font-bold text-brand-500 hover:text-brand-600 transition-colors flex items-center gap-1">
                        View Attendance <i class="fa-solid fa-arrow-right-long"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Class Modal -->
<div id="classModal" class="fixed inset-0 bg-black/60 backdrop-blur-md z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-2xl rounded-[2.5rem] shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in relative">
        <!-- Hero Header -->
        <div class="h-32 bg-gradient-to-br from-brand-500 to-blue-600 relative overflow-hidden">
            <div class="absolute inset-0 bg-black/10"></div>
            <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/10 rounded-full blur-3xl"></div>
            <div class="absolute top-12 left-12 w-32 h-32 bg-white/5 rounded-full blur-2xl"></div>
            <div class="absolute inset-0 p-8 flex flex-col justify-end">
                <h3 id="modalTitle" class="text-2xl font-black text-white">Add New Class</h3>
                <p class="text-white/70 text-xs font-bold uppercase tracking-widest mt-1">University Management System</p>
            </div>
            <button onclick="closeModal()" class="absolute top-6 right-6 w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition-all backdrop-blur-sm group">
                <i class="fa-solid fa-xmark group-hover:rotate-90 transition-transform"></i>
            </button>
        </div>

        <form id="classForm" class="p-8 space-y-8 max-h-[70vh] overflow-y-auto custom-scrollbar">
            <input type="hidden" id="class_id">
            
            <!-- Section 1: Identity -->
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="w-1 h-6 bg-brand-500 rounded-full"></div>
                    <h4 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">Class Identity</h4>
                </div>
                
                <div class="space-y-2">
                    <label class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest ml-1 flex items-center gap-2">
                        <i class="fa-solid fa-id-card text-brand-500/50"></i> Class Name / ID
                    </label>
                    <input type="text" id="class_name" required placeholder="e.g. YEAR-1-CSE-NYERERE" class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border-2 border-transparent focus:border-brand-500/20 rounded-[1.25rem] outline-none transition-all text-sm font-bold placeholder:text-gray-400 dark:placeholder:text-gray-600 focus:ring-4 focus:ring-brand-500/5">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest ml-1 flex items-center gap-2">
                            <i class="fa-solid fa-building-columns text-brand-500/50"></i> Faculty
                        </label>
                        <select id="faculty_id" required class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border-2 border-transparent focus:border-brand-500/20 rounded-[1.25rem] outline-none transition-all text-sm font-bold appearance-none cursor-pointer">
                            <option value="" disabled selected>Select Faculty --</option>
                            <?php foreach($faculties as $f): ?>
                                <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['faculty_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest ml-1 flex items-center gap-2">
                            <i class="fa-solid fa-layer-group text-brand-500/50"></i> Academic Semester
                        </label>
                        <select id="semester_id" required class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border-2 border-transparent focus:border-brand-500/20 rounded-[1.25rem] outline-none transition-all text-sm font-bold appearance-none cursor-pointer">
                            <option value="" disabled selected>Select Semester --</option>
                            <?php foreach($semesters as $s): ?>
                                <option value="<?= $s['id'] ?>">Semester <?= $s['semester_number'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Operational -->
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="w-1 h-6 bg-blue-500 rounded-full"></div>
                    <h4 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">Time & Staffing</h4>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest ml-1 flex items-center gap-2">
                            <i class="fa-solid fa-clock text-blue-500/50"></i> Shift Assignment
                        </label>
                        <select id="shift_type" required class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border-2 border-transparent focus:border-brand-500/20 rounded-[1.25rem] outline-none transition-all text-sm font-bold appearance-none cursor-pointer">
                            <option value="" disabled selected>Select --</option>
                            <option value="morning">🌅 Morning Shift</option>
                            <option value="afternoon">☀️ Afternoon Shift</option>
                            <option value="evening">🌙 Evening Shift</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest ml-1 flex items-center gap-2">
                            <i class="fa-solid fa-calendar-week text-blue-500/50"></i> Schedule Mapping
                        </label>
                        <select id="schedule_type" class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border-2 border-transparent focus:border-brand-500/20 rounded-[1.25rem] outline-none transition-all text-sm font-bold appearance-none cursor-pointer">
                            <option value="regular">📅 Regular (Sat-Wed)</option>
                            <option value="weekend">🗓️ Weekend (Thu-Fri)</option>
                            <option value="sem89">📊 Sem 8 & 9 (Mon-Wed)</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-2" id="lecturerSelectDiv">
                    <label class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest ml-1 flex items-center gap-2">
                        <i class="fa-solid fa-user-graduate text-blue-500/50"></i> Assigned Assistant Lecturer
                    </label>
                    <div class="relative">
                        <select id="initial_lecturer_id" class="w-full px-5 py-4 bg-gray-50 dark:bg-gemini-input border-2 border-transparent focus:border-brand-500/20 rounded-[1.25rem] outline-none transition-all text-sm font-bold appearance-none cursor-pointer">
                            <option value="">-- No lecturer assigned yet --</option>
                            <?php foreach($lecturers as $l): ?>
                                <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="absolute right-5 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Curriculum -->
            <div id="extraAssignmentFields" class="space-y-6 pt-2">
                <div class="flex items-center gap-3">
                    <div class="w-1 h-6 bg-emerald-500 rounded-full"></div>
                    <h4 class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">Curriculum Mapping</h4>
                </div>
                
                <div class="bg-gray-50 dark:bg-white/[0.02] p-6 rounded-[2rem] border border-gray-100 dark:border-white/[0.05] grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php for($i=1; $i<=5; $i++): ?>
                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest ml-1 flex items-center gap-2">
                            Slot #<?= $i ?>
                        </label>
                        <select id="course_id_<?= $i ?>" class="w-full px-4 py-3 bg-white dark:bg-gemini-card border border-gray-200 dark:border-white/[0.05] rounded-xl outline-none focus:ring-2 focus:ring-brand-500/20 text-xs font-bold transition-all">
                            <option value="">Select Course --</option>
                            <?php foreach($courses as $course): ?>
                                <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['course_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endfor; ?>
                </div>
                <p class="text-[10px] text-gray-400 font-bold px-4 italic">* Courses are assigned sequentially to the selected schedule type's days.</p>
            </div>

            <!-- Footer Actions -->
            <div class="pt-4 flex items-center justify-end gap-4">
                <button type="button" onclick="closeModal()" class="px-8 py-4 text-gray-500 hover:text-gray-900 dark:hover:text-white font-black text-xs uppercase tracking-widest transition-colors">
                    Discard Changes
                </button>
                <button type="submit" class="px-10 py-4 bg-gray-900 dark:bg-white text-white dark:text-gray-900 rounded-2xl font-black text-xs uppercase tracking-widest shadow-xl shadow-gray-200 dark:shadow-none hover:bg-brand-500 dark:hover:bg-brand-500 hover:text-white transition-all active:scale-95 flex items-center gap-3">
                    <span id="submitBtnText">Initialize Class</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Lecturer Modal -->
<div id="assignModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-sm rounded-[2rem] shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Manage Lecturers</h3>
            <button onclick="closeAssignModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <div class="p-6 space-y-4">
            <p class="text-xs text-gray-500 dark:text-gray-400">Class: <span id="assignClassName" class="font-bold text-gray-900 dark:text-white"></span></p>
            <input type="hidden" id="assign_class_id">
            
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Lecturer to Assign/Remove</label>
                <select id="assign_lecturer_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="" disabled selected>Select Lecturer --</option>
                    <?php foreach($lecturers as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pt-4 flex justify-between gap-3">
                <button onclick="submitAssignment('remove')" class="px-6 py-3 bg-rose-50 text-rose-500 dark:bg-rose-500/10 dark:text-rose-400 rounded-xl font-bold text-sm hover:bg-rose-100 dark:hover:bg-rose-500/20 transition-all flex-1 text-center">
                    Remove
                </button>
                <button onclick="submitAssignment('add')" class="px-6 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex-1 text-center flex justify-center items-center gap-2">
                    <span id="assignBtnText">Add</span>
                    <i class="fa-solid fa-circle-notch fa-spin hidden" id="assignSpinner"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Override Modal -->
<div id="overrideModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-md rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-amber-50/50 dark:bg-amber-500/5">
            <div>
                <h3 class="text-xl font-bold text-gray-900 dark:text-white">Schedule Override</h3>
                <p class="text-[10px] text-amber-600 dark:text-amber-400 font-black uppercase tracking-widest mt-0.5">Temporary Exception Layer</p>
            </div>
            <button onclick="closeOverrideModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="overrideForm" class="p-6 space-y-4">
            <input type="hidden" id="override_class_id">
            
            <div class="p-4 bg-gray-50 dark:bg-white/5 rounded-2xl border border-gray-100 dark:border-white/5 mb-2">
                <div class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Target Class</div>
                <div id="overrideClassName" class="text-sm font-bold text-gray-900 dark:text-white"></div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Effective Date</label>
                    <input type="date" id="override_date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Override Type</label>
                    <select id="override_type" required onchange="toggleOverrideFields()" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="cancel">Cancel Class</option>
                        <option value="replace_lecturer">Replace Lecturer</option>
                        <option value="swap_course">Swap Course</option>
                        <option value="extend_time">Extend Marking Time</option>
                    </select>
                </div>
            </div>

            <div id="lecturer_field" class="space-y-1.5 hidden">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Temporary Lecturer</label>
                <select id="new_lecturer_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="">Select Temporary Lecturer --</option>
                    <?php foreach($lecturers as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="course_field" class="space-y-1.5 hidden">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Temporary Course</label>
                <select id="new_course" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="">Select Temporary Course --</option>
                    <?php foreach($courses as $course): ?>
                        <option value="<?= htmlspecialchars($course['course_name']) ?>"><?= htmlspecialchars($course['course_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="extension_field" class="space-y-1.5 hidden">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Extension Minutes</label>
                <input type="number" id="extension_minutes" value="0" min="0" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
            </div>

            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Internal Note (Optional)</label>
                <textarea id="override_note" placeholder="Reason for override..." class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium h-20 resize-none"></textarea>
            </div>

            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeOverrideModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-amber-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-amber-200 dark:shadow-none hover:bg-amber-600 transition-all flex items-center gap-2">
                    Save Override
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('classModal');
    const form = document.getElementById('classForm');

    function openAddModal() {
        document.getElementById('modalTitle').innerText = 'Add New Class';
        document.getElementById('class_id').value = '';
        document.getElementById('lecturerSelectDiv').classList.remove('hidden');
        document.getElementById('extraAssignmentFields')?.classList.remove('hidden');
        document.getElementById('submitBtnText').innerText = 'Initialize Class';
        form.reset();
        modal.classList.remove('hidden');
    }

    function openEditModal(c) {
        document.getElementById('modalTitle').innerText = 'Edit Class';
        document.getElementById('class_id').value = c.id;
        document.getElementById('class_name').value = c.class_name;
        document.getElementById('faculty_id').value = c.faculty_id;
        document.getElementById('semester_id').value = c.semester_id;
        document.getElementById('shift_type').value = c.shift_type || 'morning';
        document.getElementById('schedule_type').value = c.schedule_type || 'regular';
        
        document.getElementById('lecturerSelectDiv').classList.add('hidden');
        document.getElementById('extraAssignmentFields')?.classList.add('hidden');
        document.getElementById('submitBtnText').innerText = 'Update Class';
        modal.classList.remove('hidden');
    }

    function closeModal() { modal.classList.add('hidden'); }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const btnText = document.getElementById('submitBtnText');
        const originalText = btnText.innerText;
        btnText.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Processing...';
        btnText.disabled = true;

        const id = document.getElementById('class_id').value;
        const data = {
            action: id ? 'update' : 'add',
            id: id,
            class_name: document.getElementById('class_name').value,
            faculty_id: document.getElementById('faculty_id').value,
            semester_id: document.getElementById('semester_id').value,
            shift_type: document.getElementById('shift_type').value,
            lecturer_id: document.getElementById('initial_lecturer_id').value,
            schedule_type: document.getElementById('schedule_type')?.value || 'regular',
            courses: [
                document.getElementById('course_id_1')?.value,
                document.getElementById('course_id_2')?.value,
                document.getElementById('course_id_3')?.value,
                document.getElementById('course_id_4')?.value,
                document.getElementById('course_id_5')?.value
            ].filter(v => v)
        };

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_classes.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(data)
        }).then(res => res.json()).then(res => {
            if (res.success) {
                location.reload();
            } else {
                alert(res.message);
                btnText.classList.remove('opacity-0');
                spinner.classList.add('hidden');
            }
        });
    });

    function deleteClass(id, name) {
        if (confirm(`CRITICAL: Permanently delete class "${name}"? Associated schedules will be removed, and students will be unenrolled but NOT deleted.`)) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_classes.php', {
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

    const assignModal = document.getElementById('assignModal');
    
    function openAssignModal(c) {
        document.getElementById('assignClassName').innerText = c.class_name;
        document.getElementById('assign_class_id').value = c.id;
        document.getElementById('assign_lecturer_id').value = '';
        assignModal.classList.remove('hidden');
    }

    function closeAssignModal() {
        assignModal.classList.add('hidden');
    }

    function submitAssignment(actionType) {
        const lecturerId = document.getElementById('assign_lecturer_id').value;
        if (!lecturerId) {
            alert('Please select a lecturer first.');
            return;
        }
        
        let payload = {
            action: actionType,
            class_id: document.getElementById('assign_class_id').value,
            lecturer_id: lecturerId
        };
        
        if (actionType === 'add') {
             document.getElementById('assignBtnText').classList.add('opacity-0');
             document.getElementById('assignSpinner').classList.remove('hidden');
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_class_lecturers.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(payload)
        }).then(res => res.json()).then(result => {
            if (result.success) {
                location.reload();
            } else {
                alert('Error: ' + result.message);
                if (actionType === 'add') {
                    document.getElementById('assignBtnText').classList.remove('opacity-0');
                    document.getElementById('assignSpinner').classList.add('hidden');
                }
            }
        });
    }

    // Override Logic
    const overrideModal = document.getElementById('overrideModal');
    const overrideForm = document.getElementById('overrideForm');

    function openOverrideModal(c) {
        document.getElementById('overrideClassName').innerText = c.class_name;
        document.getElementById('override_class_id').value = c.id;
        overrideForm.reset();
        toggleOverrideFields();
        overrideModal.classList.remove('hidden');
    }

    function closeOverrideModal() {
        overrideModal.classList.add('hidden');
    }

    function toggleOverrideFields() {
        const type = document.getElementById('override_type').value;
        document.getElementById('lecturer_field').classList.add('hidden');
        document.getElementById('course_field').classList.add('hidden');
        document.getElementById('extension_field').classList.add('hidden');

        if (type === 'replace_lecturer') {
            document.getElementById('lecturer_field').classList.remove('hidden');
        } else if (type === 'swap_course') {
            document.getElementById('course_field').classList.remove('hidden');
        } else if (type === 'extend_time') {
            document.getElementById('extension_field').classList.remove('hidden');
        }
    }

    overrideForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const payload = {
            action: 'add',
            class_id: document.getElementById('override_class_id').value,
            override_date: document.getElementById('override_date').value,
            override_type: document.getElementById('override_type').value,
            new_lecturer_id: document.getElementById('new_lecturer_id').value,
            new_course: document.getElementById('new_course').value,
            extension_minutes: document.getElementById('extension_minutes').value,
            note: document.getElementById('override_note').value
        };

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_overrides.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                alert(res.message);
                location.reload();
            } else {
                alert(res.message);
            }
        });
    });
</script>

<?php require_once '../views/layouts/footer.php'; ?>
