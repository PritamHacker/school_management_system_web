// Receipts Management JavaScript

let currentReceiptsPage = 1;
let totalReceiptsPages = 1;
let receiptsPerPage = 10;
let receiptsSearchTimeout;

// Initialize receipts module
document.addEventListener('DOMContentLoaded', function() {
    if (currentTab === 'receipts') {
        initializeReceiptsModule();
    }
});

function initializeReceiptsModule() {
    loadReceipts();
}

function loadReceipts(page = 1) {
    currentReceiptsPage = page;
    const search = document.getElementById('receiptSearch')?.value || '';
    const month = document.getElementById('receiptMonthFilter')?.value || '';
    const year = document.getElementById('receiptYearFilter')?.value || '';
    
    // Show loading
    const tableBody = document.getElementById('receiptsTableBody');
    if (tableBody) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; padding: 40px;">
                    <div class="loading"></div>
                    <div style="margin-top: 10px;">Loading receipts...</div>
                </td>
            </tr>
        `;
    }
    
    const params = new URLSearchParams({
        action: 'list',
        page: page,
        limit: receiptsPerPage,
        search: search,
        month: month,
        year: year
    });
    
    fetch(`api/receipts.php?${params}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayReceipts(data.data.receipts);
                updateReceiptsPagination(data.data);
            } else {
                showAlert('error', data.message);
                displayReceipts([]);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('error', 'Failed to load receipts');
            displayReceipts([]);
        });
}

