<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    // Check for export parameter
    if (isset($_GET['export'])) {
        if ($_GET['export'] === 'excel') {
            handleExcelExport($action);
            return;
        } elseif ($_GET['export'] === 'pdf') {
            handlePDFExport($action);
            return;
        }
    }
    
    switch ($method) {
        case 'GET':
            handleGetRequest($action);
            break;
            
        default:
            sendJsonResponse(false, 'Method not allowed');
            break;
    }
} catch (Exception $e) {
    error_log("Reports API error: " . $e->getMessage());
    sendJsonResponse(false, 'An error occurred: ' . $e->getMessage());
}

function handleGetRequest($action) {
    global $pdo;
    
    switch ($action) {
        case 'feeCollection':
            generateFeeCollectionReport();
            break;
            
        case 'monthlySummary':
            generateMonthlySummaryReport();
            break;
            
        case 'classWise':
            generateClassWiseReport();
            break;
            
        case 'defaulters':
            generateDefaultersReport();
            break;
            
        case 'paymentMethods':
            generatePaymentMethodsReport();
            break;
            
        case 'quickStats':
            getQuickStats();
            break;
            
        case 'weeklyTrend':
            getWeeklyTrend();
            break;
            
        default:
            sendJsonResponse(false, 'Invalid action');
            break;
    }
}

function generateFeeCollectionReport() {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    $class = sanitizeInput($_GET['class'] ?? '');
    $section = sanitizeInput($_GET['section'] ?? '');
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 20);
    $offset = ($page - 1) * $limit;
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    if (!empty($class)) {
        $whereClause .= " AND s.class = ?";
        $params[] = $class;
    }
    
    if (!empty($section)) {
        $whereClause .= " AND s.section = ?";
        $params[] = $section;
    }
    
    // Get total count and summary
    $summaryStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_records,
            SUM(fr.total_amount) as total_collection,
            COUNT(DISTINCT fr.student_id) as students_paid,
            AVG(fr.total_amount) as average_amount
        FROM fee_records fr
        JOIN students s ON fr.student_id = s.id
        $whereClause
    ");
    $summaryStmt->execute($params);
    $summary = $summaryStmt->fetch();
    
    // Get detailed records
    $stmt = $pdo->prepare("
        SELECT 
            fr.receipt_no, fr.fee_month, fr.fee_year, fr.total_amount, 
            fr.payment_date, fr.payment_method,
            s.student_name, s.class, s.section, s.roll_number, s.father_name
        FROM fee_records fr
        JOIN students s ON fr.student_id = s.id
        $whereClause
        ORDER BY fr.payment_date DESC, s.class, s.roll_number
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $records = $stmt->fetchAll();
    
    $data = [
        'records' => $records,
        'summary' => $summary,
        'totalRecords' => $summary['total_records'],
        'currentPage' => $page,
        'totalPages' => ceil($summary['total_records'] / $limit),
        'recordsPerPage' => $limit
    ];
    
    sendJsonResponse(true, 'Fee collection report generated successfully', $data);
}

