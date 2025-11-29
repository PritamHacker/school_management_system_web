// Students Management JavaScript

let currentStudentsPage = 1;
let totalStudentsPages = 1;
let studentsPerPage = 10;
let studentsSearchTimeout;

// // Initialize students module
// document.addEventListener('DOMContentLoaded', function() {
//     if (currentTab === 'students') {
//         initializeStudentsModule();
//     }
// });

// function initializeStudentsModule() {
//     loadStudents();

//     // Set today's date as default admission date
//     const admissionDateField = document.getElementById('admissionDate');
//     if (admissionDateField) {
//         admissionDateField.value = new Date().toISOString().split('T')[0];
//     }

//     // Form submission
//     const studentForm = document.getElementById('studentForm');
//     if (studentForm) {
//         studentForm.addEventListener('submit', function(e) {
//             e.preventDefault();
//             saveStudent();
//         });
//     }
// }

// Initialize students module
document.addEventListener("DOMContentLoaded", function () {
  loadStudents();

  // Set today's date as default admission date
  document.getElementById("admissionDate").value = new Date()
    .toISOString()
    .split("T")[0];

  // Form submission
  document
    .getElementById("studentForm")
    .addEventListener("submit", function (e) {
      e.preventDefault();
      saveStudent();
    });
});

function showStudentForm() {
  const container = document.getElementById("studentFormContainer");
  const form = document.getElementById("studentForm");

  if (container && form) {
    container.style.display = "block";
    form.reset();
    document.getElementById("studentId").value = "";
    document.getElementById("formTitle").innerHTML =
      '<i class="fas fa-user-plus"></i> Add New Student';
    document.getElementById("submitButtonText").textContent = "Save Student";
    document.getElementById("feeStructureDisplay").style.display = "none";
    document.getElementById("admissionDate").value = new Date()
      .toISOString()
      .split("T")[0];

    // Scroll to form
    container.scrollIntoView({ behavior: "smooth" });
  }
}

function hideStudentForm() {
  const container = document.getElementById("studentFormContainer");
  if (container) {
    container.style.display = "none";
  }
}

