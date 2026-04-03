<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkRole(['super_admin', 'admin', 'lecturer']);

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// For "Clear All", we can either delete or mark all as read for THIS user.
// The user said "Clear All", which usually means "Remove from my view".
// Since we have notification_reads for "read", maybe "Clear All" should permanently hide them?
// Or just delete them if they were specifically for this user?
// Let's assume "Clear All" deletes the link between user and notification or marks all as read.
// Actually, let's just delete the notifications that TARGET this user specifically, 
// and for "all" notifications, we'll mark them as read for this user.

$query = "INSERT INTO notification_reads (notification_id, user_id)
          SELECT n.id, ? FROM notifications n
          LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
          WHERE (n.user_id = ? OR n.target_role = ? OR n.target_role = 'all')
          AND nr.id IS NULL";

$stmt = $db->prepare($query);
$stmt->bind_param("iiss", $user_id, $user_id, $user_id, $role);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $db->error]);
}
?>
