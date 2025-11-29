<h2><i class="fas fa-users"></i> Student Management</h2>

<!-- <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <button class="btn" onclick="showStudentForm()">
        <i class="fas fa-user-plus"></i> Add New Student
    </button>
    <div class="search-box">
        <input type="text" id="studentSearch" placeholder="Search students by name, roll number, or class..."
            onkeyup="debounce(searchStudents, 300)()" style="max-width: 400px;">
    </div>
</div> -->



<!-- Student Form (Hidden by default) -->
<div id="studentFormContainer" style="display: none; margin-bottom: 30px;">
    <div class="form-section">
        <h3 id="formTitle"><i class="fas fa-user-edit"></i> Add New Student</h3>
        <form id="studentForm">
            <input type="hidden" id="studentId" name="studentId">

            <div class="form-row">
                <div class="form-group">
                    <label for="rollNumber"><i class="fas fa-id-card"></i> Roll Number *</label>
                    <input type="text" id="rollNumber" name="rollNumber" required>
                </div>
                <div class="form-group">
                    <label for="studentName"><i class="fas fa-user"></i> Full Name *</label>
                    <input type="text" id="studentName" name="studentName" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="session"><i class="fas fa-calendar-alt"></i> Academic Session *</label>
                    <select id="session" name="session" required>
                        <option value="">Select Session</option>
                        <option value="2024-25">2024-25</option>
                        <option value="2025-26">2025-26</option>
                        <option value="2026-27">2026-27</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="class"><i class="fas fa-chalkboard"></i> Class *</label>
                    <select id="class" name="class" required onchange="updateFeeStructure()">
                        <option value="">Select Class</option>
                        <?php foreach (getClassList() as $value => $label): ?>
                            <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="section"><i class="fas fa-layer-group"></i> Section *</label>
                    <select id="section" name="section" required>
                        <option value="">Select Section</option>
                        <?php foreach (getSectionList() as $section): ?>
                            <option value="<?php echo $section; ?>"><?php echo $section; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="fatherName"><i class="fas fa-male"></i> Father's Name *</label>
                    <input type="text" id="fatherName" name="fatherName" required>
                </div>
                <div class="form-group">
                    <label for="motherName"><i class="fas fa-female"></i> Mother's Name</label>
                    <input type="text" id="motherName" name="motherName">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="phone"><i class="fas fa-phone"></i> Phone Number *</label>
                    <input type="tel" id="phone" name="phone" required pattern="[0-9]{10}"
                        title="Please enter a valid 10-digit phone number">
                </div>
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email">
                </div>
            </div>

            <div class="form-group">
                <label for="address"><i class="fas fa-home"></i> Address</label>
                <textarea id="address" name="address" rows="3" placeholder="Enter complete address"></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="dateOfBirth"><i class="fas fa-birthday-cake"></i> Date of Birth</label>
                    <input type="date" id="dateOfBirth" name="dateOfBirth">
                </div>
                <div class="form-group">
                    <label for="admissionDate"><i class="fas fa-calendar-plus"></i> Admission Date *</label>
                    <input type="date" id="admissionDate" name="admissionDate" required>
                </div>
            </div>

            <div id="feeStructureDisplay" class="form-section" style="display: none;">
                <h4><i class="fas fa-money-bill"></i> Monthly Fee Structure</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Tuition Fee</label>
                        <input type="text" id="displayTuitionFee" readonly style="background: #f8f9fa;">
                    </div>
                    <div class="form-group">
                        <label>Transport Fee</label>
                        <input type="text" id="displayTransportFee" readonly style="background: #f8f9fa;">
                    </div>
                    <div class="form-group">
                        <label>Total Monthly Fee</label>
                        <input type="text" id="displayTotalFee" readonly
                            style="background: #f8f9fa; font-weight: bold;">
                    </div>
                </div>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" class="btn">
                    <i class="fas fa-save"></i> <span id="submitButtonText">Save Student</span>
                </button>
                <button type="button" class="btn btn-secondary" onclick="hideStudentForm()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <button class="btn" onclick="showStudentForm()">
        <i class="fas fa-user-plus"></i> Add New Student
    </button>
    <div id="bulkActionsContainer" style="display: none;">
        <button class="btn btn-warning" onclick="showBulkClassUpdateModal()">
            <i class="fas fa-users-cog"></i> Update Class (<span id="selectedCount">0</span> selected)
        </button>
        <button class="btn btn-secondary" onclick="clearSelection()">
            <i class="fas fa-times"></i> Clear Selection
        </button>
    </div>
    <div style="display: flex; gap: 10px; align-items: center;">
        <select id="filterSession" onchange="loadStudents(1)" style="padding: 8px;">
            <option value="">All Sessions</option>
            <option value="2024-25">2024-25</option>
            <option value="2025-26">2025-26</option>
            <option value="2026-27">2026-27</option>
        </select>
        <select id="filterClass" onchange="loadStudents(1)" style="padding: 8px;">
            <option value="">All Classes</option>
            <?php foreach (getClassList() as $value => $label): ?>
                <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" id="studentSearch" placeholder="Search students..." onkeyup="debounce(searchStudents, 300)()"
            style="max-width: 300px; padding: 8px;">
    </div>
</div>

<!-- <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
    <div style="display: flex; gap: 10px;">
        <button class="btn" onclick="showStudentForm()">
            <i class="fas fa-user-plus"></i> Add New Student
        </button>
        <div id="bulkActionsContainer" style="display: none;">
            <button class="btn btn-warning" onclick="showBulkClassUpdateModal()">
                <i class="fas fa-users-cog"></i> Update Class (<span id="selectedCount">0</span> selected)
            </button>
            <button class="btn btn-secondary" onclick="clearSelection()">
                <i class="fas fa-times"></i> Clear Selection
            </button>
        </div>
    </div> -->


    <!-- Students List -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>
                        <input type="checkbox" id="selectAllStudents" onchange="toggleAllStudents(this)">
                    </th>
                    <th>Roll No.</th>
                    <th>Name</th>
                    <th>Class & Section</th>
                    <th>Father's Name</th>
                    <th>Session</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="studentsTableBody">
                <tr>
                    <td colspan="7" style="text-align: center; padding: 40px;">
                        <div class="loading"></div>
                        <div style="margin-top: 10px;">Loading students...</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="pagination" id="studentsPagination" style="display: none;">
        <button class="btn btn-sm" onclick="loadStudents(currentStudentsPage - 1)" id="prevBtn">
            <i class="fas fa-chevron-left"></i> Previous
        </button>
        <span id="pageInfo" style="margin: 0 15px; font-weight: 600;"></span>
        <button class="btn btn-sm" onclick="loadStudents(currentStudentsPage + 1)" id="nextBtn">
            Next <i class="fas fa-chevron-right"></i>
        </button>
    </div>