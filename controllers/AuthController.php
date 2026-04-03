<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class AuthController {
    public function login($username, $password) {
        $userModel = new User();
        $user = $userModel->findByUsername($username);

        if ($user && password_verify($password, $user['password'])) {
            AuthMiddleware::loginUser($user['id'], $user['role']);
            return ['success' => true, 'role' => $user['role']];
        }
        return ['success' => false, 'message' => 'Invalid credentials'];
    }

    public function requestPasswordReset($username) {
        // Logic to insert a notification for admin to reset the user's password
        return true;
    }
}
?>
