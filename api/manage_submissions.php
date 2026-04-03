<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

// Allow admin to delete, lecturer to add
AuthMiddleware::checkRole(['super_admin', 'admin', 'lecturer']);

$db = (new Database())->conn;
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? $_POST['action'] ?? '';

// CSRF check
$csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? $_POST['csrf_token'] ?? '';
if (!AuthMiddleware::verifyCSRFToken($csrf_token)) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}

switch ($action) {
    case 'add_text':
        if ($_SESSION['role'] !== 'lecturer') {
            echo json_encode(['success' => false, 'message' => 'Only lecturers can submit.']);
            exit();
        }
        $class_id = (int)$data['class_id'];
        $content = $db->real_escape_string($data['content']);
        $lecturer_id = $_SESSION['user_id'];
        $file_name = "Text Submission (" . date('Y-m-d H:i') . ")";

        $sql = "INSERT INTO submissions (lecturer_id, class_id, type, content, file_name) 
                VALUES ($lecturer_id, $class_id, 'text', '$content', '$file_name')";
        
        if ($db->query($sql)) {
            echo json_encode(['success' => true, 'message' => 'Text submission saved successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => $db->error]);
        }
        break;

    case 'add_file':
        if ($_SESSION['role'] !== 'lecturer') {
            echo json_encode(['success' => false, 'message' => 'Only lecturers can submit.']);
            exit();
        }
        $class_id = (int)$_POST['class_id'];
        $lecturer_id = $_SESSION['user_id'];

        if (!isset($_FILES['submission_file'])) {
            echo json_encode(['success' => false, 'message' => 'No file uploaded.']);
            exit();
        }

        $file = $_FILES['submission_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'docx', 'xlsx', 'xls', 'doc'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Invalide file type. Only PDF, Word, and Excel are allowed.']);
            exit();
        }

        $upload_dir = '../uploads/submissions/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

        $new_name = 'sub_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $upload_dir . $new_name;

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $file_path = 'uploads/submissions/' . $new_name;
            $original_name = $db->real_escape_string($file['name']);
            
            $sql = "INSERT INTO submissions (lecturer_id, class_id, type, file_path, file_name) 
                    VALUES ($lecturer_id, $class_id, 'file', '$file_path', '$original_name')";
            
            if ($db->query($sql)) {
                echo json_encode(['success' => true, 'message' => 'File uploaded successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => $db->error]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
        }
        break;

    case 'delete':
        if ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            exit();
        }
        $id = (int)$data['id'];
        
        // Find file path to delete from disk
        $row = $db->query("SELECT file_path FROM submissions WHERE id = $id")->fetch_assoc();
        if ($row && $row['file_path']) {
            $full_path = '../' . $row['file_path'];
            if (file_exists($full_path)) unlink($full_path);
        }

        if ($db->query("DELETE FROM submissions WHERE id = $id")) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $db->error]);
        }
        break;

    case 'get_submission':
        $id = (int)$data['id'];
        $res = $db->query("SELECT s.*, u.name as lecturer_name, c.class_name 
                           FROM submissions s 
                           JOIN users u ON s.lecturer_id = u.id 
                           JOIN classes c ON s.class_id = c.id 
                           WHERE s.id = $id");
        $row = $res->fetch_assoc();
        if ($row) {
            echo json_encode(['success' => true, 'data' => $row]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Submission not found.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>
