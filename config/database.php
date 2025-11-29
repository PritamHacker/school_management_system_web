<?php
// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'school_managementss');

// Create connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Create database if it doesn't exist
try {
    $pdo_setup = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo_setup->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database
    $pdo_setup->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo_setup->exec("USE " . DB_NAME);

    // Create students table
    $pdo_setup->exec("
        CREATE TABLE IF NOT EXISTS students (
            id INT AUTO_INCREMENT PRIMARY KEY,
            roll_number VARCHAR(20) NOT NULL,
            student_name VARCHAR(100) NOT NULL,
            class VARCHAR(10) NOT NULL,
            section VARCHAR(5) NOT NULL,
            session VARCHAR(10) NOT NULL,
            father_name VARCHAR(100) NOT NULL,
            mother_name VARCHAR(100),
            phone VARCHAR(15) NOT NULL,
            email VARCHAR(100),
            address TEXT,
            date_of_birth DATE,
            admission_date DATE NOT NULL,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_roll_session (roll_number, session),
            INDEX idx_roll_number (roll_number),
            INDEX idx_class_section (class, section),
            INDEX idx_student_name (student_name),
            INDEX idx_status (status),
            INDEX idx_session (session)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Create fee_records table
    $pdo_setup->exec("
        CREATE TABLE IF NOT EXISTS fee_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            receipt_no VARCHAR(20) UNIQUE NOT NULL,
            student_id INT NOT NULL,
            fee_month VARCHAR(20) NOT NULL,
            fee_year INT NOT NULL,
            tuition_fee DECIMAL(10,2) DEFAULT 0,
            transport_fee DECIMAL(10,2) DEFAULT 0,
            exam_fee DECIMAL(10,2) DEFAULT 0,
            library_fee DECIMAL(10,2) DEFAULT 0,
            other_fee DECIMAL(10,2) DEFAULT 0,
            total_amount DECIMAL(10,2) NOT NULL,
            payment_date DATE NOT NULL,
            payment_method ENUM('Cash', 'Bank Transfer', 'Online', 'Cheque') DEFAULT 'Cash',
            remarks TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            INDEX idx_student_month_year (student_id, fee_month, fee_year),
            INDEX idx_receipt_no (receipt_no),
            INDEX idx_payment_date (payment_date),
            INDEX idx_fee_year (fee_year),
            INDEX idx_fee_month (fee_month)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Create fee_structure table
    $pdo_setup->exec("
        CREATE TABLE IF NOT EXISTS fee_structure (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class VARCHAR(10) NOT NULL,
            tuition_fee DECIMAL(10,2) DEFAULT 0,
            transport_fee DECIMAL(10,2) DEFAULT 0,
            exam_fee DECIMAL(10,2) DEFAULT 0,
            library_fee DECIMAL(10,2) DEFAULT 0,
            other_fee DECIMAL(10,2) DEFAULT 0,
            total_fee DECIMAL(10,2) NOT NULL,
            academic_year VARCHAR(10) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_class_year (class, academic_year),
            INDEX idx_class (class),
            INDEX idx_academic_year (academic_year)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Create activity_log table
    $pdo_setup->exec("
        CREATE TABLE IF NOT EXISTS activity_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(50) NOT NULL,
            description TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_type (type),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Insert default fee structure
    $pdo_setup->exec("
        INSERT IGNORE INTO fee_structure (class, tuition_fee, transport_fee, exam_fee, library_fee, other_fee, total_fee, academic_year) VALUES
        ('1', 5000, 1000, 500, 200, 300, 7000, '2024-25'),
        ('2', 5000, 1000, 500, 200, 300, 7000, '2024-25'),
        ('3', 5500, 1000, 500, 200, 300, 7500, '2024-25'),
        ('4', 5500, 1000, 500, 200, 300, 7500, '2024-25'),
        ('5', 6000, 1200, 600, 200, 300, 8300, '2024-25'),
        ('6', 6000, 1200, 600, 200, 300, 8300, '2024-25'),
        ('7', 6500, 1200, 600, 250, 350, 8900, '2024-25'),
        ('8', 6500, 1200, 600, 250, 350, 8900, '2024-25'),
        ('9', 7000, 1500, 800, 300, 400, 10000, '2024-25'),
        ('10', 7000, 1500, 800, 300, 400, 10000, '2024-25'),
        ('11', 8000, 1500, 1000, 300, 500, 11300, '2024-25'),
        ('12', 8000, 1500, 1000, 300, 500, 11300, '2024-25')
    ");

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>