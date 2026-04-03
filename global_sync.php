<?php
require_once 'config/Database.php';

$db = new Database();
$conn = $db->conn;

echo "Starting Compatible Global Schema Sync...\n";

$tables = [
    "users" => "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('super_admin','admin','lecturer') NOT NULL,
        email VARCHAR(100),
        profile_image VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "faculties" => "CREATE TABLE IF NOT EXISTS faculties (
        id INT AUTO_INCREMENT PRIMARY KEY,
        faculty_name VARCHAR(100) NOT NULL
    )",
    "semesters" => "CREATE TABLE IF NOT EXISTS semesters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        semester_number INT NOT NULL
    )",
    "classes" => "CREATE TABLE IF NOT EXISTS classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(150),
        faculty_id INT,
        semester_id INT,
        shift_type VARCHAR(50) DEFAULT 'morning',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (faculty_id) REFERENCES faculties(id),
        FOREIGN KEY (semester_id) REFERENCES semesters(id)
    )",
    "students" => "CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(120) NOT NULL,
        faculty_id INT,
        semester_id INT,
        class_id INT,
        section ENUM('S1','S2'),
        shift ENUM('morning','afternoon','evening'),
        phone VARCHAR(20),
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (faculty_id) REFERENCES faculties(id),
        FOREIGN KEY (semester_id) REFERENCES semesters(id),
        FOREIGN KEY (class_id) REFERENCES classes(id)
    )",
    "courses" => "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_name VARCHAR(150),
        course_code VARCHAR(50),
        faculty_id INT,
        semester_id INT,
        FOREIGN KEY (faculty_id) REFERENCES faculties(id),
        FOREIGN KEY (semester_id) REFERENCES semesters(id)
    )",
    "lecturer_courses" => "CREATE TABLE IF NOT EXISTS lecturer_courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lecturer_id INT,
        course_id INT,
        FOREIGN KEY (lecturer_id) REFERENCES users(id),
        FOREIGN KEY (course_id) REFERENCES courses(id)
    )",
    "lecturer_classes" => "CREATE TABLE IF NOT EXISTS lecturer_classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lecturer_id INT,
        class_id INT,
        FOREIGN KEY (lecturer_id) REFERENCES users(id),
        FOREIGN KEY (class_id) REFERENCES classes(id)
    )",
    "schedules" => "CREATE TABLE IF NOT EXISTS schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT,
        class_id INT,
        lecturer_id INT,
        day ENUM('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'),
        start_time TIME,
        end_time TIME,
        room VARCHAR(50),
        shift ENUM('morning','afternoon','evening'),
        section ENUM('S1','S2'),
        FOREIGN KEY (course_id) REFERENCES courses(id),
        FOREIGN KEY (class_id) REFERENCES classes(id),
        FOREIGN KEY (lecturer_id) REFERENCES users(id)
    )",
    "attendance" => "CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        course_id INT,
        class_id INT,
        date DATE,
        shift VARCHAR(50),
        section ENUM('S1','S2'),
        status ENUM('/','P','A'),
        marked_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        comment TEXT,
        FOREIGN KEY (student_id) REFERENCES students(id),
        FOREIGN KEY (course_id) REFERENCES courses(id),
        FOREIGN KEY (class_id) REFERENCES classes(id),
        FOREIGN KEY (marked_by) REFERENCES users(id)
    )",
    "notifications" => "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        target_role ENUM('all', 'super_admin', 'admin', 'lecturer') NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT,
        link VARCHAR(255),
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    "announcements" => "CREATE TABLE IF NOT EXISTS announcements (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        title VARCHAR(200), 
        description TEXT, 
        target_role ENUM('all','admin','lecturer') DEFAULT 'all', 
        is_pinned TINYINT(1) DEFAULT 0, 
        created_by INT, 
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, 
        FOREIGN KEY (created_by) REFERENCES users(id)
    )",
    "student_marks" => "CREATE TABLE IF NOT EXISTS student_marks (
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
    )",
    "password_resets" => "CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        user_id INT, 
        reset_token VARCHAR(255),
        expires_at DATETIME, 
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )"
];

foreach ($tables as $name => $sql) {
    if ($conn->query($sql)) {
        echo "SUCCESS: Table '$name' is verified/created.\n";
    } else {
        echo "ERROR creating '$name': " . $conn->error . "\n";
    }
}

// Function to safely add columns
function addColumnIfMissing($conn, $table, $column, $definition) {
    $res = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($res->num_rows == 0) {
        if ($conn->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition")) {
            echo "ADDED column '$column' to '$table'.\n";
        } else {
            echo "ERROR adding column '$column' to '$table': " . $conn->error . "\n";
        }
    } else {
        echo "OK: Column '$column' in '$table' already exists.\n";
    }
}

addColumnIfMissing($conn, 'attendance', 'comment', 'TEXT AFTER status');
addColumnIfMissing($conn, 'attendance', 'class_id', 'INT AFTER course_id');
addColumnIfMissing($conn, 'attendance', 'shift', 'VARCHAR(50) AFTER date');
addColumnIfMissing($conn, 'schedules', 'start_time', 'TIME AFTER day');
addColumnIfMissing($conn, 'schedules', 'end_time', 'TIME AFTER start_time');
addColumnIfMissing($conn, 'schedules', 'room', 'VARCHAR(50) AFTER end_time');
addColumnIfMissing($conn, 'schedules', 'class_id', 'INT AFTER course_id');
addColumnIfMissing($conn, 'schedules', 'lecturer_id', 'INT AFTER class_id');
addColumnIfMissing($conn, 'students', 'class_id', 'INT AFTER semester_id');

echo "Sync Complete.\n";
?>
