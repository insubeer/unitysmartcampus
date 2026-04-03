<?php
session_start();
require_once '../middleware/AuthMiddleware.php';
require_once '../config/Database.php';

AuthMiddleware::checkRole(['admin', 'super_admin']);

$db_obj = new Database();
$db = $db_obj->conn;

$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'create':
        $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
        $filepath = __DIR__ . '/../backups/' . $filename;
        
        // Use mysqldump if available, otherwise fallback to PHP-based export
        // For portability in XAMPP we can try to find mysqldump
        $mysqldump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        if (!file_exists($mysqldump)) $mysqldump = 'mysqldump'; // Try system path

        $command = "\"$mysqldump\" --user=root --password=1234 smartcampus > \"$filepath\"";
        
        exec($command, $output, $return_var);

        if ($return_var === 0) {
            echo json_encode(['success' => true, 'message' => "Backup created: $filename"]);
        } else {
            // Fallback: Manual PHP Export if mysqldump fails
            try {
                $tables = [];
                $res = $db->query("SHOW TABLES");
                while($row = $res->fetch_row()) $tables[] = $row[0];

                $sql = "-- Unity SmartCampus SQL Dump\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
                foreach($tables as $table) {
                    $res = $db->query("SHOW CREATE TABLE `$table` ");
                    $sql .= $res->fetch_row()[1] . ";\n\n";

                    $res = $db->query("SELECT * FROM `$table` ");
                    while($row = $res->fetch_assoc()) {
                        $keys = array_keys($row);
                        $vals = array_map([$db_obj, 'escape'], array_values($row));
                        $sql .= "INSERT INTO `$table` (`" . implode("`, `", $keys) . "`) VALUES ('" . implode("', '", $vals) . "');\n";
                    }
                    $sql .= "\n\n";
                }
                file_put_contents($filepath, $sql);
                echo json_encode(['success' => true, 'message' => "Backup created (PHP Fallback): $filename"]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'message' => "Backup failed: " . $e->getMessage()]);
            }
        }
        break;

    case 'list':
        $files = glob(__DIR__ . '/../backups/*.sql');
        $backups = array_map(function($f) {
            return [
                'name' => basename($f),
                'size' => round(filesize($f) / 1024, 2) . ' KB',
                'date' => date('Y-m-d H:i:s', filemtime($f))
            ];
        }, $files);
        usort($backups, function($a, $b) { return strcmp($b['date'], $a['date']); });
        echo json_encode(['success' => true, 'backups' => $backups]);
        break;

    case 'delete':
        $file = $_GET['file'] ?? '';
        if (preg_match('/^backup_.*\.sql$/', $file) && file_exists(__DIR__ . '/../backups/' . $file)) {
            unlink(__DIR__ . '/../backups/' . $file);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid file']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
