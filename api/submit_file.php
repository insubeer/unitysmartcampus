<?php
session_start();
require_once '../config/Database.php';
require_once '../middleware/AuthMiddleware.php';

AuthMiddleware::checkRole(['lecturer']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$lecturer_id = $_SESSION['user_id'];
$description = $_POST['description'] ?? '';
$file = $_FILES['submission_file'] ?? null;

if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'File upload error']);
    exit;
}

$allowed_exts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'png', 'jpg', 'jpeg'];
$file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($file_ext, $allowed_exts)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type']);
    exit;
}

// Ensure upload directory exists
$upload_dir = '../uploads/submissions/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$file_name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
$file_path = 'uploads/submissions/' . time() . '_' . $file_name;
$full_path = '../' . $file_path;

if (move_uploaded_file($file['tmp_name'], $full_path)) {
    $db = new Database();
    $conn = $db->conn;
    
    $stmt = $conn->prepare("INSERT INTO lecturer_files (lecturer_id, file_name, file_path, description) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $lecturer_id, $file['name'], $file_path, $description);
    
    if ($stmt->execute()) {
        // Notify Admins
        $notif_title = "New Document Submitted";
        $notif_message = ($_SESSION['name'] ?? 'Lecturer') . " submitted: " . $file['name'];
        $notif_link = "admin/lecturer_files.php"; // Point to the correct folder
        $notif_type = "submission";
        
        $stmt_notif = $conn->prepare("INSERT INTO notifications (target_role, type, title, message, link) VALUES ('admin', ?, ?, ?, ?)");
        $stmt_notif->bind_param("ssss", $notif_type, $notif_title, $notif_message, $notif_link);
        $stmt_notif->execute();
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save file']);
}
?>
