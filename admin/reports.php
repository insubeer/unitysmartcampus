<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$page_title = "Global Reports & Analytics";
require_once '../views/layouts/header.php';

// 1. Fetch Blocked Groups (Classes with students having > 5 absences)
$blocked_groups_query = "SELECT c.id, c.class_name, sem.semester_number, f.faculty_name
                        FROM classes c
                        JOIN semesters sem ON c.semester_id = sem.id
                        JOIN faculties f ON c.faculty_id = f.id
                        WHERE c.id IN (
                            SELECT s.class_id FROM students s
                            JOIN attendance a ON s.id = a.student_id
                            WHERE a.status = 'A' AND s.is_deleted = 0
                            GROUP BY s.id
                            HAVING COUNT(a.id) > 5
                        )";
$classes_res = $db->query($blocked_groups_query);
$classes = $classes_res ? $classes_res->fetch_all(MYSQLI_ASSOC) : [];

// 2. Fetch Global Attendance Stats
$total_att = $db->query("SELECT COUNT(*) FROM attendance")->fetch_row()[0];
$attended = $db->query("SELECT COUNT(*) FROM attendance WHERE status IN ('/', 'P')")->fetch_row()[0];
$global_avg = ($total_att > 0) ? round(($attended / $total_att) * 100) : 0;

// 3. Fetch Recent Attendance with Comments
$recent_attendance_query = "SELECT a.*, s.name as student_name, c.course_name, u.name as lecturer_name 
                            FROM attendance a 
                            JOIN students s ON a.student_id = s.id 
                            JOIN courses c ON a.course_id = c.id 
                            JOIN users u ON a.marked_by = u.id 
                            WHERE a.comment IS NOT NULL AND a.comment != ''
                            ORDER BY a.date DESC LIMIT 10";
$recent_comments = $db->query($recent_attendance_query)->fetch_all(MYSQLI_ASSOC);

// 4. Weekly Breakdown (Present vs Absent)
$weekly_present = [];
$weekly_absent = [];
$weekly_labels = [];
for($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $p = $db->query("SELECT COUNT(*) FROM attendance WHERE date = '$date' AND status IN ('/', 'P')")->fetch_row()[0];
    $a = $db->query("SELECT COUNT(*) FROM attendance WHERE date = '$date' AND status = 'A'")->fetch_row()[0];
    $weekly_present[] = $p;
    $weekly_absent[] = $a;
    $weekly_labels[] = date('D (j/m)', strtotime($date));
}

// 5. Course Performance Leaderboard
$course_performance = $db->query("
    SELECT c.course_name, 
           COUNT(a.id) as total,
           SUM(CASE WHEN a.status IN ('/', 'P') THEN 1 ELSE 0 END) as attended
    FROM courses c
    LEFT JOIN attendance a ON c.id = a.course_id
    WHERE c.is_deleted = 0
    GROUP BY c.id
    HAVING total > 0
    ORDER BY (attended / total) DESC
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);

