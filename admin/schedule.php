<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkFolderAccess();

$page_title = "Schedule Management";
require_once '../views/layouts/header.php';

$db = new Database();
$conn = $db->conn;

$role = $_SESSION['role'] ?? 'admin';
$user_id = $_SESSION['user_id'];

$selected_day = isset($_GET['day']) ? $conn->real_escape_string($_GET['day']) : date('l'); 
$days_list = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
$current_time = date('H:i:s');

// Fetch Schedule for Admin (Show all)
$query = "SELECT s.*, c.course_name, c.course_code, cl.class_name, cl.semester_id as class_sem, u.name as lecturer_name 
          FROM schedules s 
          LEFT JOIN courses c ON s.course_id = c.id 
          LEFT JOIN classes cl ON s.class_id = cl.id
          LEFT JOIN users u ON s.lecturer_id = u.id 
          WHERE s.day = ? 
          ORDER BY s.start_time ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $selected_day);
$stmt->execute();
$schedule_res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$classes = $conn->query("SELECT id, class_name, shift_type, semester_id FROM classes ORDER BY class_name")->fetch_all(MYSQLI_ASSOC);
$courses = $conn->query("SELECT id, course_name, course_code FROM courses ORDER BY course_name")->fetch_all(MYSQLI_ASSOC);
$lecturers = $conn->query("SELECT id, name FROM users WHERE role = 'lecturer' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Schedule Management</h2>
        <p class="text-sm text-gray-500">Manage university-wide class schedules and rooms.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
        <!-- Day Filter -->
        <div class="flex items-center gap-1.5 bg-gray-50 dark:bg-white/[0.02] p-1.5 rounded-2xl border border-gray-100 dark:border-white/5">
            <?php foreach($days_list as $d): ?>
            <a href="?day=<?= $d ?>" class="px-4 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all <?= $selected_day == $d ? 'bg-brand-500 text-white shadow-lg shadow-brand-200' : 'text-gray-400 hover:text-gray-600 dark:hover:text-white' ?>">
                <?= substr($d, 0, 3) ?>
            </a>
            <?php endforeach; ?>
        </div>

        <button onclick="openAddModal()" class="px-6 py-2.5 bg-brand-500 hover:bg-brand-600 text-white rounded-xl text-sm font-bold shadow-lg shadow-brand-200 dark:shadow-none transition-all active:scale-95 flex items-center gap-2">
            <i class="fa-solid fa-plus text-xs"></i> Add Schedule Slot
        </button>
    </div>
</div>

<div class="bg-white dark:bg-gemini-card rounded-[2rem] p-8 shadow-sm border border-gray-100 dark:border-white/[0.05] mb-8 animate-fade-in relative overflow-hidden">
    <div class="absolute top-0 right-0 w-64 h-64 bg-brand-500/5 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2"></div>
    <div class="flex justify-between items-center mb-6 relative z-10">
        <h3 class="text-xl font-bold text-gray-900 dark:text-white">Timetable - <?= $selected_day ?></h3>
        <div class="flex gap-2">
            <button class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/[0.03] text-gray-400 hover:text-brand-500 transition-colors flex items-center justify-center"><i class="fa-solid fa-chevron-left text-sm"></i></button>
            <button class="w-10 h-10 rounded-xl bg-gray-50 dark:bg-white/[0.03] text-gray-400 hover:text-brand-500 transition-colors flex items-center justify-center"><i class="fa-solid fa-chevron-right text-sm"></i></button>
        </div>
    </div>
    
    <div class="flex flex-col gap-4 relative z-10" id="schedule-container">
        <?php if(empty($schedule_res)): ?>
            <div class="py-20 text-center">
                <i class="fa-solid fa-calendar-xmark text-5xl text-gray-100 dark:text-gray-700 mb-4 block"></i>
                <p class="text-gray-400 font-medium">No classes scheduled for today.</p>
            </div>
        <?php else: foreach($schedule_res as $slot): 
            $start = $slot['start_time'];
            $end = $slot['end_time'];
        ?>
        <div class="schedule-slot flex flex-col sm:flex-row p-5 rounded-2xl border bg-white dark:bg-gemini-card border-gray-100 dark:border-white/[0.05] hover:shadow-md transition-shadow group" 
             data-start="<?= $start ?>" data-end="<?= $end ?>">
            <div class="w-full sm:w-48 mb-4 sm:mb-0 flex items-center gap-3 shrink-0">
                <div class="status-dot w-2.5 h-2.5 rounded-full bg-gray-300 dark:bg-white/10"></div>
                <span class="time-text text-sm font-bold text-gray-500"><?= date('h:i A', strtotime($start)) ?> - <?= date('h:i A', strtotime($end)) ?></span>
            </div>
            <div class="flex-1 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-t sm:border-t-0 sm:border-l border-gray-100 dark:border-white/[0.05] pt-4 sm:pt-0 sm:pl-6">
                <div>
                    <h4 class="text-base font-bold text-gray-900 dark:text-white mb-1 group-hover:text-brand-500 transition-colors"><?= htmlspecialchars($slot['class_name'] ?? 'Unassigned Class') ?></h4>
                    <div class="flex flex-wrap items-center gap-3 text-xs font-bold text-gray-400 uppercase tracking-wider">
                        <span class="flex items-center gap-1 text-brand-500 font-bold"><?= htmlspecialchars($slot['course_name'] ?? 'General') ?></span>
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-white/10"></span>
                        <span class="flex items-center gap-1"><i class="fa-solid fa-door-open"></i> <?= htmlspecialchars($slot['room'] ?? 'N/A') ?></span>
                        <span class="w-1 h-1 rounded-full bg-gray-300 dark:bg-white/10"></span>
                        <span class="flex items-center gap-1 text-brand-500"><i class="fa-solid fa-user-tie"></i> <?= htmlspecialchars($slot['lecturer_name'] ?? 'Unassigned') ?></span>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button onclick="deleteSlot(<?= $slot['id'] ?>)" class="w-10 h-10 rounded-xl bg-red-50 hover:bg-red-100 text-red-500 dark:bg-red-500/10 dark:hover:bg-red-500/20 transition-colors flex items-center justify-center">
                        <i class="fa-solid fa-trash-can text-sm"></i>
                    </button>
                    <?php if(!empty($slot['class_id'])): ?>
                    <a href="attendance.php?class_id=<?= $slot['class_id'] ?>" class="btn-attendance px-5 py-2.5 rounded-xl text-sm font-bold transition-all active:scale-95 flex items-center gap-2 bg-gray-50 text-gray-700 dark:bg-white/[0.03] dark:text-gray-300">
                        View Attendance <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<script>
    function updateScheduleHighlights() {
        const now = new Date();
        const currentTime = now.getHours().toString().padStart(2, '0') + ':' + 
                          now.getMinutes().toString().padStart(2, '0') + ':' + 
                          now.getSeconds().toString().padStart(2, '0');
        
        document.querySelectorAll('.schedule-slot').forEach(slot => {
            const start = slot.getAttribute('data-start');
            const end = slot.getAttribute('data-end');
            const dot = slot.querySelector('.status-dot');
            const timeText = slot.querySelector('.time-text');
            const btn = slot.querySelector('.btn-attendance');
            
            slot.classList.remove('bg-brand-50', 'dark:bg-brand-900/10', 'border-brand-100', 'dark:border-brand-900/30');
            dot.classList.remove('bg-brand-500', 'animate-pulse', 'bg-emerald-500');
            dot.classList.add('bg-gray-300', 'dark:bg-white/10');
            timeText.classList.remove('text-brand-600', 'dark:text-brand-400');
            timeText.classList.add('text-gray-500');
            btn.classList.remove('bg-brand-500', 'text-white', 'shadow-md');
            btn.classList.add('bg-gray-50', 'bg-white/[0.03]', 'text-gray-700', 'dark:text-gray-300');

            if (currentTime >= start && currentTime <= end) {
                // Ongoing
                slot.classList.add('bg-brand-50', 'dark:bg-brand-900/10', 'border-brand-100', 'dark:border-brand-900/30');
                dot.classList.remove('bg-gray-300', 'dark:bg-white/10');
                dot.classList.add('bg-brand-500', 'animate-pulse');
                timeText.classList.add('text-brand-600', 'dark:text-brand-400');
                btn.classList.add('bg-brand-500', 'text-white', 'shadow-md');
            } else if (currentTime > end) {
                // Finished
                dot.classList.remove('bg-gray-300', 'dark:bg-white/10');
                dot.classList.add('bg-emerald-500');
            }
        });
    }

    setInterval(updateScheduleHighlights, 1000);
    updateScheduleHighlights();
</script>

<!-- Add Slot Modal -->
<div id="slotModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-gemini-card w-full max-w-lg rounded-3xl shadow-2xl border border-gray-100 dark:border-white/[0.05] overflow-hidden animate-zoom-in">
        <div class="p-6 border-b border-gray-100 dark:border-white/[0.05] flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-900 dark:text-white">Add Schedule Slot</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600 dark:hover:text-white transition-colors"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>
        <form id="slotForm" class="p-6 space-y-4">
            <div class="space-y-1.5">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Class</label>
                <select id="class_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="" disabled selected>Select Class --</option>
                    <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="space-y-1.5 mt-2 hidden" id="courseDiv">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Course (Reference Optional)</label>
                <select id="course_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="">General (No specific course)</option>
                    <?php foreach($courses as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['course_name']) ?> (<?= $c['course_code'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Day</label>
                    <select id="day" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                        <option value="" disabled selected>Select --</option>
                        <option value="Saturday">Saturday</option>
                        <option value="Sunday">Sunday</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Room</label>
                    <input type="text" id="room" placeholder="e.g. Lab 4" class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- S1 Card -->
                <div class="relative group p-6 rounded-3xl bg-brand-50/30 dark:bg-brand-500/5 border border-brand-100/50 dark:border-brand-500/10 transition-all hover:border-brand-500/30">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-8 h-8 rounded-xl bg-brand-500 text-white flex items-center justify-center text-[10px] font-black shadow-lg shadow-brand-200 dark:shadow-none">S1</div>
                        <p class="text-[10px] font-black text-brand-500 uppercase tracking-widest">Section 1</p>
                    </div>
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 gap-3">
                            <div class="space-y-1.5">
                                <label class="text-[9px] font-bold text-gray-400 uppercase tracking-tight ml-1">Start Time</label>
                                <input type="time" id="s1_start" class="w-full px-4 py-3 bg-white dark:bg-gemini-input border-none rounded-2xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[9px] font-bold text-gray-400 uppercase tracking-tight ml-1">End Time</label>
                                <input type="time" id="s1_end" class="w-full px-4 py-3 bg-white dark:bg-gemini-input border-none rounded-2xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- S2 Card -->
                <div class="relative group p-6 rounded-3xl bg-blue-50/30 dark:bg-blue-500/5 border border-blue-100/50 dark:border-blue-500/10 transition-all hover:border-blue-500/30">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-8 h-8 rounded-xl bg-blue-500 text-white flex items-center justify-center text-[10px] font-black shadow-lg shadow-blue-200 dark:shadow-none">S2</div>
                        <p class="text-[10px] font-black text-blue-500 uppercase tracking-widest">Section 2</p>
                    </div>
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 gap-3">
                            <div class="space-y-1.5">
                                <label class="text-[9px] font-bold text-gray-400 uppercase tracking-tight ml-1">Start Time</label>
                                <input type="time" id="s2_start" class="w-full px-4 py-3 bg-white dark:bg-gemini-input border-none rounded-2xl outline-none focus:ring-2 focus:ring-blue-500/50 text-sm font-medium">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[9px] font-bold text-gray-400 uppercase tracking-tight ml-1">End Time</label>
                                <input type="time" id="s2_end" class="w-full px-4 py-3 bg-white dark:bg-gemini-input border-none rounded-2xl outline-none focus:ring-2 focus:ring-blue-500/50 text-sm font-medium">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-1.5 mt-4">
                <label class="text-[10px] font-black text-gray-400 uppercase tracking-widest ml-1">Lecturer</label>
                <select id="lecturer_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-gemini-input border-none rounded-xl outline-none focus:ring-2 focus:ring-brand-500/50 text-sm font-medium">
                    <option value="">Select Lecturer</option>
                    <?php foreach($lecturers as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="pt-4 flex justify-end gap-3">
                <button type="button" onclick="closeModal()" class="px-6 py-3 text-gray-500 font-bold text-sm">Cancel</button>
                <button type="submit" class="px-8 py-3 bg-brand-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-brand-200 dark:shadow-none hover:bg-brand-600 transition-all flex items-center gap-2">
                    <span id="submitBtnText">Add Slot</span>
                    <i class="fa-solid fa-circle-notch fa-spin hidden" id="submitSpinner"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('slotModal');
    const form = document.getElementById('slotForm');

    function openAddModal() {
        modal.classList.remove('hidden');
    }

    function closeModal() {
        modal.classList.add('hidden');
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const btnText = document.getElementById('submitBtnText');
        const spinner = document.getElementById('submitSpinner');
        
        btnText.classList.add('opacity-0');
        spinner.classList.remove('hidden');
        
        const data = {
            action: 'add',
            class_id: document.getElementById('class_id').value,
            course_id: document.getElementById('course_id').value || null,
            s1_start: document.getElementById('s1_start').value,
            s1_end: document.getElementById('s1_end').value,
            s2_start: document.getElementById('s2_start').value,
            s2_end: document.getElementById('s2_end').value,
            day: document.getElementById('day').value,
            section: 'both', // Handled by API
            lecturer_id: document.getElementById('lecturer_id').value,
            room: document.getElementById('room').value
        };

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        fetch('../api/manage_schedules.php', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify(data)
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                location.reload();
            } else {
                alert('Error: ' + result.message);
                btnText.classList.remove('opacity-0');
                spinner.classList.add('hidden');
            }
        })
        .catch(error => {
            console.error(error);
            alert('A server error occurred while saving. Please check the console output or server logs.');
            btnText.classList.remove('opacity-0');
            spinner.classList.add('hidden');
        });
    });

    function deleteSlot(id) {
        if (confirm('Delete this schedule slot?')) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            fetch('../api/manage_schedules.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ action: 'delete', id: id })
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    location.reload();
                } else {
                    alert('Error: ' + result.message);
                }
            });
        }
    }
</script>

<?php require_once '../views/layouts/footer.php'; ?>
