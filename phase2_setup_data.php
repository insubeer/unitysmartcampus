<?php
require_once 'config/Database.php';
$db = new Database();
$conn = $db->conn;

// 1. Mandatory Courses
$courses = [
    ['name' => 'Public Speaking', 'code' => 'PS101'],
    ['name' => 'Critical Thinking', 'code' => 'CT101'],
    ['name' => 'Report Writing', 'code' => 'RW101'],
    ['name' => 'Ethical & Professionalism', 'code' => 'EP101'],
    ['name' => 'Spoken English', 'code' => 'SE101']
];

echo "Creating Mandatory Courses...\n";
foreach ($courses as $c) {
    $stmt = $conn->prepare("INSERT IGNORE INTO courses (course_name, course_code) VALUES (?, ?)");
    $stmt->bind_param("ss", $c['name'], $c['code']);
    $stmt->execute();
}

// 2. Fetch existing classes
$classes_res = $conn->query("SELECT id, class_name FROM classes");
$class_ids = [];
while($row = $classes_res->fetch_assoc()) {
    $class_ids[] = $row['id'];
}
if (empty($class_ids)) {
    echo "WARNING: No classes found. Creating a default class...\n";
    $conn->query("INSERT INTO classes (class_name, faculty_id, semester_id) VALUES ('Default_Class', 1, 1)");
    $class_ids[] = $conn->insert_id;
}

// 3. Lecturers with intégration
$lecturers = [
    // Morning
    ['name' => 'Hanad', 'username' => 'Hanad_M', 'role' => 'lecturer', 'shift' => 'Morning', 'start' => '08:10', 'end' => '09:30', 'start2' => '10:00', 'end2' => '11:30'],
    ['name' => 'Subeer_1', 'username' => 'Subeer1_M', 'role' => 'lecturer', 'shift' => 'Morning', 'start' => '08:10', 'end' => '09:30', 'start2' => '10:00', 'end2' => '11:30'],
    ['name' => 'Ridwan', 'username' => 'Ridwan_M', 'role' => 'lecturer', 'shift' => 'Morning', 'start' => '08:10', 'end' => '09:30', 'start2' => '10:00', 'end2' => '11:30'],
    ['name' => 'Sena', 'username' => 'Sena_M', 'role' => 'lecturer', 'shift' => 'Morning', 'start' => '08:10', 'end' => '09:30', 'start2' => '10:00', 'end2' => '11:30'],
    // Afternoon
    ['name' => 'Mohamed', 'username' => 'Mohamed_A', 'role' => 'lecturer', 'shift' => 'Afternoon', 'start' => '14:00', 'end' => '15:30', 'start2' => '16:00', 'end2' => '17:30'],
    ['name' => 'Haboon', 'username' => 'Haboon_A', 'role' => 'lecturer', 'shift' => 'Afternoon', 'start' => '14:00', 'end' => '15:30', 'start2' => '16:00', 'end2' => '17:30'],
    ['name' => 'Shukri', 'username' => 'Shukri_A', 'role' => 'lecturer', 'shift' => 'Afternoon', 'start' => '14:00', 'end' => '15:30', 'start2' => '16:00', 'end2' => '17:30'],
    ['name' => 'Umulkhayr', 'username' => 'Umulkhayr_A', 'role' => 'lecturer', 'shift' => 'Afternoon', 'start' => '14:00', 'end' => '15:30', 'start2' => '16:00', 'end2' => '17:30'],
    // Evening
    ['name' => 'Subeer_2', 'username' => 'Subeer2_E', 'role' => 'lecturer', 'shift' => 'Evening', 'start' => '18:00', 'end' => '19:30', 'start2' => '20:00', 'end2' => '21:10'],
    ['name' => 'Abdiwahab', 'username' => 'Abdiwahab_E', 'role' => 'lecturer', 'shift' => 'Evening', 'start' => '18:00', 'end' => '19:30', 'start2' => '20:00', 'end2' => '21:10'],
    ['name' => 'Sihaam', 'username' => 'Sihaam_E', 'role' => 'lecturer', 'shift' => 'Evening', 'start' => '18:00', 'end' => '19:30', 'start2' => '20:00', 'end2' => '21:10'],
    ['name' => 'Edna', 'username' => 'Edna_E', 'role' => 'lecturer', 'shift' => 'Evening', 'start' => '18:00', 'end' => '19:30', 'start2' => '20:00', 'end2' => '21:10']
];

$pw = password_hash('lecturer123', PASSWORD_DEFAULT);
$course_ids = $conn->query("SELECT id FROM courses")->fetch_all(MYSQLI_ASSOC);

echo "Creating Lecturers and Schedules...\n";
foreach ($lecturers as $l) {
    $conn->query("INSERT IGNORE INTO users (name, username, password, role) VALUES ('{$l['name']}', '{$l['username']}', '$pw', 'lecturer')");
    $uid = $conn->insert_id ?: $conn->query("SELECT id FROM users WHERE username='{$l['username']}'")->fetch_assoc()['id'];
    
    // Assign to a class (cycle through classes)
    $cid = $class_ids[array_search($l, $lecturers) % count($class_ids)];
    $conn->query("INSERT IGNORE INTO lecturer_classes (lecturer_id, class_id) VALUES ($uid, $cid)");
    
    // Create Schedules for all 5 core courses on different days
    $days = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday'];
    foreach ($days as $idx => $day) {
        $course_id = $course_ids[$idx % count($course_ids)]['id'];
        
        // S1
        $conn->query("INSERT INTO schedules (course_id, class_id, lecturer_id, day, start_time, end_time, shift, section, room) 
                      VALUES ($course_id, $cid, $uid, '$day', '{$l['start']}', '{$l['end']}', '{$l['shift']}', 'S1', 'Lab 1')");
        // S2
        $conn->query("INSERT INTO schedules (course_id, class_id, lecturer_id, day, start_time, end_time, shift, section, room) 
                      VALUES ($course_id, $cid, $uid, '$day', '{$l['start2']}', '{$l['end2']}', '{$l['shift']}', 'S2', 'Lab 1')");
    }
}

echo "Phase 2 Complete.\n";
?>
