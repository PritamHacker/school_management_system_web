// Fee Management JavaScript

let currentFeeHistoryPage = 1;
let totalFeeHistoryPages = 1;
let feeHistoryPerPage = 5;
let feeSearchTimeout;

// Initialize fee management module
document.addEventListener("DOMContentLoaded", function () {
  if (currentTab === "fees") {
    initializeFeesModule();
  }
});

// function initializeFeesModule() {
//     loadFeeHistory();

//     // Form submission
//     const feeForm = document.getElementById('feeCollectionForm');
//     if (feeForm) {
//         feeForm.addEventListener('submit', function(e) {
//             e.preventDefault();
//             collectFee();
//         });
//     }

//     // Set today's date as default payment date
//     const paymentDateField = document.getElementById('paymentDate');
//     if (paymentDateField) {
//         paymentDateField.value = new Date().toISOString().split('T')[0];
//     }
// }

function initializeFeesModule() {
  loadFeeHistory();

  // CRITICAL FIX: Ensure form handler is properly attached
  const feeForm = document.getElementById("feeCollectionForm");
  if (feeForm) {
    // Remove any existing event listeners to prevent duplicates
    const newForm = feeForm.cloneNode(true);
    feeForm.parentNode.replaceChild(newForm, feeForm);

    // Add the submit event listener to the new form
    newForm.addEventListener("submit", function (e) {
      e.preventDefault();
      e.stopPropagation();
      collectFee();
      return false;
    });
  }

  // Set today's date as default payment date
  const paymentDateField = document.getElementById("paymentDate");
  if (paymentDateField && !paymentDateField.value) {
    paymentDateField.value = new Date().toISOString().split("T")[0];
  }
}

function loadSections() {
  const classSelect = document.getElementById("feeClass");
  const sectionSelect = document.getElementById("feeSection");
  const studentSelect = document.getElementById("feeStudent");

  if (!classSelect.value) {
    sectionSelect.disabled = true;
    studentSelect.disabled = true;
    sectionSelect.innerHTML = '<option value="">Choose a section...</option>';
    studentSelect.innerHTML = '<option value="">Choose a student...</option>';
    return;
  }

  fetch(`api/students.php?action=sections&class=${classSelect.value}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        sectionSelect.innerHTML =
          '<option value="">Choose a section...</option>';
        data.data.forEach((section) => {
          sectionSelect.innerHTML += `<option value="${section}">${section}</option>`;
        });
        sectionSelect.disabled = false;
        studentSelect.disabled = true;
        studentSelect.innerHTML =
          '<option value="">Choose a student...</option>';
      } else {
        showAlert("error", "Failed to load sections");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to load sections");
    });
}

function loadStudentsByClassSection() {
  const classSelect = document.getElementById("feeClass");
  const sectionSelect = document.getElementById("feeSection");
  const studentSelect = document.getElementById("feeStudent");

  if (!classSelect.value || !sectionSelect.value) {
    studentSelect.disabled = true;
    studentSelect.innerHTML = '<option value="">Choose a student...</option>';
    return;
  }

  fetch(
    `api/students.php?action=byClassSection&class=${classSelect.value}&section=${sectionSelect.value}`
  )
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        studentSelect.innerHTML =
          '<option value="">Choose a student...</option>';
        data.data.forEach((student) => {
          studentSelect.innerHTML += `<option value="${student.id}">${student.roll_number} - ${student.student_name}</option>`;
        });
        studentSelect.disabled = false;
      } else {
        showAlert("error", "Failed to load students");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to load students");
    });
}

function loadStudentFeeDetails() {
  const studentSelect = document.getElementById("feeStudent");
  const studentDetailsDisplay = document.getElementById(
    "studentDetailsDisplay"
  );

  if (!studentSelect.value) {
    studentDetailsDisplay.style.display = "none";
    return;
  }

  fetch(`api/students.php?action=get&id=${studentSelect.value}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        const student = data.data;
        document.getElementById("displayStudentName").value =
          student.student_name;
        document.getElementById(
          "displayClassSection"
        ).value = `Class ${student.class} - ${student.section}`;
        document.getElementById("displayFatherName").value =
          student.father_name;
        studentDetailsDisplay.style.display = "block";

        // Load fee structure for the class
        loadFeeStructure();
        checkExistingPayment();
      } else {
        showAlert("error", "Failed to load student details");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to load student details");
    });
}

