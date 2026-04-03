<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
AuthMiddleware::checkRole(['super_admin', 'admin', 'lecturer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['csv_file']) || !isset($_POST['class_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}

$class_id = (int)$_POST['class_id'];
$marked_by = $_SESSION['user_id'];
$file = $_FILES['csv_file']['tmp_name'];
$handle = fopen($file, "r");

$db = (new Database())->conn;
$success_count = 0;
$error_count = 0;

// Skip header
fgetcsv($handle);

$class_res = $db->query("SELECT shift_type, faculty_id FROM classes WHERE id = $class_id");
$class_data = $class_res->fetch_assoc();
$shift_val = $class_data['shift_type'] ?? 'morning';
$faculty_id = $class_data['faculty_id'] ?? null;

function getCourseIdForSlot($db, $class_id, $date) {
    $day_name = date('l', strtotime($date));
    $stmt = $db->prepare("SELECT course_id FROM schedules WHERE class_id = ? AND day = ? AND course_id IS NOT NULL LIMIT 1");
    $stmt->bind_param("is", $class_id, $day_name);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res ? $res['course_id'] : null;
}

while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    if (count($data) < 4) continue;

    $student_id_str = trim($data[0]);
    $date = trim($data[1]);
    $section = strtoupper(trim($data[2]));
    $status = trim($data[3]);

    // Find student internal ID
    $stmt = $db->prepare("SELECT id FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $student_id_str);
    $stmt->execute();
    $s_res = $stmt->get_result()->fetch_assoc();

    if ($s_res) {
        $internal_id = $s_res['id'];
        $course_id = getCourseIdForSlot($db, $class_id, $date);

        $stmt_upsert = $db->prepare("INSERT INTO attendance (student_id, class_id, course_id, faculty_id, date, section, shift, status, marked_by) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) 
                                    ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)");
        $stmt_upsert->bind_param("iiiisssss", $internal_id, $class_id, $course_id, $faculty_id, $date, $section, $shift_val, $status, $marked_by);
        
        if ($stmt_upsert->execute()) {
            $success_count++;
        } else {
            $error_count++;
        }
    } else {
        $error_count++;
    }
}

fclose($handle);

echo json_encode([
    'success' => true, 
    'message' => "Import complete. $success_count records updated. Errors: $error_count"
]);
