<?php
require_once 'config/Database.php';
$db = new Database();
$conn = $db->conn;
$res = $conn->query("SHOW TABLES");
while($row = $res->fetch_array()) {
    echo $row[0] . "\n";
}
