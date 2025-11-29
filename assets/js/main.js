// Main JavaScript for School Management System

// Global variables
let currentTab = 'dashboard';
let alertTimeout;

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    console.log('School Management System initialized');
    
    // Set up event listeners
    setupEventListeners();
    
    // Load initial data
    loadInitialData();
    
    // Show dashboard by default
    showTab('dashboard');
});

function setupEventListeners() {
    // Add global event listeners
    document.addEventListener('click', function(e) {
        // Close dropdowns when clicking outside
        if (!e.target.closest('.dropdown')) {
            closeAllDropdowns();
        }
    });
    
    // Handle keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl/Cmd + S to save forms
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            saveCurrentForm();
        }
        
        // ESC key to close modals/forms
        if (e.key === 'Escape') {
            closeModalsAndForms();
        }
    });
}

function loadInitialData() {
    // Load any initial data needed by the application
    console.log('Loading initial data...');
}

// Tab Management
function showTab(tabName) {
    currentTab = tabName;
    
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all nav tabs
    document.querySelectorAll('.nav-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Show selected tab
    const targetTab = document.getElementById(tabName);
    if (targetTab) {
        targetTab.classList.add('active');
    }
    
    // Add active class to clicked nav tab
    const navTab = [...document.querySelectorAll('.nav-tab')].find(tab => 
        tab.textContent.toLowerCase().includes(tabName.toLowerCase()) ||
        tab.onclick && tab.onclick.toString().includes(tabName)
    );
    if (navTab) {
        navTab.classList.add('active');
    }
    
    // Load tab-specific data
    switch (tabName) {
        case 'dashboard':
            loadDashboardData();
            break;
        case 'students':
            if (typeof loadStudents === 'function') {
                loadStudents();
            }
            break;
        case 'fees':
            if (typeof loadFeeHistory === 'function') {
                loadFeeHistory();
            }
            break;
        case 'receipts':
            if (typeof loadReceipts === 'function') {
                loadReceipts();
            }
            break;
        case 'reports':
            if (typeof loadReportsData === 'function') {
                loadReportsData();
            }
            break;
    }
    
    console.log(`Switched to ${tabName} tab`);
}

function loadDashboardData() {
    // Load dashboard statistics
    updateDashboardStats();
}

function updateDashboardStats() {
    // This function will be called to refresh dashboard data
    fetch('api/dashboard.php?action=stats')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStatsDisplay(data.data);
            }
        })
        .catch(error => {
            console.error('Error loading dashboard stats:', error);
        });
}

// Global refresh function that can be called from any module
function refreshDashboardStats() {
    updateDashboardStats();
    
    // Also refresh today's summary if available
    fetch('api/dashboard.php?action=todaysSummary')
        .then(response => response.json())
        .then(data => {
            if (data.success && typeof updateTodaysSummary === 'function') {
                updateTodaysSummary(data.data);
            }
        })
        .catch(error => {
            console.error('Error refreshing dashboard summary:', error);
        });
}

function updateStatsDisplay(stats) {
    // Update dashboard statistics display
    const elements = {
        'totalStudents': stats.total_students || 0,
        'totalFees': formatCurrency(stats.total_fees || 0),
        'pendingFees': formatCurrency(stats.pending_fees || 0),
        'thisMonth': formatCurrency(stats.this_month || 0)
    };
    
    Object.keys(elements).forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = elements[id];
        }
    });
}

// Alert System
function showAlert(type, message, duration = 5000) {
    // Clear any existing alert timeout
    if (alertTimeout) {
        clearTimeout(alertTimeout);
    }
    
    // Create alert container if it doesn't exist
    let alertContainer = document.getElementById('alertContainer');
    if (!alertContainer) {
        alertContainer = document.createElement('div');
        alertContainer.id = 'alertContainer';
        alertContainer.style.position = 'fixed';
        alertContainer.style.top = '20px';
        alertContainer.style.right = '20px';
        alertContainer.style.zIndex = '9999';
        document.body.appendChild(alertContainer);
    }
    
    // Create alert element
    const alertElement = document.createElement('div');
    alertElement.className = `alert alert-${type}`;
    alertElement.style.marginBottom = '10px';
    alertElement.style.minWidth = '300px';
    alertElement.style.maxWidth = '500px';
    alertElement.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    alertElement.style.transform = 'translateX(100%)';
    alertElement.style.transition = 'transform 0.3s ease-in-out';
    
    // Add icon based on type
    const icons = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️'
    };
    
    alertElement.innerHTML = `
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center;">
                <span style="margin-right: 10px; font-size: 16px;">${icons[type] || 'ℹ️'}</span>
                <span>${message}</span>
            </div>
            <button onclick="this.parentElement.parentElement.remove()" 
                    style="background: none; border: none; font-size: 18px; cursor: pointer; padding: 0; margin-left: 15px;">
                ×
            </button>
        </div>
    `;
    
    // Add to container
    alertContainer.appendChild(alertElement);
    
    // Animate in
    setTimeout(() => {
        alertElement.style.transform = 'translateX(0)';
    }, 100);
    
    // Auto remove after duration
    if (duration > 0) {
        alertTimeout = setTimeout(() => {
            alertElement.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (alertElement.parentNode) {
                    alertElement.remove();
                }
            }, 300);
        }, duration);
    }
}

