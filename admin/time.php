<?php
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    header('Location: ../portal_login.php');
    exit();
}

// Check if user is a student
if ($_SESSION['user_type'] !== 'student') {
    header('Location: ../portal_login.php');
    exit();
}

// Get student ID
$student_id = $_SESSION['user_id'];

// DEBUG: Show student ID
echo "<!-- Student ID: $student_id -->";

// Get student data with proper joins
$student_query = "SELECT 
    s.*, 
    c.id as class_id, 
    c.class_name, 
    sec.id as section_id, 
    sec.section_name,
    t.id as term_id,
    t.term_name,
    t.academic_year
FROM students s 
LEFT JOIN classes c ON s.class = c.id 
LEFT JOIN sections sec ON s.section = sec.id 
LEFT JOIN terms t ON t.status = 'active'
WHERE s.id = $student_id";

$student_result = mysqli_query($conn, $student_query);

if (!$student_result || mysqli_num_rows($student_result) === 0) {
    echo "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4'>
            <i class='fas fa-exclamation-circle mr-2'></i> 
            Error: Student record not found. Query: " . htmlspecialchars($student_query) . "
          </div>";
    include 'include/footer.php';
    exit();
}

$student = mysqli_fetch_assoc($student_result);

// DEBUG: Show student data
echo "<!-- Student Data: ";
print_r($student);
echo " -->";

$class_id = $student['class_id'] ?? 0;
$section_id = $student['section_id'] ?? 0;
$class_name = $student['class_name'] ?? 'Unknown Class';
$section_name = $student['section_name'] ?? 'Unknown Section';
$current_term_id = $student['term_id'] ?? 0;
$current_term_name = $student['term_name'] ?? 'No Active Term';
$academic_year = $student['academic_year'] ?? date('Y');

echo "<!-- Class ID: $class_id, Section ID: $section_id, Term ID: $current_term_id -->";

// If no active term, get the most recent term
if (!$current_term_id) {
    $term_query = "SELECT id, term_name, academic_year FROM terms 
                   ORDER BY academic_year DESC, id DESC LIMIT 1";
    $term_result = mysqli_query($conn, $term_query);
    if ($term_result && mysqli_num_rows($term_result) > 0) {
        $term = mysqli_fetch_assoc($term_result);
        $current_term_id = $term['id'];
        $current_term_name = $term['term_name'];
        $academic_year = $term['academic_year'];
    }
}

echo "<!-- Final Term ID: $current_term_id -->";

// Fetch timetable for the student
$timetable_query = "SELECT 
    cs.*,
    ts.period_name,
    ts.start_time,
    ts.end_time,
    sub.subject_name,
    u.full_name as teacher_name,
    t.term_name,
    t.academic_year
FROM class_schedules cs
LEFT JOIN time_slots ts ON cs.time_slot_id = ts.id
LEFT JOIN subjects sub ON cs.subject_id = sub.id
LEFT JOIN users u ON cs.teacher_id = u.id
LEFT JOIN terms t ON cs.term_id = t.id
WHERE cs.class_id = $class_id 
    AND cs.section_id = $section_id 
    AND cs.term_id = $current_term_id
    AND cs.status = 'active'
