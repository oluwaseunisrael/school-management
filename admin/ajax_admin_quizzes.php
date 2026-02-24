<?php
session_start();

// Enhanced error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log everything to help debug
error_log("=== AJAX REQUEST START ===");
error_log("Session ID: " . session_id());
error_log("User ID: " . ($_SESSION['user_id'] ?? 'NOT SET'));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    error_log("USER NOT LOGGED IN");
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

try {
    include '../config/conn.php';
    error_log("Database included successfully");
    
    if (!$conn) {
        throw new Exception('Database connection failed: ' . mysqli_connect_error());
    }
    error_log("Database connected successfully");
    
} catch (Exception $e) {
    error_log("DATABASE ERROR: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit();
}

// Handle different actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';
error_log("Action received: " . $action);

// Parse action for filter parameters
if (strpos($action, 'list?') === 0) {
    parse_str(substr($action, 5), $filterParams);
    $action = 'list';
    $_GET = array_merge($_GET, $filterParams);
}

// Test basic functionality first
if ($action === 'test') {
    error_log("Testing basic functionality");
    
    try {
        // Test basic query
        $test_query = "SELECT 1 as test_result";
        $result = mysqli_query($conn, $test_query);
        
        if (!$result) {
            throw new Exception('Basic query failed: ' . mysqli_error($conn));
        }
        
        $html = '
        <div class="bg-white p-6 rounded-lg">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Test Successful</h3>
            <div class="p-4 bg-green-50 border border-green-200 rounded">
                <p class="text-green-600">✓ Database connection working</p>
                <p class="text-green-600">✓ Basic queries working</p>
                <p class="text-green-600">✓ Session active (User ID: ' . $_SESSION['user_id'] . ')</p>
            </div>
        </div>';
        
        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("TEST ERROR: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Test failed: ' . $e->getMessage()]);
    }
    exit();
}

switch ($action) {
    case 'list':
        getQuizList();
        break;
    case 'test_quizzes':
        testQuizzesQuery();
        break;
    case 'test_classes':
        testClassesQuery();
        break;
    default:
        error_log("No valid action matched: " . $action);
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
}

function testQuizzesQuery() {
    global $conn;
    
    try {
        error_log("Testing quizzes query...");
        
        $query = "SELECT q.*, s.subject_name, c.class_name, sec.section_name 
                 FROM quizzes q 
                 LEFT JOIN subjects s ON q.subject_id = s.id 
                 LEFT JOIN classes c ON q.class_id = c.id 
                 LEFT JOIN sections sec ON q.section_id = sec.id 
                 ORDER BY q.created_at DESC 
                 LIMIT 5";
        
        error_log("Query: " . $query);
        $result = mysqli_query($conn, $query);
        
        if (!$result) {
            throw new Exception('Quizzes query failed: ' . mysqli_error($conn));
        }
        
        $quizzes = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $quizzes[] = $row;
        }
        
        error_log("Found " . count($quizzes) . " quizzes");
        
        $html = '
        <div class="bg-white p-6 rounded-lg">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Queries Test</h3>
            <div class="p-4 bg-green-50 border border-green-200 rounded mb-4">
                <p class="text-green-600">✓ Quizzes query successful</p>
                <p class="text-green-600">Found ' . count($quizzes) . ' quizzes</p>
            </div>';
        
        if (!empty($quizzes)) {
            $html .= '<div class="space-y-2">';
            foreach ($quizzes as $quiz) {
                $html .= '<div class="p-2 bg-blue-50 border border-blue-200 rounded">
                            <p class="text-blue-700">' . htmlspecialchars($quiz['quiz_title']) . ' - ' . htmlspecialchars($quiz['class_name']) . '</p>
                         </div>';
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
        
        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("QUIZZES TEST ERROR: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Quizzes test failed: ' . $e->getMessage()]);
    }
}

function testClassesQuery() {
    global $conn;
    
    try {
        error_log("Testing classes query...");
        
        $query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
        $result = mysqli_query($conn, $query);
        
        if (!$result) {
            throw new Exception('Classes query failed: ' . mysqli_error($conn));
        }
        
        $classes = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $classes[] = $row;
        }
        
        error_log("Found " . count($classes) . " classes");
        
        $html = '
        <div class="bg-white p-6 rounded-lg">
            <h3 class="text-xl font-semibold text-gray-800 mb-4">Classes Test</h3>
            <div class="p-4 bg-green-50 border border-green-200 rounded mb-4">
                <p class="text-green-600">✓ Classes query successful</p>
                <p class="text-green-600">Found ' . count($classes) . ' active classes</p>
            </div>';
        
        if (!empty($classes)) {
            $html .= '<div class="space-y-2">';
            foreach ($classes as $class) {
                $html .= '<div class="p-2 bg-blue-50 border border-blue-200 rounded">
                            <p class="text-blue-700">' . htmlspecialchars($class['class_name']) . '</p>
                         </div>';
            }
            $html .= '</div>';
        }
        
        $html .= '</div>';
        
        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("CLASSES TEST ERROR: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Classes test failed: ' . $e->getMessage()]);
    }
}

function getQuizList() {
    global $conn;
    
    try {
        error_log("Starting getQuizList function...");
        
        // Get filter parameters
        $class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
        $section_id = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
        $subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

        error_log("Filters - Class: $class_id, Section: $section_id, Subject: $subject_id");

        // STEP 1: Test classes query
        error_log("Fetching classes...");
        $classes = getAllClasses();
        if ($classes === false) {
            throw new Exception('Failed to fetch classes');
        }
        error_log("Found " . count($classes) . " classes");
        
        // STEP 2: Test subjects query
        error_log("Fetching subjects...");
        $subjects = getAllSubjects();
        if ($subjects === false) {
            throw new Exception('Failed to fetch subjects');
        }
        error_log("Found " . count($subjects) . " subjects");
        
        $sections = [];
        if ($class_id > 0) {
            error_log("Fetching sections for class $class_id...");
            $sections = getClassSections($class_id);
            if ($sections === false) {
                throw new Exception('Failed to fetch sections');
            }
            error_log("Found " . count($sections) . " sections");
        }

        // Build filter form HTML
        error_log("Building filter HTML...");
        $filter_html = '
            <div class="mb-6 bg-gray-50 p-4 rounded-lg border border-gray-200">
                <form id="filterForm" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <!-- Class Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Class</label>
                        <select name="class_id" id="class_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Classes</option>';
        
        foreach ($classes as $class) {
            $selected = $class_id == $class['id'] ? 'selected' : '';
            $filter_html .= '<option value="' . $class['id'] . '" ' . $selected . '>' . htmlspecialchars($class['class_name']) . '</option>';
        }
        
        $filter_html .= '
                        </select>
                    </div>
                    
                    <!-- Section Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Section</label>
                        <select name="section_id" id="section_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" ' . ($class_id == 0 ? 'disabled' : '') . '>
                            <option value="">All Sections</option>';
        
        foreach ($sections as $section) {
            $selected = $section_id == $section['id'] ? 'selected' : '';
            $filter_html .= '<option value="' . $section['id'] . '" ' . $selected . '>' . htmlspecialchars($section['section_name']) . '</option>';
        }
        
        $filter_html .= '
                        </select>
                    </div>
                    
                    <!-- Subject Filter -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Select Subject</label>
                        <select name="subject_id" id="subject_filter" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Subjects</option>';
        
        foreach ($subjects as $subject) {
            $selected = $subject_id == $subject['id'] ? 'selected' : '';
            $filter_html .= '<option value="' . $subject['id'] . '" ' . $selected . '>' . htmlspecialchars($subject['subject_name']) . '</option>';
        }
        
        $filter_html .= '
                        </select>
                    </div>
                    
                    <!-- Buttons -->
                    <div class="flex items-end space-x-2">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center h-10 transition duration-200">
                            <i class="fas fa-filter mr-2"></i> Filter
                        </button>
                        <button type="button" id="clearFilters" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center h-10 transition duration-200">
                            <i class="fas fa-times mr-2"></i> Clear
                        </button>
                        <button type="button" id="newQuizBtn" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center h-10 transition duration-200">
                            <i class="fas fa-plus mr-2"></i> New Quiz
                        </button>
                    </div>
                </form>
            </div>';

        // STEP 3: Test quizzes query
        error_log("Fetching quizzes...");
        $quizzes = getQuizzes($class_id, $section_id, $subject_id);
        if ($quizzes === false) {
            throw new Exception('Failed to fetch quizzes');
        }
        error_log("Found " . count($quizzes) . " quizzes");
        
        $table_html = '
            <div class="bg-white p-4 rounded-lg border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">All Quizzes</h3>';
        
        if (!empty($quizzes)) {
            $table_html .= '
                <div class="overflow-x-auto">
                    <table id="quizTable" class="min-w-full bg-white">
                        <thead class="bg-gray-200 text-gray-700">
                            <tr>
                                <th class="py-3 px-4 text-left">Title</th>
                                <th class="py-3 px-4 text-left">Subject</th>
                                <th class="py-3 px-4 text-left">Class</th>
                                <th class="py-3 px-4 text-left">Section</th>
                                <th class="py-3 px-4 text-left">Time Limit</th>
                                <th class="py-3 px-4 text-left">Status</th>
                                <th class="py-3 px-4 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600">';
            
            foreach ($quizzes as $quiz) {
                $status_class = $quiz['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800';
                
                $table_html .= '
                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                        <td class="py-3 px-4">' . htmlspecialchars($quiz['quiz_title']) . '</td>
                        <td class="py-3 px-4">' . htmlspecialchars($quiz['subject_name']) . '</td>
                        <td class="py-3 px-4">' . htmlspecialchars($quiz['class_name']) . '</td>
                        <td class="py-3 px-4">' . ($quiz['section_name'] ?: 'All') . '</td>
                        <td class="py-3 px-4">' . $quiz['time_limit'] . ' mins</td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-1 text-xs font-medium rounded-full ' . $status_class . '">
                                ' . ucfirst($quiz['status']) . '
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex space-x-2">
                                <button class="text-blue-600 hover:text-blue-800" title="Add Questions">
                                    <i class="fas fa-question-circle"></i>
                                </button>
                                <button class="text-yellow-600 hover:text-yellow-800" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="text-red-600 hover:text-red-800" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>';
            }
            
            $table_html .= '
                        </tbody>
                    </table>
                </div>';
        } else {
            $table_html .= '
                <p class="text-center py-4 text-gray-500">
                    No quizzes found. <button id="newQuizBtn2" class="text-blue-600 hover:underline">Create your first quiz</button>.
                </p>';
        }
        
        $table_html .= '</div>';

        $html = $filter_html . $table_html;
        
        error_log("Successfully built HTML response");
        echo json_encode(['success' => true, 'html' => $html]);
        
    } catch (Exception $e) {
        error_log("ERROR in getQuizList: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error loading quizzes: ' . $e->getMessage()]);
    }
}

// Helper functions with error handling
function getAllClasses() {
    global $conn;
    
    $query = "SELECT id, class_name FROM classes WHERE status = 'active' ORDER BY class_name";
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Classes query failed: " . mysqli_error($conn));
        return false;
    }
    
    $classes = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $classes[] = $row;
    }
    return $classes;
}

function getAllSubjects() {
    global $conn;
    
    $query = "SELECT id, subject_name FROM subjects WHERE status = 'active' ORDER BY subject_name";
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Subjects query failed: " . mysqli_error($conn));
        return false;
    }
    
    $subjects = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $subjects[] = $row;
    }
    return $subjects;
}

function getClassSections($class_id) {
    global $conn;
    
    $query = "SELECT id, section_name FROM sections WHERE class_id = $class_id AND status = 'active' ORDER BY section_name";
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Sections query failed: " . mysqli_error($conn));
        return false;
    }
    
    $sections = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = $row;
    }
    return $sections;
}

function getQuizzes($class_id = 0, $section_id = 0, $subject_id = 0) {
    global $conn;
    
    $query = "SELECT q.*, s.subject_name, c.class_name, sec.section_name 
             FROM quizzes q 
             LEFT JOIN subjects s ON q.subject_id = s.id 
             LEFT JOIN classes c ON q.class_id = c.id 
             LEFT JOIN sections sec ON q.section_id = sec.id 
             WHERE 1=1";
             
    if ($class_id > 0) $query .= " AND q.class_id = $class_id";
    if ($section_id > 0) $query .= " AND q.section_id = $section_id";
    if ($subject_id > 0) $query .= " AND q.subject_id = $subject_id";
    
    $query .= " ORDER BY q.created_at DESC";
    
    error_log("Quizzes query: " . $query);
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        error_log("Quizzes query failed: " . mysqli_error($conn));
        return false;
    }
    
    $quizzes = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $quizzes[] = $row;
    }
    return $quizzes;
}

error_log("=== AJAX REQUEST END ===");
?>