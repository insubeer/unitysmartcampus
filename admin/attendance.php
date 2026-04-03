<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkFolderAccess();

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
date_default_timezone_set('Africa/Addis_Ababa');
$today = date('Y-m-d');

// Fetch All Classes for Admin
$classes_res = $db->query("SELECT c.*, f.faculty_name, sem.semester_number 
                          FROM classes c 
                          JOIN faculties f ON c.faculty_id = f.id 
                          JOIN semesters sem ON c.semester_id = sem.id 
                          ORDER BY c.class_name ASC");
$all_classes = $classes_res->fetch_all(MYSQLI_ASSOC);

$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : (isset($all_classes[0]['id']) ? $all_classes[0]['id'] : 0);

if (!$class_id) {
    die("No classes available.");
}

// Fetch selected class info
$class_info = null;
foreach($all_classes as $c) {
    if ($c['id'] == $class_id) { $class_info = $c; break; }
}

$page_title = "Admin Attendance: " . ($class_info ? htmlspecialchars($class_info['class_name']) : '');
require_once '../views/layouts/header.php';

// Calendar Week Logic
$week_offset = isset($_GET['week_offset']) ? (int)$_GET['week_offset'] : 0;
$start_of_week = date('Y-m-d', strtotime('last saturday', strtotime($today . " $week_offset weeks +1 day")));
$all_days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

// Determine Display Days based on schedules
$days_res = $db->query("SELECT day, section FROM schedules WHERE class_id = $class_id");
$assigned_days = [];
$weekly_schedule = [];
while($row = $days_res->fetch_assoc()) {
    $assigned_days[] = $row['day'];
    if ($row['section']) $weekly_schedule[$row['day']][] = $row['section'];
}

if (!empty($assigned_days)) {
    $active_days = array_values(array_intersect($all_days, array_unique($assigned_days)));
} else {
    $active_days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
}

$week_dates = [];
foreach($all_days as $idx => $day_name) {
    $week_dates[$day_name] = date('Y-m-d', strtotime($start_of_week . " + $idx days"));
}

// Fetch Students
$students = $db->query("SELECT * FROM students WHERE class_id = $class_id AND is_deleted = 0 ORDER BY name")->fetch_all(MYSQLI_ASSOC);

// Fetch Attendance Data
$att_data = [];
$start_range = $week_dates['Saturday'];
$end_range = $week_dates['Friday'];
$att_res = $db->query("SELECT student_id, date, section, status FROM attendance WHERE class_id = $class_id AND date BETWEEN '$start_range' AND '$end_range'");
while($row = $att_res->fetch_assoc()) {
    $att_data[$row['student_id']][$row['date']][$row['section']] = $row['status'];
}

function getStatusClass($status) {
    if ($status == '/') return 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/20 shadow-sm';
    if ($status == 'P') return 'bg-blue-50 text-blue-600 border-blue-100 dark:bg-blue-500/10 dark:text-blue-400 dark:border-blue-500/20 shadow-sm';
    if ($status == 'A') return 'bg-rose-50 text-rose-600 border-rose-100 dark:bg-rose-500/10 dark:text-rose-400 dark:border-rose-500/20 shadow-sm';
    return 'text-gray-300 dark:text-gray-700 border-transparent transition-colors';
}
?>

<!-- Header Tools -->
<div class="flex flex-col md:flex-row gap-4 justify-between items-center mb-6 bg-white dark:bg-gemini-card p-4 rounded-3xl shadow-sm border border-gray-100 dark:border-white/[0.05]">
    <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
        <div class="flex items-center gap-1.5 bg-gray-50 dark:bg-white/[0.02] p-1 rounded-xl border border-gray-100 dark:border-white/[0.05]">
            <a href="?class_id=<?= $class_id ?>&week_offset=<?= $week_offset - 1 ?>" class="w-9 h-9 flex items-center justify-center rounded-lg hover:bg-white dark:hover:bg-white/5 text-gray-500 transition-all shadow-sm"><i class="fa-solid fa-chevron-left text-xs"></i></a>
            <span class="px-3 text-[10px] font-black uppercase tracking-widest text-brand-500 hidden md:inline">
                <?= date('M j', strtotime($week_dates['Saturday'])) ?> - <?= date('M j', strtotime($week_dates['Friday'])) ?>
            </span>
            <a href="?class_id=<?= $class_id ?>&week_offset=<?= $week_offset + 1 ?>" class="w-9 h-9 flex items-center justify-center rounded-lg hover:bg-white dark:hover:bg-white/5 text-gray-500 transition-all shadow-sm"><i class="fa-solid fa-chevron-right text-xs"></i></a>
        </div>

        <select onchange="window.location.href='?week_offset=<?= $week_offset ?>&class_id='+this.value" class="px-3 py-2 text-xs md:text-sm md:px-5 md:py-3.5 bg-gray-50 dark:bg-gemini-input border-transparent rounded-2xl font-bold text-gray-700 dark:text-gray-300 focus:bg-white focus:ring-0 transition-all outline-none">
            <?php foreach($all_classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id'] == $class_id ? 'selected' : '' ?>><?= htmlspecialchars($c['class_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    
    <div class="flex flex-wrap items-center gap-2 md:gap-3 w-full md:w-auto justify-end">
        <div id="connectionStatus" class="flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[10px] font-black uppercase tracking-widest border border-emerald-100 dark:border-emerald-500/20 shadow-sm hidden sm:flex">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Online
        </div>

        <button onclick="undoLastAction()" id="undoBtn" disabled class="px-4 py-3.5 bg-white dark:bg-white/5 border border-gray-200 dark:border-white/10 text-gray-400 rounded-2xl text-sm font-bold opacity-50 cursor-not-allowed transition-all flex items-center justify-center gap-2 tooltip" title="Undo Last Action">
            <i class="fa-solid fa-rotate-left"></i>
        </button>

        <button onclick="markAll('Present')" class="px-5 py-3.5 bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 hover:bg-emerald-500 hover:text-white rounded-2xl text-sm font-bold transition-all active:scale-95 flex items-center justify-center gap-2">
            <i class="fa-solid fa-check-double"></i> All Present
        </button>

        <button onclick="saveAttendance()" id="saveBtn" class="px-8 py-3.5 bg-brand-500/10 text-brand-600 dark:text-brand-400 border border-brand-500/20 rounded-2xl text-sm font-bold transition-all active:scale-95 flex items-center justify-center gap-2">
            <i class="fa-solid fa-cloud-arrow-up"></i> <span id="saveBtnText">Synced</span>
        </button>
    </div>
</div>

<!-- Attendance Grid -->
<div id="sheetContainer" class="bg-white dark:bg-gemini-card rounded-[2.5rem] shadow-sm border border-gray-100 dark:border-white/[0.05] overflow-hidden mb-10">
    <div class="overflow-x-auto select-none overflow-y-auto max-h-[75vh] no-scrollbar md:scrollbar">
        <table id="attendanceTable" class="w-full text-left border-separate border-spacing-0" style="min-width: 600px;">
            <thead>
                <tr class="sticky top-0 z-40 bg-white/95 dark:bg-gemini-card/95 backdrop-blur-md">
                    <th rowspan="2" class="sticky left-0 z-50 bg-white dark:bg-gemini-card p-0 border-b border-r border-gray-100 dark:border-white/[0.05] align-middle">
                        <div class="p-4 md:p-6 min-w-[140px] md:min-w-[280px] flex flex-col justify-center">
                            <div class="text-[10px] md:text-[11px] font-black text-gray-400 uppercase tracking-widest text-center">Student Information</div>
                        </div>
                    </th>
                    <?php 
                    foreach($active_days as $day): 
                        $date = $week_dates[$day];
                        $is_today = ($date == $today);
                    ?>
                    <th colspan="2" class="p-4 border-b border-r-2 border-gray-200 dark:border-white/[0.1] text-center <?= $is_today ? 'bg-brand-500/10' : '' ?>">
                        <div class="text-[9px] font-black text-brand-500 uppercase tracking-widest mb-1 opacity-70"><?= date('M d', strtotime($date)) ?></div>
                        <div class="text-[13px] font-black text-gray-900 dark:text-white uppercase tracking-wider"><?= $day ?></div>
                    </th>
                    <?php endforeach; ?>
                </tr>
                <tr class="sticky top-[73px] z-30 bg-white/95 dark:bg-gemini-card/95 backdrop-blur-md">
                    <?php foreach($active_days as $day): ?>
                    <th class="py-3 border-b border-r border-gray-100 dark:border-white/[0.05] text-center text-[10px] font-black text-gray-400 uppercase tracking-widest">S1</th>
                    <th class="py-3 border-b border-r-2 border-gray-200 dark:border-white/[0.1] text-center text-[10px] font-black text-gray-400 uppercase tracking-widest">S2</th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/[0.02]">
                <?php foreach($students as $s): ?>
                <tr class="group hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                    <td class="sticky left-0 z-20 bg-white group-hover:bg-[#fafafa] dark:bg-gemini-card dark:group-hover:bg-[#1a1b1c] p-3 md:p-4 border-r border-gray-200/50 dark:border-white/[0.05] shadow-[4px_0_8px_rgba(0,0,0,0.02)]">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-gray-50 dark:bg-white/5 flex items-center justify-center font-bold text-gray-400 text-[10px] md:text-sm shrink-0"><?= substr($s['name'], 0, 1) ?></div>
                            <div>
                                <p class="text-[11px] md:text-[13px] font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($s['name']) ?></p>
                                <p class="text-[9px] md:text-[10px] font-black text-gray-400 uppercase tracking-widest" data-student-id-field="<?= $s['id'] ?>"><?= htmlspecialchars($s['student_id']) ?></p>
                            </div>
                        </div>
                    </td>
                    <?php 
                    foreach($active_days as $day): 
                        $date = $week_dates[$day];
                        $is_today = ($date == $today);
                        $scheduled_sections = $weekly_schedule[$day] ?? [];
                    ?>
                    <?php foreach(['S1', 'S2'] as $sec): 
                        $status = $att_data[$s['id']][$date][$sec] ?? '-';
                        $is_scheduled = in_array($sec, $scheduled_sections);
                    ?>
                    <td class="p-2 text-center border-b border-gray-100 dark:border-white/[0.02] border-r <?= $is_today ? 'bg-brand-500/[0.02]' : '' ?>">
                        <div class="flex justify-center">
                            <button class="attendance-btn w-9 h-9 md:w-11 md:h-11 rounded-xl flex items-center justify-center font-black text-[13px] border transition-all hover:scale-110 active:scale-95 <?= getStatusClass($status) ?> <?= !$is_scheduled ? 'border-dashed border-gray-300 dark:border-white/10 opacity-60' : '' ?>"
                                data-student="<?= $s['id'] ?>" data-date="<?= $date ?>" data-section="<?= $sec ?>" data-state="<?= $status ?>" onclick="toggleAttendance(this)">
                                <?= $status ?>
                            </button>
                        </div>
                    </td>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const userRole = '<?= $_SESSION['role'] ?>';
    const classId = <?= $class_id ?>;
    const todayDate = '<?= $today ?>';
    let actionHistory = [];

    function toggleAttendance(btn) {
        const studentId = btn.getAttribute('data-student');
        const date = btn.getAttribute('data-date');
        const section = btn.getAttribute('data-section');
        const oldState = btn.getAttribute('data-state');
        
        const states = ['-', '/', 'P', 'A'];
        let currentIndex = states.indexOf(oldState);
        let nextIndex = (currentIndex + 1) % states.length;
        let nextState = states[nextIndex];
        
        updateButtonState(studentId, date, section, nextState);
        autoSaveCell(studentId, date, section, nextState, oldState);
    }

    function autoSaveCell(studentId, date, section, status, oldState) {
        const saveBtn = document.getElementById('saveBtn');
        const saveBtnText = document.getElementById('saveBtnText');
        saveBtnText.innerText = 'Saving...';
        saveBtn.classList.add('animate-pulse');

        fetch('../api/save_attendance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                class_id: classId,
                attendance: [{ id: studentId, dates: { [date]: { [section]: status } } }]
            })
        }).then(res => res.json()).then(res => {
            if(res.success) {
                saveBtnText.innerText = 'Synced';
            } else {
                saveBtnText.innerText = 'Error';
                updateButtonState(studentId, date, section, oldState, false);
                alert('Save failed: ' + res.message);
            }
        }).catch(err => {
            saveBtnText.innerText = 'Offline';
            updateButtonState(studentId, date, section, oldState, false);
        }).finally(() => saveBtn.classList.remove('animate-pulse'));
    }

    function updateButtonState(studentId, date, section, nextState, record = true) {
        if (record) {
            const btn = document.querySelector(`button[data-student="${studentId}"][data-date="${date}"][data-section="${section}"]`);
            if (btn) actionHistory.push({ studentId, date, section, oldState: btn.getAttribute('data-state'), newState: nextState });
            updateUndoButtonStatus();
        }

        document.querySelectorAll(`button[data-student="${studentId}"][data-date="${date}"][data-section="${section}"]`).forEach(b => {
            b.setAttribute('data-state', nextState);
            b.innerText = nextState;
            b.className = b.className.replace(/bg-\S+|text-\S+|border-\S+|shadow-\S+/g, '').trim();
            if(nextState == '/') b.classList.add('bg-emerald-50', 'text-emerald-600', 'border-emerald-100', 'dark:bg-emerald-500/10', 'dark:text-emerald-400', 'dark:border-emerald-500/20');
            else if(nextState == 'A') b.classList.add('bg-rose-50', 'text-rose-600', 'border-rose-100', 'dark:bg-rose-500/10', 'dark:text-rose-400', 'dark:border-rose-500/20');
            else if(nextState == 'P') b.classList.add('bg-blue-50', 'text-blue-600', 'border-blue-100', 'dark:bg-blue-500/10', 'dark:text-blue-400', 'dark:border-blue-500/20');
            else b.classList.add('text-gray-300', 'dark:text-gray-700', 'border-transparent');
        });
    }

    function undoLastAction() {
        if (actionHistory.length === 0) return;
        const last = actionHistory.pop();
        updateButtonState(last.studentId, last.date, last.section, last.oldState, false);
        updateUndoButtonStatus();
        autoSaveCell(last.studentId, last.date, last.section, last.oldState, last.newState);
    }

    function updateUndoButtonStatus() {
        const btn = document.getElementById('undoBtn');
        if (!btn) return;
        btn.disabled = actionHistory.length === 0;
        btn.classList.toggle('opacity-50', btn.disabled);
        btn.classList.toggle('cursor-not-allowed', btn.disabled);
        btn.classList.toggle('text-brand-500', !btn.disabled);
    }

    function markAll(status) {
        document.querySelectorAll(`button[data-date="${todayDate}"]`).forEach(btn => {
            const stateChar = status === 'Present' ? '/' : 'A';
            if (btn.getAttribute('data-state') !== stateChar) toggleAttendance(btn);
        });
    }

    function saveAttendance() {
        location.reload();
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
