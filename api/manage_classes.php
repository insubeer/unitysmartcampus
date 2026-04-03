<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['super_admin', 'admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$headers = getallheaders();
$csrf_token = $headers['X-CSRF-Token'] ?? '';
if (!AuthMiddleware::verifyCSRFToken($csrf_token)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'CSRF verification failed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$id = isset($data['id']) ? (int)$data['id'] : 0;
$class_name = $data['class_name'] ?? '';
$faculty_id = isset($data['faculty_id']) ? (int)$data['faculty_id'] : 0;
$semester_id = isset($data['semester_id']) ? (int)$data['semester_id'] : 0;
$shift_type = $data['shift_type'] ?? 'morning';

$db = (new Database())->conn;
$success = false;
$message = '';

try {
    if ($action === 'add') {
        $class_name = $data['class_name'] ?? '';
        $faculty_id = $data['faculty_id'] ?? 0;
        $semester_id = $data['semester_id'] ?? 0;
        $shift_type = $data['shift_type'] ?? 'morning';
        $lecturer_id = $data['lecturer_id'] ?? 0;
        $schedule_type = $data['schedule_type'] ?? 'regular';
        $courses = $data['courses'] ?? [];

        if (empty($class_name) || !$faculty_id || !$semester_id) {
            throw new Exception("Missing required class fields.");
        }

        $db->begin_transaction();
        try {
            $stmt = $db->prepare("INSERT INTO classes (class_name, faculty_id, semester_id, shift_type) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("siis", $class_name, $faculty_id, $semester_id, $shift_type);
            if ($stmt->execute()) {
                $new_class_id = $db->insert_id;
                
                // 1. Map Lecturer
                if ($lecturer_id) {
                    $stmt_l = $db->prepare("INSERT INTO lecturer_classes (lecturer_id, class_id) VALUES (?, ?)");
                    $stmt_l->bind_param("ii", $lecturer_id, $new_class_id);
                    $stmt_l->execute();
                }

                // 2. Create Schedules based on Type & Courses
                $days_map = [
                    'regular' => ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday'],
                    'weekend' => ['Thursday', 'Friday'],
                    'sem89' => ['Monday', 'Tuesday', 'Wednesday']
                ];
                $target_days = $days_map[$schedule_type] ?? $days_map['regular'];
                
                // Define Time Slots
                $slots = [];
                if ($shift_type === 'morning') {
                    $slots = [
                        ['s' => '08:00:00', 'e' => '09:30:00', 'sec' => 'S1'],
                        ['s' => '10:00:00', 'e' => '11:30:00', 'sec' => 'S2']
                    ];
                } elseif ($shift_type === 'afternoon') {
                    $slots = [
                        ['s' => '13:00:00', 'e' => '14:30:00', 'sec' => 'S1'],
                        ['s' => '15:00:00', 'e' => '16:30:00', 'sec' => 'S2']
                    ];
                } else { // evening
                    $slots = [
                        ['s' => '17:00:00', 'e' => '18:30:00', 'sec' => 'S1'],
                        ['s' => '19:00:00', 'e' => '20:30:00', 'sec' => 'S2']
                    ];
                }

                foreach ($courses as $index => $course_id) {
                    if (!$course_id) continue;
                    // Distribute courses across days
                    $day = $target_days[$index % count($target_days)];
                    
                    // Create both S1 and S2 for each course on its assigned day
                    foreach ($slots as $slot) {
                        $stmt_s = $db->prepare("INSERT INTO schedules (course_id, class_id, semester_id, day, start_time, end_time, shift, section) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt_s->bind_param("iiisssss", $course_id, $new_class_id, $semester_id, $day, $slot['s'], $slot['e'], $shift_type, $slot['sec']);
                        $stmt_s->execute();
                    }
                }

                $db->commit();
                $success = true;
                $message = "Class created successfully with course assignments.";
            } else {
                throw new Exception("Database error: " . $stmt->error);
            }
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
    } elseif ($action === 'update') {
        if (!$id || empty($class_name) || !$faculty_id || !$semester_id) {
            throw new Exception("Invalid data for update.");
        }
        $stmt = $db->prepare("UPDATE classes SET class_name=?, faculty_id=?, semester_id=?, shift_type=? WHERE id=?");
        $stmt->bind_param("siisi", $class_name, $faculty_id, $semester_id, $shift_type, $id);
        if ($stmt->execute()) {
            $success = true;
            $message = "Class updated successfully.";
        } else {
            throw new Exception("Database error: " . $stmt->error);
        }
    } elseif ($action === 'delete') {
        if (!$id) {
            throw new Exception("Invalid class ID.");
        }
        
        $db->begin_transaction();
        try {
            // Cascade Delete everything related to this class
            $db->query("DELETE FROM attendance WHERE class_id = $id");
            $db->query("DELETE FROM student_marks WHERE student_id IN (SELECT id FROM students WHERE class_id = $id)");
            // Unenroll students instead of deleting them
            $db->query("UPDATE students SET class_id = NULL WHERE class_id = $id");
            $db->query("DELETE FROM lecturer_classes WHERE class_id = $id");
            $db->query("DELETE FROM schedules WHERE class_id = $id");
            
            $stmt = $db->prepare("DELETE FROM classes WHERE id=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $db->commit();
                $success = true;
                $message = "Class and all associated data deleted successfully.";
            } else {
                throw new Exception("Database error: " . $stmt->error);
            }
        } catch (Exception $e) {
            $db->rollback();
            throw $e;
        }
    } else {
        throw new Exception("Invalid action.");
    }
} catch (Exception $e) {
    if(isset($db) && $db->ping()){
        $db->rollback();
    }
    $success = false;
    $message = $e->getMessage();
}

echo json_encode(['success' => $success, 'message' => $message]);
