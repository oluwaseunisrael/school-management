<?php
// export_attendance.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Check login
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

// DB connection
$conn_file = __DIR__ . '/../config/conn.php';
if (!file_exists($conn_file)) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Database config not found');
}
include $conn_file;

if (!$conn) {
    header('HTTP/1.1 500 Internal Server Error');
    exit('Database connection failed');
}

// Get parameters
$term_id    = intval($_GET['term_id'] ?? 0);
$class_id   = intval($_GET['class_id'] ?? 0);
$section_id = intval($_GET['section_id'] ?? 0);
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date   = $_GET['end_date'] ?? date('Y-m-d');

// Validate
if ($term_id <= 0 || $class_id <= 0 || $section_id <= 0) {
    exit('Invalid parameters');
}

if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date) ||
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)
) {
    exit('Invalid date format');
}

// Check remarks column
$check = mysqli_query($conn, "SHOW COLUMNS FROM attendance LIKE 'remarks'");
$has_remarks = mysqli_num_rows($check) > 0;

// Query
if ($has_remarks) {
    $query = "
        SELECT
            s.roll_number,
            s.student_id,
            s.full_name,
            DATE(a.attendance_date) AS date,
            DAYNAME(a.attendance_date) AS day_name,
            a.status,
            TIME(a.recorded_at) AS time,
            a.remarks
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        WHERE a.term_id = $term_id
          AND a.class_id = $class_id
          AND a.section_id = $section_id
          AND a.attendance_date BETWEEN '$start_date' AND '$end_date'
        ORDER BY a.attendance_date DESC, s.roll_number
    ";

    $columns = "Roll No\tStudent ID\tFull Name\tDate\tDay\tStatus\tTime Recorded\tRemarks\n";
} else {
    $query = "
        SELECT
            s.roll_number,
            s.student_id,
            s.full_name,
            DATE(a.attendance_date) AS date,
            DAYNAME(a.attendance_date) AS day_name,
            a.status,
            TIME(a.recorded_at) AS time
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        WHERE a.term_id = $term_id
          AND a.class_id = $class_id
          AND a.section_id = $section_id
          AND a.attendance_date BETWEEN '$start_date' AND '$end_date'
        ORDER BY a.attendance_date DESC, s.roll_number
    ";

    $columns = "Roll No\tStudent ID\tFull Name\tDate\tDay\tStatus\tTime Recorded\n";
}

$result = mysqli_query($conn, $query);
if (!$result) {
    exit('Query failed');
}

// File headers
$filename = 'attendance_export_' . date('Y-m-d') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache');
header('Pragma: public');

// UTF-8 BOM (important for Excel)
echo "\xEF\xBB\xBF";

// Column headers ONLY
echo $columns;

// Data rows
while ($row = mysqli_fetch_assoc($result)) {
    echo $row['roll_number'] . "\t";
    echo $row['student_id'] . "\t";
    echo $row['full_name'] . "\t";
    echo $row['date'] . "\t";
    echo $row['day_name'] . "\t";
    echo ucfirst($row['status']) . "\t";
    echo $row['time'];

    if ($has_remarks) {
        echo "\t" . ($row['remarks'] ?? '');
    }

    echo "\n";
}

mysqli_close($conn);
exit;
