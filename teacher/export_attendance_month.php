<?php
ob_start();
include '../config/conn.php';

// Check if user is logged in and is a teacher
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get parameters
$term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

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

// Get class name
$class_name = '';
$class_stmt = $conn->prepare("SELECT class_name FROM classes WHERE id = ?");
$class_stmt->bind_param("i", $class_id);
$class_stmt->execute();
$class_res = $class_stmt->get_result();
if ($class_res->num_rows > 0) {
    $class_name = $class_res->fetch_assoc()['class_name'];
}
$class_stmt->close();

// Get section name
$section_name = '';
$section_stmt = $conn->prepare("SELECT section_name FROM sections WHERE id = ?");
$section_stmt->bind_param("i", $section_id);
$section_stmt->execute();
$section_res = $section_stmt->get_result();
if ($section_res->num_rows > 0) {
    $section_name = $section_res->fetch_assoc()['section_name'];
}
$section_stmt->close();

// Get term name
$term_name = '';
$term_stmt = $conn->prepare("SELECT term_name FROM terms WHERE id = ?");
$term_stmt->bind_param("i", $term_id);
$term_stmt->execute();
$term_res = $term_stmt->get_result();
if ($term_res->num_rows > 0) {
    $term_name = $term_res->fetch_assoc()['term_name'];
}
$term_stmt->close();

// Date range
$start_date = date('Y-m-01', strtotime($month));
$end_date = date('Y-m-t', strtotime($month));
$month_name = date('F Y', strtotime($month));

// Get students
$students_query = "
    SELECT id, student_id, full_name, roll_number 
    FROM students 
    WHERE class = ? AND section = ? AND status = 'active'
    ORDER BY roll_number
";
$students_stmt = $conn->prepare($students_query);
$students_stmt->bind_param("ii", $class_id, $section_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
$students = [];
while ($s = $students_result->fetch_assoc()) {
    $students[] = $s;
}
$students_stmt->close();

// Attendance data
$attendance_query = "
    SELECT student_id, attendance_date, status
    FROM attendance
    WHERE class_id = ? AND section_id = ? AND term_id = ?
    AND attendance_date BETWEEN ? AND ?
    ORDER BY attendance_date
";
$attendance_stmt = $conn->prepare($attendance_query);
$attendance_stmt->bind_param("iiiss", $class_id, $section_id, $term_id, $start_date, $end_date);
$attendance_stmt->execute();
$attendance_res = $attendance_stmt->get_result();

$attendance_data = [];
while ($row = $attendance_res->fetch_assoc()) {
    $attendance_data[$row['student_id']][$row['attendance_date']] = $row['status'];
}
$attendance_stmt->close();

// Get school days (Mon–Fri only)
$school_days = [];
$current = $start_date;
while ($current <= $end_date) {
    if (date('N', strtotime($current)) <= 5) {
        $school_days[] = $current;
    }
    $current = date('Y-m-d', strtotime($current . ' +1 day'));
}

// ---- EXCEL HEADERS MUST BE FIRST OUTPUT ---- //
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="attendance_' . $class_name . '_' . $section_name . '_' . $month . '.xls"');
header("Pragma: no-cache");
header("Expires: 0");

// ------------------------------------------------
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
table { border-collapse: collapse; width: 100%; }
th, td { border: 1px solid #000; padding: 8px; text-align: center; }
th { background-color: #f2f2f2; font-weight: bold; }
.present { background-color: #d4edda; }
.absent { background-color: #f8d7da; }
.late { background-color: #fff3cd; }
.half_day { background-color: #cce7ff; }
.header { background-color: #4F46E5; color: white; }
.subheader { background-color: #6B7280; color: white; }
</style>
</head>
<body>

<table>
    <tr>
        <td colspan="<?php echo count($school_days) + 4; ?>" class="header">
            <strong>MONTHLY ATTENDANCE REPORT</strong>
        </td>
    </tr>
    <tr>
        <td colspan="<?php echo count($school_days) + 4; ?>">
            <strong>Class:</strong> <?= $class_name ?> |
            <strong>Section:</strong> <?= $section_name ?> |
            <strong>Term:</strong> <?= $term_name ?> |
            <strong>Month:</strong> <?= $month_name ?>
        </td>
    </tr>
    <tr>
        <td colspan="<?php echo count($school_days) + 4; ?>">
            <strong>Generated on:</strong> <?= date("d M Y H:i:s") ?>
        </td>
    </tr>

    <tr>
        <th class="subheader">Roll No</th>
        <th class="subheader">Student ID</th>
        <th class="subheader">Student Name</th>
        <?php foreach ($school_days as $d): ?>
        <th class="subheader" style="font-size:10px;"><?= date('d M', strtotime($d)) ?></th>
        <?php endforeach; ?>
        <th class="subheader">Total Present</th>
        <th class="subheader">Attendance %</th>
    </tr>

<?php foreach ($students as $stu): 
    $total_present = 0;
    $total_days = count($school_days);
?>
<tr>
    <td><?= $stu['roll_number'] ?></td>
    <td><?= $stu['student_id'] ?></td>
    <td><?= $stu['full_name'] ?></td>

    <?php foreach ($school_days as $day): 
        $status = isset($attendance_data[$stu['id']][$day]) ? $attendance_data[$stu['id']][$day] : '';
        $cls = ''; $symbol = '';
        
        switch ($status) {
            case 'present':
                $cls = 'present'; $symbol = 'P'; $total_present++;
                break;
            case 'absent':
                $cls = 'absent'; $symbol = 'A';
                break;
            case 'late':
                $cls = 'late'; $symbol = 'L'; $total_present += 0.5;
                break;
            case 'half_day':
                $cls = 'half_day'; $symbol = 'H'; $total_present += 0.5;
                break;
        }
    ?>
    <td class="<?= $cls ?>"><?= $symbol ?></td>
    <?php endforeach; ?>

    <td><strong><?= $total_present ?></strong></td>
    <td><strong><?= $total_days > 0 ? round(($total_present / $total_days) * 100, 1) . '%' : '0%' ?></strong></td>
</tr>
<?php endforeach; ?>

<!-- CLASS SUMMARY -->
<tr>
    <td colspan="3" style="text-align:right; font-weight:bold;">CLASS SUMMARY:</td>

    <?php foreach ($school_days as $day): 
        $present = 0;
        $total = count($students);

        foreach ($students as $stu) {
            $s = isset($attendance_data[$stu['id']][$day]) ? $attendance_data[$stu['id']][$day] : '';
            if ($s == 'present') $present++;
            elseif ($s == 'late' || $s == 'half_day') $present += 0.5;
        }

        $perc = $total > 0 ? round(($present / $total) * 100, 1) : 0;
    ?>
    <td style="font-size:10px; font-weight:bold;">
        <?= $present ?>/<?= $total ?><br>(<?= $perc ?>%)
    </td>
    <?php endforeach; ?>

    <td colspan="2" style="font-weight:bold;">Total School Days: <?= count($school_days) ?></td>
</tr>

<!-- Legend -->
<tr>
    <td colspan="<?php echo count($school_days) + 4; ?>" style="text-align:center;">
        <strong>LEGEND:</strong>
        <span class="present">P = Present</span> |
        <span class="absent">A = Absent</span> |
        <span class="late">L = Late</span> |
        <span class="half_day">H = Half Day</span> |
        <span>Blank = No Record</span>
    </td>
</tr>

</table>

</body>
</html>

<?php
ob_end_flush();
?>
