<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['course_id']) || !isset($data['marks'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$course_id = $data['course_id'];
$db = new Database();
$conn = $db->conn;

$success = true;
$message = '';

try {
    $conn->begin_transaction();

    foreach ($data['marks'] as $record) {
        $student_id_number = $record['student_id'];
        
        // Find internal student ID
        $stmt_f = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
        $stmt_f->bind_param("s", $student_id_number);
        $stmt_f->execute();
        $res_f = $stmt_f->get_result()->fetch_assoc();
        
        if (!$res_f) continue;
        $student_id = $res_f['id'];

        // Academic Integrity: Recalculate Attendance Mark (0-10) based on actual records
        // This MUST be the source of truth, ignoring the client-side 'attendance' value.
        $stmt_att = $conn->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status IN ('/', 'P') THEN 1 ELSE 0 END) as attended FROM attendance WHERE student_id = ? AND course_id = ?");
        $stmt_att->bind_param("ii", $student_id, $course_id);
        $stmt_att->execute();
        $att_stats = $stmt_att->get_result()->fetch_assoc();
        
        $att_mark = 0;
        if ($att_stats && $att_stats['total'] > 0) {
            $perc = ($att_stats['attended'] / $att_stats['total']) * 100;
            $att_mark = min(10, ($perc / 100) * 10);
        }

        $part = (float)$record['participation'];
        $ass = (float)$record['assignment'];
        $pres = (float)$record['presentation'];
        
        if ($part > 30 || $ass > 30 || $pres > 30) {
            throw new Exception("Individual column cannot exceed 30 for student {$student_id_number}.");
        }

        // Total is sum of server-calculated attendance + other grades
        $total = $att_mark + $part + $ass + $pres;
        
        if ($total > 40) {
            throw new Exception("Total marks cannot exceed 40 for student {$student_id_number}.");
        }

        $stmt_save = $conn->prepare("INSERT INTO student_marks (student_id, course_id, attendance_mark, participation, assignment, presentation, total) 
                                     VALUES (?, ?, ?, ?, ?, ?, ?) 
                                     ON DUPLICATE KEY UPDATE 
                                     attendance_mark = VALUES(attendance_mark),
                                     participation = VALUES(participation),
                                     assignment = VALUES(assignment),
                                     presentation = VALUES(presentation),
                                     total = VALUES(total)");
        $stmt_save->bind_param("iiddddd", $student_id, $course_id, $att_mark, $part, $ass, $pres, $total);
        $stmt_save->execute();
    }

    $conn->commit();
    
    // Notify Admin about marks update
    $course_name_res = $conn->query("SELECT course_name FROM courses WHERE id = $course_id");
    $course_name = $course_name_res ? $course_name_res->fetch_row()[0] : "Course ID $course_id";
    $notif_title = "Marks Updated";
    $notif_message = ($_SESSION['name'] ?? 'Lecturer') . " updated coursework marks for $course_name.";
    $notif_link = "admin/reports.php"; 

    $stmt_notif = $conn->prepare("INSERT INTO notifications (target_role, type, title, message, link) VALUES ('admin', 'marks', ?, ?, ?)");
    $stmt_notif->bind_param("sss", $notif_title, $notif_message, $notif_link);
    $stmt_notif->execute();

    $message = 'Marks saved successfully';
} catch (Exception $e) {
    $conn->rollback();
    $success = false;
    $message = 'Database error: ' . $e->getMessage();
}

echo json_encode(['success' => $success, 'message' => $message]);
