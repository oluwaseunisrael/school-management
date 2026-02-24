<?php
ob_start();
session_start();
include 'include/header.php';
include '../config/conn.php';

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'parent') {
    header('Location: login.php');
    exit();
}

$parent_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get children for this parent
$children_query = "SELECT s.id, s.full_name, s.student_id, s.roll_number, 
                          c.class_name, sec.section_name
                   FROM students s
                   LEFT JOIN classes c ON s.class = c.id
                   LEFT JOIN sections sec ON s.section = sec.id
                   WHERE s.parent_id = ? AND s.status = 'active'";
$children_stmt = $conn->prepare($children_query);
$children_stmt->bind_param("i", $parent_id);
$children_stmt->execute();
$children_result = $children_stmt->get_result();

// Which child is selected?
$student_id = isset($_GET['student_id']) ? intval($_GET['student_id']) : 0;

// If no child selected, show list
if ($student_id === 0) {
    ?>
    <main class="main">
    <div class="main-container">
        <div class="bg-white p-6">
            <h2 class="text-2xl font-bold mb-4">Select a Child</h2>
            
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($children_result && $children_result->num_rows > 0): ?>
                <ul class="space-y-3">
                    <?php while ($child = $children_result->fetch_assoc()): ?>
                        <li class="p-4 border flex justify-between items-center hover:bg-gray-50">
                            <div>
                                <p class="font-semibold"><?php echo htmlspecialchars($child['full_name']); ?></p>
                                <p class="text-sm text-gray-600">
                                    <?php echo htmlspecialchars($child['class_name'].' - '.$child['section_name']); ?>
                                </p>
                            </div>
                            <a href="result.php?student_id=<?php echo $child['id']; ?>"
                               class="bg-blue-600 text-white px-4 py-2 rounded">
                               View Report Card
                            </a>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p class="text-gray-700">No children linked to this parent account.</p>
            <?php endif; ?>
        </div>
    </div>
    </main>
    <?php
    include 'include/footer.php';
    ob_end_flush();
    exit();
}

// Verify the selected student belongs to the parent
$valid_student = false;
$student_details = null;
if ($children_result) {
    $children_result->data_seek(0);
    while ($child = $children_result->fetch_assoc()) {
        if ($child['id'] == $student_id) {
            $valid_student = true;
            $student_details = $child;
            break;
        }
    }
}

if (!$valid_student) {
    header('Location: result.php');
    exit();
}

// Get parameters from GET
$selected_year = isset($_GET['academic_year']) ? $_GET['academic_year'] : '';
$selected_term_id = isset($_GET['term_id']) ? intval($_GET['term_id']) : 0;

// Fetch all academic years from terms where student has released results
$years_query = "SELECT DISTINCT t.academic_year 
                FROM terms t
                JOIN exam_results er ON t.id = er.term_id
                WHERE er.student_id = ? AND er.is_released = 1
                ORDER BY t.academic_year DESC";
$years_stmt = $conn->prepare($years_query);
$years_stmt->bind_param("i", $student_id);
$years_stmt->execute();
$years_result = $years_stmt->get_result();

// If year is selected, fetch terms for that year where student has released results
$terms_result = null;
if (!empty($selected_year)) {
    $terms_query = "SELECT DISTINCT t.id, t.term_name, t.academic_year, t.start_date, t.end_date
                    FROM terms t
                    JOIN exam_results er ON t.id = er.term_id
                    WHERE er.student_id = ? AND t.academic_year = ? AND er.is_released = 1
                    ORDER BY 
                        CASE 
                            WHEN LOWER(t.term_name) LIKE '%first%' OR LOWER(t.term_name) LIKE '%1%' OR LOWER(t.term_name) LIKE '%one%' THEN 1
                            WHEN LOWER(t.term_name) LIKE '%second%' OR LOWER(t.term_name) LIKE '%2%' OR LOWER(t.term_name) LIKE '%two%' THEN 2
                            WHEN LOWER(t.term_name) LIKE '%third%' OR LOWER(t.term_name) LIKE '%3%' OR LOWER(t.term_name) LIKE '%three%' THEN 3
                            ELSE 4
                        END";
    
    $terms_stmt = $conn->prepare($terms_query);
    $terms_stmt->bind_param("is", $student_id, $selected_year);
    $terms_stmt->execute();
    $terms_result = $terms_stmt->get_result();
    
    if ($selected_term_id === 0 && $terms_result && $terms_result->num_rows > 0) {
        $terms_result->data_seek(0);
        $first_term = $terms_result->fetch_assoc();
        $selected_term_id = $first_term['id'];
        $terms_result->data_seek(0);
    }
}

