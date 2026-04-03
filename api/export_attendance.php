<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkAuthenticated();

if (!isset($_GET['class_id'])) {
    die("Missing class_id");
}

$class_id = (int)$_GET['class_id'];
$range = $_GET['range'] ?? 'weekly';
$format = $_GET['format'] ?? 'excel';

$db = (new Database())->conn;

// Fetch Class Info
$class_res = $db->query("SELECT c.*, f.faculty_name, sem.semester_number 
                          FROM classes c 
                          JOIN faculties f ON c.faculty_id = f.id 
                          JOIN semesters sem ON c.semester_id = sem.id
                          WHERE c.id = $class_id");
$class = $class_res->fetch_assoc();
if (!$class) die("Class not found");

// Date Logic based on Range
date_default_timezone_set('Africa/Addis_Ababa');
$today = date('Y-m-d');
$dates = [];
$title_range = "";

if ($range === 'monthly') {
    $month = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
    $year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
    $start_date = "$year-" . str_pad($month, 2, '0', STR_PAD_LEFT) . "-01";
    $end_date = date('Y-m-t', strtotime($start_date));
    $title_range = date('F Y', strtotime($start_date));
} elseif ($range === 'semester') {
    // Arbitrary semester dates based on common academic years or fetch from a settings table if available
    // For now, let's use a 4-month window for demonstration
    $start_date = date('Y-m-01', strtotime('-3 months'));
    $end_date = date('Y-m-t');
    $title_range = "Full Semester (" . date('M Y', strtotime($start_date)) . " - " . date('M Y', strtotime($end_date)) . ")";
} else {
    // Weekly (Default)
    $week_offset = isset($_GET['week_offset']) ? (int)$_GET['week_offset'] : 0;
    $start_date = date('Y-m-d', strtotime('last saturday', strtotime($today . " $week_offset weeks +1 day")));
    $end_date = date('Y-m-d', strtotime($start_date . " + 6 days"));
    $title_range = "Week: $start_date to $end_date";
}

// Generate all dates in range
$current = $start_date;
while ($current <= $end_date) {
    $dates[] = $current;
    $current = date('Y-m-d', strtotime($current . ' + 1 day'));
}

// Fetch Students for this class
$students_query = "SELECT * FROM students WHERE class_id = $class_id AND is_deleted = 0 ORDER BY name";
$students = $db->query($students_query)->fetch_all(MYSQLI_ASSOC);

// Fetch Attendance
$att_data = [];
$att_res = $db->query("SELECT student_id, date, section, status FROM attendance WHERE class_id = $class_id AND date BETWEEN '$start_date' AND '$end_date'");
while($row = $att_res->fetch_assoc()) {
    $att_data[$row['student_id']][$row['date']][$row['section']] = $row['status'];
}

$filename = "Attendance_" . str_replace(' ', '_', $class['class_name']) . "_" . date('Ymd_His') . ($format === 'excel' ? ".xls" : ".html");

if ($format === 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=\"$filename\"");
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .header { background-color: #ec4899; color: white; font-weight: bold; text-align: center; }
        .subheader { background-color: #fce7f3; font-weight: bold; text-align: center; font-size: 10px; }
        td, th { padding: 8px; border: 1px solid #e5e7eb; font-size: 12px; }
        .title { font-size: 20px; font-weight: bold; margin-bottom: 5px; color: #111; }
        .info { font-size: 14px; margin-bottom: 20px; color: #666; }
        .present { color: #059669; font-weight: bold; }
        .absent { color: #dc2626; font-weight: bold; }
        @media print {
            .no-print { display: none; }
            table { width: 100%; border-collapse: collapse; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="padding: 10px; background: #f9fafb; border-bottom: 1px solid #eee; margin-bottom: 20px; <?= $format === 'excel' ? 'display:none;' : '' ?>">
        <button onclick="window.print()" style="padding: 10px 20px; background: #ec4899; color: white; border: none; rounded: 8px; cursor: pointer; font-weight: bold;">Download as PDF (Print to PDF)</button>
    </div>

    <div class="title">Unity SmartCampus: Attendance Report</div>
    <div class="info">
        <strong>Class:</strong> <?= htmlspecialchars($class['class_name']) ?> | 
        <strong>Faculty:</strong> <?= htmlspecialchars($class['faculty_name']) ?> | 
        <strong>Semester:</strong> <?= $class['semester_number'] ?> | 
        <strong>Range:</strong> <?= $title_range ?>
    </div>

    <table cellspacing="0">
        <thead>
            <tr>
                <th rowspan="2" class="header">Student ID</th>
                <th rowspan="2" class="header" style="min-width: 150px;">Student Name</th>
                <?php foreach($dates as $date): ?>
                    <th colspan="2" class="header" style="font-size: 9px;"><?= date('D, M j', strtotime($date)) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach($dates as $date): ?>
                    <th class="subheader">S1</th><th class="subheader">S2</th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach($students as $s): ?>
            <tr>
                <td style="font-weight: bold;"><?= htmlspecialchars($s['student_id']) ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <?php foreach($dates as $date): 
                    $s1 = $att_data[$s['id']][$date]['S1'] ?? '-';
                    $s2 = $att_data[$s['id']][$date]['S2'] ?? '-';
                ?>
                    <td align="center" class="<?= $s1 === '/' ? 'present' : ($s1 === 'A' ? 'absent' : '') ?>"><?= $s1 ?></td>
                    <td align="center" class="<?= $s2 === '/' ? 'present' : ($s2 === 'A' ? 'absent' : '') ?>"><?= $s2 ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
<?php
exit;
?>
