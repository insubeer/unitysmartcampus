<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['super_admin', 'admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$headers = getallheaders();
$csrf_token = $headers['X-CSRF-Token'] ?? '';
if (!AuthMiddleware::verifyCSRFToken($csrf_token)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF verification failed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$class_id = isset($data['class_id']) ? (int)$data['class_id'] : 0;
$lecturer_id = isset($data['lecturer_id']) ? (int)$data['lecturer_id'] : 0;

$db = (new Database())->conn;
$success = false;
$message = '';

try {
    if (!$class_id || !$lecturer_id) {
        throw new Exception("Missing required fields.");
    }

    if ($action === 'add') {
        $check = $db->query("SELECT id FROM lecturer_classes WHERE class_id = $class_id AND lecturer_id = $lecturer_id");
        if ($check->num_rows > 0) {
            throw new Exception("Lecturer is already assigned to this class.");
        }
        $stmt = $db->prepare("INSERT INTO lecturer_classes (class_id, lecturer_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $class_id, $lecturer_id);
        if ($stmt->execute()) {
            $success = true;
            $message = "Lecturer assigned successfully.";
        } else {
            throw new Exception("Database error.");
        }
    } elseif ($action === 'remove') {
        $stmt = $db->prepare("DELETE FROM lecturer_classes WHERE class_id = ? AND lecturer_id = ?");
        $stmt->bind_param("ii", $class_id, $lecturer_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $success = true;
                $message = "Lecturer removed successfully.";
            } else {
                throw new Exception("Lecturer was not assigned to this class.");
            }
        } else {
            throw new Exception("Database error.");
        }
    } else {
        throw new Exception("Invalid action.");
    }
} catch (Exception $e) {
    $success = false;
    $message = $e->getMessage();
}

echo json_encode(['success' => $success, 'message' => $message]);
