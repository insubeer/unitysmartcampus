<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}

if (!isset($data['id']) || !isset($data['name'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$student_id = $data['id'];
$new_name = $data['name'];
$db = new Database();
$conn = $db->conn;

$stmt = $conn->prepare("UPDATE students SET name = ? WHERE id = ?");
$stmt->bind_param("si", $new_name, $student_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}
