<?php
require_once __DIR__ . '/../models/Attendance.php';

class AttendanceController {
    public function submitAttendance($data) {
        $attendanceModel = new Attendance();
        $successCount = 0;
        
        foreach($data['records'] as $record) {
            if($attendanceModel->markAttendance($record['student_id'], $data['course_id'], $data['date'], $record['section'], $record['status'], $_SESSION['user_id'])) {
                $successCount++;
            }
        }
        
        return $successCount === count($data['records']);
    }
}
?>
