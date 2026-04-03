<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkRole(['super_admin', 'admin']);

$db = (new Database())->conn;

$query = "SELECT s.*, f.faculty_name, sem.semester_number 
          FROM students s 
          LEFT JOIN faculties f ON s.faculty_id = f.id 
          LEFT JOIN semesters sem ON s.semester_id = sem.id 
          ORDER BY f.faculty_name, s.section, s.name";
$res = $db->query($query);
$students = $res->fetch_all(MYSQLI_ASSOC);

$filename = "University_Students_List_" . date('Y-m-d') . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "<style>
    .header { background-color: #ec4899; color: white; font-weight: bold; }
    td, th { padding: 5px; border: 1px solid #ddd; }
</style>";

echo "<table>";
echo "<tr><th colspan='7' style='font-size:18px; padding:10px;'>All Students List</th></tr>";

echo "<tr>";
echo "<th class='header'>Student ID</th>";
echo "<th class='header'>Name</th>";
echo "<th class='header'>Faculty</th>";
echo "<th class='header'>Semester</th>";
echo "<th class='header'>Section</th>";
echo "<th class='header'>Shift</th>";
echo "<th class='header'>Email</th>";
echo "</tr>";

foreach($students as $s) {
    echo "<tr>";
    echo "<td>" . $s['student_id'] . "</td>";
    echo "<td>" . $s['name'] . "</td>";
    echo "<td>" . $s['faculty_name'] . "</td>";
    echo "<td align='center'>" . $s['semester_number'] . "</td>";
    echo "<td align='center'>" . $s['section'] . "</td>";
    echo "<td class='capitalize'>" . $s['shift'] . "</td>";
    echo "<td>" . $s['email'] . "</td>";
    echo "</tr>";
}

echo "</table>";
exit;
