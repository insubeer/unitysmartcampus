<?php
session_start();
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'lecturer') {
        header("Location: lecturer/attendance.php" . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''));
        exit();
    } else {
        header("Location: admin/attendance.php" . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''));
        exit();
    }
}
header("Location: login.php");
exit();
?>
