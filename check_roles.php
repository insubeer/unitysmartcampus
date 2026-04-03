<?php
require_once 'config/Database.php';
$db = (new Database())->conn;
$res = $db->query("SELECT id, username, role, is_deleted FROM users");
while($row = $res->fetch_assoc()) {
    echo "ID: {$row['id']} | User: {$row['username']} | Role: {$row['role']} | Deleted: {$row['is_deleted']}\n";
}
