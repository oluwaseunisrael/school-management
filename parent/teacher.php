<?php 
// Start session first if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enhanced error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Logged in PARENT (not student)
$parent_id = $_SESSION['user_id'];

// Get student(s) belonging to this parent
$student_query = "SELECT id, full_name, class, section FROM students WHERE parent_id = ? AND status = 'active'";
$student_stmt = $conn->prepare($student_query);
$student_stmt->bind_param("i", $parent_id);
$student_stmt->execute();
$student_result = $student_stmt->get_result();
$students_by_parent = $student_result->fetch_all(MYSQLI_ASSOC);
$student_stmt->close();

if (empty($students_by_parent)) {
    echo "<div class='bg-white p-6'><p class='text-red-500'>No students found for this parent.</p></div>";
    include 'include/footer.php';
    exit();
}

// For parent view, show all teachers for each child
$all_class_teachers = [];     // From classes table
$all_section_teachers = [];   // From sections table
$all_class_schedule_teachers = [];   // From class_schedules table

foreach ($students_by_parent as $student) {
    $student_id = $student['id'];
    $student_class = $student['class'];
    $student_section = $student['section'];
    
    // 1. GET CLASS TEACHER (from classes table)
    $class_teacher_query = "SELECT c.class_name, c.class_teacher_id, 
                                   u.full_name as teacher_name, u.phone as teacher_phone, 
                                   u.email as teacher_email, u.image as teacher_photo, u.photo as teacher_photo2
                            FROM classes c
                            LEFT JOIN users u ON c.class_teacher_id = u.id
                            WHERE c.id = ? AND c.status = 'active'";
    
    $class_teacher_stmt = $conn->prepare($class_teacher_query);
    $class_teacher_stmt->bind_param("i", $student_class);
    $class_teacher_stmt->execute();
    $class_teacher_result = $class_teacher_stmt->get_result();
    $class_teacher = $class_teacher_result->fetch_assoc();
    $class_teacher_stmt->close();
    
    if ($class_teacher && !empty($class_teacher['class_teacher_id'])) {
        $teacher_id = $class_teacher['class_teacher_id'];
        
        // Determine which photo column has the image
        $teacher_photo = !empty($class_teacher['teacher_photo']) ? $class_teacher['teacher_photo'] : $class_teacher['teacher_photo2'];
        
        if (!isset($all_class_teachers[$teacher_id])) {
            $all_class_teachers[$teacher_id] = [
                'teacher_id' => $teacher_id,
                'teacher_name' => $class_teacher['teacher_name'],
                'teacher_phone' => $class_teacher['teacher_phone'],
                'teacher_email' => $class_teacher['teacher_email'],
                'teacher_photo' => $teacher_photo,
                'classes' => [],
                'students' => []
            ];
        }
        
        // Add class if not already added
        if (!in_array($class_teacher['class_name'], $all_class_teachers[$teacher_id]['classes'])) {
            $all_class_teachers[$teacher_id]['classes'][] = $class_teacher['class_name'];
        }
        
        // Add student if not already added
        if (!in_array($student['full_name'], $all_class_teachers[$teacher_id]['students'])) {
            $all_class_teachers[$teacher_id]['students'][] = $student['full_name'];
        }
        
        // Store class teacher info for this student
        $student['class_teacher'] = $class_teacher;
        $student['class_teacher']['teacher_photo'] = $teacher_photo; // Add the determined photo
    }
    
    // 2. GET SECTION TEACHER (from sections table)
    $section_teacher_query = "SELECT s.section_name, s.section_teacher_id, 
                                     u.full_name as teacher_name, u.phone as teacher_phone, 
                                     u.email as teacher_email, u.image as teacher_photo, u.photo as teacher_photo2,
                                     c.class_name
                              FROM sections s
                              LEFT JOIN users u ON s.section_teacher_id = u.id
                              LEFT JOIN classes c ON s.class_id = c.id
                              WHERE s.id = ? AND s.status = 'active'";
    
    $section_teacher_stmt = $conn->prepare($section_teacher_query);
    $section_teacher_stmt->bind_param("i", $student_section);
    $section_teacher_stmt->execute();
    $section_teacher_result = $section_teacher_stmt->get_result();
    $section_teacher = $section_teacher_result->fetch_assoc();
    $section_teacher_stmt->close();
    
    if ($section_teacher && !empty($section_teacher['section_teacher_id'])) {
        $teacher_id = $section_teacher['section_teacher_id'];
        
        // Determine which photo column has the image
        $teacher_photo = !empty($section_teacher['teacher_photo']) ? $section_teacher['teacher_photo'] : $section_teacher['teacher_photo2'];
        
        if (!isset($all_section_teachers[$teacher_id])) {
            $all_section_teachers[$teacher_id] = [
                'teacher_id' => $teacher_id,
                'teacher_name' => $section_teacher['teacher_name'],
                'teacher_phone' => $section_teacher['teacher_phone'],
                'teacher_email' => $section_teacher['teacher_email'],
                'teacher_photo' => $teacher_photo,
                'sections' => [],
                'students' => []
            ];
        }
        
        // Add section if not already added
        $section_info = $section_teacher['class_name'] . ' - ' . $section_teacher['section_name'];
        if (!in_array($section_info, $all_section_teachers[$teacher_id]['sections'])) {
            $all_section_teachers[$teacher_id]['sections'][] = $section_info;
        }
        
        // Add student if not already added
        if (!in_array($student['full_name'], $all_section_teachers[$teacher_id]['students'])) {
            $all_section_teachers[$teacher_id]['students'][] = $student['full_name'];
        }
        
        // Store section teacher info for this student
        $student['section_teacher'] = $section_teacher;
        $student['section_teacher']['teacher_photo'] = $teacher_photo; // Add the determined photo
    }
    
    // 3. GET CLASS SCHEDULE TEACHERS (from class_schedules table) - FIXED QUERY
    $schedule_teacher_query = "SELECT cs.subject_id, cs.teacher_id, cs.day_of_week, 
                                      u.full_name as teacher_name, u.phone as teacher_phone, 
                                      u.email as teacher_email, u.image as teacher_photo, u.photo as teacher_photo2,
                                      COALESCE(s.subject_name, 'Class Schedule') as subject_name
                               FROM class_schedules cs
                               INNER JOIN users u ON cs.teacher_id = u.id
                               LEFT JOIN subjects s ON cs.subject_id = s.id
                               WHERE cs.class_id = ? 
                               AND cs.section_id = ? 
                               AND cs.status = 'active'
                               AND u.status = 'active'
                               ORDER BY cs.day_of_week, subject_name";
    
    $schedule_teacher_stmt = $conn->prepare($schedule_teacher_query);
    $schedule_teacher_stmt->bind_param("ii", $student_class, $student_section);
    $schedule_teacher_stmt->execute();
    $schedule_teacher_result = $schedule_teacher_stmt->get_result();
    $schedule_teachers = $schedule_teacher_result->fetch_all(MYSQLI_ASSOC);
    $schedule_teacher_stmt->close();
    
    // Store schedule teachers for this student (with corrected photo field)
    foreach ($schedule_teachers as &$teacher) {
        $teacher['teacher_photo'] = !empty($teacher['teacher_photo']) ? $teacher['teacher_photo'] : $teacher['teacher_photo2'];
        // Ensure all required fields have default values
        $teacher['subject_name'] = $teacher['subject_name'] ?? 'Class Schedule';
        $teacher['day_of_week'] = $teacher['day_of_week'] ?? 'Not Scheduled';
        $teacher['teacher_name'] = $teacher['teacher_name'] ?? 'Unknown Teacher';
    }
    $student['schedule_teachers'] = $schedule_teachers;
    
    // Also collect unique schedule teachers
    foreach ($schedule_teachers as $teacher) {
        $teacher_id = $teacher['teacher_id'];
        if (!isset($all_class_schedule_teachers[$teacher_id])) {
            $all_class_schedule_teachers[$teacher_id] = [
                'teacher_id' => $teacher_id,
                'teacher_name' => $teacher['teacher_name'],
                'teacher_phone' => $teacher['teacher_phone'],
                'teacher_email' => $teacher['teacher_email'],
                'teacher_photo' => $teacher['teacher_photo'],
                'schedules' => [],
                'students' => []
            ];
        }
        
        // Add schedule if not already added
        $schedule_name = $teacher['subject_name'];
        if (!in_array($schedule_name, $all_class_schedule_teachers[$teacher_id]['schedules'])) {
            $all_class_schedule_teachers[$teacher_id]['schedules'][] = $schedule_name;
        }
        
        // Add student if not already added
        if (!in_array($student['full_name'], $all_class_schedule_teachers[$teacher_id]['students'])) {
            $all_class_schedule_teachers[$teacher_id]['students'][] = $student['full_name'];
        }
    }
    
    // Store updated student info
    $students_by_parent[$student_id] = $student;
}
?>

