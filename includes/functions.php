<?php
// Common functions for the school management system

// Generate unique receipt number
function generateReceiptNumber() {
    global $pdo;
    $year = date('Y');
    
    // Get the last receipt number for current year
    $stmt = $pdo->prepare("SELECT receipt_no FROM fee_records WHERE receipt_no LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$year . '%']);
    $lastReceipt = $stmt->fetchColumn();
    
    if ($lastReceipt) {
        $lastNumber = intval(substr($lastReceipt, 4));
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1001;
    }
    
    return $year . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
}

// Sanitize input data
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Format currency
function formatCurrency($amount) {
    return '₹' . number_format(floatval($amount), 2);
}

// Convert number to words (for receipt)
function numberToWords($number) {
    $words = array(
        0 => 'Zero', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
        5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
        10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen',
        14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen',
        18 => 'Eighteen', 19 => 'Nineteen', 20 => 'Twenty', 30 => 'Thirty',
        40 => 'Forty', 50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy',
        80 => 'Eighty', 90 => 'Ninety'
    );
    
    $number = intval($number);
    
    if ($number < 21) {
        return $words[$number];
    } elseif ($number < 100) {
        $tens = intval($number / 10) * 10;
        $units = $number % 10;
        return $words[$tens] . ($units ? ' ' . $words[$units] : '');
    } elseif ($number < 1000) {
        $hundreds = intval($number / 100);
        $remainder = $number % 100;
        return $words[$hundreds] . ' Hundred' . ($remainder ? ' ' . numberToWords($remainder) : '');
    } elseif ($number < 100000) {
        $thousands = intval($number / 1000);
        $remainder = $number % 1000;
        return numberToWords($thousands) . ' Thousand' . ($remainder ? ' ' . numberToWords($remainder) : '');
    } elseif ($number < 10000000) {
        $lakhs = intval($number / 100000);
        $remainder = $number % 100000;
        return numberToWords($lakhs) . ' Lakh' . ($remainder ? ' ' . numberToWords($remainder) : '');
    }
    
    return 'Number too large';
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate phone number
function isValidPhone($phone) {
    return preg_match('/^[0-9]{10}$/', preg_replace('/[^0-9]/', '', $phone));
}

// Get student by ID
function getStudentById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("getStudentById error: " . $e->getMessage());
        return false;
    }
}

// Get fee structure by class
function getFeeStructure($class, $academicYear = '2024-25') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM fee_structure WHERE class = ? AND academic_year = ?");
        $stmt->execute([$class, $academicYear]);
        return $stmt->fetch();
    } catch (Exception $e) {
        error_log("getFeeStructure error: " . $e->getMessage());
        return false;
    }
}

// Check if fee already paid for a month
function isFeeAlreadyPaid($studentId, $month, $year) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT id FROM fee_records WHERE student_id = ? AND fee_month = ? AND fee_year = ?");
        $stmt->execute([$studentId, $month, $year]);
        return $stmt->fetchColumn() ? true : false;
    } catch (Exception $e) {
        error_log("isFeeAlreadyPaid error: " . $e->getMessage());
        return false;
    }
}

// Get dashboard statistics
function getDashboardStats() {
    global $pdo;
    
    $stats = [];
    
    try {
        // Total students
        $stmt = $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'");
        $stats['total_students'] = $stmt->fetchColumn() ?: 0;
        
        // Total fees collected
        $stmt = $pdo->query("SELECT SUM(total_amount) FROM fee_records");
        $stats['total_fees'] = $stmt->fetchColumn() ?: 0;
        
        // This month collection
        $currentMonth = date('F');
        $currentYear = date('Y');
        $stmt = $pdo->prepare("SELECT SUM(total_amount) FROM fee_records WHERE fee_month = ? AND fee_year = ?");
        $stmt->execute([$currentMonth, $currentYear]);
        $stats['this_month'] = $stmt->fetchColumn() ?: 0;
        
        // Calculate pending fees (approximate)
        $expectedTotal = $stats['total_students'] * 8000 * 12; // Assuming average fee of 8000 per month
        $stats['pending_fees'] = max(0, $expectedTotal - $stats['total_fees']);
        
    } catch (Exception $e) {
        error_log("getDashboardStats error: " . $e->getMessage());
        $stats = [
            'total_students' => 0,
            'total_fees' => 0,
            'this_month' => 0,
            'pending_fees' => 0
        ];
    }
    
    return $stats;
}

// Get recent activities
function getRecentActivities($limit = 10) {
    global $pdo;
    try {
        $limit = (int)$limit;
        $stmt = $pdo->prepare("
            SELECT 
                fr.payment_date,
                s.student_name,
                fr.total_amount,
                fr.fee_month,
                fr.fee_year
            FROM fee_records fr
            JOIN students s ON fr.student_id = s.id
            ORDER BY fr.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("getRecentActivities error: " . $e->getMessage());
        return [];
    }
}

// Send JSON response
function sendJsonResponse($success, $message, $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Log activity
function logActivity($type, $description) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_log (type, description) VALUES (?, ?)");
        $stmt->execute([$type, $description]);
    } catch (Exception $e) {
        error_log("logActivity error: " . $e->getMessage());
    }
}

// Get class list
function getClassList() {
    return [
        '1' => 'Class 1',
        '2' => 'Class 2',
        '3' => 'Class 3',
        '4' => 'Class 4',
        '5' => 'Class 5',
        '6' => 'Class 6',
        '7' => 'Class 7',
        '8' => 'Class 8',
        '9' => 'Class 9',
        '10' => 'Class 10',
        '11' => 'Class 11',
        '12' => 'Class 12'
    ];
}

// Get section list
function getSectionList() {
    return ['A', 'B', 'C', 'D'];
}

// Get month list
function getMonthList() {
    return [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];
}

// Format date for display
function formatDate($date, $format = 'd-m-Y') {
    try {
        return date($format, strtotime($date));
    } catch (Exception $e) {
        return $date;
    }
}

// Get academic years
function getAcademicYears() {
    $currentYear = date('Y');
    $years = [];
    for ($i = $currentYear - 2; $i <= $currentYear + 2; $i++) {
        $years[] = $i . '-' . substr($i + 1, -2);
    }
    return $years;
}

// Get classes list from database
function getClassesList() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT DISTINCT class FROM students WHERE status = 'active' ORDER BY CAST(class AS UNSIGNED)");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        error_log("getClassesList error: " . $e->getMessage());
        return array_keys(getClassList());
    }
}

// Get sections by class
function getSectionsByClass($class) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT DISTINCT section FROM students WHERE class = ? AND status = 'active' ORDER BY section");
        $stmt->execute([$class]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        error_log("getSectionsByClass error: " . $e->getMessage());
        return [];
    }
}

// Get today's summary
function getTodaysSummary() {
    global $pdo;
    try {
        $today = date('Y-m-d');
        
        // Today's collection
        $stmt = $pdo->prepare("SELECT SUM(total_amount) FROM fee_records WHERE payment_date = ?");
        $stmt->execute([$today]);
        $collection = $stmt->fetchColumn() ?: 0;
        
        // Students who paid today
        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) FROM fee_records WHERE payment_date = ?");
        $stmt->execute([$today]);
        $students = $stmt->fetchColumn() ?: 0;
        
        // Pending for today (approximate)
        $pending = 0; // This would need business logic to determine
        
        return [
            'collection' => $collection,
            'students' => $students,
            'pending' => $pending
        ];
    } catch (Exception $e) {
        error_log("getTodaysSummary error: " . $e->getMessage());
        return ['collection' => 0, 'students' => 0, 'pending' => 0];
    }
}
?>
