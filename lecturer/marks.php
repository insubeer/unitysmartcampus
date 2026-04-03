<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
// Requirement: "Admin users must NOT have access... Only Assistant Lecturers"
AuthMiddleware::checkFolderAccess();

$db_obj = new Database();
$db = $db_obj->conn;

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$assigned_courses_res = $db->query("
    SELECT DISTINCT c.id as course_id, c.course_name, c.course_code, 
           cl.id as class_id, cl.class_name
    FROM lecturer_classes lc
    JOIN classes cl ON lc.class_id = cl.id
    JOIN schedules s ON cl.id = s.class_id
    JOIN courses c ON s.course_id = c.id
    WHERE lc.lecturer_id = $user_id AND c.is_deleted = 0
    ORDER BY cl.class_name ASC, c.course_name ASC
");
$assigned_courses = $assigned_courses_res->fetch_all(MYSQLI_ASSOC);

if (empty($assigned_courses)) {
    echo '<div class="min-h-[70vh] flex flex-col items-center justify-center p-8 animate-fade-in">';
    echo '  <div class="bg-white dark:bg-gemini-card w-full max-w-lg p-12 rounded-[3rem] shadow-[0_20px_50px_rgba(0,0,0,0.05)] border border-gray-100 dark:border-white/[0.05] text-center relative overflow-hidden group">';
    echo '      <div class="absolute top-0 right-0 w-64 h-64 bg-amber-500/5 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>';
    echo '      <div class="absolute bottom-0 left-0 w-48 h-48 bg-brand-500/5 rounded-full blur-3xl translate-y-1/2 -translate-x-1/2"></div>';
    echo '      <div class="relative z-10">';
    echo '          <div class="w-28 h-28 bg-amber-50 dark:bg-amber-500/10 rounded-[2rem] mb-10 mx-auto flex items-center justify-center shadow-inner ring-4 ring-white dark:ring-white/5 transition-transform group-hover:scale-110 duration-500">';
    echo '              <i class="fa-solid fa-graduation-cap text-5xl text-amber-500 drop-shadow-sm"></i>';
    echo '          </div>';
    echo '          <h3 class="text-3xl font-black text-gray-900 dark:text-white mb-4 tracking-tight">No Courses Assigned</h3>';
    echo '          <p class="text-[15px] font-medium text-gray-500 dark:text-gray-400 leading-relaxed mb-10 max-w-[320px] mx-auto">It looks like you haven\'t been assigned to any course sections for grading yet. Once the administrator maps your schedule, they will appear here automatically.</p>';
    echo '          <div class="flex flex-col sm:flex-row items-center justify-center gap-4">';
    echo '              <a href="dashboard.php" class="w-full sm:w-auto inline-flex items-center justify-center bg-gray-900 dark:bg-white text-white dark:text-gray-900 px-10 py-4 rounded-2xl text-[14px] font-black shadow-xl hover:bg-brand-500 dark:hover:bg-brand-500 hover:text-white transition-all active:scale-95 gap-3 group/btn">';
    echo '                  <i class="fa-solid fa-arrow-left group-hover/btn:-translate-x-1 transition-transform"></i> Return to Dashboard';
    echo '              </a>';
    echo '          </div>';
    echo '      </div>';
    echo '  </div>';
    echo '</div>';
    require_once '../views/layouts/footer.php';
    exit();
}

$selected_combo = isset($_GET['combo']) ? $_GET['combo'] : ($assigned_courses[0]['course_id'] . '_' . $assigned_courses[0]['class_id']);
$parts = explode('_', $selected_combo);
$course_id = (int)$parts[0];
$current_class_id = (int)($parts[1] ?? 0);

// Security Check: Is this course/class assigned to this lecturer?
$is_assigned = false;
$current_course = null;
foreach($assigned_courses as $c) {
    if ($c['course_id'] == $course_id && $c['class_id'] == $current_class_id) {
        $is_assigned = true;
        $current_course = $c;
        break;
    }
}

if (!$is_assigned) {
    echo '<div class="min-h-[60vh] flex flex-col items-center justify-center p-8 animate-fade-in">';
    echo '  <div class="bg-white dark:bg-gemini-card w-full max-w-md p-10 rounded-[2.5rem] shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-none border border-gray-100 dark:border-white/[0.05] text-center relative overflow-hidden group hover:shadow-[0_8px_40px_rgb(225,29,72,0.12)] transition-shadow duration-500">';
    echo '      <div class="absolute inset-0 bg-gradient-to-b from-rose-50/50 to-transparent dark:from-rose-500/5 opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>';
    echo '      <div class="w-24 h-24 bg-gray-50 dark:bg-white/[0.02] rounded-3xl mb-8 mx-auto flex items-center justify-center shadow-inner group-hover:scale-110 transition-transform duration-500">';
    echo '          <i class="fa-solid fa-lock text-4xl text-gray-300 dark:text-gray-600 group-hover:text-rose-500 transition-colors duration-300"></i>';
    echo '      </div>';
    echo '      <h3 class="text-2xl font-black text-gray-900 dark:text-white mb-3 tracking-tight">Access Denied</h3>';
    echo '      <p class="text-[13px] font-medium text-gray-500 dark:text-gray-400 leading-relaxed mb-8 max-w-[260px] mx-auto">You do not have permission to manage grades for this course.</p>';
    echo '      <a href="marks.php" class="inline-flex items-center justify-center bg-gray-900 dark:bg-white text-white dark:text-gray-900 px-8 py-3.5 rounded-2xl text-sm font-bold shadow-lg shadow-gray-200 dark:shadow-white/10 hover:bg-rose-500 dark:hover:bg-rose-500 hover:text-white transition-all duration-300 active:scale-95 group/btn gap-2">';
    echo '          <i class="fa-solid fa-arrow-left group-hover/btn:-translate-x-1 transition-transform"></i> View My Courses';
    echo '      </a>';
    echo '  </div>';
    echo '</div>';
    require_once '../views/layouts/footer.php';
    exit();
}

$page_title = "Coursework: " . $current_course['course_name'];
require_once '../views/layouts/header.php';

// Fetch students who are in the selected class
$students_res = $db->query("SELECT * FROM students WHERE class_id = {$current_class_id} AND is_deleted = 0 ORDER BY name ASC");
$students = $students_res->fetch_all(MYSQLI_ASSOC);

foreach ($students as &$student) {
    // Re-calculate attendance percentage for THIS specific course
    $stmt = $db->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('/', 'P') THEN 1 ELSE 0 END) as attended FROM attendance WHERE student_id = ? AND course_id = ?");
    $stmt->bind_param("ii", $student['id'], $course_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    
    if ($res && $res['total'] > 0) {
        $student['attendance_percentage'] = round(($res['attended'] / $res['total']) * 100);
    } else {
        $student['attendance_percentage'] = 0;
    }
    
    // Fetch existing marks
    $m_stmt = $db->prepare("SELECT * FROM student_marks WHERE student_id = ? AND course_id = ?");
    $m_stmt->bind_param("ii", $student['id'], $course_id);
    $m_stmt->execute();
    $marks = $m_stmt->get_result()->fetch_assoc();
    $student['participation'] = $marks['participation'] ?? 0;
    $student['assignment'] = $marks['assignment'] ?? 0;
    $student['presentation'] = $marks['presentation'] ?? 0;
}
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div class="flex items-center gap-4">
        <div class="flex items-center gap-4 bg-white dark:bg-gemini-card p-2 rounded-2xl border border-gray-100 dark:border-white/[0.05] shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-brand-50 dark:bg-brand-500/10 text-brand-500 flex items-center justify-center text-lg border border-brand-100 dark:border-brand-500/20">
                <i class="fa-solid fa-calculator"></i>
            </div>
            <select onchange="window.location.href='?combo='+this.value" class="bg-transparent border-none outline-none text-gray-900 dark:text-white font-bold text-sm cursor-pointer pr-4 focus:ring-0">
                <?php foreach($assigned_courses as $c): 
                      $combo_val = $c['course_id'] . '_' . $c['class_id'];
                ?>
                    <option value="<?= $combo_val ?>" class="text-gray-900" <?= $combo_val === $selected_combo ? 'selected' : '' ?>><?= htmlspecialchars($c['course_name']) ?> (<?= htmlspecialchars($c['class_name']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="flex items-center gap-3">
        <button onclick="exportMarksList()" class="px-5 py-2.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-700 dark:text-gray-200 rounded-xl text-[13px] font-bold shadow-sm hover:bg-gray-50 transition-all flex items-center gap-2 group">
            <i class="fa-solid fa-file-excel text-emerald-500 group-hover:scale-110 transition-transform"></i> Export Spreadsheet
        </button>
    </div>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-fade-in flex flex-col mb-10">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50/50 dark:bg-white/[0.02] border-b border-gray-200/50 dark:border-white/[0.05]">
                    <th class="p-6 text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest pl-10">Student Information</th>
                    <th class="p-4 text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center">Attendance (10)</th>
                    <th class="p-4 text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center">Participation (30)</th>
                    <th class="p-4 text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center">Assignments (30)</th>
                    <th class="p-4 text-[10px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-widest text-center">Presentation (30)</th>
                    <th class="p-4 text-[10px] font-black text-brand-500 uppercase tracking-widest text-center pr-10">Total (40)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100/50 dark:divide-white/[0.02]">
                <?php if(empty($students)): ?>
                    <tr><td colspan="6" class="p-20 text-center text-gray-400 font-medium">No students found in this course section.</td></tr>
                <?php endif; ?>
                <?php foreach($students as $student): 
                    $att_perc = $student['attendance_percentage'] ?? 0;
                    $is_eligible = $att_perc >= 75;
                ?>
                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors duration-200" data-attendance="<?= $att_perc ?>">
                    <td class="p-4 pl-10">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 rounded-full bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/10 flex items-center justify-center font-bold text-gray-400 text-[14px]">
                                <?= substr($student['name'], 0, 1) ?>
                            </div>
                            <div>
                                <p class="text-[14px] font-bold text-gray-900 dark:text-white mb-0.5"><?= $student['name'] ?></p>
                                <div class="flex items-center gap-2">
                                    <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest"><?= $student['student_id'] ?></p>
                                    <?php if(!$is_eligible): ?>
                                    <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-500 border border-rose-100 text-[8px] font-black uppercase tracking-tighter">Ineligible</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="p-4 text-center">
                        <div class="flex flex-col items-center">
                            <p class="text-[11px] font-black <?= $is_eligible ? 'text-emerald-500' : 'text-rose-500' ?>"><?= $att_perc ?>%</p>
                            <span class="att-mark text-[14px] font-black text-gray-400 dark:text-gray-600 block">0.0</span>
                        </div>
                    </td>
                    <td class="p-4 text-center">
                        <input type="number" step="0.5" max="30" min="0" value="<?= $student['participation'] ?? 0 ?>" oninput="calculateRow(this)"
                               class="w-16 mx-auto px-2 py-2 bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/10 rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-center text-[13px] font-bold text-gray-900 dark:text-white transition-all <?= !$is_eligible ? 'opacity-30 cursor-not-allowed' : '' ?>" <?= !$is_eligible ? 'disabled' : '' ?>>
                    </td>
                    <td class="p-4 text-center">
                        <input type="number" step="0.5" max="30" min="0" value="<?= $student['assignment'] ?? 0 ?>" oninput="calculateRow(this)"
                               class="w-16 mx-auto px-2 py-2 bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/10 rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-center text-[13px] font-bold text-gray-900 dark:text-white transition-all <?= !$is_eligible ? 'opacity-30 cursor-not-allowed' : '' ?>" <?= !$is_eligible ? 'disabled' : '' ?>>
                    </td>
                    <td class="p-4 text-center">
                        <input type="number" step="0.5" max="30" min="0" value="<?= $student['presentation'] ?? 0 ?>" oninput="calculateRow(this)"
                               class="w-16 mx-auto px-2 py-2 bg-gray-50 dark:bg-white/5 border border-gray-100 dark:border-white/10 rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-center text-[13px] font-bold text-gray-900 dark:text-white transition-all <?= !$is_eligible ? 'opacity-30 cursor-not-allowed' : '' ?>" <?= !$is_eligible ? 'disabled' : '' ?>>
                    </td>
                    <td class="p-4 text-center pr-10">
                        <span class="total-score text-[16px] font-black <?= $is_eligible ? 'text-brand-500' : 'text-gray-300' ?>">0.0</span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="p-6 border-t border-gray-100 dark:border-white/[0.05] flex justify-end gap-3 bg-gray-50/50 dark:bg-white/[0.01] mt-auto">
        <button onclick="location.reload()" class="px-6 py-3 text-gray-500 dark:text-gray-400 font-bold text-sm hover:text-gray-700 transition-colors">Discard</button>
        <button onclick="saveMarks()" id="saveMarksBtn" class="px-10 py-3 bg-brand-500 hover:bg-brand-600 text-white rounded-2xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center justify-center gap-2 relative overflow-hidden">
            <span id="saveMarksBtnText">Update Coursework</span>
            <div id="saveMarksSpinner" class="hidden absolute inset-0 bg-brand-600 flex items-center justify-center">
                <i class="fa-solid fa-circle-notch fa-spin"></i>
            </div>
        </button>
    </div>
</div>

<script>
    function calculateRow(inputOrRow) {
        let row;
        if (inputOrRow.tagName === 'TR') {
            row = inputOrRow;
        } else {
            row = inputOrRow.closest('tr');
            if (parseFloat(inputOrRow.value) > 30) inputOrRow.value = 30;
            if (parseFloat(inputOrRow.value) < 0) inputOrRow.value = 0;
        }

        const inputs = row.querySelectorAll('input');
        if (inputs.length === 0) return;

        const getVal = (idx) => parseFloat(inputs[idx].value) || 0;
        
        const att_perc = parseFloat(row.getAttribute('data-attendance')) || 0;
        const att_mark = Math.min(10, (att_perc / 100) * 10).toFixed(1);
        row.querySelector('.att-mark').innerText = att_mark;

        const participation = getVal(0);
        const assignments = getVal(1);
        const presentation = getVal(2);
        
        const courseworkTotal = (parseFloat(att_mark) + participation + assignments + presentation).toFixed(1);
        const isEligible = att_perc >= 75;
        const totalEl = row.querySelector('.total-score');
        totalEl.innerText = courseworkTotal;
        
        if (courseworkTotal > 40) {
            totalEl.classList.add('text-rose-500');
            totalEl.classList.remove('text-brand-500', 'text-gray-300');
        } else {
            totalEl.classList.remove('text-rose-500');
            totalEl.classList.add(isEligible ? 'text-brand-500' : 'text-gray-300');
        }
    }

    // Initial calculation
    document.querySelectorAll('tbody tr').forEach(tr => calculateRow(tr));

    function saveMarks() {
        const btn = document.getElementById('saveMarksBtn');
        const spinner = document.getElementById('saveMarksSpinner');
        const text = document.getElementById('saveMarksBtnText');
        
        btn.disabled = true;
        spinner.classList.remove('hidden');
        text.classList.add('opacity-0');
        
        const marksData = [];
        document.querySelectorAll('tbody tr').forEach(row => {
            const studentIdNumber = row.querySelector('.tracking-widest').innerText.trim();
            const inputs = row.querySelectorAll('input');
            const att = row.querySelector('.att-mark').innerText;
            const total = row.querySelector('.total-score').innerText;
            
            if (inputs.length > 0) {
                marksData.push({
                    student_id: studentIdNumber,
                    attendance: parseFloat(att),
                    participation: parseFloat(inputs[0].value) || 0,
                    assignment: parseFloat(inputs[1].value) || 0,
                    presentation: parseFloat(inputs[2].value) || 0,
                    total: parseFloat(total)
                });
            }
        });
        
        fetch('../api/save_marks.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                course_id: <?= $course_id ?>,
                marks: marksData
            })
        })
        .then(res => res.json())
        .then(result => {
            spinner.classList.add('hidden');
            text.classList.remove('opacity-0');
            btn.disabled = false;
            if (result.success) {
                text.innerText = 'Saved Successfully!';
                setTimeout(() => text.innerText = 'Update Coursework', 3000);
            } else {
                alert('Error: ' + result.message);
            }
        });
    }

    function exportMarksList() {
        const marksData = [];
        document.querySelectorAll('tbody tr').forEach(row => {
            const studentIdNumber = row.querySelector('.tracking-widest').innerText.trim();
            const studentName = row.querySelector('.font-bold.text-gray-900').innerText.trim();
            const att = row.querySelector('.att-mark').innerText;
            const inputs = row.querySelectorAll('input');
            const total = row.querySelector('.total-score').innerText;
            if (inputs.length > 0) {
                marksData.push({
                    student_id: studentIdNumber,
                    name: studentName,
                    attendance: parseFloat(att),
                    participation: parseFloat(inputs[0].value) || 0,
                    assignment: parseFloat(inputs[1].value) || 0,
                    presentation: parseFloat(inputs[2].value) || 0,
                    total: parseFloat(total)
                });
            }
        });

        fetch('../api/export_marks.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ marks: marksData })
        })
        .then(res => res.blob())
        .then(blob => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'Coursework_Evaluation.xls';
            document.body.appendChild(a);
            a.click();
            a.remove();
        });
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
