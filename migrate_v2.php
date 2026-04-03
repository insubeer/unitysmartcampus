<?php
require_once 'config/Database.php';
$db = (new Database())->conn;

$sqls = [
    // 1. Attendance metadata
    "ALTER TABLE attendance ADD COLUMN faculty_id INT AFTER course_id",
    "ALTER TABLE attendance ADD COLUMN shift VARCHAR(20) AFTER section",
    
    // 2. User Soft Delete
    "ALTER TABLE users ADD COLUMN is_deleted TINYINT(1) DEFAULT 0",
    "ALTER TABLE users ADD COLUMN deleted_at DATETIME NULL",
    
    // 3. Mark specific columns as MUL for indexing if not already
    "CREATE INDEX idx_att_faculty ON attendance(faculty_id)",
    "CREATE INDEX idx_att_shift ON attendance(shift)"
];

foreach ($sqls as $sql) {
    if ($db->query($sql)) {
        echo "Success: $sql\n";
    } else {
        echo "Failure: " . $db->error . " ($sql)\n";
    }
}
?>
