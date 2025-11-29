// Reports Management JavaScript

let currentReportPage = 1;
let totalReportPages = 1;
let reportPerPage = 20;
let reportChart = null;
let weeklyTrendChart = null;

// Initialize reports module
// document.addEventListener('DOMContentLoaded', function() {
//     if (currentTab === 'reports') {
//         initializeReportsModule();
//     }
// });

// Initialize reports module
document.addEventListener('DOMContentLoaded', function() {
    // Check if we're on the reports page by looking for report elements
    if (document.getElementById('totalCollectionToday') || currentTab === 'reports') {
        initializeReportsModule();
    }
});

function initializeReportsModule() {
    loadReportsData();
    loadQuickStats();
    loadWeeklyTrend();
    
    // Initialize date range handler
    const dateRangeSelect = document.getElementById('dateRange');
    if (dateRangeSelect) {
        dateRangeSelect.addEventListener('change', function() {
            const customDateRange = document.getElementById('customDateRange');
            if (this.value === '') {
                customDateRange.style.display = 'flex';
            } else {
                customDateRange.style.display = 'none';
                setDateRangeValues(this.value);
            }
        });
    }
}

function loadReportsData() {
    // Initial setup - no report loaded yet
    const reportResults = document.getElementById('reportResults');
    if (reportResults) {
        reportResults.style.display = 'none';
    }
}

function showReportFilters() {
    const reportType = document.getElementById('reportType').value;
    const additionalFilters = document.getElementById('additionalFilters');
    
    if (reportType) {
        additionalFilters.style.display = 'block';
        
        // Customize filters based on report type
        const classGroup = document.querySelector('[for="reportClass"]').parentElement;
        const sectionGroup = document.querySelector('[for="reportSection"]').parentElement;
        
        if (reportType === 'classWise') {
            classGroup.style.display = 'flex';
            sectionGroup.style.display = 'flex';
        } else if (reportType === 'defaulters') {
            classGroup.style.display = 'flex';
            sectionGroup.style.display = 'flex';
        } else {
            classGroup.style.display = 'flex';
            sectionGroup.style.display = 'none';
        }
    } else {
        additionalFilters.style.display = 'none';
    }
}

function setDateRangeValues(range) {
    const startDate = document.getElementById('startDate');
    const endDate = document.getElementById('endDate');
    const today = new Date();
    
    switch (range) {
        case 'today':
            startDate.value = today.toISOString().split('T')[0];
            endDate.value = today.toISOString().split('T')[0];
            break;
        case 'week':
            const weekStart = new Date(today);
            weekStart.setDate(today.getDate() - 7);
            startDate.value = weekStart.toISOString().split('T')[0];
            endDate.value = today.toISOString().split('T')[0];
            break;
        case 'month':
            const monthStart = new Date(today.getFullYear(), today.getMonth(), 1);
            startDate.value = monthStart.toISOString().split('T')[0];
            endDate.value = today.toISOString().split('T')[0];
            break;
        case 'year':
            const yearStart = new Date(today.getFullYear(), 0, 1);
            startDate.value = yearStart.toISOString().split('T')[0];
            endDate.value = today.toISOString().split('T')[0];
            break;
    }
}

