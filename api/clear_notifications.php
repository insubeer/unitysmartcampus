<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkRole(['super_admin', 'admin', 'lecturer']);

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// "Clear All" - We'll just mark them all as read for now as "Clear" often implies removing the badge.
// If the user really wants to DELETE them:
$query = "DELETE FROM notifications WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();

// Also mark others as read so they don't show up again.
$query2 = "INSERT IGNORE INTO notification_reads (notification_id, user_id)
           SELECT id, ? FROM notifications 
           WHERE (target_role = ? OR target_role = 'all')";
$stmt2 = $db->prepare($query2);
$stmt2->bind_param("is", $user_id, $role);
$stmt2->execute();

echo json_encode(['success' => true]);
?>
