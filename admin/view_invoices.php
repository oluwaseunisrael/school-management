<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

if (!isset($user_id)) {
    require_once 'auth_check.php';
}

// Fetch all classes
$classes_query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

ob_end_flush();
?>
<main class="main">
<div class="bg-white p-6 rounded-lg">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">View Invoices</h2>
        <a href="payment.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center">
            <i class="fas fa-plus mr-2"></i> Create New Invoices
        </a>
    </div>

    <!-- AJAX Messages Container -->
    <div id="ajaxMessage" class="hidden mb-4">
        <div id="ajaxMessageContent" class="px-4 py-3 rounded"></div>
    </div>

    <!-- Filter Section -->
    <div class="mb-6 bg-gray-50 p-4 rounded-lg">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Class Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                <select id="class_filter" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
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
                <select id="section_filter" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" disabled>
                    <option value="">Select Section</option>
                </select>
            </div>
            
            <!-- Start Date Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                <input type="date" id="start_date" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <!-- End Date Filter -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                <input type="date" id="end_date" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <!-- Buttons -->
            <div class="flex items-end space-x-2 col-span-4">
                <button type="button" id="loadInvoices" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center h-10">
                    <i class="fas fa-filter mr-2"></i> Load Invoices
                </button>
                <button type="button" id="clearFilters" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center h-10">
                    <i class="fas fa-times mr-2"></i> Clear
                </button>
            </div>
        </div>
    </div>

    <!-- Invoices Container -->
    <div id="invoicesContainer">
        <div class="bg-white p-8 rounded-lg text-center">
            <i class="fas fa-file-invoice-dollar text-4xl text-gray-300 mb-4"></i>
            <h3 class="text-lg font-medium text-gray-600">Please select a class and section to view invoices</h3>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50">
    <div class="bg-white p-6 rounded-lg w-full max-w-md">
        <h3 class="text-xl font-semibold text-gray-800 mb-4">Record Payment</h3>
        <form id="paymentForm">
            <input type="hidden" id="invoice_id" name="invoice_id" value="">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Amount to Pay (₦)</label>
                <input type="number" step="0.01" min="0" id="payment_amount" name="amount" 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                <p class="text-sm text-gray-500 mt-1" id="balanceInfo"></p>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                <select name="payment_method" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    <option value="">Select Method</option>
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="card">Card</option>
                    <option value="mobile_money">Mobile Money</option>
                </select>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Transaction ID (Optional)</label>
                <input type="text" name="transaction_id" 
                    class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closePaymentModal()" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
                    Cancel
                </button>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center">
                    <i class="fas fa-spinner fa-spin hidden mr-2" id="paymentSpinner"></i>
                    Record Payment
                </button>
            </div>
        </form>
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
    element.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-blue-500 text-2xl"></i><p class="text-gray-500 mt-2">Loading invoices...</p></div>';
}

// Invoice Management
class InvoiceManager {
    constructor() {
        this.currentFilters = {
            class_id: '',
            section_id: '',
            start_date: '',
            end_date: ''
        };
        this.init();
    }

    init() {
        this.bindEvents();
    }

