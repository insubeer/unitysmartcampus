<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
AuthMiddleware::checkAuthenticated();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method");
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['marks'])) {
    die("Missing required data");
}

$marks = $data['marks'];
$filename = "Coursework_Marks_Export_" . date('Y-m-d') . ".xls";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "<table border='1'>";
echo "<tr>
        <th style='background-color:#ec4899; color:white; padding:10px;'>Student ID</th>
        <th style='background-color:#ec4899; color:white; padding:10px;'>Student Name</th>
        <th style='background-color:#ec4899; color:white; padding:10px;'>Attendance (10)</th>
        <th style='background-color:#ec4899; color:white; padding:10px;'>Participation (10)</th>
        <th style='background-color:#ec4899; color:white; padding:10px;'>Assignments (10)</th>
        <th style='background-color:#ec4899; color:white; padding:10px;'>Presentation (10)</th>
        <th style='background-color:#ec4899; color:white; padding:10px;'>Total (40)</th>
      </tr>";

foreach ($marks as $m) {
    echo "<tr>
            <td style='padding:8px'>{$m['student_id']}</td>
            <td style='padding:8px'>{$m['name']}</td>
            <td style='text-align:center; padding:8px'>{$m['attendance']}</td>
            <td style='text-align:center; padding:8px'>{$m['participation']}</td>
            <td style='text-align:center; padding:8px'>{$m['assignment']}</td>
            <td style='text-align:center; padding:8px'>{$m['presentation']}</td>
            <td style='text-align:center; padding:8px; font-weight:bold;'>{$m['total']}</td>
          </tr>";
}

echo "</table>";
exit;