ORDER BY 
    FIELD(cs.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
    ts.start_time";

echo "<!-- Timetable Query: " . htmlspecialchars($timetable_query) . " -->";

$timetable_result = mysqli_query($conn, $timetable_query);

if (!$timetable_result) {
    echo "<!-- Query Error: " . mysqli_error($conn) . " -->";
}

$row_count = mysqli_num_rows($timetable_result);
echo "<!-- Found $row_count timetable entries -->";

// Organize timetable data
$timetable_data = [];
$has_timetable = false;

if ($timetable_result && $row_count > 0) {
    $has_timetable = true;
    while($schedule = mysqli_fetch_assoc($timetable_result)) {
        echo "<!-- Schedule Found: " . print_r($schedule, true) . " -->";
        $day = $schedule['day_of_week'];
        $time_slot_id = $schedule['time_slot_id'];
        $timetable_data[$day][$time_slot_id] = $schedule;
    }
}

// Get all time slots
$time_slots_query = "SELECT * FROM time_slots ORDER BY start_time";
$time_slots_result = mysqli_query($conn, $time_slots_query);
$all_time_slots = [];
while($time_slot = mysqli_fetch_assoc($time_slots_result)) {
    $all_time_slots[] = $time_slot;
}

$current_day = date('l');
?>

<!-- Rest of your HTML remains the same, just update the display logic -->

<div class="container mx-auto px-2 py-4">
    <!-- Debug Info (remove in production) -->
    <div class="mb-4 bg-gray-100 p-4 rounded-lg">
        <h3 class="font-bold text-gray-800 mb-2">Debug Information:</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div>
                <strong>Student:</strong> <?php echo htmlspecialchars($student['full_name']); ?>
            </div>
            <div>
                <strong>Class/Section:</strong> <?php echo htmlspecialchars($class_name . ' - ' . $section_name); ?>
                (ID: <?php echo $class_id . '/' . $section_id; ?>)
            </div>
            <div>
                <strong>Term:</strong> <?php echo htmlspecialchars($current_term_name . ' - ' . $academic_year); ?>
                (ID: <?php echo $current_term_id; ?>)
            </div>
            <div class="md:col-span-3">
                <strong>Timetable Entries Found:</strong> <?php echo $row_count; ?>
                <?php if ($row_count > 0): ?>
                    <span class="text-green-600 font-bold">✓</span>
                <?php else: ?>
                    <span class="text-red-600 font-bold">✗</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Header Section -->
    <div class="mb-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800">My Timetable</h1>
                <p class="text-gray-600 mt-1">
                    <?php echo htmlspecialchars($class_name . ' - ' . $section_name); ?>
                </p>
                <?php if ($current_term_name && $current_term_name != 'No Active Term'): ?>
                    <p class="text-sm text-purple-600 font-medium mt-1">
                        <i class="fas fa-calendar-alt mr-1"></i>
                        <?php echo htmlspecialchars($current_term_name . ' - ' . $academic_year); ?>
                    </p>
                <?php endif; ?>
            </div>
            <!-- Rest of header -->
        </div>
    </div>

    <!-- Timetable Display -->
    <div class="timetable-card mb-6">
        <?php if ($has_timetable): ?>
            <div class="overflow-x-auto border border-gray-200">
                <table class="min-w-full">
                    <thead>
                        <tr class="timetable-header">
                            <th class="py-3 px-4 text-left font-semibold">Time/Day</th>
                            <?php 
                            $days_of_week = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                            foreach($days_of_week as $day): 
                                $is_today = ($day === $current_day) ? 'bg-white text-blue-800 rounded-t-lg' : '';
                            ?>
                                <th class="py-3 px-4 text-left font-semibold <?php echo $is_today; ?>">
                                    <?php echo $day; ?>
                                    <?php if ($day === $current_day): ?>
                                        <span class="text-xs bg-white text-blue-600 px-2 py-1 rounded-full ml-2">Today</span>
                                    <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_time_slots as $time_slot): 
                            $start_time = date('h:i A', strtotime($time_slot['start_time']));
                            $end_time = date('h:i A', strtotime($time_slot['end_time']));
                            $time_slot_id = $time_slot['id'];
                        ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 px-4 border-r border-gray-100 font-medium bg-gray-50">
                                    <div class="font-medium text-gray-800"><?php echo $start_time . ' - ' . $end_time; ?></div>
                                    <?php if (!empty($time_slot['period_name'])): ?>
                                        <div class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($time_slot['period_name']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <?php foreach($days_of_week as $day): 
                                    $is_today = ($day === $current_day) ? 'today-cell' : '';
                                    $schedule = isset($timetable_data[$day][$time_slot_id]) ? $timetable_data[$day][$time_slot_id] : null;
                                ?>
                                    <td class="py-3 px-4 border-r border-gray-100 <?php echo $is_today; ?>">
                                        <?php if ($schedule): ?>
                                            <div class="schedule-cell p-3 rounded-lg border border-blue-100 bg-white hover:border-blue-300 transition-all">
                                                <div class="flex items-center justify-between mb-2">
                                                    <span class="subject-badge text-xs"><?php echo htmlspecialchars($schedule['subject_name']); ?></span>
                                                    <?php 
                                                    $start = new DateTime($schedule['start_time']);
                                                    $end = new DateTime($schedule['end_time']);
                                                    $duration = $start->diff($end);
                                                    echo '<span class="text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded">' . $duration->h . 'h ' . $duration->i . 'm</span>';
                                                    ?>
                                                </div>
                                                <div class="text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($schedule['teacher_name']); ?></div>
                                                <div class="text-xs text-gray-500 mt-1">
                                                    <i class="far fa-clock mr-1"></i>
                                                    <?php echo date('h:i A', strtotime($schedule['start_time'])) . ' - ' . date('h:i A', strtotime($schedule['end_time'])); ?>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-center py-4 text-gray-400">
                                                <i class="far fa-calendar-minus"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-12 text-gray-500">
                <i class="fas fa-calendar-times text-5xl mb-4 opacity-50"></i>
                <h3 class="text-xl font-medium mb-2">No Timetable Available</h3>
                <p class="mb-4">Your class timetable has not been set up yet. Please check back later or contact your administrator.</p>
                
                <!-- Show the exact issue -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 inline-block text-left">
                    <h4 class="font-semibold text-yellow-800 mb-2">Possible Issues:</h4>
                    <ul class="text-sm text-yellow-700 list-disc pl-5">
                        <li>Class: <?php echo htmlspecialchars($class_name); ?> (ID: <?php echo $class_id; ?>)</li>
                        <li>Section: <?php echo htmlspecialchars($section_name); ?> (ID: <?php echo $section_id; ?>)</li>
                        <li>Term: <?php echo htmlspecialchars($current_term_name); ?> (ID: <?php echo $current_term_id; ?>)</li>
                        <li>Academic Year: <?php echo htmlspecialchars($academic_year); ?></li>
                    </ul>
                    <p class="text-xs text-yellow-600 mt-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Check if a timetable exists for this combination in the admin panel.
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include 'include/footer.php';
?>