function generateReport() {
    const reportType = document.getElementById('reportType').value;
    
    if (!reportType) {
        showAlert('warning', 'Please select a report type');
        return;
    }
    
    const params = buildReportParams(reportType);
    let endpoint = '';
    
    switch (reportType) {
        case 'fee_collection':
            endpoint = 'feeCollection';
            break;
        case 'monthly_summary':
            endpoint = 'monthlySummary';
            break;
        case 'class_wise':
            endpoint = 'classWise';
            break;
        case 'defaulters':
            endpoint = 'defaulters';
            break;
        case 'payment_methods':
            endpoint = 'paymentMethods';
            break;
        default:
            showAlert('error', 'Invalid report type');
            return;
    }
    
    // Show loading
    showLoading('reportResults');
    document.getElementById('reportResults').style.display = 'block';
    
    fetch(`api/reports.php?action=${endpoint}&${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayReport(reportType, data.data);
            } else {
                showAlert('error', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('error', 'Failed to generate report');
        })
        .finally(() => {
            hideLoading('reportResults');
        });
}

function buildReportParams(reportType) {
    const params = new URLSearchParams();
    
    // Add common parameters
    const month = document.getElementById('reportMonth').value;
    const year = document.getElementById('reportYear').value;
    const reportClass = document.getElementById('reportClass').value;
    const section = document.getElementById('reportSection').value;
    const page = currentReportPage;
    const limit = reportPerPage;
    
    if (month) params.append('month', month);
    if (year) params.append('year', year);
    if (reportClass) params.append('class', reportClass);
    if (section) params.append('section', section);
    
    params.append('page', page);
    params.append('limit', limit);
    
    // Add date range if custom
    const dateRange = document.getElementById('dateRange').value;
    if (dateRange === '') {
        const startDate = document.getElementById('startDate').value;
        const endDate = document.getElementById('endDate').value;
        if (startDate) params.append('startDate', startDate);
        if (endDate) params.append('endDate', endDate);
    }
    
    return params.toString();
}

function displayReport(reportType, data) {
    const reportTitle = document.getElementById('reportTitle');
    const reportSummary = document.getElementById('reportSummary');
    const reportTableHead = document.getElementById('reportTableHead');
    const reportTableBody = document.getElementById('reportTableBody');
    
    // Update title
    const titles = {
        'fee_collection': 'Fee Collection Report',
        'monthly_summary': 'Monthly Summary Report',
        'class_wise': 'Class-wise Collection Report',
        'defaulters': 'Fee Defaulters Report',
        'payment_methods': 'Payment Methods Analysis'
    };
    reportTitle.innerHTML = `<i class="fas fa-chart-bar"></i> ${titles[reportType]}`;
    
    // Display summary
    displayReportSummary(reportType, data, reportSummary);
    
    // Display table
    displayReportTable(reportType, data, reportTableHead, reportTableBody);
    
    // Display chart
    displayReportChart(reportType, data);
    
    // Update pagination
    updateReportPagination(data);
}

function displayReportSummary(reportType, data, summaryContainer) {
    let summaryHTML = '';
    
    switch (reportType) {
        case 'fee_collection':
            if (data.summary) {
                summaryHTML = `
                    <div class="stat-card">
                        <span class="stat-number">${data.summary.total_records || 0}</span>
                        <div class="stat-label">Total Records</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${formatCurrency(data.summary.total_collection || 0)}</span>
                        <div class="stat-label">Total Collection</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${data.summary.students_paid || 0}</span>
                        <div class="stat-label">Students Paid</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${formatCurrency(data.summary.average_amount || 0)}</span>
                        <div class="stat-label">Average Amount</div>
                    </div>
                `;
            }
            break;
            
        case 'monthly_summary':
            if (data.yearSummary) {
                summaryHTML = `
                    <div class="stat-card">
                        <span class="stat-number">${data.yearSummary.total_payments || 0}</span>
                        <div class="stat-label">Total Payments</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${formatCurrency(data.yearSummary.total_collection || 0)}</span>
                        <div class="stat-label">Total Collection</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${data.yearSummary.unique_students || 0}</span>
                        <div class="stat-label">Unique Students</div>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number">${formatCurrency(data.yearSummary.average_amount || 0)}</span>
                        <div class="stat-label">Average Payment</div>
                    </div>
                `;
            }
            break;
            
        default:
            summaryHTML = '<p>No summary available for this report type.</p>';
    }
    
    summaryContainer.innerHTML = summaryHTML;
}

function displayReportTable(reportType, data, headContainer, bodyContainer) {
    let headHTML = '';
    let bodyHTML = '';
    let records = [];
    
    switch (reportType) {
        case 'fee_collection':
            headHTML = `
                <tr>
                    <th>Receipt No.</th>
                    <th>Student Details</th>
                    <th>Period</th>
                    <th>Amount</th>
                    <th>Payment Date</th>
                    <th>Method</th>
                </tr>
            `;
            records = data.records || [];
            bodyHTML = records.map(record => `
                <tr>
                    <td>${record.receipt_no}</td>
                    <td>
                        <strong>${record.student_name}</strong><br>
                        <small>Roll: ${record.roll_number}</small><br>
                        <small>Class ${record.class}-${record.section}</small>
                    </td>
                    <td>${record.fee_month} ${record.fee_year}</td>
                    <td><strong>${formatCurrency(record.total_amount)}</strong></td>
                    <td>${formatDate(record.payment_date)}</td>
                    <td><span class="badge badge-${getPaymentMethodColor(record.payment_method)}">${record.payment_method}</span></td>
                </tr>
            `).join('');
            break;
            
        case 'monthly_summary':
            headHTML = `
                <tr>
                    <th>Month</th>
                    <th>Payments Count</th>
                    <th>Total Collection</th>
                    <th>Students Paid</th>
                    <th>Average Amount</th>
                </tr>
            `;
            records = data.monthlyData || [];
            bodyHTML = records.map(record => `
                <tr>
                    <td><strong>${record.fee_month}</strong></td>
                    <td>${record.payments_count}</td>
                    <td><strong>${formatCurrency(record.total_collection)}</strong></td>
                    <td>${record.students_paid}</td>
                    <td>${formatCurrency(record.average_amount)}</td>
                </tr>
            `).join('');
            break;
            
        case 'class_wise':
            headHTML = `
                <tr>
                    <th>Class</th>
                    <th>Total Students</th>
                    <th>Students Paid</th>
                    <th>Collection %</th>
                    <th>Total Collection</th>
                    <th>Average Amount</th>
                </tr>
            `;
            records = data || [];
            bodyHTML = records.map(record => `
                <tr>
                    <td><strong>Class ${record.class}</strong></td>
                    <td>${record.total_students}</td>
                    <td>${record.students_paid}</td>
                    <td>
                        <div style="display: flex; align-items: center;">
                            <div style="width: 50px; height: 10px; background: #e0e0e0; border-radius: 5px; margin-right: 10px;">
                                <div style="width: ${record.collection_percentage}%; height: 100%; background: #27ae60; border-radius: 5px;"></div>
                            </div>
                            ${record.collection_percentage}%
                        </div>
                    </td>
                    <td><strong>${formatCurrency(record.total_collection)}</strong></td>
                    <td>${formatCurrency(record.average_amount)}</td>
                </tr>
            `).join('');
            break;
            
        case 'defaulters':
            headHTML = `
                <tr>
                    <th>Student Details</th>
                    <th>Class</th>
                    <th>Father's Name</th>
                    <th>Phone</th>
                    <th>Last Payment</th>
                    <th>Total Payments This Year</th>
                </tr>
            `;
            records = data || [];
            bodyHTML = records.map(record => `
                <tr>
                    <td>
                        <strong>${record.student_name}</strong><br>
                        <small>Roll: ${record.roll_number}</small>
                    </td>
                    <td>Class ${record.class}-${record.section}</td>
                    <td>${record.father_name}</td>
                    <td>${record.phone}</td>
                    <td>${record.last_payment_date ? formatDate(record.last_payment_date) : 'Never'}</td>
                    <td>${record.total_payments_this_year}</td>
                </tr>
            `).join('');
            break;
            
        case 'payment_methods':
            headHTML = `
                <tr>
                    <th>Payment Method</th>
                    <th>Transaction Count</th>
                    <th>Total Amount</th>
                    <th>Average Amount</th>
                    <th>Percentage</th>
                </tr>
            `;
            records = data || [];
            bodyHTML = records.map(record => `
                <tr>
                    <td><span class="badge badge-${getPaymentMethodColor(record.payment_method)}">${record.payment_method}</span></td>
                    <td>${record.transaction_count}</td>
                    <td><strong>${formatCurrency(record.total_amount)}</strong></td>
                    <td>${formatCurrency(record.average_amount)}</td>
                    <td>
                        <div style="display: flex; align-items: center;">
                            <div style="width: 50px; height: 10px; background: #e0e0e0; border-radius: 5px; margin-right: 10px;">
                                <div style="width: ${record.percentage}%; height: 100%; background: #3498db; border-radius: 5px;"></div>
                            </div>
                            ${record.percentage}%
                        </div>
                    </td>
                </tr>
            `).join('');
            break;
    }
    
    headContainer.innerHTML = headHTML;
    bodyContainer.innerHTML = bodyHTML || '<tr><td colspan="100%" style="text-align: center; color: #7f8c8d;">No data available</td></tr>';
}

function displayReportChart(reportType, data) {
    const chartContainer = document.getElementById('chartContainer');
    const canvas = document.getElementById('reportChart');
    
    if (!canvas || !window.Chart) {
        chartContainer.style.display = 'none';
        return;
    }
    
    // Destroy existing chart
    if (reportChart) {
        reportChart.destroy();
    }
    
    chartContainer.style.display = 'block';
    const ctx = canvas.getContext('2d');
    
    switch (reportType) {
        case 'monthly_summary':
            if (data.monthlyData && data.monthlyData.length > 0) {
                reportChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: data.monthlyData.map(item => item.fee_month),
                        datasets: [{
                            label: 'Monthly Collection',
                            data: data.monthlyData.map(item => item.total_collection),
                            borderColor: '#3498db',
                            backgroundColor: 'rgba(52, 152, 219, 0.1)',
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Monthly Collection Trend'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '₹' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }
            break;
            
        case 'class_wise':
            if (data && data.length > 0) {
                reportChart = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: data.map(item => `Class ${item.class}`),
                        datasets: [{
                            label: 'Total Collection',
                            data: data.map(item => item.total_collection),
                            backgroundColor: 'rgba(52, 152, 219, 0.8)',
                            borderColor: '#3498db',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Class-wise Collection'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '₹' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }
            break;
            
        case 'payment_methods':
            if (data && data.length > 0) {
                reportChart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: data.map(item => item.payment_method),
                        datasets: [{
                            data: data.map(item => item.total_amount),
                            backgroundColor: [
                                '#27ae60',
                                '#3498db',
                                '#9b59b6',
                                '#f39c12',
                                '#e74c3c'
                            ]
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Payment Methods Distribution'
                            },
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
            break;
            
        default:
            chartContainer.style.display = 'none';
    }
}

function updateReportPagination(data) {
    const pagination = document.getElementById('reportPagination');
    const prevBtn = document.getElementById('reportPrevBtn');
    const nextBtn = document.getElementById('reportNextBtn');
    const pageInfo = document.getElementById('reportPageInfo');
    
    if (data.totalPages && data.totalPages > 1) {
        pagination.style.display = 'flex';
        totalReportPages = data.totalPages;
        
        if (prevBtn) prevBtn.disabled = currentReportPage <= 1;
        if (nextBtn) nextBtn.disabled = currentReportPage >= totalReportPages;
        if (pageInfo) pageInfo.textContent = `Page ${currentReportPage} of ${totalReportPages} (${data.totalRecords} total)`;
    } else {
        pagination.style.display = 'none';
    }
}

function loadReportData(page) {
    currentReportPage = page;
    generateReport();
}

function exportReport(format) {
    const reportType = document.getElementById('reportType').value;
    
    if (!reportType) {
        showAlert('warning', 'Please generate a report first');
        return;
    }
    
    if (format === 'excel') {
        exportToExcel();
    } else if (format === 'pdf') {
        exportToPDF();
    }
}

// function exportToExcel() {
//     showAlert('info', 'Excel export feature will be available soon.');
// }

function exportToExcel() {
    const reportType = document.getElementById('reportType').value;
    
    if (!reportType) {
        showAlert('warning', 'Please generate a report first');
        return;
    }
    
    const params = buildReportParams(reportType);
    let endpoint = '';
    
    switch (reportType) {
        case 'fee_collection':
            endpoint = 'feeCollection';
            break;
        case 'monthly_summary':
            endpoint = 'monthlySummary';
            break;
        case 'class_wise':
            endpoint = 'classWise';
            break;
        case 'defaulters':
            endpoint = 'defaulters';
            break;
        case 'payment_methods':
            endpoint = 'paymentMethods';
            break;
        default:
            showAlert('error', 'Invalid report type');
            return;
    }
    
// Create download link
const downloadUrl = `api/reports.php?action=${endpoint}&export=excel&${params}`;
const link = document.createElement('a');
link.href = downloadUrl;
link.download = `${reportType}_report_${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    showAlert('success', 'Excel export started');
}

// function exportToPDF() {
//     showAlert('info', 'PDF export feature will be available soon.');
// }

function exportToPDF() {
    const reportType = document.getElementById('reportType').value;
    
    if (!reportType) {
        showAlert('warning', 'Please generate a report first');
        return;
    }
    
    const params = buildReportParams(reportType);
    let endpoint = '';
    
    switch (reportType) {
        case 'fee_collection':
            endpoint = 'feeCollection';
            break;
        case 'monthly_summary':
            endpoint = 'monthlySummary';
            break;
        case 'class_wise':
            endpoint = 'classWise';
            break;
        case 'defaulters':
            endpoint = 'defaulters';
            break;
        case 'payment_methods':
            endpoint = 'paymentMethods';
            break;
        default:
            showAlert('error', 'Invalid report type');
            return;
    }
    
    // Open PDF in new window
    const pdfUrl = `api/reports.php?action=${endpoint}&export=pdf&${params}`;
    window.open(pdfUrl, '_blank', 'width=800,height=600');
    
    showAlert('success', 'PDF report opened in new window');
}


// function loadQuickStats() {
//     fetch('api/reports.php?action=quickStats')
//         .then(response => response.json())
//         .then(data => {
//             if (data.success) {
//                 document.getElementById('totalCollectionToday').textContent = formatCurrency(data.data.todayCollection);
//                 document.getElementById('totalCollectionMonth').textContent = formatCurrency(data.data.monthCollection);
//                 document.getElementById('totalStudentsPaid').textContent = data.data.studentsToday;
//                 document.getElementById('averageFeeAmount').textContent = formatCurrency(data.data.averageFee);
//             }
//         })
//         .catch(error => {
//             console.error('Error loading quick stats:', error);
//         });
// }

function loadQuickStats() {
    fetch('api/reports.php?action=quickStats')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const todayElement = document.getElementById('totalCollectionToday');
                const monthElement = document.getElementById('totalCollectionMonth');
                const studentsElement = document.getElementById('totalStudentsPaid');
                const avgElement = document.getElementById('averageFeeAmount');
                
                if (todayElement) todayElement.textContent = formatCurrency(data.data.todayCollection);
                if (monthElement) monthElement.textContent = formatCurrency(data.data.monthCollection);
                if (studentsElement) studentsElement.textContent = data.data.studentsToday;
                if (avgElement) avgElement.textContent = formatCurrency(data.data.averageFee);
            }
        })
        .catch(error => {
            console.error('Error loading quick stats:', error);
        });
}

