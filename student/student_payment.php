<?php
ob_start();
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in as a student
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'student') {
    header('Location: portal_login.php');
    exit();
}

$student_id = $_SESSION['user_id'];
$success = '';
$error = '';
$show_payment_form = false;
$selected_invoice = null;

// Fetch student details
$student_query = "SELECT s.*, c.class_name, sec.section_name 
                  FROM students s 
                  LEFT JOIN classes c ON s.class = c.id 
                  LEFT JOIN sections sec ON s.section = sec.id 
                  WHERE s.id = $student_id";
$student_result = mysqli_query($conn, $student_query);
$student = mysqli_fetch_assoc($student_result);

// Fetch invoices for this student
$invoices_query = "SELECT i.*, 
                  (SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE p.invoice_id = i.id) as paid_amount
                  FROM invoices i
                  WHERE i.student_id = $student_id
                  ORDER BY i.created_at DESC";
$invoices_result = mysqli_query($conn, $invoices_query);
$invoices = [];
while ($invoice = mysqli_fetch_assoc($invoices_result)) {
    $invoices[] = $invoice;
}

// Calculate total statistics
$total_amount = 0;
$total_paid = 0;
$total_balance = 0;
$paid_invoices = 0;
$pending_invoices = 0;

foreach ($invoices as $invoice) {
    $total_amount += $invoice['amount'];
    $total_paid += $invoice['paid_amount'];
    $balance = $invoice['amount'] - $invoice['paid_amount'];
    $total_balance += $balance;
    
    if ($balance <= 0) {
        $paid_invoices++;
    } else {
        $pending_invoices++;
    }
}

// Handle payment recording
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['record_payment'])) {
        $invoice_id = intval($_POST['invoice_id']);
        $amount = floatval($_POST['amount']);
        $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
        $transaction_id = mysqli_real_escape_string($conn, $_POST['transaction_id']);
        
        // Validate inputs
        if ($amount <= 0 || empty($payment_method)) {
            $error = "Please fill all required fields with valid values.";
        } else {
            // Check if payment amount doesn't exceed invoice balance
            $check_balance_query = "SELECT amount, 
                                   (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = $invoice_id) as total_paid
                                   FROM invoices WHERE id = $invoice_id AND student_id = $student_id";
            $balance_result = mysqli_query($conn, $check_balance_query);
            $balance_data = mysqli_fetch_assoc($balance_result);
            
            $balance = $balance_data['amount'] - $balance_data['total_paid'];
            
            if ($amount > $balance) {
                $error = "Payment amount cannot exceed the outstanding balance of ₦" . number_format($balance, 2);
            } else {
                // FIXED: Added student_id to the INSERT query to match your table structure
                $insert_query = "INSERT INTO payments (invoice_id, student_id, amount, payment_method, transaction_id, recorded_by, payment_date) 
                                 VALUES ($invoice_id, $student_id, $amount, '$payment_method', '$transaction_id', $student_id, NOW())";
                
                if (mysqli_query($conn, $insert_query)) {
                    // Update invoice status if fully paid
                    $new_balance = $balance - $amount;
                    if ($new_balance <= 0) {
                        $update_query = "UPDATE invoices SET status = 'paid' WHERE id = $invoice_id";
                        mysqli_query($conn, $update_query);
                    }
                    
                    $success = "Payment recorded successfully!";
                    // Reset payment form
                    $show_payment_form = false;
                    // Refresh page to show updated data
                    echo '<script>window.location.href = "invoice.php";</script>';
                    exit();
                } else {
                    $error = "Error recording payment: " . mysqli_error($conn);
                }
            }
        }
    }
    
    // Handle Paystack payment initiation
    if (isset($_POST['pay_with_paystack'])) {
        $invoice_id = intval($_POST['invoice_id']);
        $amount = floatval($_POST['amount']);
        
        // Check if payment amount doesn't exceed invoice balance
        $check_balance_query = "SELECT amount, 
                               (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = $invoice_id) as total_paid
                               FROM invoices WHERE id = $invoice_id AND student_id = $student_id";
        $balance_result = mysqli_query($conn, $check_balance_query);
        $balance_data = mysqli_fetch_assoc($balance_result);
        
        $balance = $balance_data['amount'] - $balance_data['total_paid'];
        
        if ($amount > $balance) {
            $error = "Payment amount cannot exceed the outstanding balance of ₦" . number_format($balance, 2);
        } else {
            // Redirect to Paystack payment page
            $amount_in_kobo = $amount * 100; // Paystack expects amount in kobo
            
            // Store payment details in session for verification after payment
            $_SESSION['pending_payment'] = [
                'invoice_id' => $invoice_id,
                'amount' => $amount,
                'payment_method' => 'paystack',
                'timestamp' => time()
            ];
            
            // Redirect to Paystack
            header("Location: paystack_redirect.php?invoice_id=$invoice_id&amount=$amount_in_kobo&email=" . urlencode($student['email']));
            exit();
        }
    }
    
    // Handle "Pay Now" button click to show payment form
    if (isset($_POST['show_payment_form'])) {
        $invoice_id = intval($_POST['invoice_id']);
        
        // Find the selected invoice
        foreach ($invoices as $invoice) {
            if ($invoice['id'] == $invoice_id) {
                $selected_invoice = $invoice;
                $show_payment_form = true;
                break;
            }
        }
        
        if ($selected_invoice) {
            $balance = $selected_invoice['amount'] - $selected_invoice['paid_amount'];
            $selected_invoice['balance'] = $balance;
        }
    }
    
    // Handle cancel payment form
    if (isset($_POST['cancel_payment'])) {
        $show_payment_form = false;
        $selected_invoice = null;
    }
}

