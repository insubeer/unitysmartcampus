<?php
require_once __DIR__ . '/../config/Database.php';

class Attendance {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function markAttendance($student_id, $course_id, $date, $section, $status, $marked_by) {
        $stmt = $this->db->conn->prepare("INSERT INTO attendance (student_id, course_id, date, section, status, marked_by) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status = ?, marked_by = ?");
        $stmt->bind_param("iissssss", $student_id, $course_id, $date, $section, $status, $marked_by, $status, $marked_by);
        return $stmt->execute();
    }
}
?>
