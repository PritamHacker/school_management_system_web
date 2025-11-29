<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-graduation-cap"></i> School Management System</h1>
            <p>Complete Student Management & Fee Billing Solution</p>
        </div>
        
        <!-- Navigation Tabs -->
        <div class="nav-tabs">
            <button class="nav-tab active" onclick="showTab('dashboard')">
                <i class="fas fa-chart-dashboard"></i> Dashboard
            </button>
            <button class="nav-tab" onclick="showTab('students')">
                <i class="fas fa-users"></i> Students
            </button>
            <button class="nav-tab" onclick="showTab('fees')">
                <i class="fas fa-money-bill"></i> Fee Management
            </button>
            <button class="nav-tab" onclick="showTab('receipts')">
                <i class="fas fa-receipt"></i> Receipts
            </button>
            <button class="nav-tab" onclick="showTab('reports')">
                <i class="fas fa-chart-line"></i> Reports
            </button>
        </div>
        
        <!-- Alert Messages -->
        <div id="alertContainer"></div>
        
        <!-- Dashboard Tab -->
        <div id="dashboard" class="tab-content active">
            <?php include 'modules/dashboard.php'; ?>
        </div>
        
        <!-- Students Tab -->
        <div id="students" class="tab-content">
            <?php include 'modules/students.php'; ?>
        </div>
        
        <!-- Fees Tab -->
        <div id="fees" class="tab-content">
            <?php include 'modules/fees.php'; ?>
        </div>
        
        <!-- Receipts Tab -->
        <div id="receipts" class="tab-content">
            <?php include 'modules/receipts.php'; ?>
        </div>
        
        <!-- Reports Tab -->
        <div id="reports" class="tab-content">
            <?php include 'modules/reports.php'; ?>
        </div>
    </div>
    
    <!-- Include JavaScript files -->
    <script src="assets/js/main.js"></script>
    <script src="assets/js/students.js"></script>
    <script src="assets/js/fees.js"></script>
    <script src="assets/js/receipts.js"></script>
    <script src="assets/js/reports.js"></script>
</body>
</html>
