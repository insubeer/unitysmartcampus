<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkRole(['super_admin', 'admin']);

$data = json_decode(file_get_contents('php://input'), true);
$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '';

if (!AuthMiddleware::verifyCSRFToken($csrf_token)) {
    echo json_encode(['success' => false, 'message' => 'CSRF verification failed']);
    exit;
}

$db = (new Database())->conn;
$action = $data['action'] ?? '';

if ($action === 'add') {
    $class_id = (int)$data['class_id'];
    $date = $data['override_date'];
    $type = $data['override_type'];
    $new_lecturer_id = !empty($data['new_lecturer_id']) ? (int)$data['new_lecturer_id'] : null;
    $new_course = !empty($data['new_course']) ? $data['new_course'] : null;
    $extension_minutes = !empty($data['extension_minutes']) ? (int)$data['extension_minutes'] : 0;
    $note = $data['note'] ?? '';
    $admin_id = $_SESSION['user_id'];

    if (!$class_id || !$date || !$type) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    $db->begin_transaction();
    try {
        // Prevent duplicate override (One override per class per day rule)
        $db->query("DELETE FROM schedule_overrides WHERE class_id = $class_id AND override_date = '$date'");

        $stmt = $db->prepare("INSERT INTO schedule_overrides (class_id, override_date, override_type, new_lecturer_id, new_course, extension_minutes, note, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssissi", $class_id, $date, $type, $new_lecturer_id, $new_course, $extension_minutes, $note, $admin_id);
        
        if ($stmt->execute()) {
            // Notify Assigned Lecturer
            $l_res = $db->query("SELECT lecturer_id FROM lecturer_classes WHERE class_id = $class_id LIMIT 1");
            $lecturer_id = $l_res ? $l_res->fetch_row()[0] : null;

            if ($lecturer_id) {
                $c_res = $db->query("SELECT class_name FROM classes WHERE id = $class_id");
                $class_name = $c_res ? $c_res->fetch_row()[0] : "Class $class_id";
                
                $title = "Schedule Override: " . ucfirst($type);
                $msg = "Schedule updated for $class_name on $date.";
                
                // Specific prompts from requirements
                if ($type === 'cancel') $msg = "Class cancelled for today ($date)";
                if ($type === 'replace_lecturer') $msg = "A replacement lecturer has been assigned for today";
                if ($type === 'swap_course') $msg = "Course updated for today ($new_course)";
                if ($type === 'extend_time') $msg = "Marking time extended by $extension_minutes minutes";
                
                $stmt_n = $db->prepare("INSERT INTO notifications (user_id, target_role, type, title, message, link) VALUES (?, 'lecturer', 'override', ?, ?, 'lecturer/attendance.php')");
                $stmt_n->bind_param("iss", $lecturer_id, $title, $msg);
                $stmt_n->execute();

                // If replacing lecturer, notify the new one too
                if ($type === 'replace_lecturer' && $new_lecturer_id) {
                    $m_new = "You have been assigned temporarily to $class_name for $date";
                    $stmt_n->bind_param("iss", $new_lecturer_id, $title, $m_new);
                    $stmt_n->execute();
                }
            }

            $db->commit();
            echo json_encode(['success' => true, 'message' => 'Override applied and lecturer notified.']);
        } else {
            throw new Exception($db->error);
        }
    } catch (Exception $e) {
        $db->rollback();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} elseif ($action === 'delete') {
    $id = (int)$data['id'];
    if ($db->query("DELETE FROM schedule_overrides WHERE id = $id")) {
        echo json_encode(['success' => true, 'message' => 'Override removed.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to remove override.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
