<?php
require_once 'config/Database.php';
$db = (new Database())->conn;

// 1. Create User
$name = 'Safa';
$username = 'Safa_s';
$password = password_hash('1234', PASSWORD_DEFAULT);
$role = 'lecturer';

$check = $db->query("SELECT id FROM users WHERE username = '$username'");
if ($check->num_rows > 0) {
    echo "User already exists\n";
    $lecturer_id = $check->fetch_assoc()['id'];
} else {
    $stmt = $db->prepare("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $username, $password, $role);
    $stmt->execute();
    $lecturer_id = $db->insert_id;
    echo "User $username created.\n";
}

// 2. Create Weekend Class
$class_name = 'Weekend Business';
// Fetch actual faculty/semester IDs to avoid FK errors
$f_res = $db->query("SELECT id FROM faculties LIMIT 1");
$s_res = $db->query("SELECT id FROM semesters LIMIT 1");
$faculty_id = $f_res ? $f_res->fetch_row()[0] : 1;
$semester_id = $s_res ? $s_res->fetch_row()[0] : 1;
$shift_type = 'morning';

$stmt = $db->prepare("INSERT INTO classes (class_name, faculty_id, semester_id, shift_type) VALUES (?, ?, ?, ?)");
$stmt->bind_param("siis", $class_name, $faculty_id, $semester_id, $shift_type);
if($stmt->execute()) {
    $class_id = $db->insert_id;
    
    // Assign lecturer to class
    $stmt = $db->prepare("INSERT INTO lecturer_classes (lecturer_id, class_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $lecturer_id, $class_id);
    $stmt->execute();
    
    // Assign 5 courses and Weekend days
    $courses_res = $db->query("SELECT id FROM courses WHERE is_deleted = 0 LIMIT 5");
    $courses = [];
    while($row = $courses_res->fetch_assoc()) $courses[] = $row['id'];
    
    $days = ['Thursday', 'Friday'];
    foreach($courses as $index => $course_id) {
        $day = $days[$index % 2];
        $stmt_s = $db->prepare("INSERT INTO schedules (course_id, class_id, semester_id, day, start_time, end_time, shift) VALUES (?, ?, ?, ?, '08:00:00', '10:00:00', ?)");
        $stmt_s->bind_param("iiiss", $course_id, $class_id, $semester_id, $day, $shift_type);
        $stmt_s->execute();
    }
    echo "User Safa_s assigned to Weekend class with ID $class_id\n";
} else {
    echo "Error creating class: " . $db->error . "\n";
}
?>
