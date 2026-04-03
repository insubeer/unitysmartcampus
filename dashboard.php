<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
require_once 'config/Database.php';
AuthMiddleware::checkAuthenticated();

$db_obj = new Database();
$db = $db_obj->conn;

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Common Data
$today = date('Y-m-d');
$day_name = date('l');

if ($role === 'super_admin' || $role === 'admin') {
    // Admin Stats
    $total_users = $db->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'lecturer')")->fetch_row()[0];
    $total_students = $db->query("SELECT COUNT(*) FROM students")->fetch_row()[0];
    
    // Average Attendance
    $att_res = $db->query("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('/', 'P') THEN 1 ELSE 0 END) as attended FROM attendance")->fetch_assoc();
    $avg_attendance = ($att_res && $att_res['total'] > 0) ? round(($att_res['attended'] / $att_res['total']) * 100) : 0;
    
    // Low Attendance Alerts (Below 75%)
    // This is expensive if we do it for every student here, so we'll use a simplified count or recent alerts
    $active_alerts = 0;
    $students_res = $db->query("SELECT id FROM students");
    while($st = $students_res->fetch_assoc()) {
        $st_att = $db->query("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('/', 'P') THEN 1 ELSE 0 END) as attended FROM attendance WHERE student_id = {$st['id']}")->fetch_assoc();
        if ($st_att && $st_att['total'] > 0 && ($st_att['attended'] / $st_att['total']) < 0.75) {
            $active_alerts++;
        }
    }
} else {
    // Lecturer Stats
    // Assigned Courses
    $assigned_res = $db->query("SELECT course_id FROM lecturer_courses WHERE lecturer_id = $user_id");
    $assigned_ids = [];
    while($row = $assigned_res->fetch_assoc()) $assigned_ids[] = (int)$row['course_id'];
    
    if (!empty($assigned_ids)) {
        $ids_str = implode(',', $assigned_ids);
        // Assigned Students (Unique students in their courses)
        // We know students are linked via faculty/semester appearing in courses
        $stu_count_res = $db->query("SELECT COUNT(DISTINCT s.id) FROM students s 
            JOIN courses c ON s.faculty_id = c.faculty_id AND s.semester_id = c.semester_id
            WHERE c.id IN ($ids_str)");
        $assigned_students = $stu_count_res->fetch_row()[0];
        
        // Today's Lectures
        $lectures_today = $db->query("SELECT COUNT(*) FROM schedules WHERE day = '$day_name' AND course_id IN ($ids_str)")->fetch_row()[0];
        
        // Attendance Rate for their courses
        $att_res = $db->query("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('/', 'P') THEN 1 ELSE 0 END) as attended 
            FROM attendance WHERE course_id IN ($ids_str)")->fetch_assoc();
        $class_avg = ($att_res && $att_res['total'] > 0) ? round(($att_res['attended'] / $att_res['total']) * 100) : 0;
        
        // Marks Pending (e.g. assignments not yet graded for these students)
        $marks_pending = $db->query("SELECT COUNT(*) FROM students s 
            JOIN courses c ON s.faculty_id = c.faculty_id AND s.semester_id = c.semester_id
            LEFT JOIN student_marks sm ON s.id = sm.student_id AND c.id = sm.course_id
            WHERE c.id IN ($ids_str) AND (sm.assignment IS NULL OR sm.assignment = 0)")->fetch_row()[0];
    } else {
        $assigned_students = 0;
        $lectures_today = 0;
        $class_avg = 0;
        $marks_pending = 0;
    }
}

$page_title = "Overview";
require_once 'views/layouts/header.php';
?>

<?php if($role === 'admin' || $role === 'super_admin'): ?>
<!-- Admin Stats -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-10 animate-fade-in">
    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-user-shield text-6xl text-blue-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-500/10 text-blue-500 flex items-center justify-center border border-blue-100 dark:border-blue-500/20 shadow-[0_0_10px_rgba(59,130,246,0.2)]">
                    <i class="fa-solid fa-user-shield text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">System Users</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= $total_users ?></h3>
                <span class="inline-block text-[10px] font-semibold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-500/10 px-2.5 py-1 rounded-md">Total Staff</span>
            </div>
        </div>
    </div>
    
    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-users text-6xl text-emerald-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-500 flex items-center justify-center border border-emerald-100 dark:border-emerald-500/20 shadow-[0_0_10px_rgba(16,185,129,0.2)]">
                    <i class="fa-solid fa-users text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Total Students</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= number_format($total_students) ?></h3>
                <span class="inline-block text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10 px-2.5 py-1 rounded-md">Active Enrollment</span>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-chart-simple text-6xl text-brand-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center border border-brand-100 dark:border-brand-500/20 shadow-[0_0_10px_rgba(236,72,153,0.2)]">
                    <i class="fa-solid fa-chart-simple text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Avg Attendance</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= $avg_attendance ?>%</h3>
                <span class="inline-block text-[10px] font-semibold text-brand-600 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/10 px-2.5 py-1 rounded-md">System Wide</span>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-triangle-exclamation text-6xl text-amber-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-500/10 text-amber-500 flex items-center justify-center border border-amber-100 dark:border-amber-500/20 shadow-[0_0_10px_rgba(245,158,11,0.2)]">
                    <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Active Alerts</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= str_pad($active_alerts, 2, '0', STR_PAD_LEFT) ?></h3>
                <span class="inline-block text-[10px] font-semibold text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-500/10 px-2.5 py-1 rounded-md">Low Attendance Alerts</span>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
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
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Marks Pending</p>
            </div>
            <div>
                <h3 class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= $marks_pending ?></h3>
                <span class="inline-block text-[10px] font-semibold text-purple-600 dark:text-purple-400 bg-purple-50 dark:bg-purple-500/10 px-2.5 py-1 rounded-md">Pending Grades</span>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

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
            
            <a href="reports.php" class="flex items-center gap-4 p-3.5 rounded-2xl hover:bg-gray-50 dark:hover:bg-white/[0.03] border border-transparent hover:border-gray-100 dark:hover:border-white/[0.05] group transition-all duration-200">
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-500/10 text-blue-500 flex items-center justify-center shrink-0 shadow-sm">
                    <i class="fa-solid fa-file-export"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-gray-200 text-sm mb-0.5">Generate Report</h4>
                    <p class="text-[11px] text-gray-500">Export weekly statistics</p>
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

<?php require_once 'views/layouts/footer.php'; ?>
