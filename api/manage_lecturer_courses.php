<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkRole(['super_admin', 'admin']);

$data = json_decode(file_get_contents('php://input'), true);

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}
$course_id = $data['course_id'] ?? 0;
$lecturer_id = $data['lecturer_id'] ?? 0;

if (!$course_id || !$lecturer_id) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit();
}

$db = new Database();
$conn = $db->conn;

// Bulk Assign to All Lecturers
if (!empty($data['assign_to_all'])) {
    $conn->query("DELETE FROM lecturer_courses WHERE course_id = $course_id");
    $stmt = $conn->prepare("INSERT INTO lecturer_courses (lecturer_id, course_id) 
                           SELECT id, ? FROM users 
                           WHERE role = 'lecturer' AND is_deleted = 0");
    $stmt->bind_param("i", $course_id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Course assigned to all lecturers']);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
    exit();
}

// If lecturer_id is 0 or empty, it means we want to UNASSIGN any lecturer from this course
if (!$lecturer_id) {
    $stmt = $conn->prepare("DELETE FROM lecturer_courses WHERE course_id = ?");
    $stmt->bind_param("i", $course_id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Lecturer unassigned']);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
    exit();
}

// Check if already assigned (to avoid duplicates or unnecessary inserts)
$conn->query("DELETE FROM lecturer_courses WHERE course_id = $course_id");

$stmt = $conn->prepare("INSERT INTO lecturer_courses (lecturer_id, course_id) VALUES (?, ?)");
$stmt->bind_param("ii", $lecturer_id, $course_id);

if ($stmt->execute()) {
    // Notify the Lecturer
    $course_name_res = $conn->query("SELECT course_name FROM courses WHERE id = $course_id");
    $course_name = $course_name_res ? $course_name_res->fetch_row()[0] : "a new course";
    
    $notif_title = "New Course Assigned";
    $notif_message = "You have been assigned to teach $course_name.";
    $notif_link = "lecturer/courses.php";
    $notif_type = "assignment";

    $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)");
    $stmt_notif->bind_param("issss", $lecturer_id, $notif_type, $notif_title, $notif_message, $notif_link);
    $stmt_notif->execute();

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}
