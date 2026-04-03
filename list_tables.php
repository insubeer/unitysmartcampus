<?php
require_once 'config/Database.php';
$db = (new Database())->conn;
$res = $db->query("SHOW TABLES");
while($row = $res->fetch_row()) {
    echo $row[0] . "\n";
}