function generateMonthlySummaryReport() {
    global $pdo;
    
    $year = intval($_GET['year'] ?? date('Y'));
    
    $stmt = $pdo->prepare("
        SELECT 
            fr.fee_month,
            COUNT(*) as payments_count,
            SUM(fr.total_amount) as total_collection,
            COUNT(DISTINCT fr.student_id) as students_paid,
            AVG(fr.total_amount) as average_amount
        FROM fee_records fr
        WHERE fr.fee_year = ?
        GROUP BY fr.fee_month
        ORDER BY 
            CASE fr.fee_month
                WHEN 'January' THEN 1 WHEN 'February' THEN 2 WHEN 'March' THEN 3
                WHEN 'April' THEN 4 WHEN 'May' THEN 5 WHEN 'June' THEN 6
                WHEN 'July' THEN 7 WHEN 'August' THEN 8 WHEN 'September' THEN 9
                WHEN 'October' THEN 10 WHEN 'November' THEN 11 WHEN 'December' THEN 12
            END
    ");
    $stmt->execute([$year]);
    $monthlyData = $stmt->fetchAll();
    
    // Get year summary
    $summaryStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_payments,
            SUM(fr.total_amount) as total_collection,
            COUNT(DISTINCT fr.student_id) as unique_students,
            AVG(fr.total_amount) as average_amount
        FROM fee_records fr
        WHERE fr.fee_year = ?
    ");
    $summaryStmt->execute([$year]);
    $yearSummary = $summaryStmt->fetch();
    
    $data = [
        'monthlyData' => $monthlyData,
        'yearSummary' => $yearSummary,
        'year' => $year
    ];
    
    sendJsonResponse(true, 'Monthly summary report generated successfully', $data);
}

function generateClassWiseReport() {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            s.class,
            COUNT(*) as payments_count,
            SUM(fr.total_amount) as total_collection,
            COUNT(DISTINCT fr.student_id) as students_paid,
            AVG(fr.total_amount) as average_amount,
            (SELECT COUNT(*) FROM students WHERE class = s.class AND status = 'active') as total_students
        FROM fee_records fr
        JOIN students s ON fr.student_id = s.id
        $whereClause
        GROUP BY s.class
        ORDER BY CAST(s.class AS UNSIGNED)
    ");
    $stmt->execute($params);
    $classData = $stmt->fetchAll();
    
    // Calculate collection percentage for each class
    foreach ($classData as &$class) {
        $class['collection_percentage'] = $class['total_students'] > 0 
            ? round(($class['students_paid'] / $class['total_students']) * 100, 2) 
            : 0;
    }
    
    sendJsonResponse(true, 'Class-wise report generated successfully', $classData);
}

function generateDefaultersReport() {
    global $pdo;
    
    $currentMonth = date('F');
    $currentYear = date('Y');
    $class = sanitizeInput($_GET['class'] ?? '');
    $section = sanitizeInput($_GET['section'] ?? '');
    
    $whereClause = "WHERE s.status = 'active'";
    $params = [$currentYear, $currentMonth, $currentYear];
    
    if (!empty($class)) {
        $whereClause .= " AND s.class = ?";
        $params[] = $class;
    }
    
    if (!empty($section)) {
        $whereClause .= " AND s.section = ?";
        $params[] = $section;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            s.id, s.roll_number, s.student_name, s.class, s.section, 
            s.father_name, s.phone,
            (SELECT COUNT(*) 
             FROM fee_records fr 
             WHERE fr.student_id = s.id 
             AND fr.fee_year = ? 
             AND fr.fee_month = ?) as current_month_paid,
            (SELECT COUNT(*) 
             FROM fee_records fr 
             WHERE fr.student_id = s.id 
             AND fr.fee_year = ?) as total_payments_this_year,
            (SELECT MAX(fr.payment_date) 
             FROM fee_records fr 
             WHERE fr.student_id = s.id) as last_payment_date
        FROM students s
        $whereClause
        HAVING current_month_paid = 0
        ORDER BY s.class, s.roll_number
    ");
    $stmt->execute($params);
    $defaulters = $stmt->fetchAll();
    
    sendJsonResponse(true, 'Defaulters report generated successfully', $defaulters);
}

function generatePaymentMethodsReport() {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            fr.payment_method,
            COUNT(*) as transaction_count,
            SUM(fr.total_amount) as total_amount,
            AVG(fr.total_amount) as average_amount,
            ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM fee_records fr2 WHERE fr2.fee_year = ?)), 2) as percentage
        FROM fee_records fr
        $whereClause
        GROUP BY fr.payment_method
        ORDER BY total_amount DESC
    ");
    $stmt->execute(array_merge($params, [$year]));
    $paymentMethods = $stmt->fetchAll();
    
    sendJsonResponse(true, 'Payment methods report generated successfully', $paymentMethods);
}

