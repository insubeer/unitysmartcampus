<?php
require_once 'config/Database.php';
$db = (new Database())->conn;

$sql = "ALTER TABLE schedule_overrides 
        ADD COLUMN new_course VARCHAR(150) AFTER new_lecturer_id,
        ADD COLUMN extension_minutes INT DEFAULT 0 AFTER new_course";

if ($db->query($sql)) {
    echo "SUCCESS: Added missing columns to schedule_overrides";
} else {
    echo "ERROR: " . $db->error;
}

// Cleanup new_course_id if it exists and is redundant
if ($db->query("SHOW COLUMNS FROM schedule_overrides LIKE 'new_course_id'")->num_rows > 0) {
    if ($db->query("ALTER TABLE schedule_overrides DROP COLUMN new_course_id")) {
        echo "\nSUCCESS: Removed redundant new_course_id column";
    }
}
