<?php
require_once __DIR__ . '/../config/Database.php';

class CourseController {
    private $db;

    public function __construct() {
        $db_obj = new Database();
        $this->db = $db_obj->conn;
    }

    public function getAllCourses($includeDeleted = false) {
        $where = $includeDeleted ? "WHERE c.is_deleted = 1" : "WHERE c.is_deleted = 0";
        $sql = "SELECT c.*, f.faculty_name, sem.semester_number, 
                       GROUP_CONCAT(u.name SEPARATOR ', ') as lecturer_name, 
                       MIN(u.id) as lecturer_id 
                FROM courses c 
                LEFT JOIN faculties f ON c.faculty_id = f.id 
                LEFT JOIN semesters sem ON c.semester_id = sem.id 
                LEFT JOIN lecturer_courses lc ON c.id = lc.course_id
                LEFT JOIN users u ON lc.lecturer_id = u.id AND u.is_deleted = 0
                $where
                GROUP BY c.id
                ORDER BY c.course_name ASC";
        $result = $this->db->query($sql);
        if (!$result) return [];
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function addCourse($data) {
        try {
            // Requirement: Remove "Section" from courses
            $stmt = $this->db->prepare("INSERT INTO courses (course_code, course_name, faculty_id, semester_id, schedule_type) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiis", 
                $data['course_code'], 
                $data['course_name'], 
                $data['faculty_id'], 
                $data['semester_id'],
                $data['schedule_type']
            );
            if ($stmt->execute()) {
                $course_id = $this->db->insert_id;
                
                if (!empty($data['assign_to_all_lecturers'])) {
                    // Assign to ALL active lecturers
                    $this->db->query("INSERT INTO lecturer_courses (lecturer_id, course_id) 
                                     SELECT id, $course_id FROM users 
                                     WHERE role = 'lecturer' AND is_deleted = 0");
                } elseif (!empty($data['lecturer_id'])) {
                    $l_stmt = $this->db->prepare("INSERT INTO lecturer_courses (lecturer_id, course_id) VALUES (?, ?)");
                    $l_stmt->bind_param("ii", $data['lecturer_id'], $course_id);
                    $l_stmt->execute();
                }
                return true;
            }
        } catch (mysqli_sql_exception $e) {
            error_log("Add Course Error: " . $e->getMessage());
            return ["error" => $e->getMessage()];
        }
        return false;
    }

    public function updateCourse($id, $data) {
        try {
            // Validate faculty_id
            $f_check = $this->db->query("SELECT id FROM faculties WHERE id = " . (int)$data['faculty_id']);
            if (!$f_check || $f_check->num_rows === 0) {
                return ["error" => "Invalid Faculty selected."];
            }

            // Requirement: Remove "Section" from courses
            $stmt = $this->db->prepare("UPDATE courses SET course_code = ?, course_name = ?, faculty_id = ?, semester_id = ?, schedule_type = ? WHERE id = ?");
            $stmt->bind_param("ssiisi", 
                $data['course_code'], 
                $data['course_name'], 
                $data['faculty_id'], 
                $data['semester_id'],
                $data['schedule_type'],
                $id
            );
            if ($stmt->execute()) {
                if (!empty($data['assign_to_all_lecturers'])) {
                    $this->db->query("DELETE FROM lecturer_courses WHERE course_id = $id");
                    $this->db->query("INSERT INTO lecturer_courses (lecturer_id, course_id) 
                                     SELECT id, $id FROM users 
                                     WHERE role = 'lecturer' AND is_deleted = 0");
                } elseif (isset($data['lecturer_id'])) {
                    $this->db->query("DELETE FROM lecturer_courses WHERE course_id = $id");
                    if (!empty($data['lecturer_id'])) {
                        $l_stmt = $this->db->prepare("INSERT INTO lecturer_courses (lecturer_id, course_id) VALUES (?, ?)");
                        $l_stmt->bind_param("ii", $data['lecturer_id'], $id);
                        $l_stmt->execute();
                    }
                }
                return true;
            }
        } catch (mysqli_sql_exception $e) {
            error_log("Update Course Error: " . $e->getMessage());
            return ["error" => $e->getMessage()];
        }
        return false;
    }

    public function deleteCourse($id) {
        // We use soft delete by default now
        return $this->softDeleteCourse($id);
    }

    public function softDeleteCourse($id) {
        $stmt = $this->db->prepare("UPDATE courses SET is_deleted = 1, deleted_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function restoreCourse($id) {
        $stmt = $this->db->prepare("UPDATE courses SET is_deleted = 0, deleted_at = NULL WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function permanentDeleteCourse($id) {
        $stmt = $this->db->prepare("DELETE FROM courses WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    public function bulkPermanentDeleteCourse($ids) {
        if (empty($ids)) return true;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("DELETE FROM courses WHERE id IN ($placeholders)");
        $types = str_repeat('i', count($ids));
        $stmt->bind_param($types, ...$ids);
        return $stmt->execute();
    }

    public function bulkRestoreCourse($ids) {
        if (empty($ids)) return true;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("UPDATE courses SET is_deleted = 0, deleted_at = NULL WHERE id IN ($placeholders)");
        $types = str_repeat('i', count($ids));
        $stmt->bind_param($types, ...$ids);
        return $stmt->execute();
    }
}
?>
