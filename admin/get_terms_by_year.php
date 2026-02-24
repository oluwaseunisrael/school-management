<?php
include '../config/conn.php';

header('Content-Type: application/json');

if (isset($_GET['academic_year'])) {
    $academic_year = mysqli_real_escape_string($conn, $_GET['academic_year']);
    
    $query = "SELECT * FROM terms WHERE academic_year = '$academic_year' ORDER BY term_order";
    $result = mysqli_query($conn, $query);
    
    $terms = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $terms[] = $row;
        }
    }
    
    echo json_encode($terms);
} else {
    echo json_encode([]);
}
?>