<?php
class AuthMiddleware {
    public static function checkAuthenticated() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        
        if (!isset($_SESSION['user_id'])) {
            // Try auto-login via cookie
            if (self::autoLogin()) {
                return;
            }
            header("Location: ../login.php");
            exit();
        }

        // Update last_active_at for real-time status
        require_once __DIR__ . '/../config/Database.php';
        $db = (new Database())->conn;
        $uid = $_SESSION['user_id'];
        $db->query("UPDATE users SET last_active = NOW() WHERE id = $uid");

        // Session Timeout Logic (30 minutes)
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
            self::logout();
            header("Location: ../login.php?error=timeout");
            exit();
        }
        $_SESSION['last_activity'] = time();
    }

    public static function checkRole($allowed_roles) {
        self::checkAuthenticated();
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
            header("HTTP/1.0 403 Forbidden");
            echo "Access Denied. You do not have permission to view this page.";
            exit();
        }
    }

    public static function checkFolderAccess() {
        self::checkAuthenticated();
        $current_path = $_SERVER['PHP_SELF'];
        $role = $_SESSION['role'];

        if (strpos($current_path, '/admin/') !== false && !in_array($role, ['admin', 'super_admin'])) {
            header("Location: ../login.php?error=unauthorized");
            exit();
        }
        if (strpos($current_path, '/lecturer/') !== false && $role !== 'lecturer') {
            header("Location: ../login.php?error=unauthorized");
            exit();
        }
    }

    public static function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCSRFToken($token) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    public static function loginUser($user_id, $role) {
        // Prevent session fixation
        session_regenerate_id(true); 
        $_SESSION['user_id'] = $user_id;
        $_SESSION['role'] = $role;
        $_SESSION['last_activity'] = time();
        self::generateCSRFToken();
    }
    
    public static function logout() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        
        // Clear remember me token in DB
        if (isset($_SESSION['user_id'])) {
            require_once __DIR__ . '/../config/Database.php';
            $db = (new Database())->conn;
            $uid = $_SESSION['user_id'];
            $db->query("UPDATE users SET remember_token = NULL WHERE id = $uid");
        }

        session_unset();
        session_destroy();
        
        // Delete cookie
        if (isset($_COOKIE['remember_me'])) {
            setcookie('remember_me', '', time() - 3600, "/");
        }

        header("Location: ../login.php");
        exit();
    }

    public static function autoLogin() {
        if (isset($_COOKIE['remember_me'])) {
            require_once __DIR__ . '/../config/Database.php';
            $db = (new Database())->conn;
            $token = $_COOKIE['remember_me'];
            
            $stmt = $db->prepare("SELECT id, role FROM users WHERE remember_token = ? LIMIT 1");
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($user = $result->fetch_assoc()) {
                self::loginUser($user['id'], $user['role']);
                return true;
            } else {
                // Invalid token, clear cookie
                setcookie('remember_me', '', time() - 3600, "/");
            }
        }
        return false;
    }

    public static function createRememberMeToken($user_id) {
        require_once __DIR__ . '/../config/Database.php';
        $db = (new Database())->conn;
        $token = bin2hex(random_bytes(32));
        
        $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $stmt->bind_param("si", $token, $user_id);
        if ($stmt->execute()) {
            // Set cookie for 30 days
            setcookie('remember_me', $token, time() + (30 * 24 * 60 * 60), "/");
        }
    }
}
?>
