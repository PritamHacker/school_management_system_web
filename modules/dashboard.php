<?php
// Get dashboard statistics
$stats = getDashboardStats();
$recentActivities = getRecentActivities(10);
?>

<h2><i class="fas fa-chart-dashboard"></i> Dashboard Overview</h2>

<div class="stats-grid">
    <div class="stat-card">
        <span class="stat-number" id="totalStudents"><?php echo $stats['total_students']; ?></span>
        <div class="stat-label"><i class="fas fa-users"></i> Total Students</div>
    </div>
    <div class="stat-card">
        <span class="stat-number" id="totalFees"><?php echo formatCurrency($stats['total_fees']); ?></span>
        <div class="stat-label"><i class="fas fa-money-bill"></i> Total Fees Collected</div>
    </div>
    <div class="stat-card">
        <span class="stat-number" id="pendingFees"><?php echo formatCurrency($stats['pending_fees']); ?></span>
        <div class="stat-label"><i class="fas fa-clock"></i> Pending Fees</div>
    </div>
    <div class="stat-card">
        <span class="stat-number" id="thisMonth"><?php echo formatCurrency($stats['this_month']); ?></span>
        <div class="stat-label"><i class="fas fa-calendar-month"></i> This Month Collection</div>
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-top: 30px;">
    <div>
        <h3><i class="fas fa-activity"></i> Recent Fee Collections</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Student</th>
                        <th>Period</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentActivities)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #7f8c8d;">
                                <div class="empty-state">
                                    <i class="fas fa-receipt"></i>
                                    <h3>No Recent Activities</h3>
                                    <p>Fee collections will appear here</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentActivities as $activity): ?>
                            <tr>
                                <td><?php echo formatDate($activity['payment_date']); ?></td>
                                <td><?php echo htmlspecialchars($activity['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($activity['fee_month'] . ' ' . $activity['fee_year']); ?></td>
                                <td><?php echo formatCurrency($activity['total_amount']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div>
        <h3><i class="fas fa-chart-pie"></i> Quick Actions</h3>
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <button class="btn" onclick="showTab('students'); setTimeout(() => showStudentForm(), 100);">
                <i class="fas fa-user-plus"></i> Add New Student
            </button>
            <button class="btn btn-success" onclick="showTab('fees');">
                <i class="fas fa-money-bill"></i> Collect Fee
            </button>
            <button class="btn btn-info" onclick="showTab('receipts');">
                <i class="fas fa-receipt"></i> View Receipts
            </button>
            <button class="btn btn-warning" onclick="showTab('reports');">
                <i class="fas fa-chart-line"></i> Generate Reports
            </button>
        </div>
        
        <div style="margin-top: 30px;">
            <h4><i class="fas fa-calendar"></i> Today's Summary</h4>
            <div id="todaysSummary" style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-top: 10px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span>Collections Today:</span>
                    <strong id="todaysCollection">₹0.00</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span>Students Paid:</span>
                    <strong id="todaysStudents">0</strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>Pending Today:</span>
                    <strong id="todaysPending">0</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Load today's summary on dashboard load
document.addEventListener('DOMContentLoaded', function() {
    if (currentTab === 'dashboard') {
        loadTodaysSummary();
    }
});

function loadTodaysSummary() {
    fetch('api/dashboard.php?action=todaysSummary')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('todaysCollection').textContent = formatCurrency(data.data.collection);
                document.getElementById('todaysStudents').textContent = data.data.students.toLocaleString('en-IN');
                document.getElementById('todaysPending').textContent = data.data.pending.toLocaleString('en-IN');
            } else {
                console.error('Error loading today\'s summary:', data.message);
                // Display fallback values
                document.getElementById('todaysCollection').textContent = '₹0.00';
                document.getElementById('todaysStudents').textContent = '0';
                document.getElementById('todaysPending').textContent = '0';
            }
        })
        .catch(error => {
            console.error('Error loading today\'s summary:', error);
            // Display fallback values
            document.getElementById('todaysCollection').textContent = '₹0.00';
            document.getElementById('todaysStudents').textContent = '0';
            document.getElementById('todaysPending').textContent = '0';
        });
}
</script>