function getQuickStats() {
    global $pdo;
    
    $today = date('Y-m-d');
    $currentMonth = date('F');
    $currentYear = date('Y');
    
    // Today's collection
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM fee_records WHERE DATE(payment_date) = ?");
    $stmt->execute([$today]);
    $todayCollection = $stmt->fetchColumn();
    
    // This month's collection
    $stmt = $pdo->prepare("SELECT SUM(total_amount) FROM fee_records WHERE fee_month = ? AND fee_year = ?");
    $stmt->execute([$currentMonth, $currentYear]);
    $monthCollection = $stmt->fetchColumn() ?: 0;
    
    // Students paid today
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) FROM fee_records WHERE payment_date = ?");
    $stmt->execute([$today]);
    $studentsToday = $stmt->fetchColumn() ?: 0;
    
    // Average fee amount
    $stmt = $pdo->query("SELECT AVG(total_amount) FROM fee_records");
    $averageFee = $stmt->fetchColumn() ?: 0;
    
    $stats = [
        'todayCollection' => $todayCollection,
        'monthCollection' => $monthCollection,
        'studentsToday' => $studentsToday,
        'averageFee' => $averageFee
    ];
    
    sendJsonResponse(true, 'Quick stats retrieved successfully', $stats);
}

function getWeeklyTrend() {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT 
            DATE(payment_date) as date,
            SUM(total_amount) as daily_collection,
            COUNT(*) as payment_count
        FROM fee_records 
        WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(payment_date)
        ORDER BY date ASC
    ");
    $stmt->execute();
    $weeklyData = $stmt->fetchAll();
    
    sendJsonResponse(true, 'Weekly trend data retrieved successfully', $weeklyData);
}


function handleExcelExport($action) {
    global $pdo;
    
    // Set headers for Excel download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $action . '_report_' . date('Y-m-d') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    // You'll need to install PhpSpreadsheet or use CSV format
    // For now, let's use CSV which Excel can open
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $action . '_report_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    switch ($action) {
        case 'feeCollection':
            exportFeeCollectionCSV($output);
            break;
        case 'monthlySummary':
            exportMonthlySummaryCSV($output);
            break;
        case 'classWise':
            exportClassWiseCSV($output);
            break;
        case 'defaulters':
            exportDefaultersCSV($output);
            break;
        case 'paymentMethods':
            exportPaymentMethodsCSV($output);
            break;
    }
    
    fclose($output);
    exit;
}

function exportFeeCollectionCSV($output) {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    $class = sanitizeInput($_GET['class'] ?? '');
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    if (!empty($class)) {
        $whereClause .= " AND s.class = ?";
        $params[] = $class;
    }
    
    // Write headers
    fputcsv($output, ['Receipt No', 'Student Name', 'Roll Number', 'Class', 'Section', 'Father Name', 'Month', 'Year', 'Amount', 'Payment Date', 'Payment Method']);
    
    $stmt = $pdo->prepare("
        SELECT 
            fr.receipt_no, s.student_name, s.roll_number, s.class, s.section, 
            s.father_name, fr.fee_month, fr.fee_year, fr.total_amount, 
            fr.payment_date, fr.payment_method
        FROM fee_records fr
        JOIN students s ON fr.student_id = s.id
        $whereClause
        ORDER BY fr.payment_date DESC
    ");
    $stmt->execute($params);
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, $row);
    }
}

function exportDefaultersCSV($output) {
    global $pdo;
    
    $currentMonth = date('F');
    $currentYear = date('Y');
    $class = sanitizeInput($_GET['class'] ?? '');
    
    $whereClause = "WHERE s.status = 'active'";
    $params = [];
    
    if (!empty($class)) {
        $whereClause .= " AND s.class = ?";
        $params[] = $class;
    }
    
    // Write headers
    fputcsv($output, ['Roll Number', 'Student Name', 'Class', 'Section', 'Father Name', 'Phone', 'Last Payment Date', 'Total Payments This Year']);
    
    $stmt = $pdo->prepare("
        SELECT 
            s.roll_number, s.student_name, s.class, s.section, s.father_name, s.phone,
            (SELECT MAX(fr.payment_date) FROM fee_records fr WHERE fr.student_id = s.id) as last_payment_date,
            (SELECT COUNT(*) FROM fee_records fr WHERE fr.student_id = s.id AND fr.fee_year = ?) as total_payments_this_year
        FROM students s
        $whereClause
        HAVING (SELECT COUNT(*) FROM fee_records fr WHERE fr.student_id = s.id AND fr.fee_year = ? AND fr.fee_month = ?) = 0
        ORDER BY s.class, s.roll_number
    ");
    $stmt->execute(array_merge([$currentYear], $params, [$currentYear, $currentMonth]));
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, $row);
    }
}

