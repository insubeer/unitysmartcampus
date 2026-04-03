<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkFolderAccess();

$page_title = "My Schedule";
require_once '../views/layouts/header.php';

$db = new Database();
$conn = $db->conn;

$role = $_SESSION['role'] ?? 'lecturer';
$user_id = $_SESSION['user_id'];

// Get current day name and time
date_default_timezone_set('Africa/Addis_Ababa');
$current_day = date('l'); 
$current_time = date('H:i:s');

$today = date('Y-m-d');
// Fetch Schedule for Lecturer (Permanent assignments + Temporary replacements)
$query = "
    SELECT s.*, c.course_name, c.course_code, cl.class_name,
           ov.override_type, ov.new_course, ov.extension_minutes
    FROM schedules s 
    JOIN courses c ON s.course_id = c.id 
    JOIN classes cl ON s.class_id = cl.id 
    LEFT JOIN schedule_overrides ov ON s.class_id = ov.class_id AND ov.override_date = '$today'
    WHERE s.day = '$current_day' 
    AND (
        s.class_id IN (SELECT class_id FROM lecturer_classes WHERE lecturer_id = $user_id)
        OR 
        (ov.new_lecturer_id = $user_id AND ov.override_date = '$today')
    )
    AND c.is_deleted = 0
    ORDER BY s.start_time ASC
";
$schedule_res = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 p-8 bg-white dark:bg-gemini-card rounded-[2rem] border border-gray-100 dark:border-white/[0.05] shadow-sm animate-fade-in overflow-hidden relative">
    <div class="absolute top-0 right-0 w-64 h-64 bg-brand-500/5 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>
    <div class="relative z-10">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-1">My Daily Schedule</h2>
        <p class="text-sm text-gray-500">View your assigned classes and their details for today.</p>
    </div>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2rem] p-8 shadow-sm border border-gray-100 dark:border-white/[0.05] mb-8 animate-fade-in relative overflow-hidden">
    <div class="flex justify-between items-center mb-6 relative z-10">
        <h3 class="text-xl font-bold text-gray-900 dark:text-white"><?= $current_day ?>'s Timetable</h3>
        <div class="flex gap-2">
            <button class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/[0.03] text-gray-400 hover:text-brand-500 transition-colors flex items-center justify-center"><i class="fa-solid fa-chevron-left text-sm"></i></button>
            <button class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/[0.03] text-gray-400 hover:text-brand-500 transition-colors flex items-center justify-center"><i class="fa-solid fa-chevron-right text-sm"></i></button>
        </div>
    </div>
    
    <div class="flex flex-col gap-4 relative z-10">
        <?php if(empty($schedule_res)): ?>
            <div class="py-20 text-center">
                <i class="fa-solid fa-calendar-xmark text-5xl text-gray-100 dark:text-gray-700 mb-4 block"></i>
                <p class="text-gray-400 font-medium">You have no classes scheduled for today.</p>
            </div>
        <?php else: foreach($schedule_res as $slot): 
            $start = $slot['start_time'];
            $end = $slot['end_time'];
            
            $status = 'upcoming';
            if ($current_time > $end) $status = 'completed';
            elseif ($current_time >= $start && $current_time <= $end) $status = 'current';

            // Check for cancellation override
            $is_cancelled = ($slot['override_type'] === 'cancel');
            $is_swapped = ($slot['override_type'] === 'swap_course' && $slot['new_course']);
            
            $isCurrent = $status === 'current' && !$is_cancelled;
            $bg = $is_cancelled ? 'bg-rose-50/50 dark:bg-rose-900/10 border-rose-100 dark:border-rose-900/20 opacity-75' : ($isCurrent ? 'bg-brand-50 dark:bg-brand-900/10 border-brand-100 dark:border-brand-900/30 shadow-sm' : 'bg-white dark:bg-gemini-card border-gray-100 dark:border-white/[0.05]');
        ?>
        <div class="flex flex-col sm:flex-row p-5 rounded-2xl border <?= $bg ?> hover:shadow-md transition-shadow group">
            <div class="w-full sm:w-48 mb-4 sm:mb-0 flex items-center gap-3 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full <?= $isCurrent ? 'bg-brand-500 animate-pulse' : ($status === 'completed' ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-white/10') ?>"></div>
                <span class="text-sm font-bold <?= $isCurrent ? 'text-brand-600 dark:text-brand-400' : 'text-gray-500' ?>"><?= date('h:i A', strtotime($start)) ?> - <?= date('h:i A', strtotime($end)) ?></span>
            </div>
            <div class="flex-1 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-t sm:border-t-0 sm:border-l border-gray-100 dark:border-white/[0.05] pt-4 sm:pt-0 sm:pl-6">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <h4 class="text-base font-bold text-gray-900 dark:text-white group-hover:text-brand-500 transition-colors">
                            <?= $is_swapped ? htmlspecialchars($slot['new_course']) : htmlspecialchars($slot['course_name']) ?>
                            <span class="text-[10px] text-gray-400 font-medium ml-2 font-mono">[<?= htmlspecialchars($slot['class_name']) ?>]</span>
                        </h4>
                        <?php if($is_cancelled): ?>
                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-400 text-[9px] font-black uppercase tracking-wider flex items-center gap-1"><i class="fa-solid fa-ban"></i> Cancelled by Admin</span>
                        <?php elseif($is_swapped): ?>
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400 text-[9px] font-black uppercase tracking-wider flex items-center gap-1"><i class="fa-solid fa-arrows-rotate"></i> Swapped Course</span>
                        <?php elseif($isCurrent): ?>
                            <span class="px-2 py-0.5 rounded bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400 text-[9px] font-black uppercase tracking-wider flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span> Ongoing class</span>
                        <?php elseif($status === 'upcoming'): ?>
                            <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300 text-[9px] font-black uppercase tracking-wider flex items-center gap-1"><span class="w-1.5 h-1.5 border border-gray-400 rounded-full bg-transparent"></span> Upcoming class</span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400 text-[9px] font-black uppercase tracking-wider flex items-center gap-1"><i class="fa-solid fa-lock text-[8px]"></i> Closed class</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-3 text-xs font-bold text-gray-400 uppercase tracking-wider mt-1">
                        <span class="flex items-center gap-1"><i class="fa-solid fa-door-open"></i> <?= htmlspecialchars($slot['room'] ?? 'N/A') ?></span>
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-white/10"></span>
                        <span>Section <?= $slot['section'] ?></span>
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-white/10"></span>
                        <span class="capitalize"><?= $slot['shift'] ?></span>
                    </div>
                </div>
                <a href="attendance.php?class_id=<?= $slot['class_id'] ?>" class="px-6 py-2.5 rounded-xl text-sm font-bold transition-all active:scale-95 flex items-center gap-2 <?= ($isCurrent && !$is_cancelled) ? 'bg-brand-500 text-white shadow-md' : 'bg-gray-50 text-gray-700 dark:bg-white/[0.03] dark:text-gray-300' ?> <?= $is_cancelled ? 'pointer-events-none opacity-50 grayscale' : '' ?>">
                    <?= $is_cancelled ? 'No Class Today' : 'Take Attendance' ?> <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<?php require_once '../views/layouts/header.php'; ?>