function editStudent(id) {
  fetch(`api/students.php?action=get&id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        const student = data.data;

        // Populate form
        document.getElementById("studentId").value = student.id;
        document.getElementById("rollNumber").value = student.roll_number;
        document.getElementById("studentName").value = student.student_name;
        document.getElementById("session").value = student.session;
        document.getElementById("class").value = student.class;
        document.getElementById("section").value = student.section;
        document.getElementById("fatherName").value = student.father_name;
        document.getElementById("motherName").value = student.mother_name || "";
        document.getElementById("phone").value = student.phone;
        document.getElementById("email").value = student.email || "";
        document.getElementById("address").value = student.address || "";
        document.getElementById("dateOfBirth").value =
          student.date_of_birth || "";
        document.getElementById("admissionDate").value = student.admission_date;

        // Update form title
        document.getElementById("formTitle").innerHTML =
          '<i class="fas fa-user-edit"></i> Edit Student';
        document.getElementById("submitButtonText").textContent =
          "Update Student";

        // Show form
        document.getElementById("studentFormContainer").style.display = "block";

        // Update fee structure display
        updateFeeStructure();

        // Scroll to form
        document
          .getElementById("studentFormContainer")
          .scrollIntoView({ behavior: "smooth" });
      } else {
        showAlert("error", data.message);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to load student data");
    });
}

function deleteStudent(id, name) {
  if (
    confirm(
      `Are you sure you want to delete student "${name}"?\n\nThis will also delete all fee records for this student.`
    )
  ) {
    fetch("api/students.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        action: "delete",
        id: id,
      }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          showAlert("success", "Student deleted successfully");
          loadStudents();
        } else {
          showAlert("error", data.message);
        }
      })
      .catch((error) => {
        console.error("Error:", error);
        showAlert("error", "Failed to delete student");
      });
  }
}

function saveStudent() {
  const form = document.getElementById("studentForm");
  if (!validateForm("studentForm")) {
    return;
  }

  const formData = new FormData(form);
  const studentData = Object.fromEntries(formData.entries());

  const action = studentData.studentId ? "update" : "create";
  studentData.action = action;

  // Show loading
  const submitButton = form.querySelector('button[type="submit"]');
  const originalText = submitButton.innerHTML;
  submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
  submitButton.disabled = true;

  fetch("api/students.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(studentData),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        showAlert("success", data.message);
        hideStudentForm();
        loadStudents();
      } else {
        showAlert("error", data.message);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to save student");
    })
    .finally(() => {
      submitButton.innerHTML = originalText;
      submitButton.disabled = false;
    });
}

// function loadStudents(page = 1) {
//   currentStudentsPage = page;
//   const search = document.getElementById("studentSearch")?.value || "";

//   // Show loading
//   const tableBody = document.getElementById("studentsTableBody");
//   if (tableBody) {
//     tableBody.innerHTML = `
//             <tr>
//                 <td colspan="7" style="text-align: center; padding: 40px;">
//                     <div class="loading"></div>
//                     <div style="margin-top: 10px;">Loading students...</div>
//                 </td>
//             </tr>
//         `;
//   }

//   fetch(
//     `api/students.php?action=list&page=${page}&limit=${studentsPerPage}&search=${encodeURIComponent(
//       search
//     )}`
//   )
function loadStudents(page = 1) {
  currentStudentsPage = page;
  const search = document.getElementById("studentSearch")?.value || "";
  const session = document.getElementById("filterSession")?.value || "";
  const filterClass = document.getElementById("filterClass")?.value || "";

  let url = `api/students.php?action=list&page=${page}&limit=${studentsPerPage}&search=${encodeURIComponent(
    search
  )}`;
  if (session) url += `&session=${encodeURIComponent(session)}`;
  if (filterClass) url += `&class=${encodeURIComponent(filterClass)}`;

  fetch(url)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        displayStudents(data.data.students);
        updateStudentsPagination(data.data);
      } else {
        showAlert("error", data.message);
        displayStudents([]);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to load students");
      displayStudents([]);
    });
}

function displayStudents(students) {
  const tableBody = document.getElementById("studentsTableBody");
  if (!tableBody) return;

  if (students.length === 0) {
    tableBody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; color: #7f8c8d; padding: 40px;">
                    <div class="empty-state">
                        <i class="fas fa-users"></i>
                        <h3>No Students Found</h3>
                        <p>No students match your search criteria</p>
                    </div>
                </td>
            </tr>
        `;
    return;
  }

  tableBody.innerHTML = students
    .map(
      (student) => `
        <tr>
            <td>
                <input type="checkbox" class="student-checkbox" value="${
                  student.id
                }" 
                       onchange="toggleStudentSelection(${student.id}, this)">
            </td>
            <td>${student.roll_number}</td>
            <td>
                <strong>${student.student_name}</strong>
                <br>
                <small style="color: #7f8c8d;">Admission: ${formatDate(
                  student.admission_date
                )}</small>
            </td>
            <td>Class ${student.class} - ${student.section}</td>
            <td>${student.father_name}</td>
            <td>${student.session}</td>
            <td>${student.phone}</td>
            <td>
                <span class="badge ${
                  student.status === "active"
                    ? "badge-success"
                    : "badge-secondary"
                }">
                    ${student.status}
                </span>
            </td>
            <td>
                <button class="btn btn-sm btn-info" onclick="editStudent(${
                  student.id
                })" title="Edit Student">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="btn btn-sm btn-warning" onclick="viewStudentDetails(${
                  student.id
                })" title="View Details">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="btn btn-sm btn-secondary" onclick="deleteStudent(${
                  student.id
                }, '${student.student_name}')" title="Delete Student">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `
    )
    .join("");
}

