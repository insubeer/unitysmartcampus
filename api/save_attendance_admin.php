<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

// Only admin can use this specific endpoint
AuthMiddleware::checkRole(['super_admin', 'admin']);

$db = (new Database())->conn;
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['course_id']) || !isset($data['attendance'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit();
}

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF token mismatch']);
    exit();
}

$course_id = (int)$data['course_id'];
$marked_by = $_SESSION['user_id'];

$db->begin_transaction();

try {
    // Get Class and Faculty ID from students table if not provided
    foreach($data['attendance'] as $item) {
        $student_id = (int)$item['student_id'];
        $date = $db->real_escape_string($item['date']);
        $section = $db->real_escape_string($item['section']);
        $status = $db->real_escape_string($item['status']);
        
        // Fetch class_id and faculty_id for this student
        $std_info = $db->query("SELECT class_id, faculty_id FROM students WHERE id = $student_id")->fetch_assoc();
        $class_id = $std_info['class_id'] ?? 0;
        $faculty_id = $std_info['faculty_id'] ?? 0;

        // Use UPSERT (INSERT ... ON DUPLICATE KEY UPDATE)
        $db->query("INSERT INTO attendance (student_id, class_id, course_id, faculty_id, date, section, status, marked_by) 
                    VALUES ($student_id, $class_id, $course_id, $faculty_id, '$date', '$section', '$status', $marked_by)
                    ON DUPLICATE KEY UPDATE status = '$status', marked_by = $marked_by, class_id = $class_id, faculty_id = $faculty_id");
    }
    $db->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $db->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
