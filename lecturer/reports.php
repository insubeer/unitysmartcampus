<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];

// Get assigned course IDs via assigned classes
$res = $db->query("
    SELECT DISTINCT c.id as course_id 
    FROM lecturer_classes lc 
    JOIN schedules s ON lc.class_id = s.class_id 
    JOIN courses c ON s.course_id = c.id 
    WHERE lc.lecturer_id = $user_id AND c.is_deleted = 0
");
$assigned_ids = [];
while($row = $res->fetch_assoc()) $assigned_ids[] = (int)$row['course_id'];

if (empty($assigned_ids)) {
    $page_title = "My Reports";
    require_once '../views/layouts/header.php';
    echo '<div class="min-h-[60vh] flex flex-col items-center justify-center p-8 animate-fade-in">';
    echo '  <div class="bg-white dark:bg-gemini-card w-full max-w-md p-10 rounded-[2.5rem] shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-none border border-gray-100 dark:border-white/[0.05] text-center relative overflow-hidden group hover:shadow-[0_8px_40px_rgb(236,72,153,0.12)] transition-shadow duration-500">';
    echo '      <div class="absolute inset-0 bg-gradient-to-b from-brand-50/50 to-transparent dark:from-brand-500/5 opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>';
    echo '      <div class="w-24 h-24 bg-gray-50 dark:bg-white/[0.02] rounded-3xl mb-8 mx-auto flex items-center justify-center shadow-inner group-hover:scale-110 transition-transform duration-500">';
    echo '          <i class="fa-solid fa-graduation-cap text-4xl text-gray-300 dark:text-gray-600 group-hover:text-brand-500 transition-colors duration-300"></i>';
    echo '      </div>';
    echo '      <h3 class="text-2xl font-black text-gray-900 dark:text-white mb-3 tracking-tight">No Courses Assigned</h3>';
    echo '      <p class="text-[13px] font-medium text-gray-500 dark:text-gray-400 leading-relaxed mb-8 max-w-[260px] mx-auto">You currently have no course assignments for this semester to view reports.</p>';
    echo '      <a href="dashboard.php" class="inline-flex items-center justify-center bg-gray-900 dark:bg-white text-white dark:text-gray-900 px-8 py-3.5 rounded-2xl text-sm font-bold shadow-lg shadow-gray-200 dark:shadow-white/10 hover:bg-brand-500 dark:hover:bg-brand-500 hover:text-white transition-all duration-300 active:scale-95 group/btn gap-2">';
    echo '          <i class="fa-solid fa-arrow-left group-hover/btn:-translate-x-1 transition-transform"></i> Return to Dashboard';
    echo '      </a>';
    echo '  </div>';
    echo '</div>';
    require_once '../views/layouts/footer.php';
    exit();
}

$ids_str = implode(',', $assigned_ids);

// Stats for assigned courses
$students_res = $db->query("
    SELECT COUNT(DISTINCT s.id) 
    FROM students s 
    JOIN lecturer_classes lc ON s.class_id = lc.class_id 
    WHERE lc.lecturer_id = $user_id AND s.is_deleted = 0
");
$total_students = $students_res->fetch_row()[0] ?? 0;
$attendance_avg_query = "SELECT ROUND(AVG(CASE WHEN status IN ('/', 'P') THEN 100 ELSE 0 END)) 
                        FROM attendance WHERE course_id IN ($ids_str)";
$avg_att = $db->query($attendance_avg_query)->fetch_row()[0] ?? 0;

$page_title = "My Reports";
require_once '../views/layouts/header.php';
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Academic Performance</h2>
        <p class="text-sm text-gray-500">Reports and statistics for your assigned courses.</p>
    </div>
    <div class="flex items-center gap-3">
        <button onclick="exportReport('pdf')" class="px-5 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold flex items-center gap-2">
            <i class="fa-solid fa-file-pdf text-red-500"></i> Export PDF
        </button>
        <button onclick="exportReport('excel')" class="px-5 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-sm font-bold flex items-center gap-2">
            <i class="fa-solid fa-file-excel text-green-600"></i> Export Excel
        </button>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm">
        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">AVG Attendance</p>
        <p class="text-3xl font-black text-brand-500"><?= $avg_att ?>%</p>
    </div>
    <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm">
        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Total Students</p>
        <p class="text-3xl font-black text-gray-900 dark:text-white"><?= $total_students ?></p>
    </div>
    <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm">
        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Active Courses</p>
        <p class="text-3xl font-black text-gray-900 dark:text-white"><?= count($assigned_ids) ?></p>
    </div>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2.5rem] border border-gray-100 dark:border-white/[0.05] shadow-sm overflow-hidden">
    <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/30">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Recent Attendance Records</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-gray-50/50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/10">
                    <th class="p-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest pl-8">Date</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Student</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Course</th>
                    <th class="p-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $records = $db->query("SELECT a.*, s.name as st_name, c.course_name 
                                     FROM attendance a 
                                     JOIN students s ON a.student_id = s.id 
                                     JOIN courses c ON a.course_id = c.id 
                                     WHERE a.course_id IN ($ids_str) 
                                     ORDER BY a.date DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
                foreach($records as $r):
                ?>
                <tr class="text-sm border-b border-gray-50 dark:border-white/5">
                    <td class="p-4 pl-8 text-[12px] font-mono text-gray-400"><?= $r['date'] ?></td>
                    <td class="p-4 font-bold text-gray-700 dark:text-gray-300"><?= htmlspecialchars($r['st_name']) ?></td>
                    <td class="p-4 text-gray-500"><?= htmlspecialchars($r['course_name']) ?></td>
                    <td class="p-4">
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-black <?= $r['status'] == 'A' ? 'bg-red-50 text-red-500' : 'bg-emerald-50 text-emerald-500' ?>">
                            <?= $r['status'] == 'A' ? 'ABSENT' : 'PRESENT' ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function exportReport(type) {
        if (type === 'pdf') {
            window.print();
        } else if (type === 'excel') {
            const table = document.querySelector('table');
            if(!table) return alert('No data to export');
            let csv = [];
            const rows = table.querySelectorAll('tr');
            for(let i=0; i<rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll('td, th');
                for(let j=0; j<cols.length; j++) row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
                csv.push(row.join(','));
            }
            const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('hidden', '');
            a.setAttribute('href', url);
            a.setAttribute('download', 'reports_export.csv');
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
        }
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
