<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkRole(['super_admin', 'admin']);

$student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
if (!$student_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid student ID']);
    exit;
}

$db = (new Database())->conn;

// Fetch all absences for this student grouped by date to handle Full Day vs Session logic
$query = "SELECT a.date, DAYNAME(a.date) as day_name, GROUP_CONCAT(DISTINCT a.section ORDER BY a.section ASC) as sections, 
                 GROUP_CONCAT(DISTINCT c.course_name SEPARATOR ', ') as courses
          FROM attendance a
          JOIN courses c ON a.course_id = c.id
          WHERE a.student_id = ? AND a.status = 'A'
          GROUP BY a.date
          ORDER BY a.date DESC";
$stmt = $db->prepare($query);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$reports = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch student info
$s_stmt = $db->prepare("SELECT s.name, s.student_id, cl.class_name 
                      FROM students s 
                      LEFT JOIN classes cl ON s.class_id = cl.id
                      WHERE s.id = ? AND s.is_deleted = 0");
$s_stmt->bind_param("i", $student_id);
$s_stmt->execute();
$student = $s_stmt->get_result()->fetch_assoc();

echo json_encode([
    'success' => true,
    'student' => $student,
    'reports' => $reports
]);
?>
