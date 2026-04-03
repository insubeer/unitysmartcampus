<?php
session_start();
require_once 'middleware/AuthMiddleware.php';
AuthMiddleware::logout();
?>
