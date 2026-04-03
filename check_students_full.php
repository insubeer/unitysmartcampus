<?php
require_once 'config/Database.php';
$db = new Database();
$res = $db->conn->query("SHOW COLUMNS FROM students");
$cols = [];
while($row = $res->fetch_assoc()) {
    $cols[] = $row['Field'] . " " . $row['Type'];
}
echo implode("\n", $cols);