function displayReceipts(receipts) {
    const tableBody = document.getElementById('receiptsTableBody');
    if (!tableBody) return;
    
    if (receipts.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; color: #7f8c8d; padding: 40px;">
                    <div class="empty-state">
                        <i class="fas fa-receipt"></i>
                        <h3>No Receipts Found</h3>
                        <p>No receipts match your search criteria</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    tableBody.innerHTML = receipts.map(receipt => `
        <tr>
            <td>
                <strong>${receipt.receipt_no}</strong>
                <br>
                <small style="color: #7f8c8d;">ID: ${receipt.id}</small>
            </td>
            <td>
                <strong>${receipt.student_name}</strong>
                <br>
                <small style="color: #7f8c8d;">Roll: ${receipt.roll_number}</small>
                <br>
                <small style="color: #7f8c8d;">Class ${receipt.class}-${receipt.section}</small>
            </td>
            <td>
                <strong>${receipt.fee_month} ${receipt.fee_year}</strong>
                <br>
                <small style="color: #7f8c8d;">Fee Period</small>
            </td>
            <td>
                <strong style="color: #27ae60;">${formatCurrency(receipt.total_amount)}</strong>
            </td>
            <td>${formatDate(receipt.payment_date)}</td>
            <td>
                <span class="badge badge-${getPaymentMethodColor(receipt.payment_method)}">
                    ${receipt.payment_method}
                </span>
            </td>
            <td>
                <button class="btn btn-sm btn-info" onclick="viewReceiptDetails(${receipt.id})" title="View Details">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="btn btn-sm btn-primary" onclick="printReceiptById(${receipt.id})" title="Print Receipt">
                    <i class="fas fa-print"></i>
                </button>
                <button class="btn btn-sm btn-success" onclick="downloadReceiptPDF(${receipt.id})" title="Download PDF">
                    <i class="fas fa-download"></i>
                </button>
            </td>
        </tr>
    `).join('');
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

function updateReceiptsPagination(data) {
    totalReceiptsPages = data.totalPages;
    
    const pagination = document.getElementById('receiptsPagination');
    const prevBtn = document.getElementById('receiptsPrevBtn');
    const nextBtn = document.getElementById('receiptsNextBtn');
    const pageInfo = document.getElementById('receiptsPageInfo');
    
    if (pagination) {
        if (totalReceiptsPages > 1) {
            pagination.style.display = 'flex';
            
            if (prevBtn) {
                prevBtn.disabled = currentReceiptsPage <= 1;
            }
            
            if (nextBtn) {
                nextBtn.disabled = currentReceiptsPage >= totalReceiptsPages;
            }
            
            if (pageInfo) {
                pageInfo.textContent = `Page ${currentReceiptsPage} of ${totalReceiptsPages} (${data.totalRecords} total)`;
            }
        } else {
            pagination.style.display = 'none';
        }
    }
}

function searchReceipts() {
    clearTimeout(receiptsSearchTimeout);
    receiptsSearchTimeout = setTimeout(() => {
        loadReceipts(1);
    }, 300);
}

function filterReceipts() {
    loadReceipts(1);
}

function viewReceiptDetails(receiptId) {
    fetch(`api/receipts.php?action=details&id=${receiptId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showReceiptModal(data.data);
            } else {
                showAlert('error', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('error', 'Failed to load receipt details');
        });
}

function showReceiptModal(receipt) {
    const modal = document.getElementById('receiptModal');
    const receiptContent = document.getElementById('receiptContent');
    
    if (!modal || !receiptContent) {
        createReceiptModal(receipt);
        return;
    }
    
    receiptContent.innerHTML = generateReceiptContent(receipt);
    modal.style.display = 'flex';
}

function createReceiptModal(receipt) {
    const modal = document.createElement('div');
    modal.id = 'receiptModal';
    modal.className = 'modal';
    modal.style.display = 'flex';
    modal.innerHTML = `
        <div class="modal-content receipt-modal">
            <div class="modal-header">
                <h3><i class="fas fa-receipt"></i> Fee Receipt</h3>
                <span class="close" onclick="closeReceiptModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="receiptContent" class="receipt-content">
                    ${generateReceiptContent(receipt)}
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="printCurrentReceipt()">
                    <i class="fas fa-print"></i> Print Receipt
                </button>
                <button class="btn btn-success" onclick="downloadCurrentReceiptPDF()">
                    <i class="fas fa-download"></i> Download PDF
                </button>
                <button class="btn btn-secondary" onclick="closeReceiptModal()">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
}

function generateReceiptContent(receipt) {
    return `
        <div class="receipt-header">
            <h2>ABC SCHOOL</h2>
            <p>Education City, State - 123456</p>
            <p>Phone: +91 12345 67890 | Email: info@abcschool.edu</p>
            <h3 style="margin-top: 15px; color: #2c3e50;">FEE RECEIPT</h3>
        </div>
        
        <div class="receipt-info">
            <div>
                <strong>Receipt No:</strong> ${receipt.receipt_no}<br>
                <strong>Payment Date:</strong> ${formatDate(receipt.payment_date)}<br>
                <strong>Payment Method:</strong> ${receipt.payment_method}<br>
                ${receipt.remarks ? `<strong>Remarks:</strong> ${receipt.remarks}<br>` : ''}
            </div>
            <div>
                <strong>Student Name:</strong> ${receipt.student_name}<br>
                <strong>Roll Number:</strong> ${receipt.roll_number}<br>
                <strong>Class & Section:</strong> ${receipt.class}-${receipt.section}<br>
                <strong>Father's Name:</strong> ${receipt.father_name}<br>
            </div>
        </div>
        
        <div class="receipt-fees">
            <table>
                <thead>
                    <tr>
                        <th>Fee Type</th>
                        <th style="text-align: right;">Amount (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    ${receipt.tuition_fee > 0 ? `<tr><td>Tuition Fee</td><td style="text-align: right;">${formatCurrency(receipt.tuition_fee)}</td></tr>` : ''}
                    ${receipt.transport_fee > 0 ? `<tr><td>Transport Fee</td><td style="text-align: right;">${formatCurrency(receipt.transport_fee)}</td></tr>` : ''}
                    ${receipt.exam_fee > 0 ? `<tr><td>Exam Fee</td><td style="text-align: right;">${formatCurrency(receipt.exam_fee)}</td></tr>` : ''}
                    ${receipt.library_fee > 0 ? `<tr><td>Library Fee</td><td style="text-align: right;">${formatCurrency(receipt.library_fee)}</td></tr>` : ''}
                    ${receipt.other_fee > 0 ? `<tr><td>Other Fee</td><td style="text-align: right;">${formatCurrency(receipt.other_fee)}</td></tr>` : ''}
                </tbody>
                <tfoot>
                    <tr style="font-weight: bold; border-top: 2px solid #000;">
                        <td>Total Amount</td>
                        <td style="text-align: right;">${formatCurrency(receipt.total_amount)}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <div class="receipt-total">
            <p><strong>Fee Period:</strong> ${receipt.fee_month} ${receipt.fee_year}</p>
            <p><strong>Amount in Words:</strong> ${numberToWords(Math.floor(receipt.total_amount))} Rupees Only</p>
        </div>
        
        <div class="receipt-footer">
            <p><strong>Thank you for your payment!</strong></p>
            <p>This is a computer generated receipt and does not require signature.</p>
            <p style="margin-top: 10px; font-size: 10px;">
                Generated on: ${formatDate(new Date().toISOString(), 'dd-mm-yyyy')} at ${new Date().toLocaleTimeString()}
            </p>
        </div>
    `;
}

function numberToWords(number) {
    const words = {
        0: 'Zero', 1: 'One', 2: 'Two', 3: 'Three', 4: 'Four', 5: 'Five',
        6: 'Six', 7: 'Seven', 8: 'Eight', 9: 'Nine', 10: 'Ten',
        11: 'Eleven', 12: 'Twelve', 13: 'Thirteen', 14: 'Fourteen', 15: 'Fifteen',
        16: 'Sixteen', 17: 'Seventeen', 18: 'Eighteen', 19: 'Nineteen', 20: 'Twenty',
        30: 'Thirty', 40: 'Forty', 50: 'Fifty', 60: 'Sixty', 70: 'Seventy',
        80: 'Eighty', 90: 'Ninety'
    };
    
    if (number < 21) return words[number];
    if (number < 100) {
        const tens = Math.floor(number / 10) * 10;
        const units = number % 10;
        return words[tens] + (units ? ' ' + words[units] : '');
    }
    if (number < 1000) {
        const hundreds = Math.floor(number / 100);
        const remainder = number % 100;
        return words[hundreds] + ' Hundred' + (remainder ? ' ' + numberToWords(remainder) : '');
    }
    if (number < 100000) {
        const thousands = Math.floor(number / 1000);
        const remainder = number % 1000;
        return numberToWords(thousands) + ' Thousand' + (remainder ? ' ' + numberToWords(remainder) : '');
    }
    
    return 'Amount too large';
}

function closeReceiptModal() {
    const modal = document.getElementById('receiptModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

function printCurrentReceipt() {
    const receiptContent = document.getElementById('receiptContent');
    if (receiptContent) {
        printElement('receiptContent');
    }
}

function printReceiptById(receiptId) {
    fetch(`api/receipts.php?action=details&id=${receiptId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                generateAndPrintReceipt(data.data);
            } else {
                showAlert('error', 'Failed to load receipt data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('error', 'Failed to load receipt data');
        });
}

function generateAndPrintReceipt(receipt) {
    const receiptHTML = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Fee Receipt - ${receipt.receipt_no}</title>
            <style>
                body { 
                    font-family: 'Arial', sans-serif; 
                    margin: 0; 
                    padding: 20px; 
                    font-size: 12px;
                    line-height: 1.4;
                }
                .receipt { 
                    max-width: 600px; 
                    margin: 0 auto; 
                    border: 2px solid #000; 
                    padding: 20px; 
                }
                .receipt-header { 
                    text-align: center; 
                    border-bottom: 2px solid #000; 
                    padding-bottom: 15px; 
                    margin-bottom: 20px; 
                }
                .receipt-header h2 { 
                    margin: 0 0 5px 0; 
                    font-size: 24px; 
                    font-weight: bold; 
                }
                .receipt-header h3 { 
                    margin: 10px 0 0 0; 
                    font-size: 18px; 
                    background: #f0f0f0; 
                    padding: 5px; 
                    border: 1px solid #000; 
                }
                .receipt-info { 
                    display: grid; 
                    grid-template-columns: 1fr 1fr; 
                    gap: 20px; 
                    margin-bottom: 20px; 
                }
                .receipt-fees table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    border: 1px solid #000; 
                    margin-bottom: 15px;
                }
                .receipt-fees th, .receipt-fees td { 
                    border: 1px solid #000; 
                    padding: 8px; 
                    text-align: left; 
                }
                .receipt-fees th { 
                    background: #f0f0f0; 
                    font-weight: bold; 
                }
                .receipt-fees tfoot tr { 
                    background: #f8f9fa; 
                    font-weight: bold; 
                }
                .receipt-total { 
                    margin: 15px 0; 
                    padding: 10px; 
                    background: #f8f9fa; 
                    border: 1px solid #ddd; 
                }
                .receipt-footer { 
                    text-align: center; 
                    margin-top: 20px; 
                    padding-top: 15px; 
                    border-top: 1px solid #000; 
                    font-size: 11px; 
                }
                @media print { 
                    body { margin: 0; padding: 10px; } 
                    .receipt { max-width: none; }
                }
            </style>
        </head>
        <body>
            <div class="receipt">
                ${generateReceiptContent(receipt)}
            </div>
        </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(receiptHTML);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
}

function downloadCurrentReceiptPDF() {
    showAlert('info', 'PDF download feature will be available soon. Please use print option for now.');
}

function downloadReceiptPDF(receiptId) {
    showAlert('info', 'PDF download feature will be available soon. Please use print option for now.');
}

// Add printElement function if not available in main.js
if (typeof printElement === 'undefined') {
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
                    body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
                    @media print { body { margin: 0; } }
                    .receipt-header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; }
                    .receipt-info { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px; }
                    .receipt-fees table { width: 100%; border-collapse: collapse; border: 1px solid #000; }
                    .receipt-fees th, .receipt-fees td { border: 1px solid #000; padding: 5px; }
                    .receipt-fees th { background: #f0f0f0; }
                    .receipt-total { margin: 15px 0; padding: 10px; background: #f8f9fa; }
                    .receipt-footer { text-align: center; margin-top: 20px; border-top: 1px solid #000; padding-top: 10px; font-size: 10px; }
                </style>
            </head>
            <body>
                ${element.innerHTML}
            </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
    }
}

// Make functions globally available
window.showReceiptModal = showReceiptModal;
window.viewReceiptDetails = viewReceiptDetails;
window.printReceiptById = printReceiptById;
window.closeReceiptModal = closeReceiptModal;
window.printCurrentReceipt = printCurrentReceipt;
window.downloadCurrentReceiptPDF = downloadCurrentReceiptPDF;
window.downloadReceiptPDF = downloadReceiptPDF;
