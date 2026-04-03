<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';
require_once '../controllers/StudentController.php';
AuthMiddleware::checkRole(['super_admin', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['csv_file'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!AuthMiddleware::verifyCSRFToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Security Error: CSRF token mismatch']);
    exit();
}

$file = $_FILES['csv_file']['tmp_name'];
$handle = fopen($file, "r");

// Skip header
fgetcsv($handle);

$studentCtrl = new StudentController();
$db = (new Database())->conn;
$success_count = 0;
$error_count = 0;
$duplicates = 0;
$error_logs = [];

$class_id = isset($_POST['class_id']) ? (int)$_POST['class_id'] : null;

if (!$class_id) {
    echo json_encode(['success' => false, 'message' => 'Class ID is required']);
    exit;
}

while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
    if (empty($data[0])) continue; 

    $name = trim($data[0]);
    $student_id_val = (!empty($data[1])) ? trim($data[1]) : null;
    
    // Duplicate check
    if ($student_id_val) {
        $stmt_check = $db->prepare("SELECT id FROM students WHERE student_id = ? AND class_id = ?");
        $stmt_check->bind_param("si", $student_id_val, $class_id);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            $duplicates++;
            continue;
        }
    }

    // Generate Student ID if still missing
    if (!$student_id_val) {
        $student_id_val = 'ST-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }
    
    $student_data = [
        'name' => $name,
        'student_id' => $student_id_val,
        'class_id' => $class_id,
        'email' => !empty($data[2]) ? trim($data[2]) : '',
        'phone' => !empty($data[3]) ? trim($data[3]) : ''
    ];

    if ($studentCtrl->addStudent($student_data)) {
        $success_count++;
    } else {
        $error_count++;
        $error_logs[] = "Failed: " . $name;
    }
}

fclose($handle);

echo json_encode([
    'success' => true, 
    'message' => "Import results: $success_count imported, $duplicates skipped (duplicates), $error_count errors.",
    'details' => [
        'imported' => $success_count,
        'duplicates' => $duplicates,
        'errors' => $error_count,
        'logs' => $error_logs
    ]
]);
?>
