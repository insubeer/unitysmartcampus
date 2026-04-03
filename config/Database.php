<?php
class Database {
    private $host = 'localhost';
    private $user = 'root';
    private $password = '1234';
    private $database = 'smartcampus';
    public $conn;

    public function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        // First connect without database to ensure it exists
        $this->conn = new mysqli($this->host, $this->user, $this->password);
        
        if ($this->conn->connect_error) {
            die("Database Connection failed: " . $this->conn->connect_error);
        }

        // Create database if not exists
        $this->conn->query("CREATE DATABASE IF NOT EXISTS " . $this->database);
        $this->conn->select_db($this->database);
        
        $this->conn->set_charset("utf8mb4");
    }

    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }

    public function query($sql) {
        $result = $this->conn->query($sql);
        if (!$result) {
            // Log error or handle it - for now return false
            error_log("SQL Error: " . $this->conn->error . " in query: " . $sql);
            return false;
        }
        return $result;
    }
}
?>