function loadWeeklyTrend() {
    fetch('api/reports.php?action=weeklyTrend')
        .then(response => response.json())
        .then(data => {
            if (data.success && window.Chart) {
                displayWeeklyTrendChart(data.data);
            }
        })
        .catch(error => {
            console.error('Error loading weekly trend:', error);
        });
}

// function displayWeeklyTrendChart(weeklyData) {
//     const canvas = document.getElementById('weeklyTrendChart');
//     if (!canvas || !weeklyData || weeklyData.length === 0) return;
    
//     // Destroy existing chart
//     if (weeklyTrendChart) {
//         weeklyTrendChart.destroy();
//     }
    
//     const ctx = canvas.getContext('2d');
    
//     weeklyTrendChart = new Chart(ctx, {
//         type: 'line',
//         data: {
//             labels: weeklyData.map(item => formatDate(item.date, 'dd/mm')),
//             datasets: [{
//                 label: 'Daily Collection',
//                 data: weeklyData.map(item => item.daily_collection),
//                 borderColor: '#27ae60',
//                 backgroundColor: 'rgba(39, 174, 96, 0.1)',
//                 tension: 0.4,
//                 fill: true
//             }]
//         },
//         options: {
//             responsive: true,
//             maintainAspectRatio: false,
//             plugins: {
//                 legend: {
//                     display: false
//                 }
//             },
//             scales: {
//                 y: {
//                     beginAtZero: true,
//                     ticks: {
//                         callback: function(value) {
//                             return '₹' + value.toLocaleString();
//                         }
//                     }
//                 }
//             }
//         }
//     });
// }

