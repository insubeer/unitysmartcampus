<?php
require_once 'config/Database.php';
$db = (new Database())->conn;
$res = $db->query("SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'smartcampus' AND TABLE_NAME = 'users' AND COLUMN_NAME IN ('username', 'password', 'remember_token')");
while($row = $res->fetch_assoc()) {
    echo "{$row['COLUMN_NAME']}: {$row['CHARACTER_MAXIMUM_LENGTH']}\n";
}
