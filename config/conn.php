<?php

// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$host = "localhost";  // Host address
$username = "adiniqpo_seun";  // Database username
$password = "Oluwaseun1234";  // Database password
$database = "adiniqpo_primary";  // Database name

// Create a connection to the MySQL database
$conn = mysqli_connect($host, $username, $password, $database);

// Check if the connection was successful
if (!$conn) {
    // If the connection failed, display an error message
    echo "Connection not successful: " . mysqli_connect_error();
} 
mysqli_query($conn, "SET time_zone = '+01:00'"); 

?>