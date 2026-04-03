<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkRole(['super_admin', 'admin']);

$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF token mismatch']);
    exit();
}

$db = new Database();
$conn = $db->conn;

switch ($action) {
    case 'add':
        $sections = ($data['section'] === 'both') ? ['S1', 'S2'] : [$data['section']];
        
        $class_id = $data['class_id'] ?? null;
        if(!$class_id) {
            echo json_encode(['success' => false, 'message' => 'Class ID is required']);
            exit;
        }

        $lecturer_id = empty($data['lecturer_id']) ? null : $data['lecturer_id'];
        $course_id = empty($data['course_id']) ? null : $data['course_id'];

        $c_res = $conn->query("SELECT shift_type FROM classes WHERE id = " . (int)$class_id);
        $class_info = $c_res->fetch_assoc();
        $shift = $class_info['shift_type'] ?? 'morning';

        foreach ($sections as $sec) {
            $start = ($sec === 'S1') ? $data['s1_start'] : $data['s2_start'];
            $end = ($sec === 'S1') ? $data['s1_end'] : $data['s2_end'];
            
            if (empty($start) || empty($end)) continue;

            // Check for scheduling conflicts
            $chk_stmt = $conn->prepare("
                SELECT u.name as lecturer_name, c.class_name, s.room, s.start_time, s.end_time 
                FROM schedules s 
                LEFT JOIN users u ON s.lecturer_id = u.id 
                LEFT JOIN classes c ON s.class_id = c.id 
                WHERE s.day = ? 
                  AND (s.start_time < ? AND s.end_time > ?) 
                  AND (
                      (s.room = ? AND s.room != '') 
                      OR (s.lecturer_id = ? AND s.lecturer_id IS NOT NULL) 
                      OR s.class_id = ?
                  ) 
                LIMIT 1
            ");
            $chk_stmt->bind_param("ssssii", $data['day'], $end, $start, $data['room'], $lecturer_id, $class_id);
            $chk_stmt->execute();
            $chk_res = $chk_stmt->get_result();
            if ($row = $chk_res->fetch_assoc()) {
                $msg = "Conflict detected: ";
                if ($row['room'] == $data['room'] && $data['room'] != '') $msg .= "Room {$data['room']} is already in use by {$row['class_name']}. ";
                else if (!empty($data['lecturer_id']) && !empty($row['lecturer_name'])) $msg .= "Lecturer {$row['lecturer_name']} is already scheduled for {$row['class_name']}. ";
                else $msg .= "Class {$row['class_name']} already has a schedule at this time. ";
                echo json_encode(['success' => false, 'message' => $msg . "({$row['start_time']} - {$row['end_time']})"]);
                exit;
            }


            $stmt = $conn->prepare("INSERT INTO schedules (course_id, class_id, start_time, end_time, day, shift, section, room, lecturer_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iissssssi", 
                $course_id, 
                $class_id,
                $start, 
                $end, 
                $data['day'], 
                $shift, 
                $sec, 
                $data['room'],
                $lecturer_id
            );
            if (!$stmt->execute()) {
                echo json_encode(['success' => false, 'message' => $conn->error]);
                exit;
            }
            
            // Auto-assign lecturer to class context
            if (!empty($lecturer_id) && $class_id) {
                $lc_stmt = $conn->prepare("INSERT IGNORE INTO lecturer_classes (lecturer_id, class_id) VALUES (?, ?)");
                $lc_stmt->bind_param("ii", $lecturer_id, $class_id);
                $lc_stmt->execute();
            }
        }
        echo json_encode(['success' => true]);
        break;
        
    case 'delete':
        $id = $data['id'];
        $stmt = $conn->prepare("DELETE FROM schedules WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