<main class="main">
<div class="container mx-auto px-2 py-2">
    <div class="bg-white p-2">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">Your Child(ren)'s Teachers</h1>
        
        <!-- CLASS TEACHERS SECTION -->
        <?php if (!empty($all_class_teachers)): ?>
            <div class="mb-10">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-gray-700">Class Teachers</h2>
                    <span class="bg-blue-100 text-blue-800 text-sm font-semibold px-3 py-1 rounded-full">
                        <i class="fas fa-school mr-1"></i> <?php echo count($all_class_teachers); ?> Teacher(s)
                    </span>
                </div>
                <p class="text-gray-600 mb-4">Main teachers responsible for the entire class.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($all_class_teachers as $teacher): ?>
                        <div class="bg-gradient-to-br from-blue-50 to-blue-100 p-6  rounded-xl border border-blue-200">
                            <div class="flex items-center mb-4">
                                <div class="mr-4">
                                    <?php if (!empty($teacher['teacher_photo'])): ?>
                                        <?php
                                        // Check if the photo path is valid
                                        $photo_path = '../uploads/' . $teacher['teacher_photo'];
                                        if (file_exists($photo_path)): ?>
                                            <img src="<?php echo $photo_path; ?>" 
                                                 alt="<?php echo htmlspecialchars($teacher['teacher_name']); ?>" 
                                                 class="w-20 h-20 rounded-full object-cover border-4 border-white shadow-lg"
                                                 onerror="this.src='data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%20width%3D%2280%22%20height%3D%2280%22%20viewBox%3D%220%200%2080%2080%22%3E%3Crect%20width%3D%22100%25%22%20height%3D%22100%25%22%20fill%3D%22%23dbeafe%22/%3E%3Ctext%20x%3D%2250%25%22%20y%3D%2255%25%22%20font-family%3D%22Arial%22%20font-size%3D%2224%22%20fill%3D%22%232563eb%22%20text-anchor%3D%22middle%22%20dy%3D%22.3em%22%3E%3Ctspan%3E%3C/tspan%3E%3C/text%3E%3C/svg%3E'">
                                        <?php else: ?>
                                            <div class="w-20 h-20 rounded-full bg-gradient-to-r from-blue-200 to-blue-300 flex items-center justify-center border-4 border-white shadow-lg">
                                                <i class="fas fa-chalkboard-teacher text-blue-600 text-2xl"></i>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="w-20 h-20 rounded-full bg-gradient-to-r from-blue-200 to-blue-300 flex items-center justify-center border-4 border-white shadow-lg">
                                            <i class="fas fa-chalkboard-teacher text-blue-600 text-2xl"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($teacher['teacher_name'] ?? 'Unknown Teacher'); ?></h3>
                                    <p class="text-blue-600 font-semibold text-sm mt-1">
                                        <i class="fas fa-user-tie mr-1"></i> Class Teacher
                                    </p>
                                </div>
                            </div>
                            
                            <?php if (!empty($teacher['classes'])): ?>
                                <div class="mb-3">
                                    <p class="font-semibold text-gray-700 mb-1 flex items-center">
                                        <i class="fas fa-school mr-2"></i> Classes:
                                    </p>
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($teacher['classes'] as $class): ?>
                                            <span class="bg-blue-600 text-white text-xs px-3 py-1 rounded-full"><?php echo htmlspecialchars($class); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($teacher['students'])): ?>
                                <div class="mb-4">
                                    <p class="font-semibold text-gray-700 mb-1 flex items-center">
                                        <i class="fas fa-user-graduate mr-2"></i> Teaches Your Child(ren):
                                    </p>
                                    <p class="text-gray-600 text-sm bg-white p-2  rounded"><?php echo htmlspecialchars(implode(', ', $teacher['students'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="space-y-2 mt-4 pt-4 border-t border-blue-200">
                                <?php if (!empty($teacher['teacher_email'])): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($teacher['teacher_email']); ?>" 
                                       class="flex items-center text-blue-600 hover:text-blue-800 hover:underline">
                                        <i class="fas fa-envelope mr-3 w-5 text-center"></i>
                                        <?php echo htmlspecialchars($teacher['teacher_email']); ?>
                                    </a>
                                <?php endif; ?>
                                
                                <?php if (!empty($teacher['teacher_phone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($teacher['teacher_phone']); ?>" 
                                       class="flex items-center text-blue-600 hover:text-blue-800 hover:underline">
                                        <i class="fas fa-phone mr-3 w-5 text-center"></i>
                                        <?php echo htmlspecialchars($teacher['teacher_phone']); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- SECTION TEACHERS SECTION -->
        <?php if (!empty($all_section_teachers)): ?>
            <div class="mb-10">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-gray-700">Section Teachers</h2>
                    <span class="bg-blue-100 text-blue-800 text-sm font-semibold px-3 py-1">
                        <i class="fas fa-users mr-1"></i> <?php echo count($all_section_teachers); ?> Teacher(s)
                    </span>
                </div>
                <p class="text-gray-600 mb-4">Teachers responsible for specific sections within classes.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($all_section_teachers as $teacher): ?>
                        <div class="bg-gradient-to-br from-blue-50 to-blue-100 p-6   border border-blue-200">
                            <div class="flex items-center mb-4">
                                <div class="mr-4">
                                    <?php if (!empty($teacher['teacher_photo'])): ?>
                                        <?php
                                        // Check if the photo path is valid
                                        $photo_path = '../uploads/' . $teacher['teacher_photo'];
                                        if (file_exists($photo_path)): ?>
                                            <img src="<?php echo $photo_path; ?>" 
                                                 alt="<?php echo htmlspecialchars($teacher['teacher_name']); ?>" 
                                                 class="w-20 h-20 rounded-full object-cover border-4 border-white shadow-lg"
                                                 onerror="this.src='data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%20width%3D%2280%22%20height%3D%2280%22%20viewBox%3D%220%200%2080%2080%22%3E%3Crect%20width%3D%22100%25%22%20height%3D%22100%25%22%20fill%3D%22%23dbeafe%22/%3E%3Ctext%20x%3D%2250%25%22%20y%3D%2255%25%22%20font-family%3D%22Arial%22%20font-size%3D%2224%22%20fill%3D%22%232563eb%22%20text-anchor%3D%22middle%22%20dy%3D%22.3em%22%3E%3Ctspan%3E%3C/tspan%3E%3C/text%3E%3C/svg%3E'">
                                        <?php else: ?>
                                            <div class="w-20 h-20 rounded-full bg-gradient-to-r from-blue-200 to-blue-300 flex items-center justify-center border-4 border-white shadow-lg">
                                                <i class="fas fa-users text-blue-600 text-2xl"></i>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="w-20 h-20 rounded-full bg-gradient-to-r from-blue-200 to-blue-300 flex items-center justify-center border-4 border-white shadow-lg">
                                            <i class="fas fa-users text-blue-600 text-2xl"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($teacher['teacher_name'] ?? 'Unknown Teacher'); ?></h3>
                                    <p class="text-blue-600 font-semibold text-sm mt-1">
                                        <i class="fas fa-user-tie mr-1"></i> Section Teacher
                                    </p>
                                </div>
                            </div>
                            
                            <?php if (!empty($teacher['sections'])): ?>
                                <div class="mb-3">
                                    <p class="font-semibold text-gray-700 mb-1 flex items-center">
                                        <i class="fas fa-users mr-2"></i> Sections:
                                    </p>
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($teacher['sections'] as $section): ?>
                                            <span class="bg-blue-600 text-white text-xs px-3 py-1 rounded-full"><?php echo htmlspecialchars($section); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($teacher['students'])): ?>
                                <div class="mb-4">
                                    <p class="font-semibold text-gray-700 mb-1 flex items-center">
                                        <i class="fas fa-user-graduate mr-2"></i> Teaches Your Child(ren):
                                    </p>
                                    <p class="text-gray-600 text-sm bg-white p-2  rounded"><?php echo htmlspecialchars(implode(', ', $teacher['students'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="space-y-2 mt-4 pt-4 border-t border-blue-200">
                                <?php if (!empty($teacher['teacher_email'])): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($teacher['teacher_email']); ?>" 
                                       class="flex items-center text-blue-600 hover:text-blue-800 hover:underline">
                                        <i class="fas fa-envelope mr-3 w-5 text-center"></i>
                                        <?php echo htmlspecialchars($teacher['teacher_email']); ?>
                                    </a>
                                <?php endif; ?>
                                
                                <?php if (!empty($teacher['teacher_phone'])): ?>
                                    <a href="tel:<?php echo htmlspecialchars($teacher['teacher_phone']); ?>" 
                                       class="flex items-center text-blue-600 hover:text-blue-800 hover:underline">
                                        <i class="fas fa-phone mr-3 w-5 text-center"></i>
                                        <?php echo htmlspecialchars($teacher['teacher_phone']); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- CLASS SCHEDULE TEACHERS SECTION -->
        <?php if (!empty($all_class_schedule_teachers)): ?>
            <div class="mb-10">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-gray-700">Class Schedule Teachers</h2>
                    <span class="bg-blue-100 text-blue-800 text-sm font-semibold px-3 py-1 rounded-full">
                        <i class="fas fa-calendar-alt mr-1"></i> <?php echo count($all_class_schedule_teachers); ?> Teacher(s)
                    </span>
                </div>
                <p class="text-gray-600 mb-4">Teachers assigned to your child's class schedule.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($all_class_schedule_teachers as $teacher): ?>
                        <div class="bg-gradient-to-br from-blue-50 to-blue-100 p-6  rounded-xl border border-blue-200">
                            <div class="flex items-center mb-4">
                                <div class="mr-4">
                                    <?php if (!empty($teacher['teacher_photo'])): ?>
                                        <?php
                                        // Check if the photo path is valid
                                        $photo_path = '../uploads/' . $teacher['teacher_photo'];
                                        if (file_exists($photo_path)): ?>
                                            <img src="<?php echo $photo_path; ?>" 
                                                 alt="<?php echo htmlspecialchars($teacher['teacher_name']); ?>" 
                                                 class="w-16 h-16 rounded-full object-cover border-3 border-white shadow"
                                                 onerror="this.src='data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A//www.w3.org/2000/svg%22%20width%3D%2264%22%20height%3D%2264%22%20viewBox%3D%220%200%2064%2064%22%3E%3Crect%20width%3D%22100%25%22%20height%3D%22100%25%22%20fill%3D%22%23dbeafe%22/%3E%3Ctext%20x%3D%2250%25%22%20y%3D%2255%25%22%20font-family%3D%22Arial%22%20font-size%3D%2220%22%20fill%3D%22%232563eb%22%20text-anchor%3D%22middle%22%20dy%3D%22.3em%22%3E%3Ctspan%3E%3C/tspan%3E%3C/text%3E%3C/svg%3E'">
                                        <?php else: ?>
                                            <div class="w-16 h-16 rounded-full bg-gradient-to-r from-blue-200 to-blue-300 flex items-center justify-center border-3 border-white shadow">
                                                <i class="fas fa-calendar-alt text-blue-600 text-xl"></i>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="w-16 h-16 rounded-full bg-gradient-to-r from-blue-200 to-blue-300 flex items-center justify-center border-3 border-white shadow">
                                            <i class="fas fa-calendar-alt text-blue-600 text-xl"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($teacher['teacher_name'] ?? 'Unknown Teacher'); ?></h3>
                                    <p class="text-blue-600 font-medium text-sm mt-1">
                                        <i class="fas fa-calendar-alt mr-1"></i> Schedule Teacher
                                    </p>
                                </div>
                            </div>
                            
                            <?php if (!empty($teacher['schedules'])): ?>
                                <div class="mb-3">
                                    <p class="font-semibold text-gray-700 mb-1">Assigned to:</p>
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($teacher['schedules'] as $schedule): ?>
                                            <span class="bg-blue-600 text-white text-xs px-2 py-1 rounded"><?php echo htmlspecialchars($schedule); ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($teacher['students'])): ?>
                                <div class="mb-4">
                                    <p class="font-semibold text-gray-700 mb-1">Teaches:</p>
                                    <p class="text-gray-600 text-sm"><?php echo htmlspecialchars(implode(', ', $teacher['students'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($teacher['teacher_email']) || !empty($teacher['teacher_phone'])): ?>
                                <div class="mt-3 pt-3 border-t border-blue-200">
                                    <?php if (!empty($teacher['teacher_email'])): ?>
                                        <a href="mailto:<?php echo htmlspecialchars($teacher['teacher_email']); ?>" 
                                           class="inline-flex items-center text-blue-600 hover:text-blue-800 mr-4">
                                            <i class="fas fa-envelope mr-2"></i> Email
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($teacher['teacher_phone'])): ?>
                                        <a href="tel:<?php echo htmlspecialchars($teacher['teacher_phone']); ?>" 
                                           class="inline-flex items-center text-blue-600 hover:text-blue-800">
                                            <i class="fas fa-phone mr-2"></i> Call
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- If no teachers found at all -->
        <?php if (empty($all_class_teachers) && empty($all_section_teachers) && empty($all_class_schedule_teachers)): ?>
            <div class="bg-yellow-50 p-6  mb-6">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle text-yellow-500 text-2xl mr-3"></i>
                    <div>
                        <p class="text-yellow-700 font-semibold">No teachers assigned yet</p>
                        <p class="text-yellow-600 text-sm mt-1">Teachers have not been assigned to your child(ren)'s classes or sections yet.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- DETAILED INFORMATION PER CHILD -->
        <div class="mt-12">
            <h2 class="text-2xl font-bold text-gray-700 mb-6">Detailed Information Per Child</h2>
            
            <?php foreach ($students_by_parent as $student): ?>
                <div class="mb-10 bg-white border  p-6  rounded-lg">
                    <!-- Child Header -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 pb-4 border-b">
                        <div>
                            <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($student['full_name']); ?></h3>
                            <?php
                            // Get class name
                            $class_query = "SELECT class_name FROM classes WHERE id = ?";
                            $class_stmt = $conn->prepare($class_query);
                            $class_stmt->bind_param("i", $student['class']);
                            $class_stmt->execute();
                            $class_result = $class_stmt->get_result();
                            $class_row = $class_result->fetch_assoc();
                            $class_stmt->close();
                            
                            // Get section name
                            $section_query = "SELECT section_name FROM sections WHERE id = ?";
                            $section_stmt = $conn->prepare($section_query);
                            $section_stmt->bind_param("i", $student['section']);
                            $section_stmt->execute();
                            $section_result = $section_stmt->get_result();
                            $section_row = $section_result->fetch_assoc();
                            $section_stmt->close();
                            ?>
                            <p class="text-gray-600 mt-2">
                                <span class="inline-flex items-center bg-blue-50 px-3 py-1  rounded mr-2">
                                    <i class="fas fa-school mr-2 text-blue-500"></i>
                                    Class: <?php echo htmlspecialchars($class_row['class_name'] ?? 'N/A'); ?>
                                </span>
                                <span class="inline-flex items-center bg-blue-50 px-3 py-1  rounded">
                                    <i class="fas fa-users mr-2 text-blue-500"></i>
                                    Section: <?php echo htmlspecialchars($section_row['section_name'] ?? 'N/A'); ?>
                                </span>
                            </p>
                        </div>
                        
                        <div class="mt-3 md:mt-0 space-y-2">
                            <?php if (isset($student['class_teacher']) && !empty($student['class_teacher']['class_teacher_id'])): ?>
                                <div class="bg-blue-100 px-3 py-2  rounded">
                                    <p class="text-sm text-blue-700 flex items-center">
                                        <i class="fas fa-school mr-2"></i> 
                                        Class Teacher: <?php echo htmlspecialchars($student['class_teacher']['teacher_name'] ?? 'Unknown Teacher'); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (isset($student['section_teacher']) && !empty($student['section_teacher']['section_teacher_id'])): ?>
                                <div class="bg-blue-100 px-3 py-2  rounded">
                                    <p class="text-sm text-blue-700 flex items-center">
                                        <i class="fas fa-users mr-2"></i> 
                                        Section Teacher: <?php echo htmlspecialchars($student['section_teacher']['teacher_name'] ?? 'Unknown Teacher'); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Class Teacher Info -->
                    <?php if (isset($student['class_teacher']) && !empty($student['class_teacher']['class_teacher_id'])): ?>
                        <div class="mb-6 p-4 bg-blue-50  rounded">
                            <h4 class="font-bold text-lg text-gray-700 mb-3 flex items-center">
                                <i class="fas fa-chalkboard-teacher mr-2 text-blue-600"></i> Class Teacher Information
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <p class="text-sm text-gray-600">Name</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($student['class_teacher']['teacher_name'] ?? 'Unknown Teacher'); ?></p>
                                </div>
                                <?php if (!empty($student['class_teacher']['teacher_email'])): ?>
                                    <div>
                                        <p class="text-sm text-gray-600">Email</p>
                                        <p class="font-medium"><?php echo htmlspecialchars($student['class_teacher']['teacher_email']); ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($student['class_teacher']['teacher_phone'])): ?>
                                    <div>
                                        <p class="text-sm text-gray-600">Phone</p>
                                        <p class="font-medium"><?php echo htmlspecialchars($student['class_teacher']['teacher_phone']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Section Teacher Info -->
                    <?php if (isset($student['section_teacher']) && !empty($student['section_teacher']['section_teacher_id'])): ?>
                        <div class="mb-6 p-4 bg-blue-50  rounded">
                            <h4 class="font-bold text-lg text-gray-700 mb-3 flex items-center">
                                <i class="fas fa-users mr-2 text-blue-600"></i> Section Teacher Information
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <p class="text-sm text-gray-600">Name</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($student['section_teacher']['teacher_name'] ?? 'Unknown Teacher'); ?></p>
                                </div>
                                <?php if (!empty($student['section_teacher']['teacher_email'])): ?>
                                    <div>
                                        <p class="text-sm text-gray-600">Email</p>
                                        <p class="font-medium"><?php echo htmlspecialchars($student['section_teacher']['teacher_email']); ?></p>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($student['section_teacher']['teacher_phone'])): ?>
                                    <div>
                                        <p class="text-sm text-gray-600">Phone</p>
                                        <p class="font-medium"><?php echo htmlspecialchars($student['section_teacher']['teacher_phone']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($student['section_teacher']['class_name']) && !empty($student['section_teacher']['section_name'])): ?>
                                <div class="mt-3">
                                    <p class="text-sm text-gray-600">Section</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($student['section_teacher']['class_name']); ?> - <?php echo htmlspecialchars($student['section_teacher']['section_name']); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Class Schedule Teachers Table -->
                    <?php if (!empty($student['schedule_teachers'])): ?>
                        <div class="overflow-x-auto">
                            <h4 class="font-bold text-lg text-gray-700 mb-3 flex items-center">
                                <i class="fas fa-calendar-alt mr-2 text-blue-600"></i> Class Schedule Teachers
                            </h4>
                            <table class="min-w-full bg-white">
                                <thead>
                                    <tr class="bg-blue-50">
                                        <th class="py-3 px-4 border-b text-left">Schedule/Subject</th>
                                        <th class="py-3 px-4 border-b text-left">Teacher</th>
                                        <th class="py-3 px-4 border-b text-left">Day</th>
                                        <th class="py-3 px-4 border-b text-left">Contact</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($student['schedule_teachers'] as $schedule): ?>
                                        <tr>
                                            <td class="py-3 px-4 border-b font-medium"><?php echo htmlspecialchars($schedule['subject_name'] ?? 'Class Schedule'); ?></td>
                                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($schedule['teacher_name'] ?? 'Unknown Teacher'); ?></td>
                                            <td class="py-3 px-4 border-b">
                                                <span class="bg-blue-100 px-2 py-1  rounded text-sm"><?php echo htmlspecialchars($schedule['day_of_week'] ?? 'Not Scheduled'); ?></span>
                                            </td>
                                            <td class="py-3 px-4 border-b">
                                                <div class="flex flex-col space-y-1">
                                                    <?php if (!empty($schedule['teacher_email'])): ?>
                                                        <a href="mailto:<?php echo htmlspecialchars($schedule['teacher_email']); ?>" 
                                                           class="text-blue-600 hover:text-blue-800 text-sm inline-flex items-center">
                                                            <i class="fas fa-envelope mr-1"></i> Email
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if (!empty($schedule['teacher_phone'])): ?>
                                                        <a href="tel:<?php echo htmlspecialchars($schedule['teacher_phone']); ?>" 
                                                           class="text-blue-600 hover:text-blue-800 text-sm inline-flex items-center">
                                                            <i class="fas fa-phone mr-1"></i> Call
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</main>

<?php include 'include/footer.php'; ?>