<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

// Handle receipt download - FIXED VERSION
if (isset($_GET['download_receipt'])) {
    $payment_id = intval($_GET['download_receipt']);
    
    // Fixed query - join with invoices table to get description
    $receipt_query = "SELECT p.*, i.description as invoice_description, s.full_name, s.student_id, 
                             c.class_name, sec.section_name
                      FROM payments p
                      JOIN invoices i ON p.invoice_id = i.id
                      JOIN students s ON p.student_id = s.id
                      LEFT JOIN classes c ON s.class = c.id
                      LEFT JOIN sections sec ON s.section = sec.id
                      WHERE p.id = $payment_id";
    
    $receipt_result = mysqli_query($conn, $receipt_query);
    
    if ($receipt_result && mysqli_num_rows($receipt_result) > 0) {
        $payment_data = mysqli_fetch_assoc($receipt_result);
        
        // Clear any previous output
        ob_clean();
        
        // HTML receipt for download
        $receipt_html = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Payment Receipt</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 40px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
                .school-name { font-size: 24px; font-weight: bold; color: #2c3e50; }
                .receipt-title { font-size: 20px; color: #3498db; margin-top: 10px; }
                .details { margin: 20px 0; }
                .detail-row { margin: 10px 0; padding: 5px 0; }
                .label { font-weight: bold; display: inline-block; width: 150px; }
                .footer { margin-top: 40px; text-align: center; color: #7f8c8d; }
                .signature { margin-top: 60px; border-top: 1px solid #000; width: 200px; margin: 0 auto; }
                @media print {
                    body { margin: 20px; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <div class="school-name">ADINOHEIGHT COLLEGE</div>
                <div class="receipt-title">OFFICIAL PAYMENT RECEIPT</div>
            </div>
            
            <div class="details">
                <div class="detail-row"><span class="label">Receipt Number:</span> REC-'.str_pad($payment_id, 6, '0', STR_PAD_LEFT).'</div>
                <div class="detail-row"><span class="label">Date Issued:</span> '.date('F j, Y', strtotime($payment_data['payment_date'])).'</div>
                <div class="detail-row"><span class="label">Student ID:</span> '.$payment_data['student_id'].'</div>
                <div class="detail-row"><span class="label">Student Name:</span> '.$payment_data['full_name'].'</div>';
        
        if (!empty($payment_data['class_name'])) {
            $receipt_html .= '<div class="detail-row"><span class="label">Class:</span> '.$payment_data['class_name'].'</div>';
        }
        
        if (!empty($payment_data['section_name'])) {
            $receipt_html .= '<div class="detail-row"><span class="label">Section:</span> '.$payment_data['section_name'].'</div>';
        }
        
        $receipt_html .= '
                <div class="detail-row"><span class="label">Description:</span> '.$payment_data['invoice_description'].'</div>
                <div class="detail-row"><span class="label">Amount Paid:</span> ₦ '.number_format($payment_data['amount'], 2).'</div>
                <div class="detail-row"><span class="label">Payment Method:</span> '.ucfirst($payment_data['payment_method']).'</div>
                <div class="detail-row"><span class="label">Transaction ID:</span> '.$payment_data['transaction_id'].'</div>
            </div>
            
            <div class="footer">
                <div>Thank you for your payment!</div>
                <div>AdinoHeight College</div>
                <div class="signature">Authorized Signature</div>
            </div>
            
            <div class="no-print" style="margin-top: 30px; text-align: center;">
                <button onclick="window.print()">Print Receipt</button>
                <button onclick="window.close()">Close</button>
            </div>
        </body>
        </html>';
        
        echo $receipt_html;
        exit();
    } else {
        // If receipt not found, show error
        echo '<script>alert("Receipt not found!"); window.close();</script>';
        exit();
    }
}

// Fetch all classes
$classes_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

ob_end_flush();
?>
<main class="main">
<div class="bg-white p-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Payment Management</h2>
    
    <!-- AJAX Messages Container -->
    <div id="ajaxMessage" class="hidden mb-4">
        <div id="ajaxMessageContent" class="px-4 py-3 rounded"></div>
    </div>

    <!-- Filter Section -->
    <div class="mb-6 bg-gray-50 p-4 rounded">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Class Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                <select id="class_filter" class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Class</option>
                    <?php 
                    mysqli_data_seek($classes_result, 0);
                    while ($class = mysqli_fetch_assoc($classes_result)): 
                    ?>
                        <option value="<?php echo $class['id']; ?>">
                            <?php echo $class['class_name']; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <!-- Section Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Select Section</label>
                <select id="section_filter" class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500" disabled>
                    <option value="">Select Section</option>
                </select>
            </div>
            
            <!-- Date Search Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Search by Date</label>
                <input type="date" id="date_filter" class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <!-- Buttons -->
            <div class="flex items-end space-x-2">
                <button type="button" id="applyFilters" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded flex items-center h-10">
                    <i class="fas fa-filter mr-2"></i> Apply Filters
                </button>
                <button type="button" id="clearFilters" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded flex items-center h-10">
                    <i class="fas fa-times mr-2"></i> Clear
                </button>
            </div>
        </div>
    </div>

    <!-- Invoice Creation Section -->
    <div class="mb-6 bg-white p-4 border rounded hidden" id="invoiceSection">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800" id="sectionTitle">Create Invoices</h3>
        </div>
        
        <div id="studentsContainer">
            <!-- Students will be loaded here via AJAX -->
        </div>
        
        <form id="invoiceForm" class="mt-4">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <input type="text" name="description" class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500" 
                    placeholder="Tuition Fee for <?php echo date('F Y'); ?>" required>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Amount (₦)</label>
                    <input type="number" step="0.01" min="0" name="amount" 
                        class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
                    <input type="date" name="due_date" 
                        class="w-full px-4 py-2 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500" required
                        value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                </div>
            </div>
            
            <div class="flex justify-end">
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded flex items-center" id="createInvoicesBtn">
                    <i class="fas fa-file-invoice-dollar mr-2"></i> Create Invoices
                </button>
            </div>
        </form>
    </div>
    
    <!-- Payments Section -->
    <div class="bg-white p-4 border rounded mt-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Payments</h3>
            <div class="flex items-center space-x-2">
                <input type="checkbox" id="select-all-payments" class="mr-2 hidden">
                <label for="select-all-payments" class="text-sm text-gray-600 hidden" id="selectAllLabel">Select All</label>
                <button type="button" id="deleteSelected" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm flex items-center hidden">
                    <i class="fas fa-trash mr-1"></i> Delete Selected
                </button>
            </div>
        </div>
        
        <div id="paymentsContainer">
            <!-- Payments will be loaded here via AJAX -->
            <div class="text-center py-8 text-gray-500">
                <i class="fas fa-money-bill-wave text-4xl mb-4"></i>
                <p>Select filters to view payments</p>
            </div>
        </div>
        
        <!-- Pagination -->
        <div id="paginationContainer" class="flex justify-center items-center mt-4 hidden">
            <!-- Pagination will be loaded here via AJAX -->
        </div>
    </div>
</div>
</main>
<script>
// AJAX Functions
function showMessage(message, type = 'success') {
    const messageContainer = document.getElementById('ajaxMessage');
    const messageContent = document.getElementById('ajaxMessageContent');
    
    messageContainer.classList.remove('hidden');
    messageContent.textContent = message;
    
    if (type === 'success') {
        messageContent.className = 'px-4 py-3 rounded bg-green-100 border border-green-400 text-green-700';
    } else {
        messageContent.className = 'px-4 py-3 rounded bg-red-100 border border-red-400 text-red-700';
    }
    
    // Auto hide after 5 seconds
    setTimeout(() => {
        messageContainer.classList.add('hidden');
    }, 5000);
}

function showLoading(element) {
    element.innerHTML = '<div class="text-center py-4"><i class="fas fa-spinner fa-spin text-blue-500 text-xl"></i><p class="text-gray-500 mt-2">Loading...</p></div>';
}

// Filter Management
class FilterManager {
    constructor() {
        this.currentFilters = {
            class_id: '',
            section_id: '',
            search_date: '',
            page: 1
        };
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadInitialData();
    }

    bindEvents() {
        // Class filter change
        document.getElementById('class_filter').addEventListener('change', (e) => {
            this.currentFilters.class_id = e.target.value;
            this.currentFilters.section_id = '';
            this.currentFilters.page = 1;
            this.loadSections();
            this.toggleInvoiceSection();
        });

        // Section filter change
        document.getElementById('section_filter').addEventListener('change', (e) => {
            this.currentFilters.section_id = e.target.value;
            this.currentFilters.page = 1;
            this.loadStudents();
            this.loadPayments();
            this.toggleInvoiceSection();
        });

        // Date filter change
        document.getElementById('date_filter').addEventListener('change', (e) => {
            this.currentFilters.search_date = e.target.value;
            this.currentFilters.page = 1;
            this.loadPayments();
        });

        // Apply filters button
        document.getElementById('applyFilters').addEventListener('click', () => {
            this.currentFilters.page = 1;
            this.loadPayments();
            this.toggleInvoiceSection();
        });

        // Clear filters button
        document.getElementById('clearFilters').addEventListener('click', () => {
            this.clearFilters();
        });

        // Pagination event delegation
        document.getElementById('paginationContainer').addEventListener('click', (e) => {
            if (e.target.classList.contains('page-link')) {
                e.preventDefault();
                this.currentFilters.page = parseInt(e.target.dataset.page);
                this.loadPayments();
            }
        });
    }

    loadInitialData() {
        // Load initial payments if any filter is set
        if (this.currentFilters.class_id || this.currentFilters.search_date) {
            this.loadPayments();
        }
    }

    async loadSections() {
        const sectionSelect = document.getElementById('section_filter');
        
        if (!this.currentFilters.class_id) {
            sectionSelect.innerHTML = '<option value="">Select Section</option>';
            sectionSelect.disabled = true;
            return;
        }

        sectionSelect.disabled = false;
        showLoading(sectionSelect);

        try {
            const formData = new FormData();
            formData.append('action', 'get_sections');
            formData.append('class_id', this.currentFilters.class_id);

            const response = await fetch('ajax_filter.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                sectionSelect.innerHTML = '<option value="">Select Section</option>';
                data.data.sections.forEach(section => {
                    const option = document.createElement('option');
                    option.value = section.id;
                    option.textContent = section.name;
                    sectionSelect.appendChild(option);
                });
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error loading sections:', error);
            sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
        }
    }

    async loadStudents() {
        const container = document.getElementById('studentsContainer');
        
        if (!this.currentFilters.class_id || !this.currentFilters.section_id) {
            return;
        }

        showLoading(container);

        try {
            const formData = new FormData();
            formData.append('action', 'get_students');
            formData.append('class_id', this.currentFilters.class_id);
            formData.append('section_id', this.currentFilters.section_id);

            const response = await fetch('ajax_filter.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.renderStudents(data.data.students);
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error loading students:', error);
            container.innerHTML = '<div class="text-center py-4 text-red-500">Error loading students</div>';
        }
    }

    async loadPayments() {
        const container = document.getElementById('paymentsContainer');
        showLoading(container);

        try {
            const formData = new FormData();
            formData.append('action', 'get_payments');
            formData.append('class_id', this.currentFilters.class_id);
            formData.append('section_id', this.currentFilters.section_id);
            formData.append('search_date', this.currentFilters.search_date);
            formData.append('page', this.currentFilters.page);

            const response = await fetch('ajax_filter.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.renderPayments(data.data.payments, data.data.pagination);
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error loading payments:', error);
            container.innerHTML = '<div class="text-center py-4 text-red-500">Error loading payments</div>';
        }
    }

    renderStudents(students) {
        const container = document.getElementById('studentsContainer');
        
        if (students.length === 0) {
            container.innerHTML = '<p class="text-center py-4 text-gray-500">No students found in this class and section.</p>';
            return;
        }

        let html = `
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Select Students</label>
                <div class="flex items-center mb-2">
                    <input type="checkbox" id="select-all" class="mr-2">
                    <label for="select-all" class="text-sm text-gray-600">Select All Students</label>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 max-h-60 overflow-y-auto p-2 border rounded">
        `;

        students.forEach(student => {
            html += `
                <div class="flex items-center">
                    <input type="checkbox" name="students[]" value="${student.id}" class="student-checkbox mr-2">
                    <label class="text-sm">${student.roll_number} - ${student.full_name}</label>
                </div>
            `;
        });

        html += '</div></div>';
        container.innerHTML = html;

        // Bind select all functionality
        document.getElementById('select-all').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.student-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }

    renderPayments(payments, pagination) {
        const container = document.getElementById('paymentsContainer');
        const selectAllCheckbox = document.getElementById('select-all-payments');
        const selectAllLabel = document.getElementById('selectAllLabel');
        const deleteSelectedBtn = document.getElementById('deleteSelected');

        if (payments.length === 0) {
            container.innerHTML = '<p class="text-center py-4 text-gray-500">No payments found.</p>';
            selectAllCheckbox.classList.add('hidden');
            selectAllLabel.classList.add('hidden');
            deleteSelectedBtn.classList.add('hidden');
            return;
        }

        // Show selection controls
        selectAllCheckbox.classList.remove('hidden');
        selectAllLabel.classList.remove('hidden');
        deleteSelectedBtn.classList.remove('hidden');

        let html = `
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead class="bg-gray-200 text-gray-700">
                        <tr>
                            <th class="py-3 px-4 text-left w-8">
                                <input type="checkbox" id="select-all-payments-checkbox">
                            </th>
                            <th class="py-3 px-4 text-left">Date</th>
                            <th class="py-3 px-4 text-left">Student ID</th>
                            <th class="py-3 px-4 text-left">Student Name</th>
                            <th class="py-3 px-4 text-left">Class</th>
                            <th class="py-3 px-4 text-left">Description</th>
                            <th class="py-3 px-4 text-left">Amount</th>
                            <th class="py-3 px-4 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600">
        `;

        payments.forEach(payment => {
            const classInfo = payment.class_name + (payment.section_name ? ' - ' + payment.section_name : '');
            // FIXED: Use proper URL for receipt download
            const downloadUrl = `payment.php?download_receipt=${payment.id}`;
            
            html += `
                <tr class="border-b border-gray-200 hover:bg-gray-50">
                    <td class="py-3 px-4">
                        <input type="checkbox" name="payments[]" value="${payment.id}" class="payment-checkbox">
                    </td>
                    <td class="py-3 px-4">${new Date(payment.payment_date).toLocaleDateString()}</td>
                    <td class="py-3 px-4">${payment.student_id}</td>
                    <td class="py-3 px-4">${payment.full_name}</td>
                    <td class="py-3 px-4">${classInfo}</td>
                    <td class="py-3 px-4">${payment.invoice_description || 'Payment'}</td>
                    <td class="py-3 px-4">₦${parseFloat(payment.amount).toFixed(2)}</td>
                    <td class="py-3 px-4">
                        <div class="flex space-x-2">
                            <a href="${downloadUrl}" target="_blank"
                               class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm flex items-center">
                                <i class="fas fa-download mr-1"></i> Download
                            </a>
                            <button type="button" onclick="deletePayment(${payment.id})" 
                               class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm flex items-center">
                                <i class="fas fa-trash mr-1"></i> Delete
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        html += '</tbody></table></div>';
        container.innerHTML = html;

        // Bind select all payments functionality
        document.getElementById('select-all-payments-checkbox').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.payment-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });

        // Render pagination
        this.renderPagination(pagination);
    }

    renderPagination(pagination) {
        const container = document.getElementById('paginationContainer');
        
        if (pagination.total_pages <= 1) {
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');

        let html = '<nav class="inline-flex rounded-md shadow">';

        // Previous button
        if (pagination.current_page > 1) {
            html += `<a href="#" class="page-link px-3 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50" data-page="${pagination.current_page - 1}">
                        <i class="fas fa-chevron-left mr-1"></i> Previous
                     </a>`;
        } else {
            html += `<span class="px-3 py-2 rounded-l-md border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400">
                        <i class="fas fa-chevron-left mr-1"></i> Previous
                     </span>`;
        }

        // Page numbers
        const startPage = Math.max(1, pagination.current_page - 2);
        const endPage = Math.min(pagination.total_pages, startPage + 4);
        
        for (let i = startPage; i <= endPage; i++) {
            if (i === pagination.current_page) {
                html += `<span class="px-3 py-2 border-t border-b border-gray-300 bg-blue-50 text-sm font-medium text-blue-600">${i}</span>`;
            } else {
                html += `<a href="#" class="page-link px-3 py-2 border-t border-b border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50" data-page="${i}">${i}</a>`;
            }
        }

        // Next button
        if (pagination.current_page < pagination.total_pages) {
            html += `<a href="#" class="page-link px-3 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50" data-page="${pagination.current_page + 1}">
                        Next <i class="fas fa-chevron-right ml-1"></i>
                     </a>`;
        } else {
            html += `<span class="px-3 py-2 rounded-r-md border border-gray-300 bg-gray-100 text-sm font-medium text-gray-400">
                        Next <i class="fas fa-chevron-right ml-1"></i>
                     </span>`;
        }

        html += '</nav>';
        container.innerHTML = html;
    }

    toggleInvoiceSection() {
        const invoiceSection = document.getElementById('invoiceSection');
        const sectionTitle = document.getElementById('sectionTitle');
        const classSelect = document.getElementById('class_filter');
        const sectionSelect = document.getElementById('section_filter');

        if (classSelect.value && sectionSelect.value) {
            const className = classSelect.options[classSelect.selectedIndex].text;
            const sectionName = sectionSelect.options[sectionSelect.selectedIndex].text;
            sectionTitle.textContent = `Create Invoices for ${className} - ${sectionName}`;
            invoiceSection.classList.remove('hidden');
        } else {
            invoiceSection.classList.add('hidden');
        }
    }

    clearFilters() {
        this.currentFilters = {
            class_id: '',
            section_id: '',
            search_date: '',
            page: 1
        };

        document.getElementById('class_filter').value = '';
        document.getElementById('section_filter').innerHTML = '<option value="">Select Section</option>';
        document.getElementById('section_filter').disabled = true;
        document.getElementById('date_filter').value = '';
        
        document.getElementById('invoiceSection').classList.add('hidden');
        document.getElementById('studentsContainer').innerHTML = '';
        document.getElementById('paymentsContainer').innerHTML = '<div class="text-center py-8 text-gray-500"><i class="fas fa-money-bill-wave text-4xl mb-4"></i><p>Select filters to view payments</p></div>';
        document.getElementById('paginationContainer').classList.add('hidden');
    }
}

// Payment Management
class PaymentManager {
    constructor() {
        this.init();
    }

    init() {
        this.bindEvents();
    }

    bindEvents() {
        // Invoice form submission
        document.getElementById('invoiceForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.createInvoices();
        });

        // Delete selected payments
        document.getElementById('deleteSelected').addEventListener('click', () => {
            this.deleteSelectedPayments();
        });
    }

    async createInvoices() {
        const submitBtn = document.getElementById('createInvoicesBtn');
        const originalText = submitBtn.innerHTML;
        
        // Get selected students - FIXED: Properly get all checked student checkboxes
        const selectedStudents = Array.from(document.querySelectorAll('.student-checkbox:checked'))
            .map(checkbox => parseInt(checkbox.value))
            .filter(id => id > 0); // Filter out invalid IDs
        
        console.log('Selected students:', selectedStudents); // Debug log
        
        if (selectedStudents.length === 0) {
            showMessage('Please select at least one student.', 'error');
            return;
        }

        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Creating Invoices...';
        submitBtn.disabled = true;

        try {
            const formData = new FormData(document.getElementById('invoiceForm'));
            formData.append('action', 'create_invoices');
            formData.append('class_id', filterManager.currentFilters.class_id);
            formData.append('section_id', filterManager.currentFilters.section_id);
            formData.append('students', JSON.stringify(selectedStudents)); // FIXED: Send as JSON string

            const response = await fetch('ajax_payment.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showMessage(data.message, 'success');
                document.getElementById('invoiceForm').reset();
                // Uncheck all students
                document.querySelectorAll('.student-checkbox').forEach(checkbox => {
                    checkbox.checked = false;
                });
                if (document.getElementById('select-all')) {
                    document.getElementById('select-all').checked = false;
                }
            } else {
                showMessage(data.message, 'error');
            }
        } catch (error) {
            showMessage('Network error occurred: ' + error.message, 'error');
            console.error('Error:', error);
        } finally {
            // Restore button state
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    }

    async deletePayment(paymentId) {
        if (!confirm('Are you sure you want to delete this payment?')) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'delete_payment');
            formData.append('payment_id', paymentId);

            const response = await fetch('ajax_payment.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showMessage(data.message, 'success');
                filterManager.loadPayments(); // Reload payments
            } else {
                showMessage(data.message, 'error');
            }
        } catch (error) {
            showMessage('Network error occurred: ' + error.message, 'error');
            console.error('Error:', error);
        }
    }

    async deleteSelectedPayments() {
        const selectedPayments = Array.from(document.querySelectorAll('.payment-checkbox:checked'))
            .map(checkbox => parseInt(checkbox.value))
            .filter(id => id > 0);
        
        console.log('Selected payments:', selectedPayments); // Debug log
        
        if (selectedPayments.length === 0) {
            showMessage('Please select at least one payment to delete.', 'error');
            return;
        }

        if (!confirm(`Are you sure you want to delete ${selectedPayments.length} selected payment(s)?`)) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'delete_selected_payments');
            formData.append('payment_ids', JSON.stringify(selectedPayments)); // FIXED: Send as JSON string

            const response = await fetch('ajax_payment.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showMessage(data.message, 'success');
                filterManager.loadPayments(); // Reload payments
            } else {
                showMessage(data.message, 'error');
            }
        } catch (error) {
            showMessage('Network error occurred: ' + error.message, 'error');
            console.error('Error:', error);
        }
    }
}

// Global function for delete payment (used in onclick)
function deletePayment(paymentId) {
    paymentManager.deletePayment(paymentId);
}

// Initialize managers when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.filterManager = new FilterManager();
    window.paymentManager = new PaymentManager();
});
</script>

<?php include 'include/footer.php'; ?>