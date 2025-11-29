<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'stats':
        $stats = getDashboardStats();
        sendJsonResponse(true, 'Dashboard stats retrieved successfully', $stats);
        break;
        
    case 'todaysSummary':
        $summary = getTodaysSummary();
        sendJsonResponse(true, 'Today\'s summary retrieved successfully', $summary);
        break;
        
    case 'recentActivities':
        $limit = intval($_GET['limit'] ?? 10);
        $activities = getRecentActivities($limit);
        sendJsonResponse(true, 'Recent activities retrieved successfully', $activities);
        break;
        
    default:
        sendJsonResponse(false, 'Invalid action specified');
        break;
}
?>
