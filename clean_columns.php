<?php
require_once 'config/Database.php';
$db = new Database();
$res = $db->conn->query("SHOW COLUMNS FROM schedule_overrides");
$columns = [];
while($row = $res->fetch_assoc()) {
    $columns[] = $row['Field'];
}
echo implode(", ", $columns);
echo "\n";