// 6. Most Unattended Lectures (Per session, lowest first)
$unattended_sessions = $db->query("
    SELECT c.course_name, cl.class_name as class_section, a.date, a.section as session,
           u.name as lecturer_name,
           COUNT(a.id) as total,
           SUM(CASE WHEN a.status IN ('/', 'P') THEN 1 ELSE 0 END) as attended
    FROM attendance a
    JOIN courses c ON a.course_id = c.id AND c.is_deleted = 0
    JOIN users u ON a.marked_by = u.id AND u.is_deleted = 0
    JOIN classes cl ON a.class_id = cl.id
    GROUP BY c.id, cl.id, a.date, a.section, u.id
    ORDER BY (attended / total) ASC
    LIMIT 6
")->fetch_all(MYSQLI_ASSOC);

// 7. Most Absent Students (Global leaderboard)
$most_absent_students = $db->query("
    SELECT s.id, s.name, cl.class_name, s.phone, COUNT(a.id) as total_absences
    FROM students s
    JOIN attendance a ON s.id = a.student_id
    JOIN classes cl ON s.class_id = cl.id
    WHERE a.status = 'A' AND s.is_deleted = 0
    GROUP BY s.id
    ORDER BY total_absences DESC
    LIMIT 20
")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-10">
    <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Most Unattended Lectures</h2>
    <p class="text-sm text-gray-500 mb-6">Sessions with the lowest attendance rates recorded.</p>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach($unattended_sessions as $us): 
            $pct = round(($us['attended'] / $us['total']) * 100);
        ?>
        <div class="bg-rose-50/50 dark:bg-rose-500/5 rounded-[2.5rem] p-6 border border-rose-100 dark:border-rose-500/20 shadow-sm relative overflow-hidden group">
            <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-rose-500/10 rounded-full blur-2xl"></div>
            <div class="flex justify-between items-start mb-4">
                <div class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-500/10 text-rose-500 flex items-center justify-center border border-rose-100 dark:border-rose-500/20">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <span class="px-3 py-1 bg-rose-100 dark:bg-rose-500/20 text-rose-600 dark:text-rose-400 text-[10px] font-black rounded-lg"><?= $pct ?>% ATTENDANCE</span>
            </div>
            <h3 class="text-sm font-bold text-gray-900 dark:text-white truncate"><?= htmlspecialchars($us['course_name']) ?></h3>
            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest"><?= date('M j, Y', strtotime($us['date'])) ?> &bull; Session <?= htmlspecialchars($us['session']) ?></p>
            <div class="mt-3 flex items-center gap-2">
                <div class="w-5 h-5 rounded-full bg-rose-100 dark:bg-rose-500/20 flex items-center justify-center">
                    <i class="fa-solid fa-user-tie text-[8px] text-rose-500"></i>
                </div>
                <p class="text-[9px] font-bold text-gray-500 uppercase tracking-tight"><?= htmlspecialchars($us['lecturer_name']) ?></p>
            </div>
            <p class="text-[9px] font-black text-rose-400 uppercase mt-2">Class <?= htmlspecialchars($us['class_section']) ?> &bull; <?= $us['attended'] ?>/<?= $us['total'] ?> Present</p>
        </div>
        <?php endforeach; ?>
    </div>
</div>


<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Stats Column -->
    <div class="lg:col-span-1 space-y-6">
        <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm">
            <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-6">Global Average</h3>
            <div class="relative w-32 h-32 mx-auto mb-6">
                <canvas id="globalGaugeChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pt-4">
                    <span class="text-2xl font-black text-gray-900 dark:text-white"><?= $global_avg ?>%</span>
                    <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest">Attendance</span>
                </div>
            </div>
            <p class="text-center text-xs text-gray-500 px-4">System-wide attendance average for the current semester.</p>
        </div>

        <div class="bg-white dark:bg-gemini-card rounded-3xl p-6 border border-gray-100 dark:border-white/[0.05] shadow-sm">
            <h3 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-4">Course Performance</h3>
            <div class="space-y-4">
                <?php foreach(array_slice($course_performance, 0, 5) as $cp): 
                    $pct = round(($cp['attended'] / $cp['total']) * 100);
                    $color = $pct >= 85 ? 'emerald' : ($pct >= 75 ? 'blue' : 'amber');
                ?>
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <span class="text-[11px] font-bold text-gray-700 dark:text-gray-300 truncate w-32"><?= htmlspecialchars($cp['course_name']) ?></span>
                        <span class="text-[10px] font-black text-<?= $color ?>-500"><?= $pct ?>%</span>
                    </div>
                    <div class="w-full h-1.5 bg-gray-100 dark:bg-white/5 rounded-full overflow-hidden">
                        <div class="h-full bg-<?= $color ?>-500 rounded-full" style="width: <?= $pct ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Comments / Feedback Column -->
    <div class="lg:col-span-2">
        <div class="bg-white dark:bg-gemini-card rounded-3xl border border-gray-100 dark:border-white/[0.05] shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] bg-gray-50/30">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Lecturer Comments</h3>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-white/[0.05]">
                <?php if(empty($recent_comments)): ?>
                    <div class="p-10 text-center text-gray-400 text-sm italic">No lecturer comments found.</div>
                <?php else: ?>
                    <?php foreach($recent_comments as $rc): ?>
                    <div class="p-5 hover:bg-gray-50/50 dark:hover:bg-white/5 transition-all">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-brand-500"><?= htmlspecialchars($rc['lecturer_name']) ?></span>
                                <span class="text-[10px] text-gray-400 font-medium">on <?= htmlspecialchars($rc['student_name']) ?></span>
                            </div>
                            <span class="text-[10px] text-gray-400 font-mono"><?= date('M j, Y', strtotime($rc['date'])) ?></span>
                        </div>
                        <p class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed italic">"<?= htmlspecialchars($rc['comment']) ?>"</p>
                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest bg-gray-100 dark:bg-white/10 px-2 py-0.5 rounded"><?= htmlspecialchars($rc['course_name']) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="mt-8 bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden">
    <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center bg-gray-50/30">
        <div>
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Most Absent Students</h3>
            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Global ranking of students with highest cumulative absences</p>
        </div>
        <button onclick="toggleAllStudents()" id="toggleStudentsBtn" class="px-4 py-2 bg-brand-50 dark:bg-brand-500/10 text-[10px] font-black text-brand-500 uppercase rounded-xl hover:bg-brand-100 transition-all">View All Top 20</button>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50/50 dark:bg-white/[0.02] border-b border-gray-100 dark:border-white/5">
                    <th class="p-6 text-[10px] font-bold text-gray-400 uppercase tracking-widest pl-10">Student Name</th>
                    <th class="p-6 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Primary Class</th>
                    <th class="p-6 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Frequency</th>
                    <th class="p-6 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Action</th>
                </tr>
            </thead>
            <tbody id="absentStudentsTable" class="divide-y divide-gray-100 dark:divide-white/[0.02]">
                <?php foreach($most_absent_students as $index => $st): ?>
                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.01] transition-all <?= $index >= 10 ? 'hidden extra-student' : '' ?>">
                    <td class="p-6 pl-10">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-rose-50 dark:bg-rose-500/10 text-rose-500 flex items-center justify-center font-bold text-xs">
                                <?= $index + 1 ?>
                            </div>
                            <span class="text-sm font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($st['name']) ?></span>
                        </div>
                    </td>
                    <td class="p-6">
                        <span class="text-xs font-medium text-gray-500"><?= htmlspecialchars($st['class_name'] ?: 'N/A') ?></span>
                    </td>
                    <td class="p-6">
                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1 bg-rose-100 dark:bg-rose-500/20 text-rose-600 dark:text-rose-400 text-[10px] font-black rounded-lg">ABSENT <?= $st['total_absences'] ?> DAYS</span>
                        </div>
                    </td>
                    <td class="p-6">
                        <div class="flex justify-center gap-2">
                            <button onclick="viewStudentDetails(<?= $st['id'] ?>)" class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-brand-50 dark:hover:bg-brand-500/10 text-gray-400 hover:text-brand-500 transition-all flex items-center justify-center" title="View Details">
                                <i class="fa-solid fa-eye text-sm"></i>
                            </button>
                            <?php if(!empty($st['phone'])): ?>
                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $st['phone']) ?>" target="_blank" class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/5 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 text-gray-400 hover:text-emerald-500 transition-all flex items-center justify-center" title="WhatsApp Contact">
                                <i class="fa-solid fa-whatsapp text-sm"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="mt-8 bg-white dark:bg-gemini-card rounded-[2.5rem] p-8 shadow-sm border border-gray-100 dark:border-white/[0.05]">
    <div class="mb-8">
        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Comparative Activity</h3>
        <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Present vs Absent (Last 7 Days)</p>
    </div>
    <div class="h-[350px]">
        <canvas id="weeklyCompareChart"></canvas>
    </div>
