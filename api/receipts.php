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
            
        default:
            sendJsonResponse(false, 'Method not allowed');
            break;
    }
} catch (Exception $e) {
    error_log("Receipts API error: " . $e->getMessage());
    sendJsonResponse(false, 'An error occurred: ' . $e->getMessage());
}

function handleGetRequest($action) {
    global $pdo;
    
    switch ($action) {
        case 'list':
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
            
            // Get receipts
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
            $receipts = $stmt->fetchAll();
            
            $data = [
                'receipts' => $receipts,
                'totalRecords' => $totalRecords,
                'currentPage' => $page,
                'totalPages' => ceil($totalRecords / $limit),
                'recordsPerPage' => $limit
            ];
            
            sendJsonResponse(true, 'Receipts retrieved successfully', $data);
            break;
            
        case 'details':
            $receiptId = intval($_GET['id'] ?? 0);
            if (!$receiptId) {
                sendJsonResponse(false, 'Receipt ID is required');
            }
            
            $stmt = $pdo->prepare("
                SELECT 
                    fr.*,
                    s.student_name, s.class, s.section, s.father_name, s.mother_name,
                    s.roll_number, s.phone, s.address
                FROM fee_records fr
                JOIN students s ON fr.student_id = s.id
                WHERE fr.id = ?
            ");
            $stmt->execute([$receiptId]);
            $receipt = $stmt->fetch();
            
            if ($receipt) {
                sendJsonResponse(true, 'Receipt details retrieved successfully', $receipt);
            } else {
                sendJsonResponse(false, 'Receipt not found');
            }
            break;
            
        case 'byReceiptNo':
            $receiptNo = sanitizeInput($_GET['receiptNo'] ?? '');
            if (empty($receiptNo)) {
                sendJsonResponse(false, 'Receipt number is required');
            }
            
            $stmt = $pdo->prepare("
                SELECT 
                    fr.*,
                    s.student_name, s.class, s.section, s.father_name, s.mother_name,
                    s.roll_number, s.phone, s.address
                FROM fee_records fr
                JOIN students s ON fr.student_id = s.id
                WHERE fr.receipt_no = ?
            ");
            $stmt->execute([$receiptNo]);
            $receipt = $stmt->fetch();
            
            if ($receipt) {
                sendJsonResponse(true, 'Receipt details retrieved successfully', $receipt);
            } else {
                sendJsonResponse(false, 'Receipt not found');
            }
            break;
            
        default:
            sendJsonResponse(false, 'Invalid action');
            break;
    }
}
?>
