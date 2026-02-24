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

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];

$response = ['success' => false, 'message' => '', 'data' => []];

try {
    if (!isset($_POST['action'])) {
        throw new Exception("No action specified");
    }

    $action = $_POST['action'];
    
    if ($action == 'create_invoices') {
        // Validate required fields
        $required_fields = ['class_id', 'section_id', 'description', 'amount', 'due_date'];
        
        $missing_fields = [];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                $missing_fields[] = $field;
            }
        }
        
        if (!empty($missing_fields)) {
            throw new Exception("Please fill in all required fields: " . implode(', ', $missing_fields));
        }
        
        // Get all form data
        $class_id = intval($_POST['class_id']);
        $section_id = intval($_POST['section_id']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $amount = floatval($_POST['amount']);
        $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);
        
        // Handle students array
        if (!isset($_POST['students']) || empty($_POST['students'])) {
            throw new Exception("Please select at least one student.");
        }
        
        // Decode JSON string of students
        $students = json_decode($_POST['students'], true);
        
        if (!is_array($students) || empty($students)) {
            throw new Exception("Please select at least one student.");
        }
        
        // Validate inputs
        if ($amount <= 0) {
            throw new Exception("Amount must be greater than 0.");
        }

        // Begin transaction
        mysqli_begin_transaction($conn);
        
        try {
            $created_count = 0;
            $existing_count = 0;
            $errors = [];
            
            foreach ($students as $student_id) {
                $student_id = intval($student_id);
                
                if ($student_id <= 0) {
                    continue; // Skip invalid student IDs
                }
                
                // Check if invoice already exists for this student and description
                $check_query = "SELECT id FROM invoices WHERE student_id = $student_id AND description = '$description' AND status = 'unpaid'";
                $check_result = mysqli_query($conn, $check_query);
                
                if (mysqli_num_rows($check_result) == 0) {
                    $insert_query = "INSERT INTO invoices (student_id, description, amount, due_date, created_by, created_at) 
                                     VALUES ($student_id, '$description', $amount, '$due_date', $admin_id, NOW())";
                    
                    if (mysqli_query($conn, $insert_query)) {
                        $created_count++;
                    } else {
                        $errors[] = "Failed to create invoice for student ID: $student_id - " . mysqli_error($conn);
                    }
                } else {
                    $existing_count++;
                }
            }
            
            if (!empty($errors)) {
                throw new Exception("Some invoices could not be created: " . implode('; ', $errors));
            }
            
            // Commit transaction
            mysqli_commit($conn);
            
            $response['success'] = true;
            $message = "Invoices created successfully! ";
            $message .= "Created: $created_count invoices";
            if ($existing_count > 0) {
                $message .= " | Already existed: $existing_count invoices";
            }
            $message .= " (Created by " . $admin_name . " at " . date('Y-m-d H:i:s') . ")";
            
            $response['message'] = $message;
            $response['data']['created_count'] = $created_count;
            $response['data']['existing_count'] = $existing_count;
            
        } catch (Exception $e) {
            // Rollback transaction on error
            mysqli_rollback($conn);
            throw new Exception("Error creating invoices: " . $e->getMessage());
        }
    }
    elseif ($action == 'delete_payment') {
        if (!isset($_POST['payment_id'])) {
            throw new Exception("Payment ID is required");
        }
        
        $payment_id = intval($_POST['payment_id']);
        
        $delete_query = "DELETE FROM payments WHERE id = $payment_id";
        if (mysqli_query($conn, $delete_query)) {
            $response['success'] = true;
            $response['message'] = "Payment deleted successfully!";
        } else {
            throw new Exception("Error deleting payment: " . mysqli_error($conn));
        }
    }
    elseif ($action == 'delete_selected_payments') {
        if (!isset($_POST['payment_ids']) || empty($_POST['payment_ids'])) {
            throw new Exception("Please select at least one payment to delete.");
        }
        
        // Decode JSON string of payment IDs
        $payment_ids = json_decode($_POST['payment_ids'], true);
        
        if (!is_array($payment_ids) || empty($payment_ids)) {
            throw new Exception("Please select at least one payment to delete.");
        }
        
        $payment_ids = array_map('intval', $payment_ids);
        $payment_ids_str = implode(',', $payment_ids);
        
        $delete_query = "DELETE FROM payments WHERE id IN ($payment_ids_str)";
        if (mysqli_query($conn, $delete_query)) {
            $response['success'] = true;
            $response['message'] = "Selected payments deleted successfully!";
            $response['data']['deleted_count'] = count($payment_ids);
        } else {
            throw new Exception("Error deleting payments: " . mysqli_error($conn));
        }
    }
    else {
        throw new Exception("Unknown action: " . $action);
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Payment AJAX Error: " . $e->getMessage());
}

echo json_encode($response);
exit();
?>