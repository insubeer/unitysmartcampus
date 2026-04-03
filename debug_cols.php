<?php
require_once 'config/Database.php';
$db = new Database();
$c = $db->conn;

function printCols($c, $table) {
    echo "Columns for $table:\n";
    $res = $c->query("DESCRIBE $table");
    while($row = $res->fetch_assoc()) {
        echo "- " . $row['Field'] . "\n";
    }
    echo "\n";
}

printCols($c, 'courses');
printCols($c, 'students');
?>
