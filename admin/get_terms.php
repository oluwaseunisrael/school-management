<?php
include '../config/conn.php';

header('Content-Type: application/json');

$academic_year = isset($_GET['academic_year']) ? mysqli_real_escape_string($conn, $_GET['academic_year']) : '';

if (!$academic_year) {
    echo json_encode([]);
    exit();
}

$query = "SELECT id, term_name, term_order FROM terms 
          WHERE academic_year = '$academic_year' AND status = 'active' 
          ORDER BY term_order";
$result = mysqli_query($conn, $query);

$terms = [];
if ($result && mysqli_num_rows($result) > 0) {
    while ($term = mysqli_fetch_assoc($result)) {
        $terms[] = $term;
    }
}

echo json_encode($terms);
?>