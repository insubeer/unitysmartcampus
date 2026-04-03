<?php
require_once 'config/Database.php';
$db = (new Database())->conn;

echo "Recreating Notification System tables...\n";

$q1 = "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    target_role ENUM('all', 'super_admin', 'admin', 'lecturer') NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    link VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($db->query($q1)) {
    echo "✅ Table 'notifications' created/verified.\n";
} else {
    echo "❌ Error creating 'notifications': " . $db->error . "\n";
}

$q2 = "CREATE TABLE IF NOT EXISTS notification_reads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    notification_id INT NOT NULL,
    user_id INT NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_read (notification_id, user_id),
    FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if ($db->query($q2)) {
    echo "✅ Table 'notification_reads' created/verified.\n";
} else {
    echo "❌ Error creating 'notification_reads': " . $db->error . "\n";
}

echo "Done.\n";
