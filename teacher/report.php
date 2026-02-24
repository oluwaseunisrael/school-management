<?php
include 'include/header.php';
include '../config/conn.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: ../portal_login.php');
    exit();
}

$teacher_id = $_SESSION['user_id'];

// Get teacher's assigned classes and sections
$teacher_classes = [];
$teacher_sections = [];

$class_query = "SELECT id, class_name FROM classes WHERE class_teacher_id = ? AND status = 'active'";
$class_stmt = $conn->prepare($class_query);
$class_stmt->bind_param("i", $teacher_id);
$class_stmt->execute();
$class_result = $class_stmt->get_result();

while ($class = $class_result->fetch_assoc()) {
    $teacher_classes[] = $class;
}
$class_stmt->close();

// Get ALL sections where teacher is section teacher
$section_query = "SELECT s.id, s.section_name, c.class_name, c.id as class_id
                 FROM sections s 
                 JOIN classes c ON s.class_id = c.id 
                 WHERE s.section_teacher_id = ? AND s.status = 'active'";
$section_stmt = $conn->prepare($section_query);
$section_stmt->bind_param("i", $teacher_id);
$section_stmt->execute();
$section_result = $section_stmt->get_result();

$all_sections = [];
while ($section = $section_result->fetch_assoc()) {
    $all_sections[] = $section;
}
$section_stmt->close();

// Fetch all distinct academic years
$years_query = "SELECT DISTINCT academic_year FROM terms ORDER BY academic_year DESC";
$years_result = $conn->query($years_query);
$years = [];
while ($year = $years_result->fetch_assoc()) {
    $years[] = $year;
}

// Get filter parameters
$filter_year = $_GET['academic_year'] ?? '';
$filter_class = $_GET['class_id'] ?? 'all';
$filter_section = $_GET['section_id'] ?? 'all';
$filter_term = $_GET['term_id'] ?? 'all';
?>

