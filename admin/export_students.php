<?php
// export_students.php
session_start();
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$class_filter = isset($_GET['class_filter']) ? mysqli_real_escape_string($conn, $_GET['class_filter']) : '';
$section_filter = isset($_GET['section_filter']) ? mysqli_real_escape_string($conn, $_GET['section_filter']) : '';

// Build the query with filters
$export_query = "SELECT s.*, c.class_name, sec.section_name 
                 FROM students s 
                 LEFT JOIN classes c ON s.class = c.id 
                 LEFT JOIN sections sec ON s.section = sec.id 
                 WHERE 1=1";
                 
if (!empty($search)) {
    $export_query .= " AND (s.full_name LIKE '%$search%' OR s.student_id LIKE '%$search%' OR s.email LIKE '%$search%' OR s.phone LIKE '%$search%')";
}

if (!empty($class_filter)) {
    $export_query .= " AND s.class = '$class_filter'";
}

if (!empty($section_filter)) {
    $export_query .= " AND s.section = '$section_filter'";
}

$export_query .= " ORDER BY s.created_at DESC";
$result = mysqli_query($conn, $export_query);

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="students_export_' . date('Y-m-d') . '.xls"');
header('Pragma: no-cache');
header('Expires: 0');

// Output Excel content
echo "ID\tStudent ID\tFull Name\tClass\tSection\tRoll Number\tEmail\tPhone\tAddress\tDate of Birth\tGender\tParent Name\tParent Phone\tStatus\tCreated At\n";

while ($student = mysqli_fetch_assoc($result)) {
    echo $student['id'] . "\t";
    echo $student['student_id'] . "\t";
    echo $student['full_name'] . "\t";
    echo $student['class_name'] . "\t";
    echo $student['section_name'] . "\t";
    echo $student['roll_number'] . "\t";
    echo $student['email'] . "\t";
    echo $student['phone'] . "\t";
    echo $student['address'] . "\t";
    echo $student['date_of_birth'] . "\t";
    echo $student['gender'] . "\t";
    echo $student['parent_name'] . "\t";
    echo $student['parent_phone'] . "\t";
    echo $student['status'] . "\t";
    echo $student['created_at'] . "\n";
}

mysqli_close($conn);
exit();
?>