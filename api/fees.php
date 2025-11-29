<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            handleGetRequest($action);
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            handlePostRequest($input);
            break;
            
        default:
            sendJsonResponse(false, 'Method not allowed');
            break;
    }
} catch (Exception $e) {
    error_log("Fees API error: " . $e->getMessage());
    sendJsonResponse(false, 'An error occurred: ' . $e->getMessage());
}

function handleGetRequest($action) {
    global $pdo;
    
    switch ($action) {
        case 'history':
            $page = intval($_GET['page'] ?? 1);
            $limit = intval($_GET['limit'] ?? 15);
            $search = sanitizeInput($_GET['search'] ?? '');
            $month = sanitizeInput($_GET['month'] ?? '');
            $year = sanitizeInput($_GET['year'] ?? '');
            $offset = ($page - 1) * $limit;
            
            $whereClause = "WHERE 1=1";
            $params = [];
            
            if (!empty($search)) {
                $whereClause .= " AND (s.student_name LIKE ? OR fr.receipt_no LIKE ?)";
                $searchTerm = "%$search%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if (!empty($month)) {
                $whereClause .= " AND fr.fee_month = ?";
                $params[] = $month;
            }
            
            if (!empty($year)) {
                $whereClause .= " AND fr.fee_year = ?";
                $params[] = $year;
            }
            
            // Get total count
            $countStmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM fee_records fr 
                JOIN students s ON fr.student_id = s.id 
                $whereClause
            ");
            $countStmt->execute($params);
            $totalRecords = $countStmt->fetchColumn();
            
            // Get fee records
            $stmt = $pdo->prepare("
                SELECT 
                    fr.id, fr.receipt_no, fr.fee_month, fr.fee_year, fr.total_amount, 
                    fr.payment_date, fr.payment_method, fr.remarks,
                    s.student_name, s.class, s.section, s.father_name, s.roll_number
                FROM fee_records fr
                JOIN students s ON fr.student_id = s.id
                $whereClause
                ORDER BY fr.created_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute(array_merge($params, [$limit, $offset]));
            $records = $stmt->fetchAll();
            
            $data = [
                'records' => $records,
                'totalRecords' => $totalRecords,
                'currentPage' => $page,
                'totalPages' => ceil($totalRecords / $limit),
                'recordsPerPage' => $limit
            ];
            
            sendJsonResponse(true, 'Fee history retrieved successfully', $data);
            break;
            
        case 'structure':
            $class = sanitizeInput($_GET['class'] ?? '');
            if (empty($class)) {
                sendJsonResponse(false, 'Class parameter required');
            }
            
            $feeStructure = getFeeStructure($class);
            if ($feeStructure) {
                sendJsonResponse(true, 'Fee structure retrieved successfully', $feeStructure);
            } else {
                sendJsonResponse(false, 'Fee structure not found for this class');
            }
            break;
            
        case 'checkPayment':
            $studentId = intval($_GET['studentId'] ?? 0);
            $month = sanitizeInput($_GET['month'] ?? '');
            $year = intval($_GET['year'] ?? 0);
            
            if (!$studentId || !$month || !$year) {
                sendJsonResponse(false, 'Missing required parameters');
            }
            
            $alreadyPaid = isFeeAlreadyPaid($studentId, $month, $year);
            sendJsonResponse(true, 'Payment status checked', ['alreadyPaid' => $alreadyPaid]);
            break;
            
        default:
            sendJsonResponse(false, 'Invalid action');
            break;
    }
}

function handlePostRequest($input) {
    if (!$input || !isset($input['action'])) {
        sendJsonResponse(false, 'Invalid request data');
    }
    
    $action = $input['action'];
    
    switch ($action) {
        case 'collect':
            collectFee($input);
            break;
            
        default:
            sendJsonResponse(false, 'Invalid action');
            break;
    }
}

function collectFee($data) {
    global $pdo;
    
    // Validate required fields
    $required = ['feeStudent', 'feeMonth', 'feeYear', 'totalAmount', 'paymentDate'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            sendJsonResponse(false, "Field $field is required");
        }
    }
    
    $studentId = intval($data['feeStudent']);
    $month = sanitizeInput($data['feeMonth']);
    $year = intval($data['feeYear']);
    $totalAmount = floatval($data['totalAmount']);
    
    if ($totalAmount <= 0) {
        sendJsonResponse(false, 'Total amount must be greater than 0');
    }
    
    // Check if student exists
    $student = getStudentById($studentId);
    if (!$student) {
        sendJsonResponse(false, 'Student not found');
    }
    
    // Check if fee already paid
    if (isFeeAlreadyPaid($studentId, $month, $year)) {
        sendJsonResponse(false, 'Fee for this month is already paid');
    }
    
    try {
        $pdo->beginTransaction();
        
        // Generate receipt number
        $receiptNo = generateReceiptNumber();
        
        // Insert fee record
        $stmt = $pdo->prepare("
            INSERT INTO fee_records (
                receipt_no, student_id, fee_month, fee_year,
                tuition_fee, transport_fee, exam_fee, library_fee, other_fee,
                total_amount, payment_date, payment_method, remarks
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $receiptNo,
            $studentId,
            $month,
            $year,
            floatval($data['tuitionFee'] ?? 0),
            floatval($data['transportFee'] ?? 0),
            floatval($data['examFee'] ?? 0),
            floatval($data['libraryFee'] ?? 0),
            floatval($data['otherFee'] ?? 0),
            $totalAmount,
            $data['paymentDate'],
            sanitizeInput($data['paymentMethod'] ?? 'Cash'),
            sanitizeInput($data['remarks'] ?? '')
        ]);
        
        $feeRecordId = $pdo->lastInsertId();
        
        // Log activity
        logActivity('fee_collected', "Fee collected for {$student['student_name']} - {$month} {$year} - ₹{$totalAmount}");
        
        $pdo->commit();
        
        sendJsonResponse(true, 'Fee collected successfully', [
            'receiptNo' => $receiptNo,
            'feeRecordId' => $feeRecordId
        ]);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Collect fee error: " . $e->getMessage());
        sendJsonResponse(false, 'Failed to collect fee');
    }
}
?>
