<?php
require_once 'config/Database.php';
$db = (new Database())->conn;
$tables = ['classes', 'schedules', 'courses', 'students', 'attendance', 'lecturer_classes'];
$out = "";
foreach($tables as $t) {
    $out .= "=== TABLE: $t ===\n";
    $res = $db->query("SHOW CREATE TABLE $t");
    if($res) {
        $out .= $res->fetch_row()[1] . "\n\n";
    } else {
        $out .= "Table does not exist or error.\n\n";
    }
}
file_put_contents('schema.txt', $out);
echo "Done";
?>
