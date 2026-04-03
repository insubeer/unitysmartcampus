<?php
require_once 'config/Database.php';
$db = (new Database())->conn;

echo "--- Columns ---\n";
$res = $db->query("SHOW COLUMNS FROM schedule_overrides");
while($row = $res->fetch_assoc()) print_r($row);

echo "\n--- Indexes ---\n";
$res = $db->query("SHOW INDEX FROM schedule_overrides");
while($row = $res->fetch_assoc()) print_r($row);