function exportMonthlySummaryCSV($output) {
    global $pdo;
    
    $year = intval($_GET['year'] ?? date('Y'));
    
    // Write headers
    fputcsv($output, ['Month', 'Payments Count', 'Total Collection', 'Students Paid', 'Average Amount']);
    
    $stmt = $pdo->prepare("
        SELECT 
            fr.fee_month,
            COUNT(*) as payments_count,
            SUM(fr.total_amount) as total_collection,
            COUNT(DISTINCT fr.student_id) as students_paid,
            AVG(fr.total_amount) as average_amount
        FROM fee_records fr
        WHERE fr.fee_year = ?
        GROUP BY fr.fee_month
        ORDER BY 
            CASE fr.fee_month
                WHEN 'January' THEN 1 WHEN 'February' THEN 2 WHEN 'March' THEN 3
                WHEN 'April' THEN 4 WHEN 'May' THEN 5 WHEN 'June' THEN 6
                WHEN 'July' THEN 7 WHEN 'August' THEN 8 WHEN 'September' THEN 9
                WHEN 'October' THEN 10 WHEN 'November' THEN 11 WHEN 'December' THEN 12
            END
    ");
    $stmt->execute([$year]);
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, $row);
    }
}

function exportClassWiseCSV($output) {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    // Write headers
    fputcsv($output, ['Class', 'Total Students', 'Students Paid', 'Collection Percentage', 'Total Collection', 'Average Amount']);
    
    $stmt = $pdo->prepare("
        SELECT 
            s.class,
            (SELECT COUNT(*) FROM students WHERE class = s.class AND status = 'active') as total_students,
            COUNT(DISTINCT fr.student_id) as students_paid,
            SUM(fr.total_amount) as total_collection,
            AVG(fr.total_amount) as average_amount
        FROM fee_records fr
        JOIN students s ON fr.student_id = s.id
        $whereClause
        GROUP BY s.class
        ORDER BY CAST(s.class AS UNSIGNED)
    ");
    $stmt->execute($params);
    
    while ($row = $stmt->fetch()) {
        $collection_percentage = $row['total_students'] > 0 
            ? round(($row['students_paid'] / $row['total_students']) * 100, 2) 
            : 0;
        
        fputcsv($output, [
            $row['class'],
            $row['total_students'],
            $row['students_paid'],
            $collection_percentage . '%',
            $row['total_collection'],
            $row['average_amount']
        ]);
    }
}

function exportPaymentMethodsCSV($output) {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    // Write headers
    fputcsv($output, ['Payment Method', 'Transaction Count', 'Total Amount', 'Average Amount', 'Percentage']);
    
    $stmt = $pdo->prepare("
        SELECT 
            fr.payment_method,
            COUNT(*) as transaction_count,
            SUM(fr.total_amount) as total_amount,
            AVG(fr.total_amount) as average_amount,
            ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM fee_records fr2 WHERE fr2.fee_year = ?)), 2) as percentage
        FROM fee_records fr
        $whereClause
        GROUP BY fr.payment_method
        ORDER BY total_amount DESC
    ");
    $stmt->execute(array_merge($params, [$year]));
    
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['payment_method'],
            $row['transaction_count'],
            $row['total_amount'],
            $row['average_amount'],
            $row['percentage'] . '%'
        ]);
    }
}

function handlePDFExport($action) {
    // For PDF generation, we'll use HTML to PDF conversion
    // You can use libraries like TCPDF, FPDF, or mPDF
    // For simplicity, we'll create an HTML version that can be printed as PDF
    
    header('Content-Type: text/html');
    
    $reportData = getPDFReportData($action);
    $html = generatePDFHTML($action, $reportData);
    
    echo $html;
    exit;
}

