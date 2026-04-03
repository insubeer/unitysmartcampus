<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] === 'lecturer') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}
if (!isset($data['lecturer_id']) || !isset($data['course_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing data']);
    exit;
}

$lecturer_id = (int)$data['lecturer_id'];
$course_id = (int)$data['course_id'];
$granted_by = $_SESSION['user_id'];
$expires_at = date('Y-m-d H:i:s', strtotime('+20 minutes'));

$db = (new Database())->conn;

if ($data['course_id'] === 'all') {
    // Grant for all assigned courses
    $courses_res = $db->query("SELECT course_id FROM lecturer_courses WHERE lecturer_id = $lecturer_id");
    while($row = $courses_res->fetch_assoc()) {
        $cid = $row['course_id'];
        $db->query("INSERT INTO attendance_extensions (lecturer_id, course_id, expires_at, granted_by) 
                    VALUES ($lecturer_id, $cid, '$expires_at', $granted_by)
                    ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at), granted_by = VALUES(granted_by)");
    }
} else {
    $stmt = $db->prepare("INSERT INTO attendance_extensions (lecturer_id, course_id, expires_at, granted_by) 
                         VALUES (?, ?, ?, ?) 
                         ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at), granted_by = VALUES(granted_by)");
    $stmt->bind_param("iisi", $lecturer_id, $course_id, $expires_at, $granted_by);
    $stmt->execute();
}

echo json_encode(['success' => true]);
?>
