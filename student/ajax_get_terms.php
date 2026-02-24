<?php
include '../config/conn.php';

$academic_year = $_GET['academic_year'] ?? '';

if ($academic_year) {
    $query = "SELECT id, term_name FROM terms WHERE academic_year = ? ORDER BY start_date";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $academic_year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $terms = [];
    while ($row = $result->fetch_assoc()) {
        $terms[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'terms' => $terms
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No academic year specified'
    ]);
}
?>