</div>

<script>
    // Global Gauge Chart
    const gaugeCtx = document.getElementById('globalGaugeChart').getContext('2d');
    new Chart(gaugeCtx, {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [<?= $global_avg ?>, <?= 100 - $global_avg ?>],
                backgroundColor: ['#ec4899', 'rgba(0,0,0,0.05)'],
                borderWidth: 0,
                circumference: 270,
                rotation: 225,
                cutout: '85%',
                borderRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { enabled: false } }
        }
    });

    // Weekly Compare Chart
    const compareCtx = document.getElementById('weeklyCompareChart').getContext('2d');
    const gradientPresent = compareCtx.createLinearGradient(0, 0, 0, 400);
    gradientPresent.addColorStop(0, 'rgba(16, 184, 129, 0.4)');
    gradientPresent.addColorStop(1, 'rgba(16, 184, 129, 0.0)');

    const gradientAbsent = compareCtx.createLinearGradient(0, 0, 0, 400);
    gradientAbsent.addColorStop(0, 'rgba(239, 68, 68, 0.4)');
    gradientAbsent.addColorStop(1, 'rgba(239, 68, 68, 0.0)');

    new Chart(compareCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($weekly_labels) ?>,
            datasets: [
                {
                    label: 'Present',
                    data: <?= json_encode($weekly_present) ?>,
                    borderColor: '#10b881',
                    backgroundColor: gradientPresent,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderWidth: 2
                },
                {
                    label: 'Absent',
                    data: <?= json_encode($weekly_absent) ?>,
                    borderColor: '#ef4444',
                    backgroundColor: gradientAbsent,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderWidth: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: { boxWidth: 8, usePointStyle: true, font: { size: 10, weight: 'bold' } }
                },
                tooltip: {
                    backgroundColor: 'rgba(255,255,255,0.9)',
                    titleColor: '#000',
                    bodyColor: '#666',
                    borderColor: '#eee',
                    borderWidth: 1,
                    padding: 12,
                    boxPadding: 6,
                    usePointStyle: true
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.03)', drawBorder: false },
                    ticks: { font: { size: 10, weight: 'bold' } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 10, weight: 'bold' } }
                }
            }
        }
    });

    function viewStudentDetails(id) {
        fetch(`../api/get_student_reports.php?student_id=${id}`)
            .then(res => res.json())
            .then(res => {
                if (res.success) {
                    document.getElementById('modalStudentName').innerText = res.student.name;
                    document.getElementById('modalStudentID').innerText = 'ID: ' + res.student.student_id;
                    
                    let html = '';
                    if (res.reports.length === 0) {
                        html = '<p class="text-center text-gray-500 py-10 italic">No absence records found for this student.</p>';
                    } else {
                        res.reports.forEach(r => {
                            const sectionsArray = r.sections.split(',');
                            let displaySession = '';
                            
                            // If both S1 and S2 are present in sections (full day absent)
                            if (sectionsArray.includes('S1') && sectionsArray.includes('S2')) {
                                displaySession = ''; // Only show day name
                            } else {
                                displaySession = sectionsArray.join(' & ');
                            }

                            const commentsArray = r.comments ? r.comments.split(' || ') : [];
                            let commentsHtml = '';
                            commentsArray.forEach(c => {
                                if (!c.includes('No comment')) {
                                    commentsHtml += `<p class="mt-2 text-[11px] text-rose-500 font-medium bg-rose-50 dark:bg-rose-500/10 px-3 py-1.5 rounded-xl border border-rose-100 dark:border-rose-500/20"><i class="fa-solid fa-comment-dots mr-1.5"></i> ${c}</p>`;
                                }
                            });

                            html += `
                                <div class="p-6 rounded-[2rem] bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/5 shadow-sm">
                                    <div class="flex items-center justify-between mb-3">
                                        <div>
                                            <h4 class="text-sm font-bold text-gray-900 dark:text-white line-clamp-1">${r.courses}</h4>
                                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest">${r.day_name} ${displaySession} &bull; ${r.date}</p>
                                        </div>
                                        <span class="px-3 py-1 bg-red-50 text-red-500 text-[10px] font-black rounded-lg">ABSENT</span>
                                    </div>
                                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-tight mb-2">Class: ${res.student.class_name || 'N/A'}</p>
                                    ${commentsHtml}
                                </div>
                            `;
                        });
                    }
                    document.getElementById('modalContent').innerHTML = html;
                    document.getElementById('studentModal').classList.remove('hidden');
                }
            });
    }

    function toggleAllStudents() {
        const extra = document.querySelectorAll('.extra-student');
        const btn = document.getElementById('toggleStudentsBtn');
        const isHidden = extra[0].classList.contains('hidden');
        
        extra.forEach(el => el.classList.toggle('hidden'));
        btn.innerText = isHidden ? 'Show Less' : 'View All Top 20';
    }

    function closeStudentModal() {
        document.getElementById('studentModal').classList.add('hidden');
    }
</script>
<?php require_once '../views/layouts/footer.php'; ?>
