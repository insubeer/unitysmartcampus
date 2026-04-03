<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db_obj = new Database();
$db = $db_obj->conn;

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Common Data
$today = date('Y-m-d');
$day_name = date('l');

// Lecturer Stats
// Assigned Classes (Permanent + Temporary Overrides for Today)
$assigned_classes_res = $db->query("SELECT class_id FROM lecturer_classes WHERE lecturer_id = $user_id UNION SELECT class_id FROM schedule_overrides WHERE new_lecturer_id = $user_id AND override_date = '$today'");
$assigned_class_ids = [];
while($row = $assigned_classes_res->fetch_assoc()) $assigned_class_ids[] = (int)$row['class_id'];
$c_ids_str = !empty($assigned_class_ids) ? implode(',', $assigned_class_ids) : '0';

// Assigned Courses (Filtered by is_deleted)
$assigned_res = $db->query("SELECT lc.course_id FROM lecturer_courses lc JOIN courses c ON lc.course_id = c.id WHERE lc.lecturer_id = $user_id AND c.is_deleted = 0");
$assigned_ids = [];
while($row = $assigned_res->fetch_assoc()) $assigned_ids[] = (int)$row['course_id'];

if (!empty($assigned_class_ids)) {
    // Assigned Students (Students in assigned classes)
    $stu_count_res = $db->query("SELECT COUNT(DISTINCT id) FROM students WHERE class_id IN ($c_ids_str) AND is_deleted = 0");
    $assigned_students = $stu_count_res->fetch_row()[0];
    
    // Today's Lectures (Schedules for assigned classes OR specifically assigned to this lecturer)
    $lectures_today = $db->query("SELECT COUNT(DISTINCT id) FROM schedules 
        WHERE day = '$day_name' 
        AND (class_id IN ($c_ids_str) OR lecturer_id = $user_id)")->fetch_row()[0];
    
    // Attendance Rate for their classes
    $att_res = $db->query("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('/', 'P') THEN 1 ELSE 0 END) as attended 
        FROM attendance WHERE class_id IN ($c_ids_str)")->fetch_assoc();
    $class_avg = ($att_res && $att_res['total'] > 0) ? round(($att_res['attended'] / $att_res['total']) * 100) : 0;
    
    // Marks Pending
    $marks_pending = $db->query("SELECT COUNT(DISTINCT s.id) FROM students s 
        JOIN schedules sch ON s.class_id = sch.class_id 
        LEFT JOIN student_marks sm ON s.id = sm.student_id AND sch.course_id = sm.course_id
        WHERE (sch.lecturer_id = $user_id OR s.class_id IN ($c_ids_str)) 
        AND sch.course_id IS NOT NULL AND (sm.assignment IS NULL OR sm.assignment = 0)")->fetch_row()[0];
} else {
    $assigned_students = 0;
    $lectures_today = 0;
    $class_avg = 0;
    $marks_pending = 0;
}

$page_title = "Dashboard";
require_once '../views/layouts/header.php';
?>

<!-- Lecturer Stats -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-10 animate-fade-in">
    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-user-graduates text-6xl text-blue-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-500/10 text-blue-500 flex items-center justify-center border border-blue-100 dark:border-blue-500/20 shadow-[0_0_10px_rgba(59,130,246,0.2)]">
                    <i class="fa-solid fa-user-graduates text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Assigned Students</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= $assigned_students ?></h3>
                <span class="inline-block text-[10px] font-semibold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-500/10 px-2.5 py-1 rounded-md">Across <?= count($assigned_ids) ?> Courses</span>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-calendar-check text-6xl text-brand-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center border border-brand-100 dark:border-brand-500/20 shadow-[0_0_10px_rgba(236,72,153,0.2)]">
                    <i class="fa-solid fa-calendar-check text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Today's Lectures</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= str_pad($lectures_today, 2, '0', STR_PAD_LEFT) ?></h3>
                <span class="inline-block text-[10px] font-semibold text-brand-600 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/10 px-2.5 py-1 rounded-md">Scheduled Today</span>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-chart-line text-6xl text-emerald-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-500 flex items-center justify-center border border-emerald-100 dark:border-emerald-500/20 shadow-[0_0_10px_rgba(16,185,129,0.2)]">
                    <i class="fa-solid fa-chart-line text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Attendance Rate</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= $class_avg ?>%</h3>
                <span class="inline-block text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10 px-2.5 py-1 rounded-md">Your Classes Avg</span>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-calculator text-6xl text-purple-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-500/10 text-purple-500 flex items-center justify-center border border-purple-100 dark:border-purple-500/20 shadow-[0_0_10px_rgba(168,85,247,0.2)]">
                    <i class="fa-solid fa-calculator text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Coursework Pending</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= $marks_pending ?></h3>
                <span class="inline-block text-[10px] font-semibold text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-500/10 px-2.5 py-1 rounded-md">Pending Grades</span>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 animate-fade-in" style="animation-delay: 0.1s;">
    <!-- Welcome Card -->
    <div class="bg-gradient-to-br from-brand-600 to-brand-500 rounded-3xl p-8 lg:p-10 text-white relative overflow-hidden xl:col-span-2 shadow-[0_4px_20px_rgba(236,72,153,0.3)] dark:shadow-none group border border-brand-400 dark:border-brand-500/30">
        <div class="absolute top-0 right-0 w-96 h-96 bg-white/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 group-hover:scale-110 transition-transform duration-700"></div>
        <div class="absolute bottom-0 left-0 w-64 h-64 bg-black/10 rounded-full blur-2xl translate-y-1/3 -translate-x-1/4"></div>
        
        <div class="relative z-10 flex flex-col justify-between h-full">
            <div>
                <h2 class="text-2xl lg:text-3xl font-bold mb-3 tracking-tight">Welcome back!</h2>
                <p class="text-brand-50 font-medium mb-8 max-w-lg leading-relaxed text-sm lg:text-base opacity-90">Manage your academic semester, check attendance gracefully, and prepare your classes from your unified dashboard.</p>
            </div>
            <a href="schedule.php" class="inline-flex items-center justify-center bg-white text-brand-600 px-6 py-3 rounded-xl font-semibold hover:bg-brand-50 transition-all shadow-sm gap-2 w-max group/btn active:scale-95">
                View Schedule <i class="fa-solid fa-arrow-right group-hover/btn:translate-x-1 transition-transform"></i>
            </a>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white dark:bg-gemini-card rounded-3xl p-7 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] flex flex-col">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base font-bold text-gray-900 dark:text-white tracking-tight">Quick Actions</h3>
            <i class="fa-solid fa-bolt text-gray-300 dark:text-gray-600 text-sm"></i>
        </div>
        <div class="space-y-3 flex-1 flex flex-col justify-center">
            <a href="attendance.php" class="flex items-center gap-4 p-3.5 rounded-2xl hover:bg-gray-50 dark:hover:bg-white/[0.03] border border-transparent hover:border-gray-100 dark:hover:border-white/[0.05] group transition-all duration-200">
                <div class="w-10 h-10 rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center shrink-0 shadow-sm">
                    <i class="fa-solid fa-check-to-slot"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-gray-200 text-sm mb-0.5">Take Attendance</h4>
                    <p class="text-[11px] text-gray-500">Mark student presence</p>
                </div>
                <i class="fa-solid fa-chevron-right ml-auto text-gray-300 dark:text-gray-600 group-hover:text-brand-500 group-hover:translate-x-1 transition-all"></i>
            </a>
            
            <a href="marks.php" class="flex items-center gap-4 p-3.5 rounded-2xl hover:bg-gray-50 dark:hover:bg-white/[0.03] border border-transparent hover:border-gray-100 dark:hover:border-white/[0.05] group transition-all duration-200">
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-500/10 text-blue-500 flex items-center justify-center shrink-0 shadow-sm">
                    <i class="fa-solid fa-calculator"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-gray-200 text-sm mb-0.5">Manage Coursework</h4>
                    <p class="text-[11px] text-gray-500">Update student grades</p>
                </div>
                <i class="fa-solid fa-chevron-right ml-auto text-gray-300 dark:text-gray-600 group-hover:text-blue-500 group-hover:translate-x-1 transition-all"></i>
            </a>
            
            <a href="announcements.php" class="flex items-center gap-4 p-3.5 rounded-2xl hover:bg-gray-50 dark:hover:bg-white/[0.03] border border-transparent hover:border-gray-100 dark:hover:border-white/[0.05] group transition-all duration-200">
                <div class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-500/10 text-purple-500 flex items-center justify-center shrink-0 shadow-sm">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-gray-200 text-sm mb-0.5">Announcements</h4>
                    <p class="text-[11px] text-gray-500">Broadcast updates</p>
                </div>
                <i class="fa-solid fa-chevron-right ml-auto text-gray-300 dark:text-gray-600 group-hover:text-purple-500 group-hover:translate-x-1 transition-all"></i>
            </a>
        </div>
    </div>
</div>

<style>
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in {
        animation: fadeIn 0.5s ease-out forwards;
        opacity: 0;
    }
</style>

<?php require_once '../views/layouts/footer.php'; ?>
