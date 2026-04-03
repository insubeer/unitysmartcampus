<?php
require_once 'config/Database.php';
$db = (new Database())->conn;
$tables = ['users', 'schedules', 'attendance', 'students'];
foreach($tables as $t) {
    echo "--- TABLE: $t ---\n";
    $res = $db->query("DESC $t");
    while($row = $res->fetch_assoc()) {
        print_r($row);
    }
}
?>
