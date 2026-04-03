<?php
require_once 'config/Database.php';
$db = (new Database())->conn;

$username = 'admin@smartcampus.com';
$res = $db->query("SELECT id, username, password, role FROM users WHERE username = '$username'");

if ($res && $res->num_rows > 0) {
    $user = $res->fetch_assoc();
    echo "User '$username' found.\n";
    echo "ID: {$user['id']}, Role: {$user['role']}\n";
    
    // Test a common password like '1234'
    if (password_verify('1234', $user['password'])) {
        echo "Password '1234' is CORRECT.\n";
    } else {
        echo "Password '1234' is INCORRECT.\n";
        echo "Resetting password to '1234' for recovery...\n";
        $new_hash = password_hash('1234', PASSWORD_DEFAULT);
        $db->query("UPDATE users SET password = '$new_hash' WHERE id = {$user['id']}");
        echo "Password reset to '1234'.\n";
    }
} else {
    echo "User '$username' NOT FOUND. Creating it now...\n";
    $hash = password_hash('1234', PASSWORD_DEFAULT);
    $db->query("INSERT INTO users (username, name, password, role) VALUES ('$username', 'Super Admin', '$hash', 'super_admin')");
    echo "Super Admin account created with password '1234'.\n";
}
