<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db_obj = new Database();
$db = $db_obj->conn;

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

// Admin Stats
$total_users = $db->query("SELECT COUNT(*) FROM users WHERE role IN ('admin', 'lecturer') AND is_deleted = 0")->fetch_row()[0];
$total_students = $db->query("SELECT COUNT(*) FROM students")->fetch_row()[0];
$online_lecturers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'lecturer' AND last_active > NOW() - INTERVAL 5 MINUTE")->fetch_row()[0];

// Average Attendance
$att_res = $db->query("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('/', 'P') THEN 1 ELSE 0 END) as attended FROM attendance")->fetch_assoc();
$avg_attendance = ($att_res && $att_res['total'] > 0) ? round(($att_res['attended'] / $att_res['total']) * 100) : 0;

// 3. Low Attendance Alerts (Centralized Query)
// Fetch threshold from settings
$threshold_res = $db->query("SELECT setting_value FROM system_settings WHERE setting_key = 'attendance_threshold'");
$threshold = ($threshold_res && $threshold_res->num_rows > 0) ? (float)$threshold_res->fetch_assoc()['setting_value'] / 100 : 0.75;

$alert_query = "SELECT COUNT(*) FROM (
    SELECT student_id, 
           COUNT(*) as total, 
           SUM(CASE WHEN status IN ('/', 'P') THEN 1 ELSE 0 END) as attended 
    FROM attendance 
    GROUP BY student_id
    HAVING (attended / total) < $threshold
) as low_att";
$active_alerts = $db->query($alert_query)->fetch_row()[0] ?? 0;

// 4. Fetch Recent Attendance Activity Logs
$activity_logs_query = "SELECT al.*, u.name as lecturer_name, c.course_name 
                        FROM attendance_logs al 
                        JOIN users u ON al.lecturer_id = u.id 
                        JOIN courses c ON al.course_id = c.id 
                        ORDER BY al.created_at DESC LIMIT 6";
$activity_logs_res = $db->query($activity_logs_query);
$activity_logs = $activity_logs_res ? $activity_logs_res->fetch_all(MYSQLI_ASSOC) : [];

// 5. Analytics Data
// Attendance Trend (Last 7 Days)
$trend_data = [];
$trend_labels = [];
for($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $count = $db->query("SELECT COUNT(*) FROM attendance WHERE date = '$date' AND status IN ('/', 'P')")->fetch_row()[0];
    $trend_data[] = $count;
    $trend_labels[] = date('D', strtotime($date));
}

