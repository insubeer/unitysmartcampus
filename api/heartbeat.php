<?php
session_start();
require_once '../config/Database.php';
require_once '../middleware/AuthMiddleware.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = (new Database())->conn;
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// 1. Update Last Active
$stmt = $db->prepare("UPDATE users SET last_active = CURRENT_TIMESTAMP WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();

// 2. Fetch Unread Notifications Count
// A notification is unread if there's no entry in notification_reads for this user
$notif_query = "SELECT COUNT(*) as unread_count 
                FROM notifications n 
                LEFT JOIN notification_reads nr ON n.id = nr.notification_id AND nr.user_id = ?
                WHERE (n.user_id = ? OR n.target_role = ? OR n.target_role = 'all') 
                AND nr.id IS NULL";

$stmt = $db->prepare($notif_query);
$stmt->bind_param("iis", $user_id, $user_id, $role);
$stmt->execute();
$unread_count = $stmt->get_result()->fetch_assoc()['unread_count'];

// 3. Optional: Get latest online users (for Admin dashboard sync)
$online_count = 0;
if ($role === 'admin' || $role === 'super_admin') {
    $online_res = $db->query("SELECT COUNT(*) FROM users WHERE role = 'lecturer' AND last_active > NOW() - INTERVAL 5 MINUTE");
    $online_count = $online_res->fetch_row()[0] ?? 0;
}

// 4. Global Data Version Ping (To force reload lecturers if Admin edits schedule/class/course)
$latest_update = null;
if ($role === 'lecturer') {
    $q = "SELECT COALESCE((SELECT MAX(created_at) FROM classes), '2000-01-01 00:00:00') as latest";
    $latest_res = $db->query($q);
    if($latest_res) {
        $latest_update = $latest_res->fetch_row()[0];
    }
}

echo json_encode([
    'success' => true,
    'unread_count' => (int)$unread_count,
    'online_count' => (int)$online_count,
    'latest_update' => $latest_update,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
