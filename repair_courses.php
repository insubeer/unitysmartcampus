<?php
require_once 'config/Database.php';
$db = new Database();
$c = $db->conn;

$queries = [
    "ALTER TABLE courses ADD COLUMN section ENUM('S1','S2') AFTER semester_id",
    "ALTER TABLE courses ADD COLUMN schedule_type VARCHAR(50) AFTER section",
    "UPDATE courses SET section = 'S1' WHERE section IS NULL",
    "UPDATE courses SET schedule_type = 'Regular' WHERE schedule_type IS NULL"
];

foreach ($queries as $q) {
    if ($c->query($q)) {
        echo "Success: $q\n";
    } else {
        echo "Error: " . $c->error . " for query: $q\n";
    }
}
?>