function loadFeeStructure() {
  const classSelect = document.getElementById("feeClass");

  if (!classSelect.value) return;

  fetch(`api/fees.php?action=structure&class=${classSelect.value}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success && data.data) {
        const fees = data.data;
        document.getElementById("tuitionFee").value = fees.tuition_fee;
        document.getElementById("transportFee").value = fees.transport_fee;
        document.getElementById("examFee").value = fees.exam_fee;
        document.getElementById("libraryFee").value = fees.library_fee;
        document.getElementById("otherFee").value = fees.other_fee;
        calculateTotal();
      }
    })
    .catch((error) => {
      console.error("Error loading fee structure:", error);
    });
}

function calculateTotal() {
  const tuition = parseFloat(document.getElementById("tuitionFee").value) || 0;
  const transport =
    parseFloat(document.getElementById("transportFee").value) || 0;
  const exam = parseFloat(document.getElementById("examFee").value) || 0;
  const library = parseFloat(document.getElementById("libraryFee").value) || 0;
  const other = parseFloat(document.getElementById("otherFee").value) || 0;

  const total = tuition + transport + exam + library + other;
  document.getElementById("totalAmount").value = total.toFixed(2);

  // Update payment summary
  updatePaymentSummary(total);
}

function updatePaymentSummary(amount) {
  const summaryDiv = document.getElementById("paymentSummary");
  const summaryAmount = document.getElementById("summaryAmount");
  const summaryWords = document.getElementById("summaryAmountWords");

  if (amount > 0) {
    summaryAmount.textContent = formatCurrency(amount);
    summaryWords.textContent =
      numberToWords(Math.floor(amount)) + " Rupees Only";
    summaryDiv.style.display = "block";
  } else {
    summaryDiv.style.display = "none";
  }
}

function numberToWords(number) {
  const words = {
    0: "Zero",
    1: "One",
    2: "Two",
    3: "Three",
    4: "Four",
    5: "Five",
    6: "Six",
    7: "Seven",
    8: "Eight",
    9: "Nine",
    10: "Ten",
    11: "Eleven",
    12: "Twelve",
    13: "Thirteen",
    14: "Fourteen",
    15: "Fifteen",
    16: "Sixteen",
    17: "Seventeen",
    18: "Eighteen",
    19: "Nineteen",
    20: "Twenty",
    30: "Thirty",
    40: "Forty",
    50: "Fifty",
    60: "Sixty",
    70: "Seventy",
    80: "Eighty",
    90: "Ninety",
  };

  if (number < 21) return words[number];
  if (number < 100) {
    const tens = Math.floor(number / 10) * 10;
    const units = number % 10;
    return words[tens] + (units ? " " + words[units] : "");
  }
  if (number < 1000) {
    const hundreds = Math.floor(number / 100);
    const remainder = number % 100;
    return (
      words[hundreds] +
      " Hundred" +
      (remainder ? " " + numberToWords(remainder) : "")
    );
  }
  if (number < 100000) {
    const thousands = Math.floor(number / 1000);
    const remainder = number % 1000;
    return (
      numberToWords(thousands) +
      " Thousand" +
      (remainder ? " " + numberToWords(remainder) : "")
    );
  }

  return "Amount too large";
}

function checkExistingPayment() {
  const studentId = document.getElementById("feeStudent").value;
  const month = document.getElementById("feeMonth").value;
  const year = document.getElementById("feeYear").value;

  if (!studentId || !month || !year) return;

  fetch(
    `api/fees.php?action=checkPayment&studentId=${studentId}&month=${month}&year=${year}`
  )
    .then((response) => response.json())
    .then((data) => {
      if (data.success && data.data.alreadyPaid) {
        showAlert(
          "warning",
          `Fee for ${month} ${year} has already been paid by this student.`
        );
      }
    })
    .catch((error) => {
      console.error("Error checking payment:", error);
    });
}

function collectFee() {
  console.log("collectFee function called"); // Add this line

  const form = document.getElementById("feeCollectionForm");
  if (!validateFeeForm()) {
    return;
  }

  const formData = new FormData(form);
  const feeData = Object.fromEntries(formData.entries());
  feeData.action = "collect";

  // Show loading
  // const submitButton = form.querySelector('button[type="submit"]');
  // const originalText = submitButton.innerHTML;
  // submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
  // submitButton.disabled = true;

  // Show loading - FIX: Look for button by onclick instead of type
  const submitButton =
    form.querySelector('button[onclick*="collectFee"]') ||
    form.querySelector('button[type="submit"]') ||
    document.querySelector('button[onclick*="collectFee"]');

  if (!submitButton) {
    console.error("Submit button not found");
    return false;
  }

  const originalText = submitButton.innerHTML;
  submitButton.innerHTML =
    '<i class="fas fa-spinner fa-spin"></i> Processing...';
  submitButton.disabled = true;

  fetch("api/fees.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(feeData),
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        showAlert(
          "success",
          "Fee collected successfully! Receipt No: " + data.data.receiptNo
        );
        resetFeeForm();
        loadFeeHistory();

        // Ask if user wants to print receipt
        if (
          confirm(
            "Fee collected successfully! Do you want to print the receipt?"
          )
        ) {
          printReceipt(data.data.receiptNo);
        }
      } else {
        showAlert("error", data.message);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to collect fee");
    })
    .finally(() => {
      submitButton.innerHTML = originalText;
      submitButton.disabled = false;
    });
}

function validateFeeForm() {
  const requiredFields = [
    "feeStudent",
    "feeMonth",
    "feeYear",
    "totalAmount",
    "paymentDate",
  ];
  let isValid = true;

  requiredFields.forEach((fieldId) => {
    const field = document.getElementById(fieldId);
    if (!field.value) {
      showFieldError(field, "This field is required");
      isValid = false;
    }
  });

  const totalAmount = parseFloat(document.getElementById("totalAmount").value);
  if (totalAmount <= 0) {
    showFieldError(
      document.getElementById("totalAmount"),
      "Total amount must be greater than 0"
    );
    isValid = false;
  }

  return isValid;
}

function resetFeeForm() {
  const form = document.getElementById("feeCollectionForm");
  form.reset();

  // Reset selects and displays
  document.getElementById("feeSection").disabled = true;
  document.getElementById("feeStudent").disabled = true;
  document.getElementById("studentDetailsDisplay").style.display = "none";
  document.getElementById("paymentSummary").style.display = "none";

  // Set today's date
  document.getElementById("paymentDate").value = new Date()
    .toISOString()
    .split("T")[0];

  // Clear any error states
  form.querySelectorAll(".error").forEach((element) => {
    element.classList.remove("error");
    element.style.borderColor = "";
  });

  form.querySelectorAll(".validation-message").forEach((element) => {
    element.remove();
  });
}

function loadFeeHistory(page = 1) {
  currentFeeHistoryPage = page;
  const search = document.getElementById("feeHistorySearch")?.value || "";
  const month = document.getElementById("monthFilter")?.value || "";
  const year = document.getElementById("yearFilter")?.value || "";

  // Show loading
  const tableBody = document.getElementById("feeHistoryTableBody");
  if (tableBody) {
    tableBody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; padding: 40px;">
                    <div class="loading"></div>
                    <div style="margin-top: 10px;">Loading fee records...</div>
                </td>
            </tr>
        `;
  }

  const params = new URLSearchParams({
    action: "history",
    page: page,
    limit: feeHistoryPerPage,
    search: search,
    month: month,
    year: year,
  });

  fetch(`api/fees.php?${params}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        displayFeeHistory(data.data.records);
        updateFeeHistoryPagination(data.data);
      } else {
        showAlert("error", data.message);
        displayFeeHistory([]);
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to load fee history");
      displayFeeHistory([]);
    });
}

// function displayFeeHistory(records) {
//   const tableBody = document.getElementById("feeHistoryTableBody");
//   if (!tableBody) return;

//   if (records.length === 0) {
//     tableBody.innerHTML = `
//             <tr>
//                 <td colspan="7" style="text-align: center; color: #7f8c8d; padding: 40px;">
//                     <div class="empty-state">
//                         <i class="fas fa-receipt"></i>
//                         <h3>No Fee Records Found</h3>
//                         <p>No fee records match your search criteria</p>
//                     </div>
//                 </td>
//             </tr>
//         `;
//     return;
//   }

//   tableBody.innerHTML = records
//     .map(
//       (record) => `
//         <tr>
//             <td>
//                 <strong>${record.receipt_no}</strong>
//                 <br>
//                 <small style="color: #7f8c8d;">${record.fee_month} ${
//         record.fee_year
//       }</small>
//             </td>
//             <td>
//                 <strong>${record.student_name}</strong>
//                 <br>
//                 <small style="color: #7f8c8d;">Roll: ${
//                   record.roll_number
//                 }</small>
//                 <br>
//                 <small style="color: #7f8c8d;">Class ${record.class}-${
//         record.section
//       }</small>
//             </td>
//             <td>${record.fee_month} ${record.fee_year}</td>
//             <td><strong>${formatCurrency(record.total_amount)}</strong></td>
//             <td>${formatDate(record.payment_date)}</td>
//             <td>
//                 <span class="badge badge-${getPaymentMethodColor(
//                   record.payment_method
//                 )}">
//                     ${record.payment_method}
//                 </span>
//             </td>
//             <td>
//                 <button class="btn btn-sm btn-info" onclick="viewReceipt('${
//                   record.receipt_no
//                 }')" title="View Receipt">
//                     <i class="fas fa-eye"></i>
//                 </button>
// <button class="btn btn-sm btn-info" onclick="viewReceiptDetails(${
//   record.id
// })" title="View Details">
// <i class="fas fa-eye"></i>
// </button>
//                 <button class="btn btn-sm btn-primary" onclick="printReceipt('${
//                   record.receipt_no
//                 }')" title="Print Receipt">
//                     <i class="fas fa-print"></i>
//                 </button>
//             </td>
//         </tr>
//     `
//     )
//     .join("");
// }

function displayFeeHistory(records) {
  const tableBody = document.getElementById("feeHistoryTableBody");
  if (!tableBody) return;

  if (records.length === 0) {
    tableBody.innerHTML = `
            <tr>
                <td colspan="7" style="text-align: center; color: #7f8c8d; padding: 40px;">
                    <div class="empty-state">
                        <i class="fas fa-receipt"></i>
                        <h3>No Fee Records Found</h3>
                        <p>No fee records match your search criteria</p>
                    </div>
                </td>
            </tr>
        `;
    return;
  }

  tableBody.innerHTML = records
    .map(
      (record) => `
        <tr>
            <td>
                <strong>${record.receipt_no}</strong>
                <br>
                <small style="color: #7f8c8d;">${record.fee_month} ${
        record.fee_year
      }</small>
            </td>
            <td>
                <strong>${record.student_name}</strong>
                <br>
                <small style="color: #7f8c8d;">Roll: ${
                  record.roll_number
                }</small>
                <br>
                <small style="color: #7f8c8d;">Class ${record.class}-${
        record.section
      }</small>
            </td>
            <td>${record.fee_month} ${record.fee_year}</td>
            <td><strong>${formatCurrency(record.total_amount)}</strong></td>
            <td>${formatDate(record.payment_date)}</td>
            <td>
                <span class="badge badge-${getPaymentMethodColor(
                  record.payment_method
                )}">
                    ${record.payment_method}
                </span>
            </td>
            <td>
                
                <button class="btn btn-sm btn-primary" onclick="printReceiptById(${
                  record.id
                })" title="Print Receipt">
                    <i class="fas fa-print"></i>
                </button>
            </td>
        </tr>
    `
    )
    .join("");
}

function getPaymentMethodColor(method) {
  const colors = {
    Cash: "success",
    "Bank Transfer": "info",
    Online: "primary",
    Cheque: "warning",
  };
  return colors[method] || "secondary";
}

function updateFeeHistoryPagination(data) {
  totalFeeHistoryPages = data.totalPages;

  const pagination = document.getElementById("feeHistoryPagination");
  const prevBtn = document.getElementById("feeHistoryPrevBtn");
  const nextBtn = document.getElementById("feeHistoryNextBtn");
  const pageInfo = document.getElementById("feeHistoryPageInfo");

  if (pagination) {
    if (totalFeeHistoryPages > 1) {
      pagination.style.display = "flex";

      if (prevBtn) {
        prevBtn.disabled = currentFeeHistoryPage <= 1;
      }

      if (nextBtn) {
        nextBtn.disabled = currentFeeHistoryPage >= totalFeeHistoryPages;
      }

      if (pageInfo) {
        pageInfo.textContent = `Page ${currentFeeHistoryPage} of ${totalFeeHistoryPages} (${data.totalRecords} total)`;
      }
    } else {
      pagination.style.display = "none";
    }
  }
}

function searchFeeHistory() {
  clearTimeout(feeSearchTimeout);
  feeSearchTimeout = setTimeout(() => {
    loadFeeHistory(1);
  }, 300);
}

function filterFeeHistory() {
  loadFeeHistory(1);
}

function viewReceipt(receiptNo) {
  // This will be handled by receipts.js
  if (typeof showReceiptModal === "function") {
    showReceiptModal(receiptNo);
  } else {
    showAlert("info", "Please go to the Receipts tab to view receipt details");
  }
}

function printReceipt(receiptNo) {
  fetch(`api/receipts.php?action=byReceiptNo&receiptNo=${receiptNo}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.success) {
        generateReceiptHTML(data.data);
      } else {
        showAlert("error", "Failed to load receipt data");
      }
    })
    .catch((error) => {
      console.error("Error:", error);
      showAlert("error", "Failed to load receipt data");
    });
}

// function generateReceiptHTML(receipt) {
//   const receiptHTML = `
//         <!DOCTYPE html>
//         <html>
//         <head>
//             <title>Fee Receipt - ${receipt.receipt_no}</title>
//             <style>
//                 body { font-family: Arial, sans-serif; margin: 20px; }
//                 .receipt { max-width: 600px; margin: 0 auto; border: 2px solid #000; padding: 20px; }
//                 .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; }
//                 .info { display: flex; justify-content: space-between; margin-bottom: 15px; }
//                 .fees table { width: 100%; border-collapse: collapse; border: 1px solid #000; }
//                 .fees th, .fees td { border: 1px solid #000; padding: 8px; text-align: left; }
//                 .fees th { background: #f0f0f0; }
//                 .total { text-align: right; font-weight: bold; margin-top: 10px; }
//                 .footer { text-align: center; margin-top: 20px; font-size: 12px; }
//                 @media print { body { margin: 0; } }
//             </style>
//         </head>
//         <body>
//             <div class="receipt">
//                 <div class="header">
//                     <h2>SCHOOL FEE RECEIPT</h2>
//                     <p>ABC School, Education City</p>
//                 </div>
                
//                 <div class="info">
//                     <div>
//                         <strong>Receipt No:</strong> ${receipt.receipt_no}<br>
//                         <strong>Date:</strong> ${formatDate(
//                           receipt.payment_date
//                         )}<br>
//                         <strong>Payment Method:</strong> ${
//                           receipt.payment_method
//                         }
//                     </div>
//                     <div>
//                         <strong>Student:</strong> ${receipt.student_name}<br>
//                         <strong>Roll No:</strong> ${receipt.roll_number}<br>
//                         <strong>Class:</strong> ${receipt.class}-${
//     receipt.section
//   }
//                     </div>
//                 </div>
                
//                 <div class="fees">
//                     <table>
//                         <tr><th>Fee Type</th><th>Amount</th></tr>
//                         <tr><td>Tuition Fee</td><td>${formatCurrency(
//                           receipt.tuition_fee
//                         )}</td></tr>
//                         <tr><td>Transport Fee</td><td>${formatCurrency(
//                           receipt.transport_fee
//                         )}</td></tr>
//                         <tr><td>Exam Fee</td><td>${formatCurrency(
//                           receipt.exam_fee
//                         )}</td></tr>
//                         <tr><td>Library Fee</td><td>${formatCurrency(
//                           receipt.library_fee
//                         )}</td></tr>
//                         <tr><td>Other Fee</td><td>${formatCurrency(
//                           receipt.other_fee
//                         )}</td></tr>
//                         <tr style="font-weight: bold;"><td>Total Amount</td><td>${formatCurrency(
//                           receipt.total_amount
//                         )}</td></tr>
//                     </table>
//                 </div>
                
//                 <div class="total">
//                     <p><strong>Period:</strong> ${receipt.fee_month} ${
//     receipt.fee_year
//   }</p>
//                     <p><strong>Amount in Words:</strong> ${numberToWords(
//                       Math.floor(receipt.total_amount)
//                     )} Rupees Only</p>
//                 </div>
                
//                 <div class="footer">
//                     <p>Thank you for your payment!</p>
//                     <p>This is a computer generated receipt.</p>
//                 </div>
//             </div>
//         </body>
//         </html>
//     `;

//   const printWindow = window.open("", "_blank");
//   printWindow.document.write(receiptHTML);
//   printWindow.document.close();
//   printWindow.print();
// }

function generateReceiptHTML(receipt) {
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

// Add badge styles for payment methods
const feeStyle = document.createElement("style");
feeStyle.textContent = `
    .badge-primary { background: #007bff; color: white; }
    .badge-warning { background: #ffc107; color: #212529; }
`;
document.head.appendChild(feeStyle);
