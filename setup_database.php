<?php
require_once 'config/Database.php';

// Force error reporting for this script
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<html><head><title>Unity SmartCampus - DB Setup</title><style>
    body { font-family: 'Poppins', sans-serif; padding: 40px; background: #f8fafc; color: #1e293b; line-height: 1.6; }
    h2 { color: #ec4899; border-bottom: 2px solid #fce7f3; padding-bottom: 10px; }
    .step { margin-bottom: 10px; padding: 10px; border-radius: 8px; background: #fff; border: 1px solid #e2e8f0; }
    .success { color: #059669; font-weight: bold; }
    .error { color: #dc2626; font-weight: bold; background: #fef2f2; padding: 15px; border-radius: 12px; margin: 10px 0; }
    .info { color: #3b82f6; font-size: 0.9rem; }
</style></head><body>";

echo "<h2>Unity SmartCampus - Database Synchronization</h2>";
echo "<p class='info'>Starting official schema synchronization...</p>";

try {
    $db = new Database();
    $conn = $db->conn;

    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    echo "<div class='step'><span class='success'>✅ Database Connection:</span> Connected to " . $conn->host_info . "</div>";

    // 1. Users Table
    $q_users = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('super_admin','admin','lecturer') NOT NULL,
        email VARCHAR(100),
        profile_image VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    if ($db->query($q_users)) {
        // Add profile_image column if it doesn't exist (for existing tables)
        $db->query("ALTER TABLE users ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL AFTER email");
        echo "<div class='step'><span class='success'>✅ Users Table:</span> Created/Verified (with profile image support)</div>";
    } else {
        throw new Exception("Users table creation failed: " . $conn->error);
    }

    // Default Users and Password Check
    $users_res = $db->query("SELECT id, username, password FROM users");
    if ($users_res) {
        $count = 0;
        while ($u = $users_res->fetch_assoc()) {
            if (strlen($u['password']) < 60) {
                $h = password_hash($u['password'], PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $h, $u['id']);
                $stmt->execute();
                $count++;
            }
        }
        if ($count > 0) echo "<div class='step'><span class='success'>✅ Security:</span> Hashed $count legacy passwords.</div>";
    }

    $pw = password_hash('1234', PASSWORD_DEFAULT);
    $db->query("INSERT IGNORE INTO users (name, username, password, role, email) VALUES
    ('Subeer Admin', 'subeer', '$pw', 'admin', 'admin@unity.edu'),
    ('Ahmed Lecturer', 'ahmed', '$pw', 'lecturer', 'ahmed@unity.edu')");
    echo "<div class='step'><span class='success'>✅ Default Accounts:</span> Verified Admin (subeer) and Lecturer (ahmed).</div>";

    // 2. Faculties
    $db->query("CREATE TABLE IF NOT EXISTS faculties (
        id INT AUTO_INCREMENT PRIMARY KEY,
        faculty_name VARCHAR(100) NOT NULL
    )");
    echo "<div class='step'><span class='success'>✅ Faculties Table:</span> Created/Verified</div>";
    
    $check_f = $db->query("SELECT COUNT(*) as cnt FROM faculties");
    if ($check_f && $check_f->fetch_assoc()['cnt'] == 0) {
        $db->query("INSERT INTO faculties (faculty_name) VALUES 
        ('Computer Science'), ('Business Administration'), 
        ('Information Technology'), ('Engineering')");
        echo "<div class='step'><span class='success'>✅ Seed Data:</span> Faculties inserted.</div>";
    }

    // 3. Semesters
    $db->query("CREATE TABLE IF NOT EXISTS semesters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        semester_number INT NOT NULL
    )");
    echo "<div class='step'><span class='success'>✅ Semesters Table:</span> Created/Verified</div>";
    
    $check_s = $db->query("SELECT COUNT(*) as cnt FROM semesters");
    if ($check_s && $check_s->fetch_assoc()['cnt'] == 0) {
        $db->query("INSERT INTO semesters (semester_number) VALUES (1),(2),(3),(4),(5),(6),(7),(8),(9)");
        echo "<div class='step'><span class='success'>✅ Seed Data:</span> Semesters 1-9 inserted.</div>";
    }

    // 3.5 Classes
    $q_classes = "CREATE TABLE IF NOT EXISTS classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(150),
        faculty_id INT,
        semester_id INT,
        shift_type VARCHAR(50) DEFAULT 'morning',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (faculty_id) REFERENCES faculties(id),
        FOREIGN KEY (semester_id) REFERENCES semesters(id)
    )";
    if ($db->query($q_classes)) {
        echo "<div class='step'><span class='success'>✅ Classes Table:</span> Created/Verified</div>";
    }

    // 4. Students
    $q_students = "CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(120) NOT NULL,
        faculty_id INT,
        semester_id INT,
        class_id INT,
        section ENUM('S1','S2'),
        shift ENUM('morning','afternoon','evening'),
        phone VARCHAR(20),
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (faculty_id) REFERENCES faculties(id),
        FOREIGN KEY (semester_id) REFERENCES semesters(id),
        FOREIGN KEY (class_id) REFERENCES classes(id)
    )";
    if ($db->query($q_students)) {
        $db->query("ALTER TABLE students ADD COLUMN class_id INT AFTER semester_id");
        try { $db->query("ALTER TABLE students ADD FOREIGN KEY (class_id) REFERENCES classes(id)"); } catch(Exception $e) {}
        echo "<div class='step'><span class='success'>✅ Students Table:</span> Created/Verified</div>";
    } else {
        throw new Exception("Students table creation failed: " . $conn->error);
    }

    $check_st = $db->query("SELECT COUNT(*) as cnt FROM students");
    if ($check_st && $check_st->fetch_assoc()['cnt'] == 0) {
        $db->query("INSERT INTO students 
        (student_id, name, faculty_id, semester_id, section, shift, phone, email) VALUES
        ('STU001','Mohamed Ali',1,1,'S1','morning','252634000111','mohamed@student.com'),
        ('STU002','Ayan Hassan',1,1,'S2','morning','252634000222','ayan@student.com'),
        ('STU003','Ahmed Yusuf',1,2,'S1','afternoon','252634000333','ahmed@student.com'),
        ('STU004','Fatima Noor',2,3,'S1','evening','252634000444','fatima@student.com'),
        ('STU005','Abdi Ibrahim',3,4,'S2','morning','252634000555','abdi@student.com')");
        echo "<div class='step'><span class='success'>✅ Seed Data:</span> 5 Sample Students inserted.</div>";
    }

    // 5. Courses
    $q_courses = "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_name VARCHAR(150),
        course_code VARCHAR(50),
        faculty_id INT,
        semester_id INT,
        section ENUM('S1','S2'),
        schedule_type VARCHAR(50),
        FOREIGN KEY (faculty_id) REFERENCES faculties(id),
        FOREIGN KEY (semester_id) REFERENCES semesters(id)
    )";
    if ($db->query($q_courses)) {
        // Add columns if they don't exist for existing tables
        $db->query("ALTER TABLE courses ADD COLUMN section ENUM('S1','S2') AFTER semester_id");
        $db->query("ALTER TABLE courses ADD COLUMN schedule_type VARCHAR(50) AFTER section");
        echo "<div class='step'><span class='success'>✅ Courses Table:</span> Created/Verified</div>";
    }
    
    $check_c = $db->query("SELECT COUNT(*) as cnt FROM courses");
    if ($check_c && $check_c->fetch_assoc()['cnt'] == 0) {
        $db->query("INSERT INTO courses (course_name, course_code, faculty_id, semester_id) VALUES
        ('Introduction to Programming','CS101',1,1),
        ('Database Systems','CS201',1,2),
        ('Web Development','CS301',1,3),
        ('Business Management','BUS101',2,1),
        ('Network Fundamentals','IT101',3,1)");
        echo "<div class='step'><span class='success'>✅ Seed Data:</span> 5 Sample Courses inserted.</div>";
    }

    // 6. Lecturer Courses
    $db->query("CREATE TABLE IF NOT EXISTS lecturer_courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lecturer_id INT,
        course_id INT,
        FOREIGN KEY (lecturer_id) REFERENCES users(id),
        FOREIGN KEY (course_id) REFERENCES courses(id)
    )");
    
    // 6.5 Lecturer Classes
    $db->query("CREATE TABLE IF NOT EXISTS lecturer_classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lecturer_id INT,
        class_id INT,
        FOREIGN KEY (lecturer_id) REFERENCES users(id),
        FOREIGN KEY (class_id) REFERENCES classes(id)
    )");
    echo "<div class='step'><span class='success'>✅ Lecturer Classes Map:</span> Created/Verified</div>";

    $check_lc = $db->query("SELECT COUNT(*) as cnt FROM lecturer_courses");
    if ($check_lc && $check_lc->fetch_assoc()['cnt'] == 0) {
        $db->query("INSERT INTO lecturer_courses (lecturer_id, course_id) VALUES (2,1), (2,2), (2,3)");
        echo "<div class='step'><span class='success'>✅ Seed Data:</span> Lecturer-Course mappings verified.</div>";
    }

    // 7. Schedules
    $db->query("CREATE TABLE IF NOT EXISTS schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT,
        class_id INT,
        lecturer_id INT,
        day ENUM('Saturday','Sunday','Monday','Tuesday','Wednesday','Thrusday','Friday'),
        shift ENUM('morning','afternoon','evening'),
        section ENUM('S1','S2'),
        FOREIGN KEY (course_id) REFERENCES courses(id),
        FOREIGN KEY (class_id) REFERENCES classes(id),
        FOREIGN KEY (lecturer_id) REFERENCES users(id)
    )");
    $db->query("ALTER TABLE schedules ADD COLUMN class_id INT AFTER course_id");
    $db->query("ALTER TABLE schedules ADD COLUMN lecturer_id INT AFTER class_id");
    try { $db->query("ALTER TABLE schedules ADD FOREIGN KEY (class_id) REFERENCES classes(id)"); } catch(Exception $e){}
    try { $db->query("ALTER TABLE schedules ADD FOREIGN KEY (lecturer_id) REFERENCES users(id)"); } catch (Exception $e){}
    echo "<div class='step'><span class='success'>✅ Schedules Table:</span> Created/Verified</div>";

    // 8. Attendance
    $db->query("CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        course_id INT,
        class_id INT,
        date DATE,
        shift VARCHAR(50),
        section ENUM('S1','S2'),
        status ENUM('/','P','A'),
        marked_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id),
        FOREIGN KEY (course_id) REFERENCES courses(id),
        FOREIGN KEY (class_id) REFERENCES classes(id),
        FOREIGN KEY (marked_by) REFERENCES users(id)
    )");
    $db->query("ALTER TABLE attendance ADD COLUMN class_id INT AFTER course_id");
    $db->query("ALTER TABLE attendance ADD COLUMN shift VARCHAR(50) AFTER date");
    try { $db->query("ALTER TABLE attendance ADD FOREIGN KEY (class_id) REFERENCES classes(id)"); } catch(Exception $e){}
    echo "<div class='step'><span class='success'>✅ Attendance Table:</span> Created/Verified</div>";

    // 9. Extra Modules
    $db->query("CREATE TABLE IF NOT EXISTS announcements (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200), description TEXT, target_role ENUM('all','admin','lecturer') DEFAULT 'all', is_pinned TINYINT(1) DEFAULT 0, created_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (created_by) REFERENCES users(id))");
    // Add is_pinned and target_role if they don't exist
    $db->query("ALTER TABLE announcements ADD COLUMN target_role ENUM('all','admin','lecturer') DEFAULT 'all' AFTER description");
    $db->query("ALTER TABLE announcements ADD COLUMN is_pinned TINYINT(1) DEFAULT 0 AFTER target_role");
    
    $db->query("CREATE TABLE IF NOT EXISTS imports (id INT AUTO_INCREMENT PRIMARY KEY, file_name VARCHAR(255), imported_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    
    // Notifications Table
    $db->query("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        target_role ENUM('all', 'super_admin', 'admin', 'lecturer') NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT,
        link VARCHAR(255),
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    $db->query("CREATE TABLE IF NOT EXISTS student_marks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        course_id INT,
        attendance_mark DECIMAL(5,2) DEFAULT 0,
        participation DECIMAL(5,2) DEFAULT 0,
        assignment DECIMAL(5,2) DEFAULT 0,
        presentation DECIMAL(5,2) DEFAULT 0,
        total DECIMAL(5,2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_mark (student_id, course_id),
        FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )");

    $db->query("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, reset_token VARCHAR(255),
        expires_at DATETIME, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");

    // 10. System Settings Table
    $db->query("CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT
    )");
    
    $check_ss = $db->query("SELECT COUNT(*) as cnt FROM system_settings");
    if ($check_ss && $check_ss->fetch_assoc()['cnt'] == 0) {
        $db->query("INSERT INTO system_settings (setting_key, setting_value) VALUES 
        ('university_name', 'Unity SmartCampus'),
        ('current_semester', '1'),
        ('attendance_threshold', '75')");
        echo "<div class='step'><span class='success'>✅ Seed Data:</span> System settings initialized.</div>";
    }

    echo "<div class='step'><span class='success'>✅ Infrastructure:</span> Secondary tables verified.</div>";

    echo "<hr/><h3 class='success'>✨ System Synchronization Complete!</h3>";
    echo "<p>Your official academic database is now live with real data constraints.</p>";
    echo "<p><a href='login.php' style='display:inline-block; padding:12px 24px; background:#ec4899; color:white; text-decoration:none; border-radius:12px; font-weight:bold;'>Go to Login Page</a></p>";

} catch (Exception $e) {
    echo "<div class='error'><strong>CRITICAL ERROR:</strong> " . $e->getMessage() . "</div>";
    echo "<p class='info'>Check your MySQL server status and ensures the 'root' user has correct permissions.</p>";
}

echo "</body></html>";
