<?php
ob_start();
session_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get parameters
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;

// Verify teacher access
$has_access = false;
if ($class_id > 0) {
    $access_query = "
        (SELECT 1 FROM classes WHERE id = ? AND class_teacher_id = ? AND status = 'active')
        UNION
        (SELECT 1 FROM sections WHERE id = ? AND section_teacher_id = ? AND status = 'active')
    ";
    $access_stmt = $conn->prepare($access_query);
    $access_stmt->bind_param("iiii", $class_id, $teacher_id, $section_id, $teacher_id);
    $access_stmt->execute();
    $access_result = $access_stmt->get_result();
    $has_access = $access_result->num_rows > 0;
    $access_stmt->close();
}

if (!$has_access || $term_id == 0 || $class_id == 0 || $section_id == 0) {
    die("Access denied or invalid parameters.");
}

// Get class, section and term
$class_name = '';
$section_name = '';
$term_name = '';
$term_start_date = '';
$term_end_date = '';

$stmt = $conn->prepare("SELECT class_name FROM classes WHERE id = ?");
$stmt->bind_param("i", $class_id);
$stmt->execute();
$class_name = $stmt->get_result()->fetch_assoc()['class_name'] ?? '';
$stmt->close();

$stmt = $conn->prepare("SELECT section_name FROM sections WHERE id = ?");
$stmt->bind_param("i", $section_id);
$stmt->execute();
$section_name = $stmt->get_result()->fetch_assoc()['section_name'] ?? '';
$stmt->close();

$stmt = $conn->prepare("SELECT term_name, start_date, end_date FROM terms WHERE id = ?");
$stmt->bind_param("i", $term_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$term_name = $data['term_name'];
$term_start_date = $data['start_date'];
$term_end_date = $data['end_date'];
$stmt->close();

// Get students
$students = [];
$stmt = $conn->prepare("
    SELECT id, student_id, full_name, roll_number 
    FROM students
    WHERE class = ? AND section = ? AND status = 'active'
    ORDER BY roll_number
");
$stmt->bind_param("ii", $class_id, $section_id);
$stmt->execute();
$res = $stmt->get_result();
while ($s = $res->fetch_assoc()) { $students[] = $s; }
$stmt->close();

// Attendance summary
$attendance_summary = [];
$stmt = $conn->prepare("
    SELECT student_id,
           COUNT(*) as total_days,
           SUM(status='present') as present_count,
           SUM(status='absent') as absent_count,
           SUM(status='late') as late_count,
           SUM(status='half_day') as half_day_count
    FROM attendance
    WHERE class_id = ? AND section_id = ? AND term_id = ?
    GROUP BY student_id
");
$stmt->bind_param("iii", $class_id, $section_id, $term_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) { $attendance_summary[$row['student_id']] = $row; }
$stmt->close();

// Calculate school days
$total_school_days = 0;
$cur = $term_start_date;
while ($cur <= $term_end_date) {
    if (date('N', strtotime($cur)) <= 5) {
        $total_school_days++;
    }
    $cur = date('Y-m-d', strtotime($cur . ' +1 day'));
}

// Excel headers
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=term_report_{$class_name}_{$section_name}_{$term_name}.xls");
header("Pragma: no-cache");
header("Expires: 0");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #000; padding: 8px; text-align: center; }
    th { background: #f2f2f2; }
    .good { background: #d4edda; }
    .warning { background: #fff3cd; }
    .poor { background: #f8d7da; }
</style>
</head>
<body>
<table>
    <tr>
        <td colspan="10" style="text-align:center; font-size:18px; font-weight:bold;">TERM ATTENDANCE REPORT</td>
    </tr>
    <tr>
        <td colspan="10" style="text-align:center;">
            <b>Class:</b> <?= $class_name ?> |
            <b>Section:</b> <?= $section_name ?> |
            <b>Term:</b> <?= $term_name ?>
        </td>
    </tr>
    <tr>
        <td colspan="10" style="text-align:center;">
            <b>Period:</b> <?= date('d M Y', strtotime($term_start_date)) ?> -
            <?= date('d M Y', strtotime($term_end_date)) ?> |
            <b>Total Days:</b> <?= $total_school_days ?> |
            <b>Generated:</b> <?= date('d M Y H:i:s') ?>
        </td>
    </tr>

    <tr>
        <th>Roll</th><th>ID</th><th>Name</th>
        <th>Present</th><th>Absent</th>
        <th>Late</th><th>Half Day</th><th>Total</th>
        <th>%</th><th>Status</th>
    </tr>

<?php
foreach ($students as $stu):
    $sum = $attendance_summary[$stu['id']] ?? [
        'total_days'=>0,'present_count'=>0,'absent_count'=>0,'late_count'=>0,'half_day_count'=>0
    ];

    $eff = $sum['present_count'] + ($sum['late_count']*0.5) + ($sum['half_day_count']*0.5);
    $pct = $total_school_days > 0 ? round(($eff / $total_school_days) * 100, 1) : 0;

    if ($pct >= 90) { $status="Excellent"; $cls="good"; }
    elseif ($pct >= 80) { $status="Good"; $cls="good"; }
    elseif ($pct >= 75) { $status="Satisfactory"; $cls="warning"; }
    else { $status="Poor"; $cls="poor"; }
?>
<tr>
    <td><?= $stu['roll_number'] ?></td>
    <td><?= $stu['student_id'] ?></td>
    <td style="text-align:left;"><?= $stu['full_name'] ?></td>
    <td><?= $sum['present_count'] ?></td>
    <td><?= $sum['absent_count'] ?></td>
    <td><?= $sum['late_count'] ?></td>
    <td><?= $sum['half_day_count'] ?></td>
    <td><?= $sum['total_days'] ?></td>
    <td><b><?= $pct ?>%</b></td>
    <td class="<?= $cls ?>"><b><?= $status ?></b></td>
</tr>
<?php endforeach; ?>

</table>
</body>
</html>

<?php ob_end_flush(); ?>