<main class="main p-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
        <div>
            <h3 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">Student Reports</h3>
            <p class="text-gray-600 dark:text-gray-400 mt-2">View and manage student term reports</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="dashboard-card p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Academic Year -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Academic Year</label>
                <select id="academicYearFilter" class="search-bar w-full">
                    <option value="">Select Year</option>
                    <?php foreach ($years as $year): ?>
                        <option value="<?php echo htmlspecialchars($year['academic_year']); ?>" 
                            <?php echo $filter_year == $year['academic_year'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($year['academic_year']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Term -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Term</label>
                <select id="termFilter" class="search-bar w-full" <?php echo empty($filter_year) ? 'disabled' : ''; ?>>
                    <option value="all">Select Term</option>
                    <?php if (!empty($filter_year)): ?>
                        <?php
                        $terms_query = "SELECT id, term_name FROM terms WHERE academic_year = ? ORDER BY start_date";
                        $terms_stmt = $conn->prepare($terms_query);
                        $terms_stmt->bind_param("s", $filter_year);
                        $terms_stmt->execute();
                        $terms_result = $terms_stmt->get_result();
                        while ($term = $terms_result->fetch_assoc()): ?>
                            <option value="<?php echo $term['id']; ?>" 
                                <?php echo $filter_term == $term['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($term['term_name']); ?>
                            </option>
                        <?php endwhile; ?>
                        <?php $terms_stmt->close(); ?>
                    <?php endif; ?>
                </select>
            </div>
            
            <!-- Class -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Class</label>
                <select id="classFilter" class="search-bar w-full">
                    <option value="all">Select Class</option>
                    <?php foreach ($teacher_classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>" <?php echo $filter_class == $class['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['class_name']); ?> (Class Teacher)
                        </option>
                    <?php endforeach; ?>
                    <?php 
                    // Add classes where teacher is section teacher but not class teacher
                    $added_class_ids = array_column($teacher_classes, 'id');
                    foreach ($all_sections as $section): 
                        if (!in_array($section['class_id'], $added_class_ids)):
                            // Check if this class is already added
                            $already_added = false;
                            foreach ($teacher_classes as $tc) {
                                if ($tc['id'] == $section['class_id']) {
                                    $already_added = true;
                                    break;
                                }
                            }
                            if (!$already_added):
                    ?>
                        <option value="<?php echo $section['class_id']; ?>" <?php echo $filter_class == $section['class_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($section['class_name']); ?> (Section Teacher)
                        </option>
                    <?php 
                            endif;
                        endif;
                    endforeach; 
                    ?>
                </select>
            </div>
            
            <!-- Section -->
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Section</label>
                <select id="sectionFilter" class="search-bar w-full" <?php echo $filter_class === 'all' ? 'disabled' : ''; ?>>
                    <option value="all">Select Section</option>
                    <?php if ($filter_class !== 'all'): ?>
                        <?php
                        // Filter sections for the selected class
                        $filtered_sections = array_filter($all_sections, function($section) use ($filter_class) {
                            return $section['class_id'] == $filter_class;
                        });
                        
                        foreach ($filtered_sections as $section): ?>
                            <option value="<?php echo $section['id']; ?>" 
                                <?php echo $filter_section == $section['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($section['section_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            
            <div class="md:col-span-4 flex gap-3">
                <button type="button" onclick="loadStudents()" class="btn-primary flex items-center gap-2">
                    <i class="fas fa-search"></i> Load Students
                </button>
                <button type="button" onclick="resetFilters()" class="btn-secondary flex items-center gap-2">
                    <i class="fas fa-redo"></i> Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="hidden">
        <div class="dashboard-card p-8">
            <div class="flex flex-col items-center justify-center">
                <div class="relative mb-6">
                    <div class="w-20 h-20 border-4 border-blue-100 rounded-full"></div>
                    <div class="absolute top-0 left-0 w-20 h-20 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                </div>
                <h3 class="text-lg font-medium text-gray-700 mb-2">Loading Student Data</h3>
                <p class="text-gray-500 text-center max-w-md">Fetching student information...</p>
            </div>
        </div>
    </div>

    <!-- Students List Container -->
    <div id="studentsContainer">
        <?php 
        // Get filter parameters
        $academic_year = $_GET['academic_year'] ?? '';
        $term_id = $_GET['term_id'] ?? 'all';
        $class_id = $_GET['class_id'] ?? 'all';
        $section_id = $_GET['section_id'] ?? 'all';
        
        // Check if we have all filters
        $has_filters = !empty($academic_year) && $term_id !== 'all' && $class_id !== 'all' && $section_id !== 'all';
        
        if ($has_filters) {
            // Load student list directly
            include 'reports_content.php';
        } else {
            // Load initial content
            ?>
            <div class="dashboard-card">
                <div class="text-center py-8">
                    <div class="text-blue-400 text-6xl mb-3">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">Student Term Reports</h3>
                    <p class="text-gray-500 dark:text-gray-400">Select all filters to view student reports</p>
                </div>
            </div>
            <?php
        }
        ?>
    </div>
</main>

<script>
// Global teacher_id from PHP
const teacher_id = <?php echo $teacher_id; ?>;
// Store all sections data from PHP for JavaScript filtering
const allSections = <?php echo json_encode($all_sections); ?>;

document.addEventListener('DOMContentLoaded', function() {
    // Load terms when year changes
    document.getElementById('academicYearFilter').addEventListener('change', function() {
        loadTerms(this.value);
    });
    
    // Load sections when class changes
    document.getElementById('classFilter').addEventListener('change', function() {
        const classId = this.value;
        const sectionFilter = document.getElementById('sectionFilter');
        
        if (!classId || classId === 'all') {
            sectionFilter.disabled = true;
            sectionFilter.innerHTML = '<option value="all">Select Section</option>';
            return;
        }
        
        // Filter sections for the selected class from our stored data
        const filteredSections = allSections.filter(section => section.class_id == classId);
        
        if (filteredSections.length > 0) {
            sectionFilter.disabled = false;
            sectionFilter.innerHTML = '<option value="all">Select Section</option>';
            filteredSections.forEach(section => {
                const option = document.createElement('option');
                option.value = section.id;
                option.textContent = section.section_name;
                sectionFilter.appendChild(option);
            });
            
            // Select existing section if any
            const currentSection = '<?php echo $filter_section; ?>';
            if (currentSection && currentSection !== 'all') {
                sectionFilter.value = currentSection;
            }
        } else {
            sectionFilter.disabled = true;
            sectionFilter.innerHTML = '<option value="all">No sections available</option>';
        }
    });
    
    // Auto-load students if page loaded with all filters
    const year = document.getElementById('academicYearFilter').value;
    const term = document.getElementById('termFilter').value;
    const classId = document.getElementById('classFilter').value;
    const section = document.getElementById('sectionFilter').value;
    
    if (year && term !== 'all' && classId !== 'all' && section !== 'all') {
        setTimeout(() => {
            loadStudents();
        }, 500);
    }
});

function loadTerms(academicYear) {
    const termFilter = document.getElementById('termFilter');
    
    if (!academicYear) {
        termFilter.disabled = true;
        termFilter.innerHTML = '<option value="all">Select Term</option>';
        return;
    }
    
    fetch(`ajax_get_terms.php?academic_year=${academicYear}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                termFilter.disabled = false;
                termFilter.innerHTML = '<option value="all">Select Term</option>';
                data.terms.forEach(term => {
                    const option = document.createElement('option');
                    option.value = term.id;
                    option.textContent = term.term_name;
                    termFilter.appendChild(option);
                });
                
                // Select existing term if any
                const currentTerm = '<?php echo $filter_term; ?>';
                if (currentTerm && currentTerm !== 'all') {
                    termFilter.value = currentTerm;
                }
            } else {
                termFilter.innerHTML = '<option value="all">No terms available</option>';
            }
        })
        .catch(error => {
            console.error('Error loading terms:', error);
            termFilter.innerHTML = '<option value="all">Error loading terms</option>';
        });
}

function loadStudents() {
    const loadingSpinner = document.getElementById('loadingSpinner');
    const studentsContainer = document.getElementById('studentsContainer');
    
    // Get filter values
    const academicYear = document.getElementById('academicYearFilter').value;
    const termId = document.getElementById('termFilter').value;
    const classId = document.getElementById('classFilter').value;
    const sectionId = document.getElementById('sectionFilter').value;
    
    // Debug log
    console.log('Filter values:', {
        academicYear,
        termId,
        classId,
        sectionId,
        teacher_id
    });
    
    // Validate
    if (!academicYear) {
        showAlert('Please select academic year', 'warning');
        return;
    }
    
    if (termId === 'all') {
        showAlert('Please select term', 'warning');
        return;
    }
    
    if (classId === 'all') {
        showAlert('Please select class', 'warning');
        return;
    }
    
    if (sectionId === 'all') {
        showAlert('Please select section', 'warning');
        return;
    }
    
    loadingSpinner.classList.remove('hidden');
    studentsContainer.classList.add('hidden');
    
    // Create form data
    const formData = new FormData();
    formData.append('teacher_id', teacher_id);
    formData.append('academic_year', academicYear);
    formData.append('term_id', termId);
    formData.append('class_id', classId);
    formData.append('section_id', sectionId);
    formData.append('action', 'load_students');
    
    // Debug: Log FormData contents
    for (let [key, value] of formData.entries()) {
        console.log(key + ': ' + value);
    }
    
    // Use AJAX handler
    fetch('ajax_report_handler.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        loadingSpinner.classList.add('hidden');
        studentsContainer.classList.remove('hidden');
        
        if (data.success) {
            studentsContainer.innerHTML = data.html;
            // Update URL without reloading page
            updateUrl(academicYear, termId, classId, sectionId);
        } else {
            studentsContainer.innerHTML = `
                <div class="dashboard-card p-8">
                    <div class="flex flex-col items-center justify-center text-center">
                        <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Error</h3>
                        <p class="text-gray-500 dark:text-gray-400 mb-6">${escapeHtml(data.message)}</p>
                        <button onclick="loadStudents()" class="btn-primary">
                            <i class="fas fa-redo mr-2"></i> Try Again
                        </button>
                    </div>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        loadingSpinner.classList.add('hidden');
        studentsContainer.classList.remove('hidden');
        studentsContainer.innerHTML = `
            <div class="dashboard-card p-8">
                <div class="flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400 text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">Network Error</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-6">Please check your connection and try again.</p>
                    <button onclick="loadStudents()" class="btn-primary">
                        <i class="fas fa-redo mr-2"></i> Try Again
                    </button>
                </div>
            </div>
        `;
    });
}

// Function to open report in new page
function viewReport(studentId) {
    const termId = document.getElementById('termFilter').value;
    const academicYear = document.getElementById('academicYearFilter').value;
    const classId = document.getElementById('classFilter').value;
    const sectionId = document.getElementById('sectionFilter').value;
    
    // Open report in new tab
    window.open(`view_report.php?student_id=${studentId}&term_id=${termId}&academic_year=${academicYear}&class_id=${classId}&section_id=${sectionId}&teacher_id=${teacher_id}`, '_blank');
}

// Function to print report (opens in new window)
function printReport(studentId) {
    const termId = document.getElementById('termFilter').value;
    const academicYear = document.getElementById('academicYearFilter').value;
    const classId = document.getElementById('classFilter').value;
    const sectionId = document.getElementById('sectionFilter').value;
    
    // Open print-friendly version in new window
    window.open(`print_report.php?student_id=${studentId}&term_id=${termId}&academic_year=${academicYear}&class_id=${classId}&section_id=${sectionId}&teacher_id=${teacher_id}&action=print`, '_blank');
}

function resetFilters() {
    document.getElementById('academicYearFilter').value = '';
    document.getElementById('termFilter').value = 'all';
    document.getElementById('termFilter').disabled = true;
    document.getElementById('classFilter').value = 'all';
    document.getElementById('sectionFilter').value = 'all';
    document.getElementById('sectionFilter').disabled = true;
    
    // Reset content
    document.getElementById('studentsContainer').innerHTML = `
        <div class="dashboard-card">
            <div class="text-center py-8">
                <div class="text-blue-400 text-6xl mb-3">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-600 dark:text-gray-300 mb-2">Student Term Reports</h3>
                <p class="text-gray-500 dark:text-gray-400">Select all filters to view student reports</p>
            </div>
        </div>
    `;
    
    // Update URL
    updateUrl('', 'all', 'all', 'all');
}

function updateUrl(year, term, classId, section) {
    const params = new URLSearchParams();
    if (year) params.set('academic_year', year);
    if (term && term !== 'all') params.set('term_id', term);
    if (classId && classId !== 'all') params.set('class_id', classId);
    if (section && section !== 'all') params.set('section_id', section);
    
    const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    window.history.replaceState({}, '', newUrl);
}

function showAlert(message, type) {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll('.custom-alert');
    existingAlerts.forEach(alert => alert.remove());
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `custom-alert fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg text-white ${
        type === 'success' ? 'bg-green-500' : 
        type === 'error' ? 'bg-red-500' : 
        type === 'warning' ? 'bg-yellow-500' : 
        'bg-blue-500'
    }`;
    alertDiv.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 
                            type === 'error' ? 'exclamation-circle' : 
                            type === 'warning' ? 'exclamation-triangle' : 
                            'info-circle'} mr-2"></i>
            ${escapeHtml(message)}
        </div>
    `;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

<?php
include 'include/footer.php';
$conn->close();
?>