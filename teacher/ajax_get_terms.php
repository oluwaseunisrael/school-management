<?php
require_once '../config/conn.php';

$academic_year = $_GET['academic_year'] ?? '';

if (empty($academic_year)) {
    echo json_encode(['success' => false, 'message' => 'Academic year required']);
    exit();
}

$query = "SELECT id, term_name FROM terms WHERE academic_year = ? ORDER BY start_date";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $academic_year);
$stmt->execute();
$result = $stmt->get_result();

$terms = [];
while ($row = $result->fetch_assoc()) {
    $terms[] = $row;
}

echo json_encode(['success' => true, 'terms' => $terms]);
?>