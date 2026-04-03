<?php
session_start();
require_once '../config/Database.php';
require_once '../middleware/AuthMiddleware.php';

header('Content-Type: application/json');

// Only Admins can reset the system
AuthMiddleware::checkRole(['super_admin', 'admin']);

$data = json_encode(file_get_contents('php://input'), true);
$confirm = isset($data['confirm_text']) ? $data['confirm_text'] : '';

if ($confirm !== 'RESET_ALL_DATA') {
    echo json_encode(['success' => false, 'message' => 'Invalid confirmation text.']);
    exit();
}

$db = (new Database())->conn;

try {
    $db->begin_transaction();

    // Tables to truncate (order matters for FKs)
    $tables = [
        'notification_reads',
        'notifications',
        'lecturer_files',
        'attendance',
        'lecturer_courses',
        'attendance_history',
        'imports',
        'students',
        'courses',
        'faculties'
    ];

    $db->query("SET FOREIGN_KEY_CHECKS = 0");
    foreach ($tables as $table) {
        $db->query("TRUNCATE TABLE $table");
    }
    
    // Also remove any non-admin users except the current one?
    // No, keep users to preserve lecturer accounts if they exist, 
    // but usually simulation will recreate them.
    // Let's delete all users except the current session user
    $current_uid = $_SESSION['user_id'];
    $db->query("DELETE FROM users WHERE id != $current_uid");

    $db->query("SET FOREIGN_KEY_CHECKS = 1");

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'System reset successfully. All data cleared.']);

} catch (Exception $e) {
    $db->rollback();
    echo json_encode(['success' => false, 'message' => 'Reset failed: ' . $e->getMessage()]);
}
?>
