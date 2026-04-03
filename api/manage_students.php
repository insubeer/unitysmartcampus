<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../controllers/StudentController.php';

AuthMiddleware::checkRole(['super_admin', 'admin', 'lecturer']);

$data = json_decode(file_get_contents('php://input'), true);

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}

$action = $data['action'] ?? $_POST['action'] ?? '';

$studentCtrl = new StudentController();

switch ($action) {
    case 'add':
        if (empty($data['name'])) {
            echo json_encode(['success' => false, 'message' => 'Student name is required']);
            exit;
        }

        if (empty($data['student_id'])) {
            $data['student_id'] = 'ST-' . date('y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        }

        try {
            if ($studentCtrl->addStudent($data)) {
                echo json_encode(['success' => true, 'message' => 'Student added successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Database Error: Could not add student. Check unique constraints.']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        break;
        
    case 'update':
        $id = $data['id'];
        if ($studentCtrl->updateStudent($id, $data)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update student']);
        }
        break;
        
    case 'delete':
        $id = $data['id'];
        if ($studentCtrl->softDeleteStudent($id)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to move student to recycle bin']);
        }
        break;

    case 'restore':
        $id = $data['id'];
        if ($studentCtrl->restoreStudent($id)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to restore student']);
        }
        break;

    case 'permanent_delete':
        $id = $data['id'];
        if ($studentCtrl->permanentDeleteStudent($id)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to permanently delete student']);
        }
        break;

    case 'bulk_delete':
        $ids = $data['ids'] ?? [];
        if ($studentCtrl->bulkDelete($ids)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Bulk move to recycle bin failed']);
        }
        break;

    case 'bulk_permanent_delete':
        $ids = $data['ids'] ?? [];
        if ($studentCtrl->bulkPermanentDeleteStudent($ids)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Bulk permanent delete failed']);
        }
        break;

    case 'bulk_restore':
        $ids = $data['ids'] ?? [];
        if ($studentCtrl->bulkRestoreStudent($ids)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Bulk restore failed']);
        }
        break;

    case 'full_wipe':
        // Super Admin only for safety
        if ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'admin') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        if ($studentCtrl->fullDatabaseWipe()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Full wipe failed']);
        }
        break;

    case 'empty_bin':
        require_once '../config/Database.php';
        $db = (new Database())->conn;
        if ($db->query("DELETE FROM students WHERE is_deleted = 1")) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $db->error]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
