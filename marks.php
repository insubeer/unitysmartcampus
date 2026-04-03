<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
if (isset($_SESSION['role']) && $_SESSION['role'] === 'lecturer') {
    header("Location: lecturer/marks.php" . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit();
}
AuthMiddleware::checkRole(['super_admin', 'admin']);
header("HTTP/1.1 403 Forbidden");
echo "Access Denied. Coursework evaluation is restricted to Lecturers.";
exit();
?>
