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
    error_log("Students API error: " . $e->getMessage());
    sendJsonResponse(false, 'An error occurred: ' . $e->getMessage());
}

function handleGetRequest($action)
{
    global $pdo;

    switch ($action) {
        case 'list':
            $page = intval($_GET['page'] ?? 1);
            $limit = intval($_GET['limit'] ?? 10);
            $search = sanitizeInput($_GET['search'] ?? '');
            $offset = ($page - 1) * $limit;

            $session = sanitizeInput($_GET['session'] ?? '');
            $class = sanitizeInput($_GET['class'] ?? '');

            $whereClause = "WHERE status = 'active'";
            $params = [];

            if (!empty($session)) {
                $whereClause .= " AND session = ?";
                $params[] = $session;
            }

            if (!empty($class)) {
                $whereClause .= " AND class = ?";
                $params[] = $class;
            }

            if (!empty($search)) {
                $whereClause .= " AND (student_name LIKE ? OR roll_number LIKE ? OR father_name LIKE ?)";
                $searchTerm = "%$search%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
            }

            // Get total count
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM students $whereClause");
            $countStmt->execute($params);
            $totalRecords = $countStmt->fetchColumn();

            // Get students
            $stmt = $pdo->prepare("
                SELECT id, roll_number, student_name, class, section, session, father_name, phone, status, admission_date 
                FROM students 
                $whereClause 
                ORDER BY class, roll_number 
                LIMIT ? OFFSET ?
            ");
            $stmt->execute(array_merge($params, [$limit, $offset]));
            $students = $stmt->fetchAll();

            $data = [
                'students' => $students,
                'totalRecords' => $totalRecords,
                'currentPage' => $page,
                'totalPages' => ceil($totalRecords / $limit),
                'recordsPerPage' => $limit
            ];

            sendJsonResponse(true, 'Students retrieved successfully', $data);
            break;

        case 'get':
            $id = intval($_GET['id']);
            $student = getStudentById($id);

            if ($student) {
                sendJsonResponse(true, 'Student retrieved successfully', $student);
            } else {
                sendJsonResponse(false, 'Student not found');
            }
            break;

        case 'sections':
            $class = sanitizeInput($_GET['class'] ?? '');
            if (empty($class)) {
                sendJsonResponse(false, 'Class parameter required');
            }

            $sections = getSectionsByClass($class);
            sendJsonResponse(true, 'Sections retrieved successfully', $sections);
            break;

        case 'byClassSection':
            $class = sanitizeInput($_GET['class'] ?? '');
            $section = sanitizeInput($_GET['section'] ?? '');

            if (empty($class) || empty($section)) {
                sendJsonResponse(false, 'Class and section parameters required');
            }

            $stmt = $pdo->prepare("
                SELECT id, roll_number, student_name, father_name 
                FROM students 
                WHERE class = ? AND section = ? AND status = 'active' 
                ORDER BY roll_number
            ");
            $stmt->execute([$class, $section]);
            $students = $stmt->fetchAll();

            sendJsonResponse(true, 'Students retrieved successfully', $students);
            break;

        default:
            sendJsonResponse(false, 'Invalid action');
            break;
    }
}

// function handlePostRequest($input)
// {
//     global $pdo;

//     if (!$input || !isset($input['action'])) {
//         sendJsonResponse(false, 'Invalid request data');
//     }

//     $action = $input['action'];

//     switch ($action) {
//         case 'create':
//             createStudent($input);
//             break;

//         case 'update':
//             updateStudent($input);
//             break;

//         case 'delete':
//             deleteStudent($input);
//             break;

//         default:
//             sendJsonResponse(false, 'Invalid action');
//             break;
//     }
// }

// -------------------------- New code (Bulk Update class) ----------------------------
function handlePostRequest($input)
{
    global $pdo;

    if (!$input || !isset($input['action'])) {
        sendJsonResponse(false, 'Invalid request data');
    }

    $action = $input['action'];

    switch ($action) {
        case 'create':
            createStudent($input);
            break;

        case 'update':
            updateStudent($input);
            break;

        case 'delete':
            deleteStudent($input);
            break;

        case 'bulkUpdateClass':
            bulkUpdateClass($input);
            break;

        default:
            sendJsonResponse(false, 'Invalid action');
            break;
    }
}

// function bulkUpdateClass($data)
// {
//     global $pdo;

//     if (empty($data['studentIds']) || !is_array($data['studentIds'])) {
//         sendJsonResponse(false, 'Student IDs are required');
//     }

//     if (empty($data['newClass']) || empty($data['newSection'])) {
//         sendJsonResponse(false, 'New class and section are required');
//     }

//     $studentIds = array_map('intval', $data['studentIds']);
//     $newClass = sanitizeInput($data['newClass']);
//     $newSection = sanitizeInput($data['newSection']);
//     $newSession = sanitizeInput($data['newSession'] ?? '');

//     try {
//         $pdo->beginTransaction();

//         // Build the query based on whether session is provided
//         if (!empty($newSession)) {
//             $sql = "UPDATE students SET class = ?, section = ?, session = ?, updated_at = NOW() WHERE id IN (" . 
//                    str_repeat('?,', count($studentIds) - 1) . "?) AND status = 'active'";
//             $params = array_merge([$newClass, $newSection, $newSession], $studentIds);
//         } else {
//             $sql = "UPDATE students SET class = ?, section = ?, updated_at = NOW() WHERE id IN (" . 
//                    str_repeat('?,', count($studentIds) - 1) . "?) AND status = 'active'";
//             $params = array_merge([$newClass, $newSection], $studentIds);
//         }

//         $stmt = $pdo->prepare($sql);
//         $stmt->execute($params);

//         $updatedCount = $stmt->rowCount();

//         if ($updatedCount > 0) {
//             $sessionText = !empty($newSession) ? " and session to {$newSession}" : "";
//             logActivity('bulk_class_update', "Bulk updated {$updatedCount} students to Class {$newClass}-{$newSection}{$sessionText}");
//             sendJsonResponse(true, "{$updatedCount} students updated successfully");
//         } else {
//             sendJsonResponse(false, 'No students were updated');
//         }

//         $pdo->commit();

//     } catch (PDOException $e) {
//         $pdo->rollback();
//         error_log("Bulk update class error: " . $e->getMessage());
//         sendJsonResponse(false, 'Failed to update students');
//     }
// }

function bulkUpdateClass($data)
{
    global $pdo;

    if (empty($data['studentIds']) || !is_array($data['studentIds'])) {
        sendJsonResponse(false, 'Student IDs are required');
    }

    if (empty($data['newClass']) || empty($data['newSection'])) {
        sendJsonResponse(false, 'New class and section are required');
    }

    $studentIds = array_map('intval', $data['studentIds']);
    $newClass = sanitizeInput($data['newClass']);
    $newSection = sanitizeInput($data['newSection']);
    $newSession = !empty($data['newSession']) ? sanitizeInput($data['newSession']) : null;

    // Debug: Log the received data
    error_log("Bulk Update Debug - Student IDs: " . json_encode($studentIds));
    error_log("Bulk Update Debug - New Class: " . $newClass);
    error_log("Bulk Update Debug - New Section: " . $newSection);
    error_log("Bulk Update Debug - New Session: " . ($newSession ?? 'null'));

    try {
        $pdo->beginTransaction();

        // First check if students exist
        $placeholders = str_repeat('?,', count($studentIds) - 1) . '?';
        $checkStmt = $pdo->prepare("SELECT id, student_name, class, section FROM students WHERE id IN ($placeholders) AND status = 'active'");
        $checkStmt->execute($studentIds);
        $existingStudents = $checkStmt->fetchAll();
        
        error_log("Bulk Update Debug - Found students: " . json_encode($existingStudents));

        if (empty($existingStudents)) {
            $pdo->rollback();
            sendJsonResponse(false, 'No active students found with the provided IDs');
            return;
        }

        // Build the update query
        if ($newSession) {
            $sql = "UPDATE students SET class = ?, section = ?, session = ?, updated_at = NOW() WHERE id IN ($placeholders) AND status = 'active'";
            $params = array_merge([$newClass, $newSection, $newSession], $studentIds);
        } else {
            $sql = "UPDATE students SET class = ?, section = ?, updated_at = NOW() WHERE id IN ($placeholders) AND status = 'active'";
            $params = array_merge([$newClass, $newSection], $studentIds);
        }

        error_log("Bulk Update Debug - SQL: " . $sql);
        error_log("Bulk Update Debug - Params: " . json_encode($params));

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute($params);
        
        error_log("Bulk Update Debug - Query executed: " . ($result ? 'true' : 'false'));
        
        $updatedCount = $stmt->rowCount();
        error_log("Bulk Update Debug - Rows affected: " . $updatedCount);

        if ($updatedCount > 0) {
            $sessionText = $newSession ? " and session to {$newSession}" : "";
            logActivity('bulk_class_update', "Bulk updated {$updatedCount} students to Class {$newClass}-{$newSection}{$sessionText}");
            $pdo->commit();
            sendJsonResponse(true, "{$updatedCount} students updated successfully");
        } else {
            $pdo->rollback();
            sendJsonResponse(false, 'No students were updated. Please check if the students exist and are active.');
        }

    } catch (PDOException $e) {
        $pdo->rollback();
        error_log("Bulk update class error: " . $e->getMessage());
        sendJsonResponse(false, 'Failed to update students: ' . $e->getMessage());
    }
}



function createStudent($data)
{
    global $pdo;

    // Validate required fields
    $required = ['rollNumber', 'studentName', 'class', 'section', 'session', 'fatherName', 'phone', 'admissionDate'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            sendJsonResponse(false, "Field $field is required");
        }
    }

    // Validate email if provided
    if (!empty($data['email']) && !isValidEmail($data['email'])) {
        sendJsonResponse(false, 'Invalid email address');
    }

    // Validate phone
    if (!isValidPhone($data['phone'])) {
        sendJsonResponse(false, 'Invalid phone number');
    }

    // Check if roll number already exists
    $stmt = $pdo->prepare("SELECT id FROM students WHERE roll_number = ?");
    $stmt->execute([sanitizeInput($data['rollNumber'])]);
    if ($stmt->fetchColumn()) {
        sendJsonResponse(false, 'Roll number already exists');
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO students (
                roll_number, student_name, class, section, session, father_name, mother_name, 
                phone, email, address, date_of_birth, admission_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            sanitizeInput($data['rollNumber']),
            sanitizeInput($data['studentName']),
            sanitizeInput($data['class']),
            sanitizeInput($data['section']),
            sanitizeInput($data['session']),
            sanitizeInput($data['fatherName']),
            sanitizeInput($data['motherName'] ?? ''),
            sanitizeInput($data['phone']),
            sanitizeInput($data['email'] ?? ''),
            sanitizeInput($data['address'] ?? ''),
            $data['dateOfBirth'] ?? null,
            $data['admissionDate']
        ]);

        $studentId = $pdo->lastInsertId();
        logActivity('student_created', "New student added: {$data['studentName']} (Roll: {$data['rollNumber']})");

        sendJsonResponse(true, 'Student created successfully', ['id' => $studentId]);

    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            sendJsonResponse(false, 'Roll number already exists');
        } else {
            error_log("Create student error: " . $e->getMessage());
            sendJsonResponse(false, 'Failed to create student');
        }
    }
}

