<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
require_once 'config/Database.php';

AuthMiddleware::checkAuthenticated();

$page_title = "Reports";
require_once 'views/layouts/header.php';

$db_obj = new Database();
$db = $db_obj->conn;

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch Assigned Courses IDs for lecturer
$assigned_course_ids = [];
if ($role === 'lecturer') {
    $res = $db->query("SELECT course_id FROM lecturer_courses WHERE lecturer_id = $user_id");
    while($row = $res->fetch_assoc()) $assigned_course_ids[] = (int)$row['course_id'];
    
    if (empty($assigned_course_ids)) {
        die("Access Denied. You are not assigned to any courses.");
    }
}

// 1. Fetch Attendance Trends (Last 7 Days)
$days = [];
$attendance_counts = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime($date));
    $days[] = $day_name;
    
    $query = "SELECT COUNT(*) as count FROM attendance WHERE date = ? AND status IN ('/', 'P')";
    if ($role === 'lecturer') {
        $ids_str = implode(',', $assigned_course_ids);
        $query .= " AND course_id IN ($ids_str)";
    }
    
    $stmt = $db->prepare($query);
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
    $attendance_counts[] = $count;
}
$max_count = !empty($attendance_counts) ? max($attendance_counts) : 0;
if ($max_count == 0) $max_count = 1;

// 2. Fetch Low Attendance Students (Below 75%)
$low_attendance_students = [];
require_once 'controllers/StudentController.php';
$studentCtrl = new StudentController();

if ($role === 'lecturer') {
    // For lecturers, calculate attendance percentage for their specific courses combined
    foreach ($assigned_course_ids as $cid) {
        $course_students = $studentCtrl->getStudentsWithAttendance($cid);
        foreach ($course_students as $st) {
            if (($st['attendance_percentage'] ?? 0) < 75) {
                // Check if already in list (unique)
                $exists = false;
                foreach($low_attendance_students as $l) {
                    if($l['student_id'] == $st['student_id']) { $exists = true; break; }
                }
                if(!$exists) $low_attendance_students[] = $st;
            }
        }
    }
} else {
    // Admin sees everything
    $all_students = $studentCtrl->getStudentsWithAttendance();
    foreach($all_students as $st) {
        if (($st['attendance_percentage'] ?? 0) < 75) {
            $low_attendance_students[] = $st;
        }
    }
}
$low_attendance_students = array_slice($low_attendance_students, 0, 8); // Show more on reports
?>

<div class="flex flex-col md:flex-row gap-4 justify-between items-center mb-6">
    <div class="flex items-center gap-3 bg-white dark:bg-gemini-card p-2 rounded-2xl shadow-sm border border-gray-100 dark:border-gemini-border">
        <button class="px-6 py-2.5 bg-brand-50 text-brand-500 dark:bg-brand-900/20 dark:text-brand-400 rounded-xl text-sm font-bold transition-colors">Weekly</button>
        <button class="px-6 py-2.5 text-gray-500 hover:text-gray-900 dark:hover:text-white rounded-xl text-sm font-bold transition-colors">Monthly</button>
        <button class="px-6 py-2.5 text-gray-500 hover:text-gray-900 dark:hover:text-white rounded-xl text-sm font-bold transition-colors">Semester</button>
    </div>
    
    <div class="flex items-center gap-3 w-full md:w-auto">
        <button onclick="exportFullReport('pdf')" class="px-6 py-3.5 bg-gray-100 dark:bg-gemini-input hover:bg-gray-200 dark:hover:bg-gemini-border text-gray-700 dark:text-gray-200 rounded-2xl text-sm font-bold transition-colors flex items-center justify-center gap-2">
            <i class="fa-solid fa-file-pdf text-red-500"></i> Export PDF
        </button>
        <button onclick="exportFullReport('excel')" class="px-6 py-3.5 bg-gray-100 dark:bg-gemini-input hover:bg-gray-200 dark:hover:bg-gemini-border text-gray-700 dark:text-gray-200 rounded-2xl text-sm font-bold transition-colors flex items-center justify-center gap-2">
            <i class="fa-solid fa-file-excel text-green-600"></i> Export Excel
        </button>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-8 shadow-sm border border-gray-100 dark:border-gemini-border lg:col-span-2">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-6">Attendance Trends (Last 7 Days)</h3>
        <div class="h-64 flex items-end justify-between gap-2 pb-6 border-b border-gray-100 dark:border-gemini-border">
            <?php foreach($attendance_counts as $i => $count): 
                $h = ($count / $max_count) * 100;
            ?>
            <div class="w-full flex flex-col items-center gap-3 group">
                <div class="w-full bg-brand-50 dark:bg-brand-900/10 rounded-t-xl rounded-b-sm relative overflow-hidden group-hover:bg-brand-100 dark:group-hover:bg-brand-900/20 transition-colors" style="height: <?= max(5, $h) ?>%;">
                    <div class="absolute bottom-0 left-0 right-0 bg-brand-500 w-full rounded-t-xl transition-all duration-500" style="height: <?= max(5, $h - 20) ?>%;"></div>
                    <div class="absolute top-2 left-0 right-0 text-center opacity-0 group-hover:opacity-100 transition-opacity">
                        <span class="text-[9px] font-bold text-brand-600 dark:text-brand-300"><?= $count ?></span>
                    </div>
                </div>
                <span class="text-[10px] font-bold text-gray-400 uppercase"><?= $days[$i] ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="bg-white dark:bg-gemini-card rounded-[2rem] p-8 shadow-sm border border-gray-100 dark:border-gemini-border">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Attention Needed</h3>
            <span class="px-3 py-1 bg-red-50 text-red-500 dark:bg-red-900/20 dark:text-red-400 text-[10px] font-black uppercase tracking-widest rounded-lg">High Absence</span>
        </div>
        
        <div class="space-y-4">
            <?php if(empty($low_attendance_students)): ?>
                <div class="py-10 text-center">
                    <p class="text-sm text-gray-400">All students are eligible! 🎉</p>
                </div>
            <?php else: foreach($low_attendance_students as $st): ?>
            <div class="flex items-center gap-4 group cursor-pointer hover:bg-gray-50 dark:hover:bg-gemini-input/50 p-2 -mx-2 rounded-xl transition-colors">
                <div class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-gemini-input border border-gray-100 dark:border-gemini-border flex items-center justify-center font-black text-gray-500 shrink-0 shadow-inner group-hover:bg-white dark:group-hover:bg-gemini-card">
                    <?= substr($st['name'], 0, 1) ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-gray-900 dark:text-white truncate"><?= $st['name'] ?></p>
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest truncate"><?= $st['student_id'] ?></p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-black text-red-500"><?= $st['attendance_percentage'] ?>%</p>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
        
        <a href="attendance.php" class="block w-full text-center mt-6 py-3.5 bg-gray-50 dark:bg-gemini-input hover:bg-gray-100 dark:hover:bg-gemini-border text-gray-700 dark:text-gray-300 rounded-xl text-xs font-bold transition-colors">View All Attendance</a>
    </div>
</div>

<script>
function exportFullReport(type) {
    alert("Exporting " + type.toUpperCase() + " report... This will take a few seconds.");
    // Implementation for full system report export
}
</script>

<?php require_once 'views/layouts/header.php'; ?>
