<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include '../config/conn.php';

// Set JSON header first
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access. Please log in.']);
    exit();
}

$admin_id = $_SESSION['user_id'];
$response = ['success' => false, 'message' => '', 'data' => []];

try {
    if (!isset($_POST['action'])) {
        throw new Exception("No action specified");
    }

    $action = $_POST['action'];
    
    if ($action == 'get_invoices') {
        $class_id = isset($_POST['class_id']) ? intval($_POST['class_id']) : 0;
        $section_id = isset($_POST['section_id']) ? intval($_POST['section_id']) : 0;
        $start_date = isset($_POST['start_date']) ? mysqli_real_escape_string($conn, $_POST['start_date']) : '';
        $end_date = isset($_POST['end_date']) ? mysqli_real_escape_string($conn, $_POST['end_date']) : '';
        
        $invoices = [];
        
        if ($class_id > 0 && $section_id > 0) {
            // Build the base query
            $invoices_query = "SELECT i.*, s.full_name, s.student_id, s.roll_number, 
                              (SELECT COALESCE(SUM(amount), 0) FROM payments p WHERE p.invoice_id = i.id) as paid_amount
                              FROM invoices i
                              JOIN students s ON i.student_id = s.id
                              WHERE s.class = $class_id AND s.section = $section_id";
            
            // Add date filter if provided
            if (!empty($start_date) && !empty($end_date)) {
                $start_date_formatted = date('Y-m-d', strtotime($start_date));
                $end_date_formatted = date('Y-m-d', strtotime($end_date));
                $invoices_query .= " AND DATE(i.created_at) BETWEEN '$start_date_formatted' AND '$end_date_formatted'";
            }
            
            $invoices_query .= " ORDER BY i.created_at DESC";
            
            $invoices_result = mysqli_query($conn, $invoices_query);
            if ($invoices_result && mysqli_num_rows($invoices_result) > 0) {
                while ($invoice = mysqli_fetch_assoc($invoices_result)) {
                    $invoices[] = $invoice;
                }
            }
        }
        
        $response['success'] = true;
        $response['data']['invoices'] = $invoices;
        $response['data']['count'] = count($invoices);
    }
    elseif ($action == 'record_payment') {
        // Validate required fields
        $required_fields = ['invoice_id', 'amount', 'payment_method'];
        
        $missing_fields = [];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            throw new Exception("Please fill in all required fields: " . implode(', ', $missing_fields));
        }
        
        $invoice_id = intval($_POST['invoice_id']);
        $amount = floatval($_POST['amount']);
        $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
        $transaction_id = mysqli_real_escape_string($conn, $_POST['transaction_id'] ?? '');
        
        // Validate inputs
        if ($amount <= 0) {
            throw new Exception("Amount must be greater than 0.");
        }

        // First, get the student_id from the invoice
        $student_query = "SELECT student_id, amount FROM invoices WHERE id = $invoice_id";
        $student_result = mysqli_query($conn, $student_query);
        
        if ($student_result && mysqli_num_rows($student_result) > 0) {
            $student_data = mysqli_fetch_assoc($student_result);
            $student_id = $student_data['student_id'];
            $invoice_amount = $student_data['amount'];
            $recorded_by = $_SESSION['user_id'];
            
            if (empty($student_id)) {
                throw new Exception("Error: Student ID is missing from the invoice.");
            }
            
            // Check if payment amount exceeds invoice balance
            $balance_query = "SELECT 
                            $invoice_amount - COALESCE(SUM(amount), 0) as remaining_balance 
                            FROM payments WHERE invoice_id = $invoice_id";
            $balance_result = mysqli_query($conn, $balance_query);
            $balance_data = mysqli_fetch_assoc($balance_result);
            $remaining_balance = $balance_data['remaining_balance'] ?? $invoice_amount;
            
            if ($amount > $remaining_balance) {
                throw new Exception("Payment amount (₦" . number_format($amount, 2) . ") exceeds remaining balance (₦" . number_format($remaining_balance, 2) . ").");
            }
            
            // Insert payment
            $insert_query = "INSERT INTO payments (invoice_id, student_id, amount, payment_method, transaction_id, recorded_by, payment_date) 
                           VALUES ($invoice_id, $student_id, $amount, '$payment_method', '$transaction_id', $recorded_by, NOW())";
            
            if (mysqli_query($conn, $insert_query)) {
                // Update invoice status if fully paid
                $check_paid_query = "SELECT 
                                    (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = $invoice_id) as total_paid";
                $paid_result = mysqli_query($conn, $check_paid_query);
                
                if ($paid_result) {
                    $paid_data = mysqli_fetch_assoc($paid_result);
                    $total_paid = $paid_data['total_paid'];
                    
                    if ($total_paid >= $invoice_amount) {
                        $update_query = "UPDATE invoices SET status = 'paid' WHERE id = $invoice_id";
                        mysqli_query($conn, $update_query);
                    } elseif ($total_paid > 0) {
                        $update_query = "UPDATE invoices SET status = 'partial' WHERE id = $invoice_id";
                        mysqli_query($conn, $update_query);
                    }
                    
                    $response['success'] = true;
                    $response['message'] = "Payment recorded successfully!";
                    $response['data']['payment_id'] = mysqli_insert_id($conn);
                    $response['data']['total_paid'] = $total_paid;
                    $response['data']['remaining_balance'] = $invoice_amount - $total_paid;
                } else {
                    throw new Exception("Error checking payment status: " . mysqli_error($conn));
                }
            } else {
                throw new Exception("Error recording payment: " . mysqli_error($conn));
            }
        } else {
            throw new Exception("Error: Could not find invoice or student information.");
        }
    }
    else {
        throw new Exception("Unknown action: " . $action);
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Invoice AJAX Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>