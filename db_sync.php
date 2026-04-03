<?php
require_once 'config/Database.php';

$db = new Database();
$conn = $db->conn;

// Drop old table to avoid schema mismatch
$conn->query("DROP TABLE IF EXISTS coursework_marks");
$conn->query("DROP TABLE IF EXISTS student_marks");

// Ensure student_marks table with correct columns
$q_marks = "CREATE TABLE IF NOT EXISTS student_marks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    course_id INT,
    attendance_mark DECIMAL(5,2) DEFAULT 0,
    participation DECIMAL(5,2) DEFAULT 0,
    assignment DECIMAL(5,2) DEFAULT 0,
    presentation DECIMAL(5,2) DEFAULT 0,
    total DECIMAL(5,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_mark (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
)";

if ($conn->query($q_marks)) {
    echo "SUCCESS: student_marks table (unified) is ready.\n";
} else {
    echo "ERROR creating student_marks: " . $conn->error . "\n";
}
?>