function updateStudent($data)
{
    global $pdo;

    if (empty($data['studentId'])) {
        sendJsonResponse(false, 'Student ID is required');
    }

    // Validate required fields
    $required = ['rollNumber', 'studentName', 'class', 'section', 'session', 'fatherName', 'phone', 'admissionDate'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            sendJsonResponse(false, "Field $field is required");
        }
    }

    // Validate email if provided
    if (!empty($data['email']) && !isValidEmail($data['email'])) {
        sendJsonResponse(false, 'Invalid email address');
    }

    // Validate phone
    if (!isValidPhone($data['phone'])) {
        sendJsonResponse(false, 'Invalid phone number');
    }

    // Check if roll number already exists for other students
    $stmt = $pdo->prepare("SELECT id FROM students WHERE roll_number = ? AND id != ?");
    $stmt->execute([sanitizeInput($data['rollNumber']), $data['studentId']]);
    if ($stmt->fetchColumn()) {
        sendJsonResponse(false, 'Roll number already exists');
    }

    try {
        $stmt = $pdo->prepare("
            UPDATE students SET 
                roll_number = ?, student_name = ?, class = ?, section = ?, session = ?,
                father_name = ?, mother_name = ?, phone = ?, email = ?, 
                address = ?, date_of_birth = ?, admission_date = ?, updated_at = NOW()
            WHERE id = ?
        ");

        $stmt->execute([
            sanitizeInput($data['rollNumber']),
            sanitizeInput($data['studentName']),
            sanitizeInput($data['class']),
            sanitizeInput($data['section']),
            sanitizeInput($data['session']),
            sanitizeInput($data['fatherName']),
            sanitizeInput($data['motherName'] ?? ''),
            sanitizeInput($data['phone']),
            sanitizeInput($data['email'] ?? ''),
            sanitizeInput($data['address'] ?? ''),
            $data['dateOfBirth'] ?? null,
            $data['admissionDate'],
            $data['studentId']
        ]);

        logActivity('student_updated', "Student updated: {$data['studentName']} (Roll: {$data['rollNumber']})");
        sendJsonResponse(true, 'Student updated successfully');

    } catch (PDOException $e) {
        error_log("Update student error: " . $e->getMessage());
        sendJsonResponse(false, 'Failed to update student');
    }
}

function deleteStudent($data)
{
    global $pdo;

    if (empty($data['id'])) {
        sendJsonResponse(false, 'Student ID is required');
    }

    try {
        // Get student name for logging
        $student = getStudentById($data['id']);
        if (!$student) {
            sendJsonResponse(false, 'Student not found');
        }

        // Delete student (fee records will be deleted by cascade)
        // $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
        $stmt = $pdo->prepare("update students set status = 'inactive' where id = ?");

        $stmt->execute([$data['id']]);

        if ($stmt->rowCount() > 0) {
            logActivity('student_deleted', "Student deleted: {$student['student_name']} (Roll: {$student['roll_number']})");
            sendJsonResponse(true, 'Student deleted successfully');
        } else {
            sendJsonResponse(false, 'Student not found');
        }

    } catch (PDOException $e) {
        error_log("Delete student error: " . $e->getMessage());
        sendJsonResponse(false, 'Failed to delete student');
    }
}
?>