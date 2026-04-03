<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'admin')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}

if (!isset($data['title']) || !isset($data['description'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$title = $data['title'];
$description = $data['description'];
$target_role = $data['target_role'] ?? 'all';
$is_pinned = $data['is_pinned'] ?? 0;
$created_by = $_SESSION['user_id'];

$db = new Database();
$conn = $db->conn;

$stmt = $conn->prepare("INSERT INTO announcements (title, description, target_role, is_pinned, created_by) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssii", $title, $description, $target_role, $is_pinned, $created_by);

if ($stmt->execute()) {
    // Also create notifications for all users of the target role
    $notif_title = "New Announcement: $title";
    $notif_message = substr($description, 0, 100) . (strlen($description) > 100 ? '...' : '');
    $notif_link = "announcements.php";
    
    $notif_type = "announcement";
    $stmt_notif = $conn->prepare("INSERT INTO notifications (target_role, type, title, message, link) VALUES (?, ?, ?, ?, ?)");
    $stmt_notif->bind_param("sssss", $target_role, $notif_type, $notif_title, $notif_message, $notif_link);
    $stmt_notif->execute();

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}