// Display error message if any
if (isset($_GET['error'])) {
    $error = $_GET['error'];
}

if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

// Function to check if student has released results for the term
function hasStudentTermResults($conn, $student_id, $term_id) {
    $release_check = "SELECT COUNT(*) as result_count FROM exam_results 
                     WHERE student_id = ? AND term_id = ? AND is_released = 1";
    $release_stmt = $conn->prepare($release_check);
    $release_stmt->bind_param("ii", $student_id, $term_id);
    $release_stmt->execute();
    $release_result = $release_stmt->get_result();
    
    if (!$release_result) {
        return false;
    }
    
    $release_status = $release_result->fetch_assoc();
    return $release_status && $release_status['result_count'] > 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card - Parent Portal</title>
    <style>
        /* Modern Compact Design System - Same as student */
        :root {
            --primary: #3b82f6;
            --primary-dark: #2563eb;
            --secondary: #6b7280;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #0ea5e9;
            --light: #f9fafb;
            --dark: #111827;
            --card-bg: #ffffff;
            --border: #e5e7eb;
        }
        
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 16px;
        }
        
        /* Compact Header */
        .page-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 4px;
            color: var(--dark);
        }
        
        .page-subtitle {
            font-size: 14px;
            opacity: 0.9;
            font-weight: 400;
            color: #6b7280;
        }
        
        /* Student Profile - Compact */
        .student-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 16px;
            padding: 12px;
            background: white;
            border-radius: 10px;
            border: 1px solid var(--border);
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 600;
            color: white;
            flex-shrink: 0;
        }
        
        .student-info h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        .student-info p {
            font-size: 13px;
            color: #6b7280;
        }
        
        /* Compact Card Styles */
        .card {
            background: white;
            border-radius: 10px;
            border: 1px solid var(--border);
            padding: 18px;
            margin-bottom: 16px;
        }
        
        .card-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .card-title i {
            color: var(--primary);
            font-size: 14px;
        }
        
        /* Compact Filter Card */
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-bottom: 12px;
        }
        
        .form-group {
            margin-bottom: 12px;
        }
        
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #4b5563;
            margin-bottom: 6px;
        }
        
        .form-select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            color: #374151;
            background: white;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        
        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 8px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            text-decoration: none;
            flex: 1;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        /* Compact Alert Styles */
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 16px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 14px;
        }
        
        .alert-success {
            background: #d1fae5;
            border-left: 3px solid #10b981;
            color: #065f46;
        }
        
        .alert-error {
            background: #fee2e2;
            border-left: 3px solid #ef4444;
            color: #991b1b;
        }
        
        /* Compact Action Cards Grid */
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            margin-bottom: 16px;
        }
        
        .action-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            border: 1px solid var(--border);
            transition: all 0.2s ease;
        }
        
        .action-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        
        .action-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            color: white;
            font-size: 20px;
        }
        
        .action-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .action-description {
            color: #6b7280;
            line-height: 1.5;
            margin-bottom: 16px;
            font-size: 13px;
        }
        
        .action-btn {
            background: var(--primary);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
        }
        
        .action-btn:hover {
            background: var(--primary-dark);
        }
        
        /* Compact Info Cards */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .info-card {
            background: #f0f9ff;
            border-radius: 8px;
            padding: 14px;
            text-align: center;
        }
        
        .info-value {
            font-size: 18px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }
        
        .info-label {
            font-size: 12px;
            color: var(--primary-dark);
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        /* Compact Features List */
        .features-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 8px;
            margin-top: 16px;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px;
            background: #f9fafb;
            border-radius: 6px;
            font-size: 13px;
        }
        
        .feature-item i {
            color: var(--success);
            font-size: 14px;
            flex-shrink: 0;
        }
        
        /* Compact Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 16px;
        }
        
        .empty-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            color: #9ca3af;
            font-size: 24px;
        }
        
        .empty-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 8px;
        }
        
        .empty-description {
            color: #6b7280;
            max-width: 300px;
            margin: 0 auto 16px;
            line-height: 1.5;
            font-size: 14px;
        }
        
        /* Compact Print Button */
        .print-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
            transition: all 0.2s ease;
            z-index: 1000;
            border: none;
        }
        
        .print-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 16px rgba(59, 130, 246, 0.4);
        }
        
        /* Responsive Design - Mobile First */
        @media (max-width: 768px) {
            .main-container {
                padding: 12px;
            }
            
            .page-title {
                font-size: 20px;
            }
            
            .card {
                padding: 16px;
                margin-bottom: 12px;
            }
            
            .filter-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .action-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .action-card {
                padding: 16px;
            }
            
            .info-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            
            .features-list {
                grid-template-columns: 1fr;
            }
            
            .print-btn {
                width: 44px;
                height: 44px;
                bottom: 16px;
                right: 16px;
            }
        }
        
        @media (max-width: 480px) {
            .main-container {
                padding: 10px;
            }
            
            .page-title {
                font-size: 18px;
            }
            
            .student-profile {
                flex-direction: column;
                text-align: center;
                padding: 10px;
                gap: 8px;
            }
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .card-title {
                font-size: 15px;
            }
            
            .form-select, .btn {
                font-size: 13px;
            }
            
            .action-icon {
                width: 45px;
                height: 45px;
                font-size: 18px;
            }
            
            .action-title {
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <main class="main">
    <div class="main-container">
        <!-- Header -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <div><?php echo htmlspecialchars($success); ?></div>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <div><?php echo htmlspecialchars($error); ?></div>
            </div>
        <?php endif; ?>

        <!-- Student Profile -->
        <div class="student-profile">
            <div class="avatar">
                <?php echo strtoupper(substr($student_details['full_name'], 0, 1)); ?>
            </div>
            <div class="student-info">
                <h3><?php echo htmlspecialchars($student_details['full_name']); ?></h3>
                <p><?php echo htmlspecialchars($student_details['class_name'] . ' - ' . $student_details['section_name']); ?></p>
            </div>
            <div style="margin-left: auto;">
                <a href="result.php" class="btn btn-secondary" style="padding: 8px 16px;">
                    <i class="fas fa-arrow-left"></i> Back to Children
                </a>
            </div>
        </div>

        <!-- Filter Card (Compact) -->
        <div class="card">
            <h2 class="card-title">
                <i class="fas fa-filter"></i>
                Select Report Period
            </h2>
            
            <form method="GET" action="" class="filter-grid">
                <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                
                <div class="form-group">
                    <label class="form-label">Academic Year</label>
                    <select name="academic_year" id="academic_year" class="form-select" required>
                        <option value="">Select Academic Year</option>
                        <?php 
                        if ($years_result && $years_result->num_rows > 0):
                            $years_result->data_seek(0);
                            while ($year = $years_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo htmlspecialchars($year['academic_year']); ?>" <?php echo ($selected_year == $year['academic_year']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($year['academic_year']); ?>
                            </option>
                        <?php 
                            endwhile;
                        else:
                        ?>
                            <option value="">No academic years available</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Term</label>
                    <select name="term_id" id="term_filter" class="form-select" <?php echo empty($selected_year) ? 'disabled' : ''; ?> required>
                        <option value="">Select Term</option>
                        <?php 
                        if ($terms_result && $terms_result->num_rows > 0):
                            $terms_result->data_seek(0);
                            while ($term = $terms_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $term['id']; ?>" <?php echo ($selected_term_id == $term['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($term['term_name']); ?>
                            </option>
                        <?php 
                            endwhile;
                        elseif (!empty($selected_year)):
                        ?>
                            <option value="">No terms available for selected year</option>
                        <?php else: ?>
                            <option value="">Select academic year first</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Actions</label>
                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                            Load Results
                        </button>
                        <a href="result.php?student_id=<?php echo $student_id; ?>" class="btn btn-secondary">
                            <i class="fas fa-redo"></i>
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Results Section -->
        <?php if ($selected_term_id > 0): ?>
            <?php 
            // Check if student has results for this term
            $has_results = hasStudentTermResults($conn, $student_id, $selected_term_id);
            
            // Get term details for display
            $term_query = "SELECT * FROM terms WHERE id = ?";
            $term_stmt = $conn->prepare($term_query);
            $term_stmt->bind_param("i", $selected_term_id);
            $term_stmt->execute();
            $term_result = $term_stmt->get_result();
            $term_details = $term_result->fetch_assoc();
            ?>
            
            <?php if ($has_results): ?>
                <!-- Action Cards (Compact) -->
                <div class="action-grid">
                    <div class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-eye"></i>
                        </div>
                        <h3 class="action-title">View Report Card</h3>
                        <p class="action-description">Open your child's official report card in a new window.</p>
                        <button onclick="openReportInNewWindow()" class="action-btn">
                            <i class="fas fa-external-link-alt"></i>
                            Open Report
                        </button>
                    </div>
                    
                    <div class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-print"></i>
                        </div>
                        <h3 class="action-title">Print Report</h3>
                        <p class="action-description">Print the report card with professional formatting.</p>
                        <button onclick="printReport()" class="action-btn">
                            <i class="fas fa-print"></i>
                            Print Now
                        </button>
                    </div>
                </div>
                
                <!-- Term Information (Compact) -->
                <div class="card">
                    <h2 class="card-title">
                        <i class="fas fa-info-circle"></i>
                        Report Information
                    </h2>
                    
                    <div class="info-grid">
                        <div class="info-card">
                            <div class="info-value"><?php echo htmlspecialchars($term_details['term_name']); ?></div>
                            <div class="info-label">Term</div>
                        </div>
                        <div class="info-card">
                            <div class="info-value"><?php echo htmlspecialchars($term_details['academic_year']); ?></div>
                            <div class="info-label">Academic Year</div>
                        </div>
                        <div class="info-card">
                            <div class="info-value"><?php echo date('M j', strtotime($term_details['start_date'])); ?></div>
                            <div class="info-label">Start Date</div>
                        </div>
                        <div class="info-card">
                            <div class="info-value"><?php echo date('M j', strtotime($term_details['end_date'])); ?></div>
                            <div class="info-label">End Date</div>
                        </div>
                    </div>
                    
                    <div class="features-list">
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Academic performance</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>All subjects with grades</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-check-circle"></i>
                            <span>Teacher's comments</span>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- No Results Available (Compact) -->
                <div class="card">
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h3 class="empty-title">Results Not Available</h3>
                        <p class="empty-description">
                            Results for <strong><?php echo htmlspecialchars($term_details['term_name']); ?></strong> 
                            are not available yet.
                        </p>
                        <div style="background: #f0f9ff; color: #0369a1; padding: 10px; border-radius: 6px; max-width: 300px; margin: 0 auto; font-size: 13px;">
                            <i class="fas fa-info-circle"></i>
                            Please check back later or contact the school.
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
        <?php elseif (!empty($selected_year)): ?>
            <!-- Term Selection Required (Compact) -->
            <div class="card">
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h3 class="empty-title">Select a Term</h3>
                    <p class="empty-description">
                        Select a term to view results for 
                        <strong><?php echo htmlspecialchars($selected_year); ?></strong>.
                    </p>
                </div>
            </div>
        <?php else: ?>
            <!-- Year Selection Required (Compact) -->
            <div class="card">
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3 class="empty-title">Select Academic Year</h3>
                    <p class="empty-description">
                        Select an academic year to view available terms and results.
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Floating Print Button -->
    <?php if ($selected_term_id > 0 && isset($has_results) && $has_results): ?>
        <button class="print-btn" onclick="printReport()" title="Print Report">
            <i class="fas fa-print"></i>
        </button>
    <?php endif; ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Enable/disable term filter based on year selection
        const yearSelect = document.getElementById('academic_year');
        const termSelect = document.getElementById('term_filter');
        
        if (yearSelect && termSelect) {
            yearSelect.addEventListener('change', function() {
                if (this.value) {
                    termSelect.disabled = false;
                    this.form.submit();
                } else {
                    termSelect.disabled = true;
                    termSelect.value = '';
                }
            });
        }
    });
    
    // Function to open report in new window
    function openReportInNewWindow() {
        const termId = <?php echo $selected_term_id; ?>;
        const studentId = <?php echo $student_id; ?>;
        const academicYear = "<?php echo $selected_year; ?>";
        
        const reportUrl = `view_report.php?student_id=${studentId}&term_id=${termId}&academic_year=${encodeURIComponent(academicYear)}`;
        const windowFeatures = 'width=1200,height=800,scrollbars=yes';
        window.open(reportUrl, '_blank', windowFeatures);
    }
    
    // Function to print report directly
    function printReport() {
        const termId = <?php echo $selected_term_id; ?>;
        const studentId = <?php echo $student_id; ?>;
        const academicYear = "<?php echo $selected_year; ?>";
        
        const reportUrl = `view_report.php?student_id=${studentId}&term_id=${termId}&academic_year=${encodeURIComponent(academicYear)}`;
        const printWindow = window.open(reportUrl, '_blank');
        
        printWindow.onload = function() {
            printWindow.focus();
            printWindow.print();
        };
    }
    </script>
</body>
</html>
</main>

<?php
include 'include/footer.php';
ob_end_flush();
?>