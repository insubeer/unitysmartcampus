<?php
require_once 'config/Database.php';
$db = new Database();
$res = $db->conn->query("SHOW COLUMNS FROM schedule_overrides");
while($row = $res->fetch_assoc()) {
    print_r($row);
}