function updateStudentsPagination(data) {
  totalStudentsPages = data.totalPages;

  const pagination = document.getElementById("studentsPagination");
  const prevBtn = document.getElementById("prevBtn");
  const nextBtn = document.getElementById("nextBtn");
  const pageInfo = document.getElementById("pageInfo");

  if (pagination) {
    if (totalStudentsPages > 1) {
      pagination.style.display = "flex";

      if (prevBtn) {
        prevBtn.disabled = currentStudentsPage <= 1;
      }

      if (nextBtn) {
        nextBtn.disabled = currentStudentsPage >= totalStudentsPages;
      }

      if (pageInfo) {
        pageInfo.textContent = `Page ${currentStudentsPage} of ${totalStudentsPages} (${data.totalRecords} total)`;
      }
    } else {
      pagination.style.display = "none";
    }
  }
}

function searchStudents() {
  clearTimeout(studentsSearchTimeout);
  studentsSearchTimeout = setTimeout(() => {
    loadStudents(1);
  }, 300);
}

function updateFeeStructure() {
  const classSelect = document.getElementById("class");
  const feeDisplay = document.getElementById("feeStructureDisplay");

  if (!classSelect || !feeDisplay || !classSelect.value) {
    if (feeDisplay) feeDisplay.style.display = "none";
    return;
  }

  fetch(`api/fees.php?action=structure&class=${classSelect.value}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success && data.data) {
        const fees = data.data;
        document.getElementById("displayTuitionFee").value = formatCurrency(
          fees.tuition_fee
        );
        document.getElementById("displayTransportFee").value = formatCurrency(
          fees.transport_fee
        );
        document.getElementById("displayTotalFee").value = formatCurrency(
          fees.total_fee
        );
        feeDisplay.style.display = "block";
      } else {
        feeDisplay.style.display = "none";
      }
    })
    .catch((error) => {
      console.error("Error loading fee structure:", error);
      feeDisplay.style.display = "none";
    });
}

function viewStudentDetails(id) {
  fetch(`api/students.php?action=get&id=${id}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        showStudentDetailsModal(data.data);
      } else {
        showAlert("error", data.message);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to load student details");
    });
}

function showStudentDetailsModal(student) {
  const modal = document.createElement("div");
  modal.className = "modal";
  modal.style.display = "flex";
  modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user"></i> Student Details</h3>
                <span class="close" onclick="this.closest('.modal').remove()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label><strong>Roll Number:</strong></label>
                        <p>${student.roll_number}</p>
                    </div>
                    <div class="form-group">
                        <label><strong>Student Name:</strong></label>
                        <p>${student.student_name}</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><strong>Class & Section:</strong></label>
                        <p>Class ${student.class} - ${student.section}</p>
                    </div>
                    <div class="form-group">
                        <label><strong>Status:</strong></label>
                        <p><span class="badge ${
                          student.status === "active"
                            ? "badge-success"
                            : "badge-secondary"
                        }">${student.status}</span></p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><strong>Father's Name:</strong></label>
                        <p>${student.father_name}</p>
                    </div>
                    <div class="form-group">
                        <label><strong>Mother's Name:</strong></label>
                        <p>${student.mother_name || "Not provided"}</p>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><strong>Phone:</strong></label>
                        <p>${student.phone}</p>
                    </div>
                    <div class="form-group">
                        <label><strong>Email:</strong></label>
                        <p>${student.email || "Not provided"}</p>
                    </div>
                </div>
                <div class="form-group">
                    <label><strong>Address:</strong></label>
                    <p>${student.address || "Not provided"}</p>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label><strong>Date of Birth:</strong></label>
                        <p>${
                          student.date_of_birth
                            ? formatDate(student.date_of_birth)
                            : "Not provided"
                        }</p>
                    </div>
                    <div class="form-group">
                        <label><strong>Admission Date:</strong></label>
                        <p>${formatDate(student.admission_date)}</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="editStudent(${
                  student.id
                }); this.closest('.modal').remove();">
                    <i class="fas fa-edit"></i> Edit Student
                </button>
                <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    `;

  document.body.appendChild(modal);
}

// Badge styles for status
const style = document.createElement("style");
style.textContent = `
    .badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }
    .badge-success {
        background: #d4edda;
        color: #155724;
    }
    .badge-secondary {
        background: #e2e3e5;
        color: #383d41;
    }
