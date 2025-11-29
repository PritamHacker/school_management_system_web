<h2><i class="fas fa-receipt"></i> Receipt Management</h2>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <div class="search-box">
        <input type="text" id="receiptSearch" placeholder="Search by receipt number, student name..." 
               onkeyup="debounce(searchReceipts, 300)()">
    </div>
    <div>
        <select id="receiptMonthFilter" onchange="filterReceipts()">
            <option value="">All Months</option>
            <?php foreach (getMonthList() as $month): ?>
                <option value="<?php echo $month; ?>"><?php echo $month; ?></option>
            <?php endforeach; ?>
        </select>
        <select id="receiptYearFilter" onchange="filterReceipts()" style="margin-left: 10px;">
            <option value="">All Years</option>
            <option value="2025">2025</option>
            <option value="2024">2024</option>
            <option value="2023">2023</option>
        </select>
    </div>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Receipt No.</th>
                <th>Student Details</th>
                <th>Period</th>
                <th>Amount</th>
                <th>Payment Date</th>
                <th>Method</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="receiptsTableBody">
            <tr>
                <td colspan="7" style="text-align: center; padding: 40px;">
                    <div class="loading"></div>
                    <div style="margin-top: 10px;">Loading receipts...</div>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<div class="pagination" id="receiptsPagination" style="display: none;">
    <button class="btn btn-sm" onclick="loadReceipts(currentReceiptsPage - 1)" id="receiptsPrevBtn">
        <i class="fas fa-chevron-left"></i> Previous
    </button>
    <span id="receiptsPageInfo" style="margin: 0 15px; font-weight: 600;"></span>
    <button class="btn btn-sm" onclick="loadReceipts(currentReceiptsPage + 1)" id="receiptsNextBtn">
        Next <i class="fas fa-chevron-right"></i>
    </button>
</div>

<!-- Receipt Modal -->
<div id="receiptModal" class="modal" style="display: none;">
    <div class="modal-content receipt-modal">
        <div class="modal-header">
            <h3><i class="fas fa-receipt"></i> Fee Receipt</h3>
            <span class="close" onclick="closeReceiptModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="receiptContent" class="receipt-content">
                <!-- Receipt content will be loaded here -->
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" onclick="printReceipt()">
                <i class="fas fa-print"></i> Print Receipt
            </button>
            <button class="btn btn-secondary" onclick="closeReceiptModal()">
                <i class="fas fa-times"></i> Close
            </button>
        </div>
    </div>
</div>
