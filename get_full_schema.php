<?php
require_once 'config/Database.php';
$db = (new Database())->conn;
$tables = $db->query("SHOW TABLES");
while($row = $tables->fetch_array()) {
    echo "=== TABLE: " . $row[0] . " ===\n";
    $create = $db->query("SHOW CREATE TABLE " . $row[0])->fetch_array();
    echo $create[1] . "\n\n";
}
