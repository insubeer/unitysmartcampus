<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['student_id']) || !isset($data['comment'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$student_id = $data['student_id'];
$comment = $data['comment'];
$lecturer_id = $_SESSION['user_id'];
$lecturer_name = $_SESSION['name'];

$db = new Database();
$conn = $db->conn;

try {
    $conn->begin_transaction();

    // Save Comment
    $stmt = $conn->prepare("INSERT INTO student_comments (student_id, lecturer_id, comment) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $student_id, $lecturer_id, $comment);
    $stmt->execute();

    // Get Student Name
    $stmt_st = $conn->prepare("SELECT name FROM students WHERE id = ?");
    $stmt_st->bind_param("i", $student_id);
    $stmt_st->execute();
    $student_name = $stmt_st->get_result()->fetch_assoc()['name'] ?? 'Student';

    // Notify Admins
    $notif_title = "New Student Comment";
    $notif_message = ($_SESSION['name'] ?? 'Lecturer') . " added a comment for student: " . $student_name;
    $notif_link = "admin/manage_students.php"; // Or a specific report page
    $target_role = "admin";
    $notif_type = "comment";

    $stmt_notif = $conn->prepare("INSERT INTO notifications (target_role, type, title, message, link) VALUES (?, ?, ?, ?, ?)");
    $stmt_notif->bind_param("sssss", $target_role, $notif_type, $notif_title, $notif_message, $notif_link);
    $stmt_notif->execute();

    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