// Pagination for payment history
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 5; // Number of records per page
$offset = ($page - 1) * $per_page;

// Get total number of payments
$total_payments_query = "SELECT COUNT(*) as total 
                         FROM payments p
                         JOIN invoices i ON p.invoice_id = i.id
                         WHERE i.student_id = $student_id";
$total_payments_result = mysqli_query($conn, $total_payments_query);
$total_payments_data = mysqli_fetch_assoc($total_payments_result);
$total_payments = $total_payments_data['total'];

// Calculate total pages
$total_pages = ceil($total_payments / $per_page);

// Fetch payment history for this student with pagination
$payments_query = "SELECT p.*, i.description, i.amount as invoice_amount
                   FROM payments p
                   JOIN invoices i ON p.invoice_id = i.id
                   WHERE p.student_id = $student_id
                   ORDER BY p.payment_date DESC
                   LIMIT $offset, $per_page";
$payments_result = mysqli_query($conn, $payments_query);
$payments = [];
while ($payment = mysqli_fetch_assoc($payments_result)) {
    $payments[] = $payment;
}

// Calculate money paid and unpaid by payment method
$payment_method_stats_query = "SELECT 
                                payment_method,
                                COUNT(*) as total_payments,
                                SUM(amount) as total_amount
                               FROM payments 
                               WHERE student_id = $student_id 
                               GROUP BY payment_method 
                               ORDER BY total_amount DESC";
$payment_method_stats_result = mysqli_query($conn, $payment_method_stats_query);
$payment_method_stats = [];
$total_by_method = 0;
while ($stat = mysqli_fetch_assoc($payment_method_stats_result)) {
    $payment_method_stats[] = $stat;
    $total_by_method += $stat['total_amount'];
}

// Get recent payments (last 7 days)
$recent_payments_query = "SELECT 
                            p.*,
                            i.description as invoice_description,
                            DATE(p.payment_date) as payment_day,
                            SUM(p.amount) as daily_total
                          FROM payments p
                          JOIN invoices i ON p.invoice_id = i.id
                          WHERE p.student_id = $student_id 
                            AND p.payment_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                          GROUP BY DATE(p.payment_date), i.description, p.payment_method
                          ORDER BY p.payment_date DESC";
