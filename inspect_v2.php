<?php
require_once 'config/Database.php';
$db = (new Database())->conn;

$tables = ['attendance', 'users', 'notifications', 'lecturer_files', 'courses', 'faculties', 'schedules'];

foreach ($tables as $table) {
    echo "--- TABLE: $table ---\n";
    $res = $db->query("DESCRIBE $table");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            echo "{$row['Field']} - {$row['Type']} - {$row['Null']} - {$row['Key']}\n";
        }
    } else {
        echo "Table $table does not exist.\n";
    }
}
?>