// Faculty Distribution
$faculty_dist = $db->query("SELECT f.faculty_name as name, COUNT(s.id) as count 
                           FROM faculties f 
                           LEFT JOIN students s ON f.id = s.faculty_id 
                           WHERE f.is_deleted = 0
                           GROUP BY f.id")->fetch_all(MYSQLI_ASSOC);

$page_title = "Admin Overview";
require_once '../views/layouts/header.php';
?>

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
    <div class="bg-white dark:bg-gemini-card rounded-2xl p-6 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] relative overflow-hidden group hover:-translate-y-1 transition-all duration-300">
        <div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
            <i class="fa-solid fa-signal text-6xl text-brand-500"></i>
        </div>
        <div class="relative z-10 flex flex-col h-full justify-between">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-8 h-8 rounded-lg bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center border border-brand-100 dark:border-brand-500/20 shadow-[0_0_10px_rgba(236,72,153,0.2)]">
                    <i class="fa-solid fa-signal text-sm"></i>
                </div>
                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-[0.15em]">Online Lecturers</p>
            </div>
            <div>
                <h3 id="online-lecturers-count" class="text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2"><?= $online_lecturers ?></h3>
                <span class="inline-block text-[10px] font-semibold text-brand-600 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/10 px-2.5 py-1 rounded-md flex items-center gap-1.5 w-max">
                    <span class="w-1.5 h-1.5 rounded-full bg-brand-500 animate-pulse"></span> Active Now
                </span>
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
                <h2 class="text-2xl lg:text-3xl font-bold mb-3 tracking-tight">System Administration</h2>
                <p class="text-brand-50 font-medium mb-8 max-w-lg leading-relaxed text-sm lg:text-base opacity-90">Manage users, courses, faculties, and monitor system-wide attendance with the Unity SmartCampus Admin Suite.</p>
            </div>
            <a href="users.php" class="inline-flex items-center justify-center bg-white text-brand-600 px-6 py-3 rounded-xl font-semibold hover:bg-brand-50 transition-all shadow-sm gap-2 w-max group/btn active:scale-95">
                Manage Users <i class="fa-solid fa-arrow-right group-hover/btn:translate-x-1 transition-transform"></i>
            </a>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white dark:bg-gemini-card rounded-3xl p-7 shadow-[0_2px_10px_rgba(0,0,0,0.02)] border border-gray-100 dark:border-white/[0.05] flex flex-col">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base font-bold text-gray-900 dark:text-white tracking-tight">Admin Actions</h3>
            <i class="fa-solid fa-bolt text-gray-300 dark:text-gray-600 text-sm"></i>
        </div>
        <div class="space-y-3 flex-1 flex flex-col justify-center">
            <a href="attendance.php" class="flex items-center gap-4 p-3.5 rounded-2xl hover:bg-gray-50 dark:hover:bg-white/[0.03] border border-transparent hover:border-gray-100 dark:hover:border-white/[0.05] group transition-all duration-200">
                <div class="w-10 h-10 rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center shrink-0 shadow-sm">
                    <i class="fa-solid fa-check-to-slot"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-gray-200 text-sm mb-0.5">Control Attendance</h4>
                    <p class="text-[11px] text-gray-500">Edit or mark any record</p>
                </div>
                <i class="fa-solid fa-chevron-right ml-auto text-gray-300 dark:text-gray-600 group-hover:text-brand-500 group-hover:translate-x-1 transition-all"></i>
            </a>
            
            <a href="reports.php" class="flex items-center gap-4 p-3.5 rounded-2xl hover:bg-gray-50 dark:hover:bg-white/[0.03] border border-transparent hover:border-gray-100 dark:hover:border-white/[0.05] group transition-all duration-200">
                <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-500/10 text-blue-500 flex items-center justify-center shrink-0 shadow-sm">
                    <i class="fa-solid fa-file-export"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-gray-200 text-sm mb-0.5">View Reports</h4>
                    <p class="text-[11px] text-gray-500">Global attendance stats</p>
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

    <!-- Charts Row -->
    <div class="xl:col-span-2 bg-white dark:bg-gemini-card rounded-[2.5rem] p-8 shadow-sm border border-gray-100 dark:border-white/[0.05]">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white">Attendance Trends</h3>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Global Activity Over 7 Days</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-brand-500"></span>
                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Present Count</span>
            </div>
        </div>
        <div class="h-[300px] w-full">
            <canvas id="attendanceChart"></canvas>
        </div>
    </div>

    <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] p-8 shadow-sm border border-gray-100 dark:border-white/[0.05]">
        <div class="mb-8">
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Faculty Enrollment</h3>
            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Student Distribution</p>
        </div>
        <div class="h-[250px] relative">
            <canvas id="facultyChart"></canvas>
        </div>
        <div class="mt-6 space-y-2 max-h-[100px] overflow-y-auto pr-2 custom-scrollbar">
            <?php foreach($faculty_dist as $f): ?>
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-gray-500 dark:text-gray-400 font-medium"><?= htmlspecialchars($f['name']) ?></span>
                <span class="font-bold text-gray-900 dark:text-white"><?= $f['count'] ?> Students</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-8 mt-8">
    <!-- Attendance Activity Log -->
    <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-fade-in" style="animation-delay: 0.2s;">
        <div class="p-8 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/20 dark:bg-white/[0.01]">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1">Attendance Activity Log</h3>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Recent Actions</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/30 dark:bg-white/[0.01] border-b border-gray-100 dark:border-white/[0.05]">
                        <th class="p-5 text-[10px] font-black text-gray-400 uppercase tracking-widest pl-10">Lecturer</th>
                        <th class="p-5 text-[10px] font-black text-gray-400 uppercase tracking-widest">Action</th>
                        <th class="p-5 text-[10px] font-black text-gray-400 uppercase tracking-widest">Course</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                    <?php if(empty($activity_logs)): ?>
                    <tr><td colspan="3" class="p-10 text-center text-gray-400 text-xs">No activity</td></tr>
                    <?php else: ?>
                        <?php foreach($activity_logs as $log): ?>
                        <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-all">
                            <td class="p-5 pl-10">
                                <p class="text-sm font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($log['lecturer_name']) ?></p>
                            </td>
                            <td class="p-5">
                                <span class="text-[10px] font-black uppercase text-emerald-500"><?= $log['action_type'] ?></span>
                            </td>
                            <td class="p-5">
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($log['course_name']) ?></p>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Live Lecturer Monitoring -->
    <div class="bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-fade-in" style="animation-delay: 0.3s;">
        <div class="p-8 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/20 dark:bg-white/[0.01]">
            <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-1">Live Lecturer Monitoring</h3>
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Actively Online Now</p>
            </div>
        </div>
        <div class="p-6">
            <div class="space-y-4">
                <?php
                $live_lecturers = $db->query("SELECT name, last_active FROM users WHERE role = 'lecturer' AND last_active > NOW() - INTERVAL 5 MINUTE ORDER BY last_active DESC")->fetch_all(MYSQLI_ASSOC);
                if (empty($live_lecturers)): ?>
                    <p class="text-center py-10 text-gray-400 text-xs italic">No lecturers currently online.</p>
                <?php else: ?>
                    <?php foreach($live_lecturers as $ll): ?>
                    <div class="flex items-center justify-between p-4 rounded-2xl bg-gray-50 dark:bg-white/[0.02] border border-gray-100 dark:border-white/5">
                        <div class="flex items-center gap-3">
                            <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                            <span class="text-sm font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($ll['name']) ?></span>
                        </div>
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Active <?= date('H:i', strtotime($ll['last_active'])) ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</style>

<script>
    // Attendance Trend Chart
    const trendCtx = document.getElementById('attendanceChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($trend_labels) ?>,
            datasets: [{
                label: 'Attendance',
                data: <?= json_encode($trend_data) ?>,
                borderColor: '#ec4899',
                backgroundColor: 'rgba(236, 72, 153, 0.1)',
                borderWidth: 4,
                tension: 0.4,
                pointBackgroundColor: '#ec4899',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.03)' },
                    ticks: { font: { size: 10, weight: 'bold' } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10, weight: 'bold' } }
                }
            }
        }
    });

    // Faculty Chart
    const facultyCtx = document.getElementById('facultyChart').getContext('2d');
    new Chart(facultyCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($faculty_dist, 'name')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($faculty_dist, 'count')) ?>,
                backgroundColor: [
                    '#ec4899', '#3b82f6', '#10b881', '#8b5cf6', '#f59e0b', '#06b6d4', '#6366f1'
                ],
                borderWidth: 0,
                hoverOffset: 20
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '75%',
            plugins: {
                legend: { display: false }
            }
        }
    });
</script>

<?php require_once '../views/layouts/footer.php'; ?>
