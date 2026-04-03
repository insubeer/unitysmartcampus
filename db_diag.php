<?php
require_once 'config/Database.php';
$db = (new Database())->conn;

$res = $db->query("SHOW TABLES LIKE 'schedule_overrides'");
if ($res->num_rows > 0) {
    echo "Table 'schedule_overrides' exists.\n";
    $cols = $db->query("DESCRIBE schedule_overrides");
    while($col = $cols->fetch_assoc()) {
        echo " - {$col['Field']}: {$col['Type']}\n";
    }
} else {
    echo "Table 'schedule_overrides' is MISSING.\n";
    
    echo "Attempting to create it now...\n";
    $sql = "CREATE TABLE IF NOT EXISTS schedule_overrides (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        override_date DATE NOT NULL,
        override_type ENUM('cancel','replace_lecturer','swap_course','extend_time') NOT NULL,
        new_lecturer_id INT NULL,
        new_course_id INT NULL,
        note TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_VALUE,
        created_by INT NULL,
        FOREIGN KEY (class_id) REFERENCES classes(id),
        FOREIGN KEY (new_lecturer_id) REFERENCES users(id),
        FOREIGN KEY (new_course_id) REFERENCES courses(id),
        INDEX idx_override_class_date (class_id, override_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    // Correcting TIMESTAMP default if needed (MySQL versions vary)
    $sql = str_replace('CURRENT_VALUE', 'CURRENT_TIMESTAMP', $sql);
    
    if ($db->query($sql)) {
        echo "Table 'schedule_overrides' created successfully.\n";
    } else {
        echo "Error creating table: " . $db->error . "\n";
    }
}
