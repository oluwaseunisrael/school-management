<?php
ob_start();
// Enable error reporting but don't display on live site
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

include 'include/header.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'teacher') {
    header('Location: ../portal_login.php');
    exit();
}

$inactive = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $inactive)) {
    session_unset();
    session_destroy();
    header('Location: ../portal_login.php?error=timeout');
    exit();
}
$_SESSION['last_activity'] = time();

include '../config/conn.php';

$teacher_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Quiz Management</title>
    <style>
        .quiz-card { transition: all 0.3s ease; }
        .quiz-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .loading { opacity: 0.6; pointer-events: none; }
        .tab-button { transition: all 0.3s ease; }
        .tab-button.active { background-color: #3b82f6; color: white; }
        .question-type-section { display: none; }
        .question-type-section.active { display: block; }
    </style>
</head>

<body class="bg-gray-100">
<main class="main">
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Quiz Management</h2>
                <div class="text-sm text-gray-600">
                    <i class="fas fa-user-tie mr-1"></i> Teacher: <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Teacher'); ?>
                </div>
            </div>

            <!-- Term Selection Section -->
            <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h3 class="text-lg font-semibold text-blue-800 mb-2">Current Term</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php
                    // Get current active term
                    $current_term_query = "SELECT * FROM terms WHERE status = 'active' LIMIT 1";
                    $current_term_result = mysqli_query($conn, $current_term_query);
                    if ($current_term = mysqli_fetch_assoc($current_term_result)) {
                        $current_term_id = $current_term['id'];
                        $academic_year = $current_term['academic_year'];
                        $current_term_name = $current_term['term_name'];
                    ?>
                        <div>
                            <span class="text-sm text-gray-600">Term Name:</span>
                            <p class="font-medium"><?php echo htmlspecialchars($current_term['term_name']); ?></p>
                        </div>
                        <div>
                            <span class="text-sm text-gray-600">Duration:</span>
                            <p class="font-medium"><?php echo date('M j, Y', strtotime($current_term['start_date'])); ?> - <?php echo date('M j, Y', strtotime($current_term['end_date'])); ?></p>
                        </div>
                        <div>
                            <span class="text-sm text-gray-600">Academic Year:</span>
                            <p class="font-medium"><?php echo htmlspecialchars($current_term['academic_year']); ?></p>
                        </div>
                    <?php } else { 
                        $current_term_id = 0;
                        $academic_year = date('Y') . '/' . (date('Y') + 1);
                        $current_term_name = 'No Active Term';
                    ?>
                        <div class="col-span-3">
                            <p class="text-red-600">No active term found.</p>
                        </div>
                    <?php } ?>
                </div>
                <input type="hidden" id="current_term_id" value="<?php echo $current_term_id; ?>">
                <input type="hidden" id="current_academic_year" value="<?php echo htmlspecialchars($academic_year); ?>">
                <input type="hidden" id="teacher_id" value="<?php echo $teacher_id; ?>">
            </div>

            <!-- Teacher's Teaching Schedule -->
            <div class="mb-6 bg-green-50 border border-green-200 rounded-lg p-4">
                <h3 class="text-lg font-semibold text-green-800 mb-2">Your Teaching Schedule</h3>
                <div id="teacherSchedule" class="text-center py-4">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-600 mx-auto"></div>
                    <p class="mt-2 text-gray-600">Loading your teaching schedule...</p>
                </div>
            </div>

            <!-- Tabs Navigation -->
            <div class="mb-6 border-b border-gray-200">
                <nav class="-mb-px flex space-x-8">
                    <button onclick="switchTab('list')" id="tabList" class="tab-button py-4 px-1 border-b-2 font-medium text-sm active">
                        <i class="fas fa-list mr-2"></i> My Quizzes
                    </button>
                    <button onclick="switchTab('create')" id="tabCreate" class="tab-button py-4 px-1 border-b-2 font-medium text-sm border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300">
                        <i class="fas fa-plus mr-2"></i> Create New Quiz
                    </button>
                </nav>
            </div>

            <!-- Messages Container -->
            <div id="messageContainer" class="mb-4"></div>

            <!-- Main Content Container -->
            <div id="contentContainer">
                <!-- Loading Spinner -->
                <div class="text-center py-8">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto"></div>
                    <p class="mt-2 text-gray-600">Loading quiz management...</p>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Global variables
let teacherClasses = [];
let teacherSubjects = [];

document.addEventListener('DOMContentLoaded', function() {
    console.log('Page loaded, loading teacher schedule...');
    loadTeacherSchedule();
    loadContent('list');
});

// Load teacher's teaching schedule
function loadTeacherSchedule() {
    const container = document.getElementById('teacherSchedule');
    const teacherId = document.getElementById('teacher_id')?.value;
    const termId = document.getElementById('current_term_id')?.value;
    const academicYear = document.getElementById('current_academic_year')?.value;
    
    if (!teacherId) return;
    
    fetch(`ajax_quizzes.php?action=get_teacher_schedule&teacher_id=${teacherId}&term_id=${termId}&academic_year=${encodeURIComponent(academicYear)}`)
    .then(response => response.json())
    .then(data => {
        console.log('Teacher schedule:', data);
        
        if (data.success && data.schedule) {
            teacherClasses = data.schedule.classes || [];
            teacherSubjects = data.schedule.subjects || [];
            
            let html = '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
            
            if (teacherClasses.length > 0) {
                html += '<div class="bg-white p-4 rounded-lg border">';
                html += '<h4 class="font-semibold text-gray-800 mb-2"><i class="fas fa-chalkboard-teacher mr-2"></i>Your Classes</h4>';
                html += '<ul class="space-y-2">';
                teacherClasses.forEach(cls => {
                    html += `<li class="flex items-center justify-between p-2 bg-gray-50 rounded">
                        <span class="font-medium">${escapeHtml(cls.class_name)}</span>
                        <span class="text-sm text-gray-600">${cls.sections_count || 0} section(s)</span>
                    </li>`;
                });
                html += '</ul></div>';
            }
            
            if (teacherSubjects.length > 0) {
                html += '<div class="bg-white p-4 rounded-lg border">';
                html += '<h4 class="font-semibold text-gray-800 mb-2"><i class="fas fa-book mr-2"></i>Your Subjects</h4>';
                html += '<ul class="space-y-2">';
                teacherSubjects.forEach(sub => {
                    html += `<li class="p-2 bg-gray-50 rounded font-medium">${escapeHtml(sub.subject_name)}</li>`;
                });
                html += '</ul></div>';
            }
            
            if (teacherClasses.length === 0 && teacherSubjects.length === 0) {
                html = '<p class="text-gray-600">You are not assigned to any classes or subjects for the current term.</p>';
            }
            
            html += '</div>';
            container.innerHTML = html;
        } else {
            container.innerHTML = '<p class="text-red-600">Unable to load your teaching schedule.</p>';
        }
    })
    .catch(error => {
        console.error('Error loading schedule:', error);
        container.innerHTML = '<p class="text-red-600">Error loading schedule.</p>';
    });
}

// Switch between tabs
function switchTab(tabName) {
    console.log('Switching to tab:', tabName);
    
    // Update tab buttons
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    
    const tabBtn = document.getElementById('tab' + tabName.charAt(0).toUpperCase() + tabName.slice(1));
    if (tabBtn) {
        tabBtn.classList.add('active', 'border-blue-500', 'text-blue-600');
        tabBtn.classList.remove('border-transparent', 'text-gray-500');
    }
    
    // Load content
    loadContent(tabName);
}

// Load content function
function loadContent(action, quizId = 0, questionId = 0) {
    console.log('Loading:', action, quizId, questionId);
    
    const container = document.getElementById('contentContainer');
    container.innerHTML = `
        <div class="text-center py-8">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto"></div>
            <p class="mt-2 text-gray-600">Loading...</p>
        </div>
    `;
    
    // Build URL
    let url = 'ajax_quizzes.php?action=' + encodeURIComponent(action);
    if (quizId) url += '&quiz_id=' + quizId;
    if (questionId) url += '&question_id=' + questionId;
    
    // Add teacher ID
    const teacherId = document.getElementById('teacher_id')?.value;
    if (teacherId) {
        url += '&teacher_id=' + teacherId;
    }
    
    // Add term ID
    const termId = document.getElementById('current_term_id')?.value;
    if (termId) {
        url += '&term_id=' + termId;
    }
    
    // Add academic year
    const academicYear = document.getElementById('current_academic_year')?.value;
    if (academicYear) {
        url += '&academic_year=' + encodeURIComponent(academicYear);
    }
    
    console.log('Fetching from:', url);
    
    fetch(url)
    .then(response => {
        if (!response.ok) {
            throw new Error('HTTP error ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        console.log('Data received:', data);
        if (data.success) {
            container.innerHTML = data.html;
            attachEventListeners();
            // Initialize question type display
            if (action === 'create' || action === 'edit' || action === 'add_questions') {
                initializeQuestionTypeHandlers();
            }
        } else {
            showMessage(data.message || 'Error loading content', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        container.innerHTML = `
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                <strong>Error:</strong> ${escapeHtml(error.message)}
                <button onclick="loadContent('list')" class="mt-2 bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm">
                    Retry
                </button>
            </div>
        `;
    });
}

// Attach event listeners
function attachEventListeners() {
    console.log('Attaching event listeners...');
    
    // Filter form submission
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const params = new URLSearchParams(formData);
            loadContent('list?' + params.toString());
        });
    }
    
    // Clear filters button
    const clearFiltersBtn = document.getElementById('clearFilters');
    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', function(e) {
            e.preventDefault();
            loadContent('list');
        });
    }
    
    // New quiz buttons
    document.querySelectorAll('#newQuizBtn, #newQuizBtn2, #createQuizBtn').forEach(btn => {
        if (btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                switchTab('create');
            });
        }
    });
    
    // Cancel buttons
    document.querySelectorAll('#cancelBtn, #cancelEditBtn, #backToListBtn').forEach(btn => {
        if (btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                switchTab('list');
            });
        }
    });
    
    // Edit quiz buttons
    document.querySelectorAll('.edit-quiz-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const quizId = this.getAttribute('data-quiz-id');
            loadContent('edit', quizId);
        });
    });
    
    // Add questions buttons
    document.querySelectorAll('.add-questions-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const quizId = this.getAttribute('data-quiz-id');
            loadContent('add_questions', quizId);
        });
    });
    
    // Delete quiz buttons
    document.querySelectorAll('.delete-quiz-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const quizId = this.getAttribute('data-quiz-id');
            if (confirm('Are you sure you want to delete this quiz? All questions and student responses will be deleted. This action cannot be undone.')) {
                const formData = new FormData();
                formData.append('action', 'delete_quiz');
                formData.append('quiz_id', quizId);
                
                fetch('ajax_quizzes.php', {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showMessage('Quiz deleted successfully', 'success');
                        loadContent('list');
                    } else {
                        showMessage(data.message, 'error');
                    }
                })
                .catch(error => {
                    showMessage('Error deleting quiz: ' + error.message, 'error');
                });
            }
        });
    });
    
    // Edit question buttons
    document.querySelectorAll('.edit-question-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const questionId = this.getAttribute('data-question-id');
            const quizId = this.closest('[data-quiz-id]')?.getAttribute('data-quiz-id') || 
                          document.querySelector('input[name="quiz_id"]')?.value;
            if (quizId) {
                loadContent('add_questions', quizId, questionId);
            }
        });
    });
    
    // Delete question buttons
    document.querySelectorAll('.delete-question-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const questionId = this.getAttribute('data-question-id');
            const quizId = document.querySelector('input[name="quiz_id"]')?.value;
            
            if (confirm('Are you sure you want to delete this question? This action cannot be undone.')) {
                const formData = new FormData();
                formData.append('action', 'delete_question');
                formData.append('question_id', questionId);
                
                fetch('ajax_quizzes.php', {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showMessage('Question deleted successfully', 'success');
                        if (quizId) {
                            loadContent('add_questions', quizId);
                        }
                    } else {
                        showMessage(data.message, 'error');
                    }
                })
                .catch(error => {
                    showMessage('Error deleting question: ' + error.message, 'error');
                });
            }
        });
    });
    
    // Quiz form submission
    const quizForm = document.getElementById('quizForm');
    if (quizForm) {
        quizForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'save_quiz');
            
            // Validate required fields
            const quizTitle = this.querySelector('[name="quiz_title"]')?.value;
            const classId = this.querySelector('[name="class_id"]')?.value;
            const subjectId = this.querySelector('[name="subject_id"]')?.value;
            
            if (!quizTitle || !classId || !subjectId) {
                showMessage('Please fill in all required fields', 'error');
                return;
            }
            
            // Show loading
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
            submitBtn.disabled = true;
            
            fetch('ajax_quizzes.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                if (data.success) {
                    showMessage('Quiz saved successfully', 'success');
                    if (data.next_action === 'add_questions') {
                        loadContent('add_questions', data.quiz_id);
                    } else {
                        switchTab('list');
                    }
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                showMessage('Error saving quiz: ' + error.message, 'error');
            });
        });
    }
    
    // Question form submission
    const questionForm = document.getElementById('questionForm');
    if (questionForm) {
        questionForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            // Validate required fields
            const questionText = this.querySelector('[name="question_text"]')?.value;
            if (!questionText) {
                showMessage('Please enter question text', 'error');
                return;
            }
            
            // Show loading
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
            submitBtn.disabled = true;
            
            fetch('ajax_quizzes.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                
                if (data.success) {
                    showMessage('Question saved successfully', 'success');
                    const quizId = this.querySelector('[name="quiz_id"]')?.value;
                    if (quizId) {
                        loadContent('add_questions', quizId);
                    }
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
                showMessage('Error saving question: ' + error.message, 'error');
            });
        });
    }
    
    // Class change event for quiz form
    const createClassSelect = document.querySelector('#quizForm select[name="class_id"]');
    if (createClassSelect) {
        createClassSelect.addEventListener('change', function() {
            loadTeacherSections(this.value);
            loadTeacherSubjects(this.value);
        });
    }
    
    // Edit quiz button in questions view
    const editQuizBtn = document.getElementById('editQuizBtn');
    if (editQuizBtn) {
        editQuizBtn.addEventListener('click', function() {
            const quizId = document.querySelector('input[name="quiz_id"]')?.value;
            if (quizId) {
                loadContent('edit', quizId);
            }
        });
    }
    
    // Finish button in questions view
    const finishBtn = document.getElementById('finishBtn');
    if (finishBtn) {
        finishBtn.addEventListener('click', function() {
            switchTab('list');
        });
    }
}