`;
document.head.appendChild(style);

// ------------------------------ New Code bulk student class change -------------------------------

let selectedStudents = new Set();

function toggleStudentSelection(studentId, checkbox) {
  if (checkbox.checked) {
    selectedStudents.add(studentId);
  } else {
    selectedStudents.delete(studentId);
  }

  updateBulkActionButtons();
}

function toggleAllStudents(checkbox) {
  const studentCheckboxes = document.querySelectorAll(".student-checkbox");
  selectedStudents.clear();

  studentCheckboxes.forEach((cb) => {
    cb.checked = checkbox.checked;
    if (checkbox.checked) {
      selectedStudents.add(parseInt(cb.value));
    }
  });

  updateBulkActionButtons();
}

function updateBulkActionButtons() {
  const bulkActions = document.getElementById("bulkActionsContainer");
  const selectedCount = document.getElementById("selectedCount");

  if (selectedStudents.size > 0) {
    bulkActions.style.display = "block";
    selectedCount.textContent = selectedStudents.size;
  } else {
    bulkActions.style.display = "none";
  }
}

function showBulkClassUpdateModal() {
  if (selectedStudents.size === 0) {
    showAlert("warning", "Please select students first");
    return;
  }

  const modal = document.createElement("div");
  modal.className = "modal";
  modal.style.display = "flex";
  modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-users-cog"></i> Update Class for ${selectedStudents.size} Students</h3>
                <span class="close" onclick="this.closest('.modal').remove()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="bulkUpdateForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="bulkNewClass"><i class="fas fa-chalkboard"></i> New Class *</label>
                            <select id="bulkNewClass" name="newClass" required>
    <option value="">Select Class</option>
    <option value="1">Class 1</option>
    <option value="2">Class 2</option>
    <option value="3">Class 3</option>
    <option value="4">Class 4</option>
    <option value="5">Class 5</option>
    <option value="6">Class 6</option>
    <option value="7">Class 7</option>
    <option value="8">Class 8</option>
    <option value="9">Class 9</option>
    <option value="10">Class 10</option>
    <option value="11">Class 11</option>
    <option value="12">Class 12</option>
</select>
                        </div>
                        <div class="form-group">
                            <label for="bulkNewSection"><i class="fas fa-layer-group"></i> New Section *</label>
                            <select id="bulkNewSection" name="newSection" required>
    <option value="">Select Section</option>
    <option value="A">A</option>
    <option value="B">B</option>
    <option value="C">C</option>
    <option value="D">D</option>
</select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="bulkNewSession"><i class="fas fa-calendar-alt"></i> Update Session (Optional)</label>
                        <select id="bulkNewSession" name="newSession">
                            <option value="">Keep Current Session</option>
                            <option value="2024-25">2024-25</option>
                            <option value="2025-26">2025-26</option>
                            <option value="2026-27">2026-27</option>
                        </select>
                        <small style="color: #666;">Leave blank to keep existing session for each student</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="processBulkClassUpdate()">
                    <i class="fas fa-save"></i> Update Students
                </button>
                <button class="btn btn-secondary" onclick="this.closest('.modal').remove()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </div>
        </div>
    `;

  document.body.appendChild(modal);
}

function processBulkClassUpdate() {
  const form = document.getElementById("bulkUpdateForm");
  const formData = new FormData(form);

  if (!form.newClass.value || !form.newSection.value) {
    showAlert("error", "Please select class and section");
    return;
  }

  const requestData = {
    action: "bulkUpdateClass",
    studentIds: Array.from(selectedStudents),
    newClass: formData.get("newClass"),
    newSection: formData.get("newSection"),
    newSession: formData.get("newSession") || null,
  };

  fetch("api/students.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(requestData),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        showAlert("success", data.message);
        selectedStudents.clear();
        document.querySelector(".modal").remove();
        loadStudents();
      } else {
        showAlert("error", data.message);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to update students");
    });
}

function clearSelection() {
  selectedStudents.clear();
  document
    .querySelectorAll(".student-checkbox, #selectAllStudents")
    .forEach((cb) => (cb.checked = false));
  updateBulkActionButtons();
}
