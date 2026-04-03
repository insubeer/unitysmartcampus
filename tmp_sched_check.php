<?php
require_once 'config/Database.php';
$db = (new Database())->conn;
$res = $db->query("DESCRIBE schedules");
while($row = $res->fetch_assoc()) { print_r($row); }
?>