function displayWeeklyTrendChart(weeklyData) {
    const canvas = document.getElementById('weeklyTrendChart');
    if (!canvas || !weeklyData || weeklyData.length === 0) return;
    
    // Destroy existing chart
    if (weeklyTrendChart) {
        weeklyTrendChart.destroy();
    }
    
    // Set fixed canvas dimensions
    canvas.width = 400;
    canvas.height = 200;
    canvas.style.maxHeight = '200px';
    
    const ctx = canvas.getContext('2d');
    
    weeklyTrendChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: weeklyData.map(item => formatDate(item.date, 'dd/mm')),
            datasets: [{
                label: 'Daily Collection',
                data: weeklyData.map(item => item.daily_collection),
                borderColor: '#27ae60',
                backgroundColor: 'rgba(39, 174, 96, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 2,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₹' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

function getPaymentMethodColor(method) {
    const colors = {
        'Cash': 'success',
        'Bank Transfer': 'info',
        'Online': 'primary',
        'Cheque': 'warning'
    };
    return colors[method] || 'secondary';
}



// Make functions globally available
window.showReportFilters = showReportFilters;
window.generateReport = generateReport;
window.exportReport = exportReport;
window.loadReportData = loadReportData;

// Auto-initialize if elements exist
if (document.getElementById('totalCollectionToday')) {
    initializeReportsModule();
}


