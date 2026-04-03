<?php
require_once 'config/Database.php';
$db = new Database();
$res = $db->conn->query("DESCRIBE schedule_overrides");
while($row = $res->fetch_assoc()) {
    echo $row['Field'] . " " . $row['Type'] . "\n";
}
