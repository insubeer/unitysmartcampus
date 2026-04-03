<?php
require_once 'config/Database.php';
$db = (new Database())->conn;
$res = $db->query("ALTER TABLE users ADD COLUMN last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
if($res) echo "Success";
else echo "Error: " . $db->error;
?>
