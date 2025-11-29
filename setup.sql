-- School Management System Database Setup
-- Run this script to set up the complete database structure

-- Create database
CREATE DATABASE IF NOT EXISTS school_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_management;

-- Drop tables if they exist (for clean setup)
DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS fee_records;
DROP TABLE IF EXISTS fee_structure;
DROP TABLE IF EXISTS students;

-- Create students table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    roll_number VARCHAR(20) UNIQUE NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    class VARCHAR(10) NOT NULL,
    section VARCHAR(5) NOT NULL,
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
    
    -- Indexes for better performance
    INDEX idx_roll_number (roll_number),
    INDEX idx_class_section (class, section),
    INDEX idx_student_name (student_name),
    INDEX idx_status (status),
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create fee_structure table
CREATE TABLE fee_structure (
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
    
    -- Constraints and indexes
    UNIQUE KEY unique_class_year (class, academic_year),
    INDEX idx_class (class),
    INDEX idx_academic_year (academic_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create fee_records table
CREATE TABLE fee_records (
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
    
    -- Foreign key constraint
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    
    -- Indexes for better performance
    INDEX idx_student_month_year (student_id, fee_month, fee_year),
    INDEX idx_receipt_no (receipt_no),
    INDEX idx_payment_date (payment_date),
    INDEX idx_fee_year (fee_year),
    INDEX idx_fee_month (fee_month),
    INDEX idx_student_id (student_id),
    
    -- Unique constraint to prevent duplicate payments
    UNIQUE KEY unique_student_month_year (student_id, fee_month, fee_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create activity_log table
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_type (type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default fee structure for academic year 2024-25
INSERT INTO fee_structure (class, tuition_fee, transport_fee, exam_fee, library_fee, other_fee, total_fee, academic_year) VALUES
('1', 5000.00, 1000.00, 500.00, 200.00, 300.00, 7000.00, '2024-25'),
('2', 5000.00, 1000.00, 500.00, 200.00, 300.00, 7000.00, '2024-25'),
('3', 5500.00, 1000.00, 500.00, 200.00, 300.00, 7500.00, '2024-25'),
('4', 5500.00, 1000.00, 500.00, 200.00, 300.00, 7500.00, '2024-25'),
('5', 6000.00, 1200.00, 600.00, 200.00, 300.00, 8300.00, '2024-25'),
('6', 6000.00, 1200.00, 600.00, 200.00, 300.00, 8300.00, '2024-25'),
('7', 6500.00, 1200.00, 600.00, 250.00, 350.00, 8900.00, '2024-25'),
('8', 6500.00, 1200.00, 600.00, 250.00, 350.00, 8900.00, '2024-25'),
('9', 7000.00, 1500.00, 800.00, 300.00, 400.00, 10000.00, '2024-25'),
('10', 7000.00, 1500.00, 800.00, 300.00, 400.00, 10000.00, '2024-25'),
('11', 8000.00, 1500.00, 1000.00, 300.00, 500.00, 11300.00, '2024-25'),
('12', 8000.00, 1500.00, 1000.00, 300.00, 500.00, 11300.00, '2024-25');

-- Insert sample students (optional - for testing)
INSERT INTO students (roll_number, student_name, class, section, father_name, mother_name, phone, email, address, date_of_birth, admission_date) VALUES
('2024001', 'Rahul Kumar', '10', 'A', 'Suresh Kumar', 'Priya Kumar', '9876543210', 'rahul.kumar@email.com', '123 Main Street, City', '2009-05-15', '2024-04-01'),
('2024002', 'Priya Sharma', '10', 'A', 'Rajesh Sharma', 'Sunita Sharma', '9876543211', 'priya.sharma@email.com', '456 Park Avenue, City', '2009-03-20', '2024-04-01'),
('2024003', 'Amit Patel', '9', 'B', 'Kiran Patel', 'Meera Patel', '9876543212', 'amit.patel@email.com', '789 Garden Street, City', '2010-07-10', '2024-04-01'),
('2024004', 'Sneha Gupta', '11', 'A', 'Mohan Gupta', 'Kavita Gupta', '9876543213', 'sneha.gupta@email.com', '321 Lake View, City', '2008-12-05', '2024-04-01'),
('2024005', 'Rohit Singh', '8', 'C', 'Vikram Singh', 'Anjali Singh', '9876543214', 'rohit.singh@email.com', '654 Hill Road, City', '2011-01-25', '2024-04-01');

-- Insert sample fee records (optional - for testing)
INSERT INTO fee_records (receipt_no, student_id, fee_month, fee_year, tuition_fee, transport_fee, exam_fee, library_fee, other_fee, total_amount, payment_date, payment_method, remarks) VALUES
('20240001001', 1, 'April', 2024, 7000.00, 1500.00, 800.00, 300.00, 400.00, 10000.00, '2024-04-05', 'Cash', 'First installment'),
('20240001002', 2, 'April', 2024, 7000.00, 1500.00, 800.00, 300.00, 400.00, 10000.00, '2024-04-05', 'Bank Transfer', 'Online payment'),
('20240001003', 3, 'April', 2024, 7000.00, 1500.00, 800.00, 300.00, 400.00, 10000.00, '2024-04-06', 'Cash', ''),
('20240001004', 1, 'May', 2024, 7000.00, 1500.00, 800.00, 300.00, 400.00, 10000.00, '2024-05-05', 'Online', 'Monthly fee'),
('20240001005', 4, 'April', 2024, 8000.00, 1500.00, 1000.00, 300.00, 500.00, 11300.00, '2024-04-07', 'Cheque', 'Class 11 fee');

-- Insert activity log entries
INSERT INTO activity_log (type, description) VALUES
('system_setup', 'Database and tables created successfully'),
('fee_structure_setup', 'Default fee structure added for academic year 2024-25'),
('sample_data', 'Sample students and fee records added for testing');

-- Create views for commonly used queries
CREATE VIEW student_summary AS
SELECT 
    s.id,
    s.roll_number,
    s.student_name,
    s.class,
    s.section,
    s.father_name,
    s.phone,
    s.status,
    s.admission_date,
    COUNT(fr.id) as total_payments,
    COALESCE(SUM(fr.total_amount), 0) as total_paid,
    MAX(fr.payment_date) as last_payment_date
FROM students s
LEFT JOIN fee_records fr ON s.id = fr.student_id
WHERE s.status = 'active'
GROUP BY s.id, s.roll_number, s.student_name, s.class, s.section, s.father_name, s.phone, s.status, s.admission_date;

-- Create view for monthly collection summary
CREATE VIEW monthly_collection_summary AS
SELECT 
    fee_year,
    fee_month,
    COUNT(*) as payment_count,
    COUNT(DISTINCT student_id) as unique_students,
    SUM(total_amount) as total_collection,
    AVG(total_amount) as average_payment,
    MIN(payment_date) as first_payment_date,
    MAX(payment_date) as last_payment_date
FROM fee_records
GROUP BY fee_year, fee_month
ORDER BY fee_year DESC, 
    CASE fee_month
        WHEN 'January' THEN 1 WHEN 'February' THEN 2 WHEN 'March' THEN 3
        WHEN 'April' THEN 4 WHEN 'May' THEN 5 WHEN 'June' THEN 6
        WHEN 'July' THEN 7 WHEN 'August' THEN 8 WHEN 'September' THEN 9
        WHEN 'October' THEN 10 WHEN 'November' THEN 11 WHEN 'December' THEN 12
    END;

-- Create stored procedure for generating receipt numbers
DELIMITER //
CREATE PROCEDURE GenerateReceiptNumber(OUT receipt_number VARCHAR(20))
BEGIN
    DECLARE last_number INT DEFAULT 1000;
    DECLARE current_year CHAR(4);
    
    SET current_year = YEAR(CURDATE());
    
    SELECT COALESCE(MAX(CAST(SUBSTRING(receipt_no, 5) AS UNSIGNED)), 1000)
    INTO last_number
    FROM fee_records 
    WHERE receipt_no LIKE CONCAT(current_year, '%');
    
    SET receipt_number = CONCAT(current_year, LPAD(last_number + 1, 4, '0'));
END //
DELIMITER ;

-- Create stored procedure for fee collection
DELIMITER //
CREATE PROCEDURE CollectFee(
    IN p_student_id INT,
    IN p_fee_month VARCHAR(20),
    IN p_fee_year INT,
    IN p_tuition_fee DECIMAL(10,2),
    IN p_transport_fee DECIMAL(10,2),
    IN p_exam_fee DECIMAL(10,2),
    IN p_library_fee DECIMAL(10,2),
    IN p_other_fee DECIMAL(10,2),
    IN p_total_amount DECIMAL(10,2),
    IN p_payment_date DATE,
    IN p_payment_method VARCHAR(20),
    IN p_remarks TEXT,
    OUT p_receipt_no VARCHAR(20),
    OUT p_success BOOLEAN,
    OUT p_message VARCHAR(255)
)
BEGIN
    DECLARE exit handler FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_success = FALSE;
        SET p_message = 'An error occurred while processing the fee collection';
    END;
    
    START TRANSACTION;
    
    -- Check if fee already paid
    IF EXISTS (
        SELECT 1 FROM fee_records 
        WHERE student_id = p_student_id 
        AND fee_month = p_fee_month 
        AND fee_year = p_fee_year
    ) THEN
        SET p_success = FALSE;
        SET p_message = 'Fee for this month is already paid';
        ROLLBACK;
    ELSE
        -- Generate receipt number
        CALL GenerateReceiptNumber(p_receipt_no);
        
        -- Insert fee record
        INSERT INTO fee_records (
            receipt_no, student_id, fee_month, fee_year,
            tuition_fee, transport_fee, exam_fee, library_fee, other_fee,
            total_amount, payment_date, payment_method, remarks
        ) VALUES (
            p_receipt_no, p_student_id, p_fee_month, p_fee_year,
            p_tuition_fee, p_transport_fee, p_exam_fee, p_library_fee, p_other_fee,
            p_total_amount, p_payment_date, p_payment_method, p_remarks
        );
        
        SET p_success = TRUE;
        SET p_message = 'Fee collected successfully';
        COMMIT;
    END IF;
END //
DELIMITER ;

-- Create function to get dashboard statistics
DELIMITER //
CREATE FUNCTION GetTotalStudents() RETURNS INT
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE student_count INT DEFAULT 0;
    SELECT COUNT(*) INTO student_count FROM students WHERE status = 'active';
    RETURN student_count;
END //
DELIMITER ;

DELIMITER //
CREATE FUNCTION GetTotalFeesCollected() RETURNS DECIMAL(15,2)
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE total_fees DECIMAL(15,2) DEFAULT 0;
    SELECT COALESCE(SUM(total_amount), 0) INTO total_fees FROM fee_records;
    RETURN total_fees;
END //
DELIMITER ;

-- Grant necessary permissions (adjust user as needed)
-- GRANT ALL PRIVILEGES ON school_management.* TO 'school_user'@'localhost';
-- FLUSH PRIVILEGES;

-- Display setup completion message
SELECT 'School Management System database setup completed successfully!' AS Status;

-- Show table information
SELECT 
    TABLE_NAME,
    TABLE_ROWS,
    DATA_LENGTH,
    INDEX_LENGTH
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'school_management' 
AND TABLE_TYPE = 'BASE TABLE';
