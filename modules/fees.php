<h2><i class="fas fa-money-bill"></i> Fee Management</h2>

<div class="form-section">
    <h3><i class="fas fa-cash-register"></i> Collect Fee Payment</h3>

    <!-- <form id="feeCollectionForm"> -->
    <form id="feeCollectionForm" onsubmit="return false;">
        <div class="form-row">
            <div class="form-group">
                <label for="feeClass"><i class="fas fa-chalkboard"></i> Select Class *</label>
                <select id="feeClass" name="feeClass" required onchange="loadSections()">
                    <option value="">Choose a class...</option>
                    <?php
                    $classes = getClassesList();
                    foreach ($classes as $class): ?>
                        <option value="<?php echo $class; ?>">Class <?php echo $class; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="feeSection"><i class="fas fa-layer-group"></i> Select Section *</label>
                <select id="feeSection" name="feeSection" required onchange="loadStudentsByClassSection()" disabled>
                    <option value="">Choose a section...</option>
                </select>
            </div>
            <div class="form-group">
                <label for="feeStudent"><i class="fas fa-user"></i> Select Student *</label>
                <select id="feeStudent" name="feeStudent" required onchange="loadStudentFeeDetails()" disabled>
                    <option value="">Choose a student...</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="feeMonth"><i class="fas fa-calendar"></i> Fee Month *</label>
                <select id="feeMonth" name="feeMonth" required onchange="checkExistingPayment()">
                    <?php foreach (getMonthList() as $month): ?>
                        <option value="<?php echo $month; ?>" <?php echo (date('F') === $month) ? 'selected' : ''; ?>>
                            <?php echo $month; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="feeYear"><i class="fas fa-calendar-alt"></i> Year *</label>
                <input type="number" id="feeYear" name="feeYear" value="<?php echo date('Y'); ?>" min="2020" max="2030"
                    required onchange="checkExistingPayment()">
            </div>
        </div>

        <!-- Student Details Display -->
        <div id="studentDetailsDisplay" style="display: none;">
            <div class="form-section" style="background: #e8f5e8;">
                <h4><i class="fas fa-user-check"></i> Student Information</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Student Name</label>
                        <input type="text" id="displayStudentName" readonly style="background: #f8f9fa;">
                    </div>
                    <div class="form-group">
                        <label>Class & Section</label>
                        <input type="text" id="displayClassSection" readonly style="background: #f8f9fa;">
                    </div>
                    <div class="form-group">
                        <label>Father's Name</label>
                        <input type="text" id="displayFatherName" readonly style="background: #f8f9fa;">
                    </div>
                </div>
            </div>
        </div>

        <!-- Fee Structure -->
        <div class="form-row">
            <div class="form-group">
                <label for="tuitionFee"><i class="fas fa-book"></i> Tuition Fee</label>
                <input type="number" id="tuitionFee" name="tuitionFee" step="0.01" min="0" onchange="calculateTotal()"
                    value="0">
            </div>
            <div class="form-group">
                <label for="transportFee"><i class="fas fa-bus"></i> Transport Fee</label>
                <input type="number" id="transportFee" name="transportFee" step="0.01" min="0"
                    onchange="calculateTotal()" value="0">
            </div>
            <div class="form-group">
                <label for="examFee"><i class="fas fa-clipboard-check"></i> Exam Fee</label>
                <input type="number" id="examFee" name="examFee" step="0.01" min="0" onchange="calculateTotal()"
                    value="0">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="libraryFee"><i class="fas fa-book-open"></i> Library Fee</label>
                <input type="number" id="libraryFee" name="libraryFee" step="0.01" min="0" onchange="calculateTotal()"
                    value="0">
            </div>
            <div class="form-group">
                <label for="otherFee"><i class="fas fa-plus"></i> Other Fee</label>
                <input type="number" id="otherFee" name="otherFee" step="0.01" min="0" onchange="calculateTotal()"
                    value="0">
            </div>
            <div class="form-group">
                <label for="totalAmount"><i class="fas fa-calculator"></i> Total Amount *</label>
                <input type="number" id="totalAmount" name="totalAmount" step="0.01" readonly
                    style="background: #fff3cd; font-weight: bold; font-size: 18px;">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="paymentDate"><i class="fas fa-calendar-day"></i> Payment Date *</label>
                <input type="date" id="paymentDate" name="paymentDate" required value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
                <label for="paymentMethod"><i class="fas fa-credit-card"></i> Payment Method</label>
                <select id="paymentMethod" name="paymentMethod">
                    <option value="Cash">Cash</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Online">Online Payment</option>
                    <option value="Cheque">Cheque</option>
                </select>
            </div>
            <div class="form-group">
                <label for="remarks"><i class="fas fa-sticky-note"></i> Remarks</label>
                <input type="text" id="remarks" name="remarks" placeholder="Optional remarks or notes">
            </div>
        </div>

        <!-- Payment Confirmation -->
        <div id="paymentSummary" style="display: none; margin: 20px 0;">
            <div class="form-section" style="background: #fff3cd;">
                <h4><i class="fas fa-info-circle"></i> Payment Summary</h4>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span>Total Amount:</span>
                    <strong id="summaryAmount">₹0.00</strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                    <span>Amount in Words:</span>
                    <strong id="summaryAmountWords">Zero Rupees Only</strong>
                </div>
            </div>
        </div>

        <div style="margin-top: 20px;">
            <!-- <button type="submit" class="btn btn-success">
                <i class="fas fa-money-check"></i> Collect Fee & Generate Receipt
            </button> -->
            <button type="button" class="btn btn-success" onclick="collectFee(); return false;">
                <i class="fas fa-money-check"></i> Collect Fee & Generate Receipt
            </button>
            <button type="button" class="btn btn-secondary" onclick="resetFeeForm()">
                <i class="fas fa-undo"></i> Reset Form
            </button>
            <button type="button" class="btn btn-warning" onclick="loadFeeStructure()">
                <i class="fas fa-sync"></i> Load Default Fees
            </button>
        </div>
    </form>
</div>

<h3 style="margin-top: 40px;"><i class="fas fa-history"></i> Fee Collection History</h3>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div class="search-box">
        <input type="text" id="feeHistorySearch" placeholder="Search by student name, receipt no..."
            onkeyup="debounce(searchFeeHistory, 300)()">
    </div>
    <div>
        <select id="monthFilter" onchange="filterFeeHistory()">
            <option value="">All Months</option>
            <?php foreach (getMonthList() as $month): ?>
                <option value="<?php echo $month; ?>"><?php echo $month; ?></option>
            <?php endforeach; ?>
        </select>
        <select id="yearFilter" onchange="filterFeeHistory()" style="margin-left: 10px;">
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
        <tbody id="feeHistoryTableBody">
            <tr>
                <td colspan="7" style="text-align: center; padding: 40px;">
                    <div class="loading"></div>
                    <div style="margin-top: 10px;">Loading fee records...</div>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<!-- Pagination for Fee History -->
<div class="pagination" id="feeHistoryPagination" style="display: none;">
    <button class="btn btn-sm" onclick="loadFeeHistory(currentFeeHistoryPage - 1)" id="feeHistoryPrevBtn">
        <i class="fas fa-chevron-left"></i> Previous
    </button>
    <span id="feeHistoryPageInfo" style="margin: 0 15px; font-weight: 600;"></span>
    <button class="btn btn-sm" onclick="loadFeeHistory(currentFeeHistoryPage + 1)" id="feeHistoryNextBtn">
        Next <i class="fas fa-chevron-right"></i>
    </button>
</div>


