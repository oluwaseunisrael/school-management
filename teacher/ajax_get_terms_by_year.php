<?php
include '../config/conn.php';

if (isset($_GET['academic_year'])) {
    $academic_year = $_GET['academic_year'];
    
    $query = "SELECT id, term_name, term_order FROM terms 
              WHERE academic_year = ? 
              ORDER BY term_order";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 's', $academic_year);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $terms = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $terms[] = $row;
    }
    
    echo json_encode($terms);
}
?>