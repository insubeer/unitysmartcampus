<?php
require_once 'config/Database.php';
$db = new Database();
$conn = $db->conn;

// 1. Check all columns
$res = $conn->query("DESCRIBE users");
$columns = [];
while($row = $res->fetch_assoc()) {
    $columns[] = $row['Field'];
}
echo "Users columns: " . implode(", ", $columns) . "\n";

// 2. Add remember_token if missing
if (!in_array('remember_token', $columns)) {
    echo "Adding remember_token column...\n";
    $conn->query("ALTER TABLE users ADD COLUMN remember_token VARCHAR(100) NULL AFTER role");
}

// 3. Identification of "deleted" users
// Check if 'status' or 'is_deleted' or 'role' implies deletion
if (in_array('role', $columns)) {
    echo "Cleaning users with role='deleted'...\n";
    $conn->query("DELETE FROM users WHERE role = 'deleted'");
}

// 4. Create Super Admin (Hidden from UI)
$pw_super = password_hash('4455', PASSWORD_DEFAULT);
$conn->query("INSERT IGNORE INTO users (name, username, password, role) VALUES ('System Architect', 'superadmin', '$pw_super', 'super_admin')");

// 5. Create Admin (SHAQALE)
$pw_admin = password_hash('admin123', PASSWORD_DEFAULT);
$conn->query("INSERT IGNORE INTO users (name, username, password, role) VALUES ('Student Affairs', 'SHAQALE', '$pw_admin', 'admin')");

echo "Phase 1 Complete.\n";
?>