// Utility Functions
function formatCurrency(amount) {
    const num = parseFloat(amount) || 0;
    return '₹' + num.toLocaleString('en-IN', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2
    });
}

function formatDate(dateString, format = 'dd-mm-yyyy') {
    if (!dateString) return '';
    
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return dateString;
    
    const day = String(date.getDate()).padStart(2, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const year = date.getFullYear();
    
    switch (format) {
        case 'dd-mm-yyyy':
            return `${day}-${month}-${year}`;
        case 'mm-dd-yyyy':
            return `${month}-${day}-${year}`;
        case 'yyyy-mm-dd':
            return `${year}-${month}-${day}`;
        default:
            return date.toLocaleDateString('en-IN');
    }
}

function sanitizeInput(input) {
    if (typeof input !== 'string') return input;
    return input.replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
                .replace(/[<>]/g, '');
}

function validateEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function validatePhone(phone) {
    const phoneRegex = /^[0-9]{10}$/;
    return phoneRegex.test(phone.replace(/\s+/g, ''));
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Loading States
function showLoading(element) {
    if (typeof element === 'string') {
        element = document.getElementById(element);
    }
    
    if (element) {
        element.style.position = 'relative';
        element.style.pointerEvents = 'none';
        
        const loadingOverlay = document.createElement('div');
        loadingOverlay.className = 'loading-overlay';
        loadingOverlay.innerHTML = `
            <div style="
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(255, 255, 255, 0.8);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 1000;
            ">
                <div class="loading"></div>
            </div>
        `;
        
        element.appendChild(loadingOverlay);
    }
}

function hideLoading(element) {
    if (typeof element === 'string') {
        element = document.getElementById(element);
    }
    
    if (element) {
        const loadingOverlay = element.querySelector('.loading-overlay');
        if (loadingOverlay) {
            loadingOverlay.remove();
        }
        element.style.pointerEvents = '';
    }
}

// Form Handling
function saveCurrentForm() {
    const activeTab = document.querySelector('.tab-content.active');
    if (!activeTab) return;
    
    const form = activeTab.querySelector('form:not([style*="display: none"])');
    if (form) {
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton && !submitButton.disabled) {
            submitButton.click();
        }
    }
}

function resetForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.reset();
        
        // Clear any error states
        form.querySelectorAll('.error').forEach(element => {
            element.classList.remove('error');
        });
        
        // Hide any validation messages
        form.querySelectorAll('.validation-message').forEach(element => {
            element.remove();
        });
    }
}

function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    let isValid = true;
    
    // Remove previous validation messages
    form.querySelectorAll('.validation-message').forEach(msg => msg.remove());
    
    // Check required fields
    form.querySelectorAll('[required]').forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required');
            isValid = false;
        }
    });
    
    // Validate email fields
    form.querySelectorAll('input[type="email"]').forEach(field => {
        if (field.value && !validateEmail(field.value)) {
            showFieldError(field, 'Please enter a valid email address');
            isValid = false;
        }
    });
    
    // Validate phone fields
    form.querySelectorAll('input[type="tel"]').forEach(field => {
        if (field.value && !validatePhone(field.value)) {
            showFieldError(field, 'Please enter a valid 10-digit phone number');
            isValid = false;
        }
    });
    
    return isValid;
}

function showFieldError(field, message) {
    field.classList.add('error');
    field.style.borderColor = '#e74c3c';
    
    const errorMsg = document.createElement('div');
    errorMsg.className = 'validation-message';
    errorMsg.style.color = '#e74c3c';
    errorMsg.style.fontSize = '12px';
    errorMsg.style.marginTop = '4px';
    errorMsg.textContent = message;
    
    field.parentNode.appendChild(errorMsg);
    
    // Remove error on input
    field.addEventListener('input', function() {
        field.classList.remove('error');
        field.style.borderColor = '';
        if (errorMsg.parentNode) {
            errorMsg.remove();
        }
    }, { once: true });
}

// Modal Handling
function closeModalsAndForms() {
    // Close any open modals
    document.querySelectorAll('.modal').forEach(modal => {
        modal.style.display = 'none';
    });
    
    // Hide any open forms that can be hidden
    if (typeof hideStudentForm === 'function') {
        hideStudentForm();
    }
}

function closeAllDropdowns() {
    document.querySelectorAll('.dropdown.open').forEach(dropdown => {
        dropdown.classList.remove('open');
    });
}

// Print Functions
function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Print</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                @media print { body { margin: 0; } }
            </style>
        </head>
        <body>
            ${element.innerHTML}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

// Network Error Handling
function handleNetworkError(error) {
    console.error('Network error:', error);
    showAlert('error', 'Network error occurred. Please check your connection and try again.');
}

// Date Utilities
function getTodayDate() {
    return new Date().toISOString().split('T')[0];
}

function getDateRange(days) {
    const end = new Date();
    const start = new Date();
    start.setDate(start.getDate() - days);
    return {
        start: start.toISOString().split('T')[0],
        end: end.toISOString().split('T')[0]
    };
}

// Export utilities for other modules
window.SchoolManagement = {
    showAlert,
    formatCurrency,
    formatDate,
    validateEmail,
    validatePhone,
    debounce,
    showLoading,
    hideLoading,
    sanitizeInput,
    printElement,
    getTodayDate,
    getDateRange
};