function getPDFReportData($action) {
    global $pdo;
    
    switch ($action) {
        case 'feeCollection':
            return getFeeCollectionDataForPDF();
        case 'monthlySummary':
            return getMonthlySummaryDataForPDF();
        case 'classWise':
            return getClassWiseDataForPDF();
        case 'defaulters':
            return getDefaultersDataForPDF();
        case 'paymentMethods':
            return getPaymentMethodsDataForPDF();
        default:
            return [];
    }
}

function getFeeCollectionDataForPDF() {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    $class = sanitizeInput($_GET['class'] ?? '');
    $section = sanitizeInput($_GET['section'] ?? '');
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    if (!empty($class)) {
        $whereClause .= " AND s.class = ?";
        $params[] = $class;
    }
    
    if (!empty($section)) {
        $whereClause .= " AND s.section = ?";
        $params[] = $section;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            fr.receipt_no, s.student_name, s.roll_number, s.class, s.section, 
            s.father_name, fr.fee_month, fr.fee_year, fr.total_amount, 
            fr.payment_date, fr.payment_method
        FROM fee_records fr
        JOIN students s ON fr.student_id = s.id
        $whereClause
        ORDER BY fr.payment_date DESC
        LIMIT 100
    ");
    $stmt->execute($params);
    
    $records = $stmt->fetchAll();
    
    // Debug: Add record count to filters
    $filters = compact('month', 'year', 'class', 'section');
    $filters['record_count'] = count($records);
    
    return [
        'title' => 'Fee Collection Report',
        'filters' => $filters,
        'records' => $records
    ];
}

function getDefaultersDataForPDF() {
    global $pdo;
    
    $currentMonth = date('F');
    $currentYear = date('Y');
    $class = sanitizeInput($_GET['class'] ?? '');
    $section = sanitizeInput($_GET['section'] ?? '');
    
    $whereClause = "WHERE s.status = 'active'";
    $params = [];
    
    if (!empty($class)) {
        $whereClause .= " AND s.class = ?";
        $params[] = $class;
    }
    
    if (!empty($section)) {
        $whereClause .= " AND s.section = ?";
        $params[] = $section;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            s.roll_number, s.student_name, s.class, s.section, s.father_name, s.phone,
            (SELECT MAX(fr.payment_date) FROM fee_records fr WHERE fr.student_id = s.id) as last_payment_date,
            (SELECT COUNT(*) FROM fee_records fr WHERE fr.student_id = s.id AND fr.fee_year = ?) as total_payments_this_year
        FROM students s
        $whereClause
        HAVING (SELECT COUNT(*) FROM fee_records fr WHERE fr.student_id = s.id AND fr.fee_year = ? AND fr.fee_month = ?) = 0
        ORDER BY s.class, s.roll_number
        LIMIT 100
    ");
    $stmt->execute(array_merge([$currentYear], $params, [$currentYear, $currentMonth]));
    
    // Build filters array with all applied filters
    $filters = [
        'month' => $currentMonth,
        'year' => $currentYear
    ];
    
    if (!empty($class)) {
        $filters['class'] = $class;
    }
    
    if (!empty($section)) {
        $filters['section'] = $section;
    }
    
    return [
        'title' => 'Fee Defaulters Report',
        'filters' => $filters,
        'records' => $stmt->fetchAll()
    ];
}

function generatePDFHTML($action, $data) {
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <title>' . $data['title'] . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .filters { background: #f8f9fa; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
            .amount { text-align: right; font-weight: bold; }
            .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>' . $data['title'] . '</h1>
            <p>Generated on: ' . date('d/m/Y H:i:s') . '</p>
        </div>
        
        <div class="no-print" style="margin-bottom: 20px;">
            <button onclick="window.print()" style="padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">Print PDF</button>
            <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">Close</button>
        </div>';
    
    if (!empty($data['filters'])) {
        $html .= '<div class="filters"><strong>Filters Applied:</strong> ';
        $filters = [];
        foreach ($data['filters'] as $key => $value) {
            if (!empty($value)) {
                $filters[] = ucfirst($key) . ': ' . $value;
            }
        }
        $html .= implode(', ', $filters);
        $html .= '</div>';
    }
    
    // $html .= generatePDFTable($action, $data['records']);
    // Add debug info
$html .= '<div class="no-print"><p><strong>Debug:</strong> Found ' . count($data['records']) . ' records</p></div>';
$html .= generatePDFTable($action, $data['records']);
    
    $html .= '
        <div class="footer">
            <p>This is a computer generated report.</p>
        </div>
    </body>
    </html>';
    
    return $html;
}

function generatePDFTable($action, $records) {
    if (empty($records)) {
        return '<p style="text-align: center; padding: 20px; font-size: 16px;">No data available for the selected criteria.</p>';
    }
    
    $html = '<table>';
    
    switch ($action) {
        case 'feeCollection':
            $html .= '
                <thead>
                    <tr>
                        <th>Receipt No.</th>
                        <th>Student Name</th>
                        <th>Roll No.</th>
                        <th>Class</th>
                        <th>Period</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Method</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($records as $record) {
                $html .= '
                    <tr>
                        <td>' . htmlspecialchars($record['receipt_no']) . '</td>
                        <td>' . htmlspecialchars($record['student_name']) . '</td>
                        <td>' . htmlspecialchars($record['roll_number']) . '</td>
                        <td>' . htmlspecialchars($record['class']) . '-' . htmlspecialchars($record['section']) . '</td>
                        <td>' . htmlspecialchars($record['fee_month']) . ' ' . htmlspecialchars($record['fee_year']) . '</td>
                        <td class="amount">₹' . number_format($record['total_amount'], 2) . '</td>
                        <td>' . date('d/m/Y', strtotime($record['payment_date'])) . '</td>
                        <td>' . htmlspecialchars($record['payment_method']) . '</td>
                    </tr>';
            }
            break;
            
        case 'defaulters':
            $html .= '
                <thead>
                    <tr>
                        <th>Roll No.</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Father Name</th>
                        <th>Phone</th>
                        <th>Last Payment</th>
                        <th>Total Payments This Year</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($records as $record) {
                $html .= '
                    <tr>
                        <td>' . htmlspecialchars($record['roll_number']) . '</td>
                        <td>' . htmlspecialchars($record['student_name']) . '</td>
                        <td>' . htmlspecialchars($record['class']) . '-' . htmlspecialchars($record['section']) . '</td>
                        <td>' . htmlspecialchars($record['father_name']) . '</td>
                        <td>' . htmlspecialchars($record['phone']) . '</td>
                        <td>' . ($record['last_payment_date'] ? date('d/m/Y', strtotime($record['last_payment_date'])) : 'Never') . '</td>
                        <td>' . $record['total_payments_this_year'] . '</td>
                    </tr>';
            }
            break;
            
        case 'monthlySummary':
            $html .= '
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Payments Count</th>
                        <th>Total Collection</th>
                        <th>Students Paid</th>
                        <th>Average Amount</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($records as $record) {
                $html .= '
                    <tr>
                        <td>' . htmlspecialchars($record['fee_month']) . '</td>
                        <td>' . $record['payments_count'] . '</td>
                        <td class="amount">₹' . number_format($record['total_collection'], 2) . '</td>
                        <td>' . $record['students_paid'] . '</td>
                        <td class="amount">₹' . number_format($record['average_amount'], 2) . '</td>
                    </tr>';
            }
            break;
            
        case 'classWise':
            $html .= '
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Total Students</th>
                        <th>Students Paid</th>
                        <th>Collection %</th>
                        <th>Total Collection</th>
                        <th>Average Amount</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($records as $record) {
                $collection_percentage = $record['total_students'] > 0 
                    ? round(($record['students_paid'] / $record['total_students']) * 100, 2) 
                    : 0;
                    
                $html .= '
                    <tr>
                        <td>Class ' . htmlspecialchars($record['class']) . '</td>
                        <td>' . $record['total_students'] . '</td>
                        <td>' . $record['students_paid'] . '</td>
                        <td>' . $collection_percentage . '%</td>
                        <td class="amount">₹' . number_format($record['total_collection'], 2) . '</td>
                        <td class="amount">₹' . number_format($record['average_amount'], 2) . '</td>
                    </tr>';
            }
            break;
            
        case 'paymentMethods':
            $html .= '
                <thead>
                    <tr>
                        <th>Payment Method</th>
                        <th>Transaction Count</th>
                        <th>Total Amount</th>
                        <th>Average Amount</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($records as $record) {
                $html .= '
                    <tr>
                        <td>' . htmlspecialchars($record['payment_method']) . '</td>
                        <td>' . $record['transaction_count'] . '</td>
                        <td class="amount">₹' . number_format($record['total_amount'], 2) . '</td>
                        <td class="amount">₹' . number_format($record['average_amount'], 2) . '</td>
                        <td>' . $record['percentage'] . '%</td>
                    </tr>';
            }
            break;
            
        default:
            $html .= '<tbody><tr><td colspan="8" style="text-align: center;">Unsupported report type for PDF export</td></tr>';
    }
    
    $html .= '</tbody></table>';
    return $html;
}

function getMonthlySummaryDataForPDF() {
    global $pdo;
    
    $year = intval($_GET['year'] ?? date('Y'));
    
    $stmt = $pdo->prepare("
        SELECT 
            fr.fee_month,
            COUNT(*) as payments_count,
            SUM(fr.total_amount) as total_collection,
            COUNT(DISTINCT fr.student_id) as students_paid,
            AVG(fr.total_amount) as average_amount
        FROM fee_records fr
        WHERE fr.fee_year = ?
        GROUP BY fr.fee_month
        ORDER BY 
            CASE fr.fee_month
                WHEN 'January' THEN 1 WHEN 'February' THEN 2 WHEN 'March' THEN 3
                WHEN 'April' THEN 4 WHEN 'May' THEN 5 WHEN 'June' THEN 6
                WHEN 'July' THEN 7 WHEN 'August' THEN 8 WHEN 'September' THEN 9
                WHEN 'October' THEN 10 WHEN 'November' THEN 11 WHEN 'December' THEN 12
            END
    ");
    $stmt->execute([$year]);
    
    return [
        'title' => 'Monthly Summary Report',
        'filters' => compact('year'),
        'records' => $stmt->fetchAll()
    ];
}

function getClassWiseDataForPDF() {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            s.class,
            COUNT(*) as payments_count,
            SUM(fr.total_amount) as total_collection,
            COUNT(DISTINCT fr.student_id) as students_paid,
            AVG(fr.total_amount) as average_amount,
            (SELECT COUNT(*) FROM students WHERE class = s.class AND status = 'active') as total_students
        FROM fee_records fr
        JOIN students s ON fr.student_id = s.id
        $whereClause
        GROUP BY s.class
        ORDER BY CAST(s.class AS UNSIGNED)
    ");
    $stmt->execute($params);
    
    return [
        'title' => 'Class-wise Collection Report',
        'filters' => compact('month', 'year'),
        'records' => $stmt->fetchAll()
    ];
}

function getPaymentMethodsDataForPDF() {
    global $pdo;
    
    $month = sanitizeInput($_GET['month'] ?? '');
    $year = intval($_GET['year'] ?? date('Y'));
    
    $whereClause = "WHERE fr.fee_year = ?";
    $params = [$year];
    
    if (!empty($month)) {
        $whereClause .= " AND fr.fee_month = ?";
        $params[] = $month;
    }
    
    $stmt = $pdo->prepare("
        SELECT 
            fr.payment_method,
            COUNT(*) as transaction_count,
            SUM(fr.total_amount) as total_amount,
            AVG(fr.total_amount) as average_amount,
            ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM fee_records fr2 WHERE fr2.fee_year = ?)), 2) as percentage
        FROM fee_records fr
        $whereClause
        GROUP BY fr.payment_method
        ORDER BY total_amount DESC
    ");
    $stmt->execute(array_merge($params, [$year]));
    
    return [
        'title' => 'Payment Methods Analysis Report',
        'filters' => compact('month', 'year'),
        'records' => $stmt->fetchAll()
    ];
}
?>
