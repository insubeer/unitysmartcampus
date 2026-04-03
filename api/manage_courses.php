<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../controllers/CourseController.php';

AuthMiddleware::checkRole(['super_admin', 'admin']);

$data = json_decode(file_get_contents('php://input'), true);

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}
$action = $data['action'] ?? $_POST['action'] ?? '';

$courseCtrl = new CourseController();

switch ($action) {
    case 'add':
        $result = $courseCtrl->addCourse($data);
        if ($result === true) {
            echo json_encode(['success' => true]);
        } else {
            $msg = is_array($result) ? $result['error'] : 'Failed to add course';
            echo json_encode(['success' => false, 'message' => $msg]);
        }
        break;
        
    case 'update':
        $id = $data['id'];
        $result = $courseCtrl->updateCourse($id, $data);
        if ($result === true) {
            echo json_encode(['success' => true]);
        } else {
            $msg = is_array($result) ? $result['error'] : 'Failed to update course';
            echo json_encode(['success' => false, 'message' => $msg]);
        }
        break;
        
    case 'delete':
        $id = $data['id'];
        if ($courseCtrl->softDeleteCourse($id)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete course']);
        }
        break;
        
    case 'restore':
        $id = $data['id'];
        if ($courseCtrl->restoreCourse($id)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to restore course']);
        }
        break;
        
    case 'permanent_delete':
        $id = $data['id'];
        if ($courseCtrl->permanentDeleteCourse($id)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to permanently delete course']);
        }
        break;

    case 'bulk_permanent_delete':
        $ids = $data['ids'] ?? [];
        if ($courseCtrl->bulkPermanentDeleteCourse($ids)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Bulk permanent delete failed']);
        }
        break;

    case 'bulk_restore':
        $ids = $data['ids'] ?? [];
        if ($courseCtrl->bulkRestoreCourse($ids)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Bulk restore failed']);
        }
        break;

    case 'empty_bin':
        require_once '../config/Database.php';
        $db = (new Database())->conn;
        if ($db->query("DELETE FROM courses WHERE is_deleted = 1")) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $db->error]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
