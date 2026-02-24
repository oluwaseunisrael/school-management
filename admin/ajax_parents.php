<?php
session_start();
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Set JSON header
header('Content-Type: application/json');

// Initialize response
$response = ['success' => false, 'message' => '', 'errors' => []];

try {
    // Get action
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_parent' || $action === 'update_parent') {
        // Get form data
        $fullname = mysqli_real_escape_string($conn, trim($_POST['fullname'] ?? ''));
        $username = mysqli_real_escape_string($conn, trim($_POST['username'] ?? ''));
        $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
        $gender = mysqli_real_escape_string($conn, $_POST['gender'] ?? '');
        $birth = mysqli_real_escape_string($conn, $_POST['birth'] ?? '');
        $address = mysqli_real_escape_string($conn, trim($_POST['address'] ?? ''));
        $contact = mysqli_real_escape_string($conn, trim($_POST['contact'] ?? ''));
        $password = $_POST['password'] ?? '';
        $parent_id = $_POST['parent_id'] ?? '';
        
        $edit_mode = ($action === 'update_parent');
        
        // Validate required fields
        $errors = [];
        
        if (empty($fullname)) $errors['fullname'] = "Full name is required";
        if (empty($username)) $errors['username'] = "Username is required";
        if (empty($email)) $errors['email'] = "Email is required";
        if (empty($gender)) $errors['gender'] = "Gender is required";
        if (empty($birth)) $errors['birth'] = "Date of birth is required";
        if (empty($address)) $errors['address'] = "Address is required";
        if (empty($contact)) $errors['contact'] = "Contact number is required";
        
        // Validate email format
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Invalid email format";
        }
        
        // Validate contact number
        if (!empty($contact) && !preg_match('/^[0-9]{10,15}$/', $contact)) {
            $errors['contact'] = "Contact number must be 10-15 digits";
        }
        
        // Password validation
        if (!$edit_mode && empty($password)) {
            $errors['password'] = "Password is required";
        } elseif (!$edit_mode && strlen($password) < 8) {
            $errors['password'] = "Password must be at least 8 characters long";
        } elseif ($edit_mode && !empty($password) && strlen($password) < 8) {
            $errors['password'] = "Password must be at least 8 characters long";
        }
        
        // Check username uniqueness
        $check_username = "SELECT id FROM parents WHERE username = '$username'";
        if ($edit_mode) {
            $check_username .= " AND id != '$parent_id'";
        }
        $result = mysqli_query($conn, $check_username);
        if (mysqli_num_rows($result) > 0) {
            $errors['username'] = "Username already exists";
        }
        
        // Check email uniqueness
        $check_email = "SELECT id FROM parents WHERE email = '$email'";
        if ($edit_mode) {
            $check_email .= " AND id != '$parent_id'";
        }
        $result = mysqli_query($conn, $check_email);
        if (mysqli_num_rows($result) > 0) {
            $errors['email'] = "Email already exists";
        }
        
        // Handle file upload
        $picture_path = '';
        if (isset($_FILES['picture']) && $_FILES['picture']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['picture']['type'];
            $file_size = $_FILES['picture']['size'];
            $max_file_size = 5 * 1024 * 1024; // 5MB
            
            if ($file_size > $max_file_size) {
                $errors['picture'] = "Image size must be less than 5MB";
            } elseif (in_array($file_type, $allowed_types)) {
                $upload_dir = '../uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '.' . $file_extension;
                $target_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['picture']['tmp_name'], $target_path)) {
                    $picture_path = $target_path;
                    
                    // If editing, delete old picture
                    if ($edit_mode) {
                        $old_picture_query = "SELECT picture FROM parents WHERE id = '$parent_id'";
                        $old_result = mysqli_query($conn, $old_picture_query);
                        if ($old_row = mysqli_fetch_assoc($old_result)) {
                            if (!empty($old_row['picture']) && file_exists($old_row['picture'])) {
                                unlink($old_row['picture']);
                            }
                        }
                    }
                } else {
                    $errors['picture'] = "Failed to upload picture";
                }
            } else {
                $errors['picture'] = "Only JPG, PNG and GIF files are allowed";
            }
        }
        
        // If there are errors, return them
        if (!empty($errors)) {
            $response['errors'] = $errors;
            $response['message'] = 'Please correct the errors below';
            echo json_encode($response);
            exit();
        }
        
        // Insert or update parent
        if ($edit_mode) {
            // Update existing parent
            $query = "UPDATE parents SET 
                     fullname = '$fullname', 
                     username = '$username', 
                     email = '$email', 
                     gender = '$gender', 
                     birth = '$birth', 
                     address = '$address', 
                     contact = '$contact'";
            
            if (!empty($picture_path)) {
                $query .= ", picture = '$picture_path'";
            }
            
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query .= ", password = '$hashed_password'";
            }
            
            $query .= " WHERE id = '$parent_id'";
            
            if (mysqli_query($conn, $query)) {
                $response['success'] = true;
                $response['message'] = "Parent updated successfully";
                $response['redirect'] = "parents.php";
            } else {
                throw new Exception("Database error: " . mysqli_error($conn));
            }
        } else {
            // Create new parent
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO parents (fullname, username, email, gender, birth, address, contact, picture, password) 
                     VALUES ('$fullname', '$username', '$email', '$gender', '$birth', '$address', '$contact', '$picture_path', '$hashed_password')";
            
            if (mysqli_query($conn, $query)) {
                $response['success'] = true;
                $response['message'] = "Parent added successfully";
                $response['redirect'] = "parents.php";
            } else {
                throw new Exception("Database error: " . mysqli_error($conn));
            }
        }
        
    } else {
        $response['message'] = "Invalid action";
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
mysqli_close($conn);
?>