$recent_payments_result = mysqli_query($conn, $recent_payments_query);
$recent_payments = [];
while ($recent = mysqli_fetch_assoc($recent_payments_result)) {
    $recent_payments[] = $recent;
}
?>

<style>
  
    
 
    
    .stat-card {
        background: white;
 
  
        padding: 1.5rem;
        border-left: 4px solid;
    }
    
    .stat-card.total { border-left-color: #3b82f6; }
    .stat-card.paid { border-left-color: #10b981; }
    .stat-card.balance { border-left-color: #ef4444; }
    .stat-card.pending { border-left-color: #f59e0b; }
    .stat-card.method { border-left-color: #8b5cf6; }
    
    .invoice-item {
        background: white;

        border: 1px solid #e5e7eb;
        padding: 1rem;
        transition: all 0.3s ease;
    }
    
    .invoice-item:hover {
        border-color: #3b82f6;
        transform: translateY(-2px);
    }
    
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .badge-paid { background: #dcfce7; color: #166534; }
    .badge-partial { background: #fef3c7; color: #92400e; }
    .badge-unpaid { background: #fee2e2; color: #991b1b; }
    
    .progress-bar {
        height: 8px;
        border-radius: 4px;
        background: #e5e7eb;
        overflow: hidden;
    }
    
    .progress-fill {
        height: 100%;
        border-radius: 4px;
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        transition: width 0.3s ease;
    }
    
    .payment-card {
        background: white;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        padding: 1rem;
        transition: all 0.3s ease;
    }
    
    .payment-card:hover {
        border-color: #10b981;
        background: #f0fdf4;
    }
    
    .btn-primary {
        background: #3b82f6;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }
    
    .btn-primary:hover {
        background: #2563eb;
        transform: translateY(-2px);
    }
    
    .btn-success {
        background: #10b981;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }
    
    .btn-success:hover {
        background: #059669;
        transform: translateY(-2px);
    }
    
    .btn-paystack {
        background: #0055FF;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }
    
    .btn-paystack:hover {
        background: #0044CC;
        transform: translateY(-2px);
    }
    
    .btn-secondary {
        background: #6b7280;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }
    
    .btn-secondary:hover {
        background: #4b5563;
        transform: translateY(-2px);
    }
    
    .form-input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: white;
        transition: all 0.3s ease;
    }
    
    .form-input:focus {
        outline: none;
        border-color: #3b82f6;
   
    }
    
    .alert-success {
        background: #dcfce7;
        border: 1px solid #86efac;
        color: #166534;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
    
    .alert-error {
        background: #fee2e2;
        border: 1px solid #fca5a5;
        color: #991b1b;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
    
    .payment-form-section {
        background: white;
        border-radius: 12px;
   
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        border: 2px solid #3b82f6;
    }
    
    .payment-method-buttons {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .method-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-weight: 500;
        margin-right: 0.5rem;
        margin-bottom: 0.5rem;
    }
    
    .method-cash { background: #dcfce7; color: #166534; }
    .method-transfer { background: #dbeafe; color: #1e40af; }
    .method-paystack { background: #e0e7ff; color: #3730a3; }
    .method-other { background: #f3f4f6; color: #4b5563; }
    
    .recent-payment-item {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        transition: all 0.3s ease;
    }
    
    .recent-payment-item:hover {
        border-color: #10b981;
        background: #f0fdf4;
    }
    
    .method-icon {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 0.75rem;
    }
    
    .method-icon.cash { background: #dcfce7; color: #166534; }
    .method-icon.transfer { background: #dbeafe; color: #1e40af; }
    .method-icon.paystack { background: #e0e7ff; color: #3730a3; }
    .method-icon.other { background: #f3f4f6; color: #4b5563; }
</style>

<main class="main">
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-6">
        <!-- Header Section -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">My Invoices & Payments</h1>
                    <p class="text-gray-600 mt-1">Manage your school fees and payment history</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right hidden md:block">
                        <p class="text-sm text-gray-600">Student: <?php echo $student['full_name']; ?></p>
                        <p class="text-sm text-gray-600 font-medium"><?php echo date('l, F j, Y'); ?></p>
                    </div>
                    <div class="relative">
                        <?php if (!empty($student['photo'])): ?>
                            <img src="../uploads/<?php echo $student['photo']; ?>" 
                                 alt="Profile" 
                                 class="w-12 h-12 rounded-full border-2 border-white shadow-md object-cover">
                        <?php else: ?>
                            <div class="w-12 h-12 rounded-full border-2 border-white shadow-md bg-gradient-to-r from-blue-500 to-purple-600 flex items-center justify-center text-white font-bold text-lg">
                                <?php echo substr($student['full_name'], 0, 1); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert-success mb-6 flex items-center gap-3">
                <i class="fas fa-check-circle text-xl"></i>
                <div><?php echo $success; ?></div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert-error mb-6 flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-xl"></i>
                <div><?php echo $error; ?></div>
            </div>
        <?php endif; ?>

        <!-- Payment Form Section (Shown when making payment) -->
        <?php if ($show_payment_form && $selected_invoice): ?>
        <div class="payment-form-section">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Make Payment</h3>
                <form method="POST" action="">
                    <button type="submit" name="cancel_payment" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </form>
            </div>
            
            <div class="mb-4">
                <p class="text-sm text-gray-600">Invoice:</p>
                <p class="font-medium text-gray-800"><?php echo $selected_invoice['description']; ?></p>
                <div class="grid grid-cols-2 gap-4 mt-2">
                    <div>
                        <p class="text-sm text-gray-600">Total Amount:</p>
                        <p class="font-semibold">₦<?php echo number_format($selected_invoice['amount'], 2); ?></p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Balance Due:</p>
                        <p class="font-semibold text-red-600">₦<?php echo number_format($selected_invoice['balance'], 2); ?></p>
                    </div>
                </div>
            </div>
            
            <form method="POST" action="" id="paymentForm">
                <input type="hidden" name="invoice_id" value="<?php echo $selected_invoice['id']; ?>">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Amount to Pay (₦)</label>
                    <input type="number" 
                           step="0.01" 
                           min="0.01" 
                           max="<?php echo $selected_invoice['balance']; ?>" 
                           name="amount" 
                           value="<?php echo $selected_invoice['balance']; ?>"
                           class="form-input" 
                           required
                           onchange="togglePaymentButtons()">
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                    <select name="payment_method" id="payment_method" class="form-input" required onchange="togglePaymentButtons()">
                        <option value="">Select Method</option>
                        <option value="cash">Cash</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="paystack">Paystack (Online)</option>
                    </select>
                </div>
                
                <div class="mb-4" id="transaction_id_field">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Transaction ID (Optional)</label>
                    <input type="text" name="transaction_id" class="form-input" placeholder="Enter transaction reference">
                </div>
                
                <div class="payment-method-buttons" id="payment_buttons">
                    <button type="submit" name="record_payment" id="record_payment_btn" class="btn-success hidden">
                        <i class="fas fa-save mr-2"></i> Record Payment
                    </button>
                    <button type="submit" name="pay_with_paystack" id="paystack_btn" class="btn-paystack hidden">
                        <i class="fas fa-credit-card mr-2"></i> Pay with Paystack
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="stat-card total">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">₦<?php echo number_format($total_amount, 2); ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Total Invoiced</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                        <i class="fas fa-file-invoice-dollar text-blue-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card paid">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">₦<?php echo number_format($total_paid, 2); ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Total Paid</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card balance">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">₦<?php echo number_format($total_balance, 2); ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Outstanding Balance</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-red-100 flex items-center justify-center">
                        <i class="fas fa-exclamation-circle text-red-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card pending">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800"><?php echo $pending_invoices; ?></h3>
                        <p class="text-gray-600 text-sm mt-1">Pending Invoices</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-yellow-100 flex items-center justify-center">
                        <i class="fas fa-clock text-yellow-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Methods Statistics -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Payment Methods Breakdown -->
            <div class="invoice-card">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Payment Methods</h2>
                
                <?php if (!empty($payment_method_stats)): ?>
                    <div class="space-y-4">
                        <?php foreach ($payment_method_stats as $stat): 
                            $percentage = $total_by_method > 0 ? ($stat['total_amount'] / $total_by_method) * 100 : 0;
                            $method_class = '';
                            $method_icon = '';
                            switch(strtolower($stat['payment_method'])) {
                                case 'cash':
                                    $method_class = 'method-cash';
                                    $method_icon = 'fa-money-bill';
                                    break;
                                case 'bank_transfer':
                                    $method_class = 'method-transfer';
                                    $method_icon = 'fa-university';
                                    break;
                                case 'paystack':
                                    $method_class = 'method-paystack';
                                    $method_icon = 'fa-credit-card';
                                    break;
                                default:
                                    $method_class = 'method-other';
                                    $method_icon = 'fa-wallet';
                            }
                        ?>
                            <div class="mb-3">
                                <div class="flex justify-between items-center mb-1">
                                    <div class="flex items-center">
                                        <span class="method-badge <?php echo $method_class; ?>">
                                            <i class="fas <?php echo $method_icon; ?> mr-1"></i>
                                            <?php echo ucfirst(str_replace('_', ' ', $stat['payment_method'])); ?>
                                        </span>
                                        <span class="text-sm text-gray-600 ml-2">
                                            <?php echo $stat['total_payments']; ?> payment(s)
                                        </span>
                                    </div>
                                    <span class="font-semibold text-gray-800">
                                        ₦<?php echo number_format($stat['total_amount'], 2); ?>
                                    </span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <div class="text-right text-xs text-gray-500 mt-1">
                                    <?php echo number_format($percentage, 1); ?>% of total paid
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="mt-4 p-3 bg-blue-50 rounded-lg">
                            <div class="flex justify-between items-center">
                                <span class="font-medium text-blue-800">Total Paid by All Methods:</span>
                                <span class="text-lg font-bold text-blue-800">₦<?php echo number_format($total_by_method, 2); ?></span>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-credit-card text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No payment method data available</p>
                        <p class="text-sm text-gray-400">Payment method statistics will appear here after making payments</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Recent Payments -->
            <div class="invoice-card">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Recent Payments (Last 7 Days)</h2>
                
                <?php if (!empty($recent_payments)): ?>
                    <div class="space-y-3">
                        <?php foreach ($recent_payments as $recent): 
                            $method_icon_class = '';
                            $method_text_class = '';
                            switch(strtolower($recent['payment_method'])) {
                                case 'cash':
                                    $method_icon_class = 'cash';
                                    $method_text_class = 'text-green-700';
                                    break;
                                case 'bank_transfer':
                                    $method_icon_class = 'transfer';
                                    $method_text_class = 'text-blue-700';
                                    break;
                                case 'paystack':
                                    $method_icon_class = 'paystack';
                                    $method_text_class = 'text-purple-700';
                                    break;
                                default:
                                    $method_icon_class = 'other';
                                    $method_text_class = 'text-gray-700';
                            }
                        ?>
                            <div class="recent-payment-item">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start">
                                        <div class="method-icon <?php echo $method_icon_class; ?>">
                                            <i class="fas <?php echo $method_icon_class === 'cash' ? 'fa-money-bill' : 
                                                                ($method_icon_class === 'transfer' ? 'fa-university' : 
                                                                ($method_icon_class === 'paystack' ? 'fa-credit-card' : 'fa-wallet')); ?>"></i>
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-800"><?php echo $recent['invoice_description']; ?></p>
                                            <p class="text-sm <?php echo $method_text_class; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $recent['payment_method'])); ?>
                                                <span class="text-gray-500 ml-2">•</span>
                                                <span class="text-gray-600 ml-2"><?php echo date('M j', strtotime($recent['payment_day'])); ?></span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-bold text-green-600">₦<?php echo number_format($recent['daily_total'], 2); ?></p>
                                        <p class="text-xs text-gray-500"><?php echo date('g:i A', strtotime($recent['payment_date'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No recent payments</p>
                        <p class="text-sm text-gray-400">Payments made in the last 7 days will appear here</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Invoices Section -->
        <div class="invoice-card">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-gray-800">My Invoices</h2>
                <div class="text-sm text-gray-600 mt-2 md:mt-0">
                    <?php echo count($invoices); ?> invoice(s) • 
                    <?php echo $paid_invoices; ?> paid • 
                    <?php echo $pending_invoices; ?> pending
                </div>
            </div>
            
            <?php if (!empty($invoices)): ?>
                <div class="space-y-4">
                    <?php foreach ($invoices as $invoice): 
                        $balance = $invoice['amount'] - $invoice['paid_amount'];
                        $status = $balance <= 0 ? 'paid' : ($invoice['paid_amount'] > 0 ? 'partial' : 'unpaid');
                        $percentage_paid = $invoice['amount'] > 0 ? ($invoice['paid_amount'] / $invoice['amount']) * 100 : 0;
                    ?>
                        <div class="invoice-item">
                            <div class="flex flex-col md:flex-row md:items-start justify-between mb-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <h3 class="text-lg font-semibold text-gray-800"><?php echo $invoice['description']; ?></h3>
                                        <span class="status-badge badge-<?php echo $status; ?>">
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-3">
                                        <div>
                                            <p class="text-sm text-gray-600">Total Amount</p>
                                            <p class="font-semibold">₦<?php echo number_format($invoice['amount'], 2); ?></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Amount Paid</p>
                                            <p class="font-semibold text-green-600">₦<?php echo number_format($invoice['paid_amount'], 2); ?></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Balance Due</p>
                                            <p class="font-semibold <?php echo $balance > 0 ? 'text-red-600' : 'text-gray-800'; ?>">
                                                ₦<?php echo number_format($balance, 2); ?>
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="flex justify-between text-sm text-gray-600 mb-1">
                                            <span>Payment Progress</span>
                                            <span><?php echo number_format($percentage_paid, 1); ?>%</span>
                                        </div>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $percentage_paid; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-3 md:mt-0 md:ml-4">
                                    <div class="text-right mb-2">
                                        <p class="text-sm text-gray-600">Due Date</p>
                                        <p class="text-sm font-medium <?php echo strtotime($invoice['due_date']) < time() && $balance > 0 ? 'text-red-600' : 'text-gray-800'; ?>">
                                            <?php echo date('M j, Y', strtotime($invoice['due_date'])); ?>
                                            <?php if (strtotime($invoice['due_date']) < time() && $balance > 0): ?>
                                                <span class="text-red-500 text-xs">(Overdue)</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    
                                    <?php if ($balance > 0): ?>
                                        <form method="POST" action="" class="mt-2">
                                            <input type="hidden" name="invoice_id" value="<?php echo $invoice['id']; ?>">
                                            <button type="submit" name="show_payment_form" class="btn-success inline-flex items-center gap-2 w-full justify-center">
                                                <i class="fas fa-money-bill-wave"></i>
                                                <span>Pay Now</span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <div class="text-center">
                                            <span class="text-green-600 font-medium inline-flex items-center gap-1">
                                                <i class="fas fa-check-circle"></i>
                                                Paid in Full
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <div class="text-gray-300 mb-4">
                        <i class="fas fa-file-invoice-dollar text-6xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-800 mb-2">No Invoices Found</h3>
                    <p class="text-gray-600">Your invoices will appear here once they are created by the administrator.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Payment History Section -->
        <div class="invoice-card">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                <h2 class="text-lg font-semibold text-gray-800">Payment History</h2>
                <div class="text-sm text-gray-600 mt-2 md:mt-0">
                    <?php echo $total_payments; ?> payment(s) • Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </div>
            </div>
            
            <?php if (!empty($payments)): ?>
                <div class="space-y-3">
                    <?php foreach ($payments as $payment): ?>
                        <div class="payment-card">
                            <div class="flex flex-col md:flex-row md:items-center justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <h4 class="font-medium text-gray-800"><?php echo $payment['description']; ?></h4>
                                        <span class="text-xs px-2 py-1 bg-blue-100 text-blue-800 rounded">
                                            <?php echo ucfirst($payment['payment_method']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-calendar text-gray-500"></i>
                                            <span class="text-sm text-gray-600"><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-money-bill text-green-500"></i>
                                            <span class="text-sm text-gray-600">₦<?php echo number_format($payment['amount'], 2); ?></span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <i class="fas fa-receipt text-blue-500"></i>
                                            <span class="text-sm text-gray-600 truncate">
                                                <?php echo !empty($payment['transaction_id']) ? $payment['transaction_id'] : 'No Transaction ID'; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-3 md:mt-0 md:ml-4">
                                    <a href="download_receipt.php?payment_id=<?php echo $payment['id']; ?>" target="_blank"
                                       class="btn-primary inline-flex items-center gap-2 w-full justify-center">
                                        <i class="fas fa-download"></i>
                                        <span>Download Receipt</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="mt-6 flex justify-center">
                    <nav class="inline-flex rounded-md shadow">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>" class="px-3 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 inline-flex items-center gap-1">
                                <i class="fas fa-chevron-left text-xs"></i>
                                <span>Previous</span>
                            </a>
                        <?php endif; ?>
                        
                        <?php 
                        // Show page numbers
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $start_page + 4);
                        
                        if ($end_page - $start_page < 4) {
                            $start_page = max(1, $end_page - 4);
                        }
                        
                        for ($i = $start_page; $i <= $end_page; $i++): 
                        ?>
                            <a href="?page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'; ?> px-3 py-2 border-t border-b text-sm font-medium">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>" class="px-3 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 inline-flex items-center gap-1">
                                <span>Next</span>
                                <i class="fas fa-chevron-right text-xs"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-8">
                    <div class="text-gray-300 mb-4">
                        <i class="fas fa-history text-5xl"></i>
                    </div>
                    <p class="text-gray-600">No payment history found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    function togglePaymentButtons() {
        const paymentMethod = document.getElementById('payment_method');
        const transactionIdField = document.getElementById('transaction_id_field');
        const recordPaymentBtn = document.getElementById('record_payment_btn');
        const paystackBtn = document.getElementById('paystack_btn');
        
        if (!paymentMethod) return;
        
        if (paymentMethod.value === 'paystack') {
            transactionIdField.classList.add('hidden');
            recordPaymentBtn.classList.add('hidden');
            paystackBtn.classList.remove('hidden');
        } else {
            transactionIdField.classList.remove('hidden');
            recordPaymentBtn.classList.remove('hidden');
            paystackBtn.classList.add('hidden');
        }
    }
    
    // Initialize button visibility on page load
    document.addEventListener('DOMContentLoaded', function() {
        togglePaymentButtons();
        
        // Auto-select Paystack if Paystack button was clicked
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('payment_method') === 'paystack') {
            const paymentMethod = document.getElementById('payment_method');
            if (paymentMethod) {
                paymentMethod.value = 'paystack';
                togglePaymentButtons();
            }
        }
    });
    </script>
</body>
</html>
</main>

<?php
include 'include/footer.php';
mysqli_close($conn);
ob_end_flush();
?>