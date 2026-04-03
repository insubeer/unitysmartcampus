<?php
session_start();
require_once '../config/Database.php';
require_once '../middleware/AuthMiddleware.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF mismatch']);
    exit();
}

if (!isset($data['class_id']) || !isset($data['attendance'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$class_id = $data['class_id'];
$marked_by = $_SESSION['user_id'];
$db = new Database();
$conn = $db->conn;

$success = true;
$message = '';

try {
    $conn->begin_transaction();

    // Helper to check if a class is currently active for locking
    function isClassActiveAPI($class_id, $date, $conn) {
        $today = date('Y-m-d');
        if ($_SESSION['role'] === 'super_admin' || $_SESSION['role'] === 'admin') return true;
        if ($date !== $today) return false;

        // 1. Check for Overrides (Highest Priority)
        $stmt_ov = $conn->prepare("SELECT override_type, extension_minutes FROM schedule_overrides WHERE class_id = ? AND override_date = ?");
        $stmt_ov->bind_param("is", $class_id, $date);
        $stmt_ov->execute();
        $ov_res = $stmt_ov->get_result()->fetch_assoc();
        
        if ($ov_res) {
            if ($ov_res['override_type'] === 'cancel') return false; 
            if ($ov_res['override_type'] === 'extend_time') return true;
        }

        // 2. Check general extensions
        $stmt_ext = $conn->prepare("SELECT id FROM attendance_extensions WHERE lecturer_id = ? AND expires_at > NOW()");
        $stmt_ext->bind_param("i", $_SESSION['user_id']);
        $stmt_ext->execute();
        if ($stmt_ext->get_result()->num_rows > 0) return true;

        // 3. Fallback to Schedule: If it's today and scheduled, allow marking ANY TIME today. 
        $day_name = date('l', strtotime($date));
        $stmt = $conn->prepare("SELECT id FROM schedules WHERE class_id = ? AND day = ?");
        $stmt->bind_param("is", $class_id, $day_name);
        $stmt->execute();
        return ($stmt->get_result()->num_rows > 0);
    }

    // Helper to resolve Course ID based on schedule (with Overrides)
    function getCourseIdForSlot($conn, $class_id, $date, $section) {
        $day_name = date('l', strtotime($date));
        $stmt = $conn->prepare("SELECT course_id FROM schedules WHERE class_id = ? AND day = ? AND section = ? AND course_id IS NOT NULL LIMIT 1");
        $stmt->bind_param("iss", $class_id, $day_name, $section);
        $res = $stmt->execute() ? $stmt->get_result()->fetch_assoc() : null;
        return $res ? $res['course_id'] : null;
    }

    // Extension check helper (Not strict for class_id but we can check if they have general extension)
    // Here we will keep the original implementation but ignore course check
    $has_extension = true;

    foreach ($data['attendance'] as $student_record) {
        $student_id_str = $student_record['id'];
        
        // Find internal student ID: check if numeric first (internal ID) or fallback to student_id string
        $internal_student_id = null;
        if (is_numeric($student_id_str)) {
            $stmt_check_id = $conn->prepare("SELECT id FROM students WHERE id = ?");
            $stmt_check_id->bind_param("i", $student_id_str);
            $stmt_check_id->execute();
            if ($row = $stmt_check_id->get_result()->fetch_assoc()) {
                $internal_student_id = $row['id'];
            }
        }

        if (!$internal_student_id) {
            $stmt_find = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
            $stmt_find->bind_param("s", $student_id_str);
            $stmt_find->execute();
            $res_find = $stmt_find->get_result()->fetch_assoc();
            if ($res_find) {
                $internal_student_id = $res_find['id'];
            }
        }
        
        if (!$internal_student_id) continue;

        // Logic to fetch shift_type once per class_id
        static $class_meta = [];
        if (!isset($class_meta[$class_id])) {
            $stmt_meta = $conn->prepare("SELECT shift_type FROM classes WHERE id = ?");
            $stmt_meta->bind_param("i", $class_id);
            $stmt_meta->execute();
            $class_meta[$class_id]['shift'] = $stmt_meta->get_result()->fetch_assoc()['shift_type'] ?? 'morning';
        }

        foreach ($student_record['dates'] as $date => $sections) {
            foreach ($sections as $section => $status) {
                if ($status === '-' || $status === '') continue;

                if ($_SESSION['role'] === 'lecturer' && $status === 'P') {
                    $success = false;
                    $message = "Security Error: Lecturers do not have permission to assign 'P' status.";
                    throw new Exception($message);
                }

                $shift_val = $class_meta[$class_id]['shift'];

                // Lock Check for Lecturers
                if ($_SESSION['role'] === 'lecturer') {
                    if (!isClassActiveAPI($class_id, $date, $conn)) {
                        continue; // Skip restricted records
                    }
                }

                // Resolve course_id mapped by admin
                $mapped_course_id = getCourseIdForSlot($conn, $class_id, $date, $section);

                // Upsert attendance with metadata
                $stmt_check = $conn->prepare("SELECT id FROM attendance WHERE student_id = ? AND class_id = ? AND date = ? AND section = ?");
                $stmt_check->bind_param("iiss", $internal_student_id, $class_id, $date, $section);
                $stmt_check->execute();
                $res_check = $stmt_check->get_result()->fetch_assoc();

                if ($res_check) {
                    $stmt_upd = $conn->prepare("UPDATE attendance SET status = ?, shift = ?, marked_by = ?, course_id = ? WHERE id = ?");
                    $stmt_upd->bind_param("ssiii", $status, $shift_val, $marked_by, $mapped_course_id, $res_check['id']);
                    $stmt_upd->execute();
                } else {
                    $stmt_ins = $conn->prepare("INSERT INTO attendance (student_id, course_id, class_id, date, section, shift, status, marked_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt_ins->bind_param("iiisssss", $internal_student_id, $mapped_course_id, $class_id, $date, $section, $shift_val, $status, $marked_by);
                    $stmt_ins->execute();
                }
            }
        }
    }

    // Log Activity (Ignore for now or adapt)
    // $stmt_log = $conn->prepare("INSERT INTO attendance_logs (lecturer_id, course_id, action_type, date_recorded, time_recorded) VALUES (?, ?, 'save', CURDATE(), CURTIME())");
    // $stmt_log->bind_param("ii", $marked_by, $course_id);
    // $stmt_log->execute();

    $conn->commit();
    $message = 'Attendance saved successfully';
} catch (Exception $e) {
    if ($conn->inTransaction()) $conn->rollback();
    $success = false;
    $message = 'Error: ' . $e->getMessage();
}

echo json_encode(['success' => $success, 'message' => $message]);
