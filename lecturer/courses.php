<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];

// Fetch only assigned courses for the lecturer with schedule details
$classes_query = "SELECT c.*, f.faculty_name, sem.semester_number, 
                  (SELECT GROUP_CONCAT(CONCAT(day, ' (', shift, ')') SEPARATOR ', ') FROM schedules WHERE course_id = c.id AND section = c.section) as schedule_info
                  FROM courses c 
                  JOIN lecturer_courses lc ON c.id = lc.course_id 
                  JOIN faculties f ON c.faculty_id = f.id 
                  JOIN semesters sem ON c.semester_id = sem.id 
                  WHERE lc.lecturer_id = $user_id
                  ORDER BY c.course_name ASC";
$classes = $db->query($classes_query)->fetch_all(MYSQLI_ASSOC);

$page_title = "My Courses";
require_once '../views/layouts/header.php';

$colors = ['brand', 'blue', 'indigo', 'purple', 'emerald', 'teal'];
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Lecturer Curriculum</h2>
        <p class="text-sm text-gray-500">View your assigned courses, schedules, and course details.</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-fade-in">
    <?php if(empty($classes)): ?>
        <div class="col-span-full p-20 text-center bg-white dark:bg-gemini-card rounded-3xl border border-dashed border-gray-200 dark:border-white/[0.05]">
            <i class="fa-solid fa-book-open text-5xl text-gray-200 dark:text-gray-700 mb-4 block"></i>
            <p class="text-[13px] font-medium text-gray-400">You have no assigned courses this semester.</p>
        </div>
    <?php else: ?>
        <?php foreach($classes as $idx => $c): 
            $color = $colors[$idx % count($colors)];
        ?>
        <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] p-6 shadow-sm border border-gray-100 dark:border-white/[0.05] relative group hover:shadow-xl hover:-translate-y-1 transition-all duration-500 overflow-hidden">
            <div class="absolute -top-10 -right-10 w-32 h-32 bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/5 rounded-full blur-3xl group-hover:scale-150 transition-transform duration-700"></div>
            
            <div class="relative z-10">
                <div class="flex items-start justify-between mb-5">
                    <div class="w-12 h-12 rounded-2xl bg-<?= $color ?>-50 dark:bg-<?= $color ?>-500/10 text-<?= $color ?>-500 flex items-center justify-center text-xl border border-<?= $color ?>-100 dark:border-<?= $color ?>-500/20 shadow-sm">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                </div>

                <div class="mb-5">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-[10px] font-black text-<?= $color ?>-500 uppercase tracking-widest"><?= htmlspecialchars($c['course_code']) ?></span>
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-gray-700"></span>
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Section <?= htmlspecialchars($c['section']) ?></span>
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
                            <i class="fa-solid fa-calendar-day text-[10px]"></i>
                        </div>
                        <span class="text-gray-600 dark:text-gray-400 font-medium line-clamp-2"><?= htmlspecialchars($c['schedule_info'] ?? 'No schedule set') ?></span>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-gray-100 dark:border-white/[0.05] pt-4">
                    <span class="px-3 py-1 bg-gray-50 dark:bg-white/[0.03] rounded-lg text-[10px] font-black text-gray-500 uppercase tracking-tighter">Semester <?= $c['semester_number'] ?></span>
                    <a href="attendance.php?course_id=<?= $c['id'] ?>" class="text-[11px] font-bold text-brand-500 hover:text-brand-600 transition-colors flex items-center gap-1">
                        Open Attendance <i class="fa-solid fa-arrow-right-long"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../views/layouts/footer.php'; ?>