    bindEvents() {
        // Class filter change
        document.getElementById('class_filter').addEventListener('change', (e) => {
            this.currentFilters.class_id = e.target.value;
            this.currentFilters.section_id = '';
            this.loadSections();
        });

        // Section filter change
        document.getElementById('section_filter').addEventListener('change', (e) => {
            this.currentFilters.section_id = e.target.value;
        });

        // Date filter changes
        document.getElementById('start_date').addEventListener('change', (e) => {
            this.currentFilters.start_date = e.target.value;
        });

        document.getElementById('end_date').addEventListener('change', (e) => {
            this.currentFilters.end_date = e.target.value;
        });

        // Load invoices button
        document.getElementById('loadInvoices').addEventListener('click', () => {
            this.loadInvoices();
        });

        // Clear filters button
        document.getElementById('clearFilters').addEventListener('click', () => {
            this.clearFilters();
        });

        // Payment form submission
        document.getElementById('paymentForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.recordPayment();
        });
    }

    async loadSections() {
        const sectionSelect = document.getElementById('section_filter');
        
        if (!this.currentFilters.class_id) {
            sectionSelect.innerHTML = '<option value="">Select Section</option>';
            sectionSelect.disabled = true;
            return;
        }

        sectionSelect.disabled = false;
        sectionSelect.innerHTML = '<option value="">Loading sections...</option>';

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

    async loadInvoices() {
        const container = document.getElementById('invoicesContainer');
        
        if (!this.currentFilters.class_id || !this.currentFilters.section_id) {
            showMessage('Please select both class and section.', 'error');
            return;
        }

        showLoading(container);

        try {
            const formData = new FormData();
            formData.append('action', 'get_invoices');
            formData.append('class_id', this.currentFilters.class_id);
            formData.append('section_id', this.currentFilters.section_id);
            formData.append('start_date', this.currentFilters.start_date);
            formData.append('end_date', this.currentFilters.end_date);

            const response = await fetch('ajax_invoice.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.renderInvoices(data.data.invoices);
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error loading invoices:', error);
            container.innerHTML = '<div class="text-center py-8 text-red-500">Error loading invoices: ' + error.message + '</div>';
        }
    }

    renderInvoices(invoices) {
        const container = document.getElementById('invoicesContainer');
        
        if (invoices.length === 0) {
            const classSelect = document.getElementById('class_filter');
            const sectionSelect = document.getElementById('section_filter');
            const className = classSelect.options[classSelect.selectedIndex].text;
            const sectionName = sectionSelect.options[sectionSelect.selectedIndex].text;
            
            let message = `No invoices found for ${className} - ${sectionName}`;
            if (this.currentFilters.start_date && this.currentFilters.end_date) {
                message += ` between ${new Date(this.currentFilters.start_date).toLocaleDateString()} and ${new Date(this.currentFilters.end_date).toLocaleDateString()}`;
            }
            message += '.';
            
            container.innerHTML = `<p class="text-center py-8 text-gray-500">${message}</p>`;
            return;
        }

        let html = `
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead class="bg-gray-200 text-gray-700">
                        <tr>
                            <th class="py-3 px-4 text-left">Student ID</th>
                            <th class="py-3 px-4 text-left">Student Name</th>
                            <th class="py-3 px-4 text-left">Description</th>
                            <th class="py-3 px-4 text-left">Amount</th>
                            <th class="py-3 px-4 text-left">Paid</th>
                            <th class="py-3 px-4 text-left">Balance</th>
                            <th class="py-3 px-4 text-left">Due Date</th>
                            <th class="py-3 px-4 text-left">Created Date</th>
                            <th class="py-3 px-4 text-left">Status</th>
                            <th class="py-3 px-4 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600">
        `;

        invoices.forEach(invoice => {
            const balance = invoice.amount - invoice.paid_amount;
            const status = balance <= 0 ? 'Paid' : (invoice.paid_amount > 0 ? 'Partial' : 'Unpaid');
            const status_class = status == 'Paid' ? 'bg-green-100 text-green-800' : 
                              (status == 'Partial' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800');
            
            html += `
                <tr class="border-b border-gray-200 hover:bg-gray-50">
                    <td class="py-3 px-4">${invoice.student_id}</td>
                    <td class="py-3 px-4">${invoice.full_name}</td>
                    <td class="py-3 px-4">${invoice.description}</td>
                    <td class="py-3 px-4">₦${parseFloat(invoice.amount).toFixed(2)}</td>
                    <td class="py-3 px-4">₦${parseFloat(invoice.paid_amount).toFixed(2)}</td>
                    <td class="py-3 px-4">₦${parseFloat(balance).toFixed(2)}</td>
                    <td class="py-3 px-4">${new Date(invoice.due_date).toLocaleDateString()}</td>
                    <td class="py-3 px-4">${new Date(invoice.created_at).toLocaleDateString()}</td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-1 rounded-full text-xs ${status_class}">
                            ${status}
                        </span>
                    </td>
                    <td class="py-3 px-4">
                        ${balance > 0 ? `
                            <button onclick="invoiceManager.openPaymentModal(${invoice.id}, ${balance})" 
                                    class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm flex items-center mr-2 mb-2">
                                <i class="fas fa-money-bill-wave mr-1"></i> Record Payment
                            </button>
                            <button onclick="initiatePaystackPayment(${invoice.id}, ${balance}, 'admin@school.com')" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm flex items-center">
                                <i class="fas fa-credit-card mr-1"></i> Pay with Paystack
                            </button>
                        ` : `
                            <span class="text-green-600">Paid in Full</span>
                        `}
                    </td>
                </tr>
            `;
        });

        html += '</tbody></table></div>';
        container.innerHTML = html;
    }

    openPaymentModal(invoiceId, maxAmount) {
        document.getElementById('invoice_id').value = invoiceId;
        document.getElementById('payment_amount').value = maxAmount;
        document.getElementById('payment_amount').max = maxAmount;
        document.getElementById('balanceInfo').textContent = `Maximum amount: ₦${parseFloat(maxAmount).toFixed(2)}`;
        document.getElementById('paymentModal').classList.remove('hidden');
    }

    closePaymentModal() {
        document.getElementById('paymentModal').classList.add('hidden');
        document.getElementById('paymentForm').reset();
    }

    async recordPayment() {
        const submitBtn = document.querySelector('#paymentForm button[type="submit"]');
        const spinner = document.getElementById('paymentSpinner');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        spinner.classList.remove('hidden');
        submitBtn.disabled = true;

        try {
            const formData = new FormData(document.getElementById('paymentForm'));
            formData.append('action', 'record_payment');

            const response = await fetch('ajax_invoice.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showMessage(data.message, 'success');
                this.closePaymentModal();
                this.loadInvoices(); // Reload invoices to show updated status
            } else {
                showMessage(data.message, 'error');
            }
        } catch (error) {
            showMessage('Network error occurred: ' + error.message, 'error');
            console.error('Error:', error);
        } finally {
            // Restore button state
            spinner.classList.add('hidden');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    }

    clearFilters() {
        this.currentFilters = {
            class_id: '',
            section_id: '',
            start_date: '',
            end_date: ''
        };

        document.getElementById('class_filter').value = '';
        document.getElementById('section_filter').innerHTML = '<option value="">Select Section</option>';
        document.getElementById('section_filter').disabled = true;
        document.getElementById('start_date').value = '';
        document.getElementById('end_date').value = '';
        
        document.getElementById('invoicesContainer').innerHTML = `
            <div class="bg-white p-8 rounded-lg text-center">
                <i class="fas fa-file-invoice-dollar text-4xl text-gray-300 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-600">Please select a class and section to view invoices</h3>
            </div>
        `;
    }
}

// Global function for Paystack payment
function initiatePaystackPayment(invoiceId, amount, email) {
    // Convert amount to kobo (Paystack requires amount in kobo)
    const amountInKobo = amount * 100;
    
    // Create a form to submit to paystack_redirect.php
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'paystack_redirect.php';
    
    const invoiceInput = document.createElement('input');
    invoiceInput.type = 'hidden';
    invoiceInput.name = 'invoice_id';
    invoiceInput.value = invoiceId;
    
    const amountInput = document.createElement('input');
    amountInput.type = 'hidden';
    amountInput.name = 'amount';
    amountInput.value = amountInKobo;
    
    const emailInput = document.createElement('input');
    emailInput.type = 'hidden';
    emailInput.name = 'email';
    emailInput.value = email || 'admin@school.com';
    
    form.appendChild(invoiceInput);
    form.appendChild(amountInput);
    form.appendChild(emailInput);
    
    document.body.appendChild(form);
    form.submit();
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('paymentModal');
    if (event.target === modal) {
        invoiceManager.closePaymentModal();
    }
}

// Initialize invoice manager when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.invoiceManager = new InvoiceManager();
});
</script>

<?php
include 'include/footer.php';
?>