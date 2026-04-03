<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'lecturer') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$lecturer_id = isset($_GET['lecturer_id']) ? (int)$_GET['lecturer_id'] : 0;
$db = (new Database())->conn;

$stmt = $db->prepare("SELECT c.id, c.course_name, c.section FROM courses c 
                     JOIN lecturer_courses lc ON c.id = lc.course_id 
                     WHERE lc.lecturer_id = ?");
$stmt->bind_param("i", $lecturer_id);
$stmt->execute();
$res = $stmt->get_result();
$courses = $res->fetch_all(MYSQLI_ASSOC);

echo json_encode($courses);
?>
