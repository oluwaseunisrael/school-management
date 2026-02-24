<?php
include 'config/conn.php';

if(isset($_POST['email'])) {
    // Validate email
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email address.";
        exit;
    }

    // Check if already subscribed using prepared statement
    $stmt = $conn->prepare("SELECT id FROM newsletter WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0) {
        echo "You are already subscribed!";
    } else {
        // Insert using prepared statement
        $stmt = $conn->prepare("INSERT INTO newsletter (email, subscribed_at) VALUES (?, NOW())");
        $stmt->bind_param("s", $email);
        
        if($stmt->execute()) {
            echo "Thank you for subscribing!";
        } else {
            echo "Error: " . $conn->error;
        }
    }
    
    $stmt->close();
    $conn->close();
}
?>