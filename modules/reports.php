<h2><i class="fas fa-chart-line"></i> Reports & Analytics</h2>

<div class="reports-dashboard">
    <!-- Report Type Selection -->
    <div class="form-section">
        <h3><i class="fas fa-filter"></i> Generate Reports</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="reportType"><i class="fas fa-chart-bar"></i> Report Type</label>
                <select id="reportType" onchange="showReportFilters()">
                    <option value="">Select Report Type</option>
                    <option value="fee_collection">Fee Collection Report</option>
                    <option value="monthly_summary">Monthly Summary</option>
                    <option value="class_wise">Class-wise Collection</option>
                    <option value="defaulters">Fee Defaulters</option>
                    <option value="payment_methods">Payment Methods Analysis</option>
                </select>
            </div>
            <div class="form-group">
                <label for="reportMonth"><i class="fas fa-calendar"></i> Month</label>
                <select id="reportMonth">
                    <option value="">All Months</option>
                    <?php foreach (getMonthList() as $month): ?>
                        <option value="<?php echo $month; ?>" <?php echo (date('F') === $month) ? 'selected' : ''; ?>>
                            <?php echo $month; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="reportYear"><i class="fas fa-calendar-alt"></i> Year</label>
                <select id="reportYear">
                    <?php foreach (range(date('Y') - 2, date('Y') + 1) as $year): ?>
                        <option value="<?php echo $year; ?>" <?php echo ($year == date('Y')) ? 'selected' : ''; ?>>
                            <?php echo $year; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Additional Filters (shown based on report type) -->
        <div id="additionalFilters" style="display: none;">
            <div class="form-row">
                <div class="form-group">
                    <label for="reportClass"><i class="fas fa-chalkboard"></i> Class</label>
                    <select id="reportClass">
                        <option value="">All Classes</option>
                        <?php foreach (getClassList() as $value => $label): ?>
                            <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="reportSection"><i class="fas fa-layer-group"></i> Section</label>
                    <select id="reportSection">
                        <option value="">All Sections</option>
                        <?php foreach (getSectionList() as $section): ?>
                            <option value="<?php echo $section; ?>"><?php echo $section; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="dateRange"><i class="fas fa-calendar-range"></i> Date Range</label>
                    <select id="dateRange">
                        <option value="">Custom Range</option>
                        <option value="today">Today</option>
                        <option value="week">This Week</option>
                        <option value="month">This Month</option>
                        <option value="year">This Year</option>
                    </select>
                </div>
            </div>

            <div class="form-row" id="customDateRange" style="display: none;">
                <div class="form-group">
                    <label for="startDate"><i class="fas fa-calendar-day"></i> Start Date</label>
                    <input type="date" id="startDate">
                </div>
                <div class="form-group">
                    <label for="endDate"><i class="fas fa-calendar-day"></i> End Date</label>
                    <input type="date" id="endDate">
                </div>
            </div>
        </div>

        <div style="margin-top: 20px;">
            <button class="btn btn-primary" onclick="generateReport()">
                <i class="fas fa-chart-line"></i> Generate Report
            </button>
            <button class="btn btn-success" onclick="exportReport('excel')">
                <i class="fas fa-file-excel"></i> Export to Excel
            </button>
            <button class="btn btn-info" onclick="exportReport('pdf')">
                <i class="fas fa-file-pdf"></i> Export to PDF
            </button>
        </div>
    </div>
</div>

<!-- Reports Display Area -->
<div id="reportResults" style="display: none;">
    <div class="form-section">
        <div class="report-header">
            <h3 id="reportTitle"><i class="fas fa-chart-bar"></i> Report Results</h3>
            <div class="report-summary" id="reportSummary">
                <!-- Summary statistics will be displayed here -->
            </div>
        </div>

        <!-- Chart Container -->
        <div id="chartContainer" style="margin: 20px 0;">
            <canvas id="reportChart" width="400" height="200"></canvas>
        </div>

        <!-- Report Table -->
        <div class="table-container">
            <table id="reportTable">
                <thead id="reportTableHead">
                    <!-- Table headers will be populated dynamically -->
                </thead>
                <tbody id="reportTableBody">
                    <!-- Table data will be populated dynamically -->
                </tbody>
            </table>
        </div>

        <!-- Report Pagination -->
        <div class="pagination" id="reportPagination" style="display: none;">
            <button class="btn btn-sm" onclick="loadReportData(currentReportPage - 1)" id="reportPrevBtn">
                <i class="fas fa-chevron-left"></i> Previous
            </button>
            <span id="reportPageInfo" style="margin: 0 15px; font-weight: 600;"></span>
            <button class="btn btn-sm" onclick="loadReportData(currentReportPage + 1)" id="reportNextBtn">
                Next <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>
</div>

<!-- Quick Stats Dashboard -->
<div class="form-section">
    <h3><i class="fas fa-dashboard"></i> Quick Statistics</h3>
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number" id="totalCollectionToday">₹0</span>
            <div class="stat-label"><i class="fas fa-calendar-day"></i> Today's Collection</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" id="totalCollectionMonth">₹0</span>
            <div class="stat-label"><i class="fas fa-calendar"></i> This Month</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" id="totalStudentsPaid">0</span>
            <div class="stat-label"><i class="fas fa-users"></i> Students Paid Today</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" id="averageFeeAmount">₹0</span>
            <div class="stat-label"><i class="fas fa-calculator"></i> Average Fee</div>
        </div>
    </div>

    <!-- Recent Collections Chart -->
    <!-- <div style="margin-top: 30px;">
        <h4><i class="fas fa-chart-area"></i> Last 7 Days Collection Trend</h4>
        <canvas id="weeklyTrendChart" width="400" height="100"></canvas>
    </div> -->
    <!-- Recent Collections Chart -->
    <div style="margin-top: 30px;">
        <h4><i class="fas fa-chart-area"></i> Last 7 Days Collection Trend</h4>
        <div style="position: relative; height: 200px; max-height: 200px;">
            <canvas id="weeklyTrendChart"></canvas>
        </div>
    </div>
</div>

<!-- Load Chart.js for visualization -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