// Load teacher's sections for a specific class
function loadTeacherSections(classId) {
    if (!classId) return;
    
    const sectionSelect = document.querySelector('#quizForm select[name="section_id"]');
    if (!sectionSelect) return;
    
    const teacherId = document.getElementById('teacher_id')?.value;
    const termId = document.getElementById('current_term_id')?.value;
    const academicYear = document.getElementById('current_academic_year')?.value;
    
    // Show loading
    sectionSelect.innerHTML = '<option value="">Loading sections...</option>';
    sectionSelect.disabled = true;
    
    fetch(`ajax_quizzes.php?action=get_teacher_sections&teacher_id=${teacherId}&class_id=${classId}&term_id=${termId}&academic_year=${encodeURIComponent(academicYear)}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            sectionSelect.innerHTML = '<option value="">Select Section (Optional)</option>';
            if (data.sections && data.sections.length > 0) {
                data.sections.forEach(section => {
                    const option = document.createElement('option');
                    option.value = section.id;
                    option.textContent = section.section_name;
                    sectionSelect.appendChild(option);
                });
            }
            sectionSelect.disabled = false;
        } else {
            sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
            sectionSelect.disabled = false;
        }
    })
    .catch(error => {
        sectionSelect.innerHTML = '<option value="">Error loading sections</option>';
        sectionSelect.disabled = false;
    });
}

// Load teacher's subjects for a specific class
function loadTeacherSubjects(classId) {
    if (!classId) return;
    
    const subjectSelect = document.querySelector('#quizForm select[name="subject_id"]');
    if (!subjectSelect) return;
    
    const teacherId = document.getElementById('teacher_id')?.value;
    const termId = document.getElementById('current_term_id')?.value;
    const academicYear = document.getElementById('current_academic_year')?.value;
    const sectionSelect = document.querySelector('#quizForm select[name="section_id"]');
    const sectionId = sectionSelect ? sectionSelect.value : '';
    
    // Show loading
    subjectSelect.innerHTML = '<option value="">Loading subjects...</option>';
    subjectSelect.disabled = true;
    
    let url = `ajax_quizzes.php?action=get_teacher_subjects&teacher_id=${teacherId}&class_id=${classId}&term_id=${termId}&academic_year=${encodeURIComponent(academicYear)}`;
    if (sectionId) {
        url += `&section_id=${sectionId}`;
    }
    
    fetch(url)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            subjectSelect.innerHTML = '<option value="">Select Subject</option>';
            if (data.subjects && data.subjects.length > 0) {
                data.subjects.forEach(subject => {
                    const option = document.createElement('option');
                    option.value = subject.id;
                    option.textContent = subject.subject_name;
                    subjectSelect.appendChild(option);
                });
                subjectSelect.disabled = false;
                
                // Show subject info
                const subjectInfo = document.getElementById('subject_info');
                if (subjectInfo) {
                    subjectInfo.textContent = `${data.subjects.length} subject(s) available`;
                }
            } else {
                subjectSelect.innerHTML = '<option value="">No subjects available for this class</option>';
                subjectSelect.disabled = false;
                
                const subjectInfo = document.getElementById('subject_info');
                if (subjectInfo) {
                    subjectInfo.innerHTML = '<span class="text-red-600">You are not assigned to teach any subjects for this class in the current term.</span>';
                }
            }
        } else {
            subjectSelect.innerHTML = '<option value="">Error loading subjects</option>';
            subjectSelect.disabled = false;
        }
    })
    .catch(error => {
        subjectSelect.innerHTML = '<option value="">Error loading subjects</option>';
        subjectSelect.disabled = false;
    });
}

// Initialize question type handlers
function initializeQuestionTypeHandlers() {
    const questionTypeSelect = document.getElementById('question_type');
    if (questionTypeSelect) {
        // Set initial display
        showQuestionTypeOptions(questionTypeSelect.value);
        
        // Add change event listener
        questionTypeSelect.addEventListener('change', function() {
            showQuestionTypeOptions(this.value);
        });
    }
}

// Show question type options based on selection
function showQuestionTypeOptions(questionType) {
    // Hide all question type sections first
    document.querySelectorAll('.question-type-section').forEach(section => {
        section.style.display = 'none';
    });
    
    // Show the selected question type section
    const selectedSection = document.getElementById(`${questionType}_options`);
    if (selectedSection) {
        selectedSection.style.display = 'block';
    }
}

// Show message
function showMessage(message, type = 'info') {
    const container = document.getElementById('messageContainer');
    if (!container) return;
    
    const bgColor = type === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 
                   type === 'error' ? 'bg-red-100 border-red-400 text-red-700' : 
                   'bg-blue-100 border-blue-400 text-blue-700';
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `border-l-4 ${bgColor} p-4 mb-2 rounded`;
    messageDiv.innerHTML = `
        <div class="flex">
            <div class="flex-1">${escapeHtml(message)}</div>
            <button onclick="this.parentElement.parentElement.remove()" class="ml-4">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    container.innerHTML = '';
    container.appendChild(messageDiv);
    
    if (type === 'success') {
        setTimeout(() => {
            if (messageDiv.parentElement === container) {
                messageDiv.remove();
            }
        }, 5000);
    }
}

// Escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
</body>
</html>
<?php include "include/footer.php"?>
<?php ob_end_flush(); ?>