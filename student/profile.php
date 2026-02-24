<?php
// Include header
include 'include/header.php';

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    header('Location: ../portal_login.php');
    exit();
}

// Include database connection
include '../config/conn.php';

// Get student data
$student_id = $_SESSION['user_id'];
$query = "SELECT s.*, c.class_name, sec.section_name 
          FROM students s 
          LEFT JOIN classes c ON s.class = c.id 
          LEFT JOIN sections sec ON s.section = sec.id 
          WHERE s.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Student not found in database, logout user
    session_destroy();
    header('Location: ../portal_login.php');
    exit();
}

$student = $result->fetch_assoc();
$stmt->close();

// Fetch parent information if parent_id exists
$parent_info = null;
if (!empty($student['parent_id'])) {
    $parent_id = $student['parent_id'];
    $parent_query = "SELECT * FROM parents WHERE id = ?";
    $parent_stmt = $conn->prepare($parent_query);
    $parent_stmt->bind_param("s", $parent_id);
    $parent_stmt->execute();
    $parent_result = $parent_stmt->get_result();
    
    if ($parent_result->num_rows > 0) {
        $parent_info = $parent_result->fetch_assoc();
    }
    $parent_stmt->close();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../portal_login.php');
    exit();
}
?>

<style>
    .profile-card {
        background: white;
     
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .profile-header {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        border-radius: 12px;
        padding: 2rem;
        color: white;
        margin-bottom: 2rem;
    }
    
    .info-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1.5rem;
    }
    
    .info-table th {
        background: #f8fafc;
        text-align: left;
        padding: 1rem;
        font-weight: 600;
        color: #334155;
        border-bottom: 1px solid #e2e8f0;
        border-top: 1px solid #e2e8f0;
    }
    
    .info-table td {
        padding: 1rem;
        border-bottom: 1px solid #e2e8f0;
        color: #64748b;
    }
    
    .info-table tr:hover {
        background: #f8fafc;
    }
    
    .status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
        display: inline-block;
    }
    
    .status-active { background: #dcfce7; color: #166534; }
    .status-inactive { background: #fee2e2; color: #991b1b; }
    .status-graduated { background: #fef3c7; color: #92400e; }
    .status-transferred { background: #e0e7ff; color: #3730a3; }
    
    .profile-avatar {
        width: 96px;
        height: 96px;
        border-radius: 12px;
        border: 4px solid white;
        object-fit: cover;
      
    }
    
    .avatar-placeholder {
        width: 96px;
        height: 96px;
        border-radius: 12px;
        border: 4px solid white;
        background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        
    }
    
    .section-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 1rem;
        padding-bottom: 0.5rem;
        border-bottom: 2px solid #e2e8f0;
    }
</style>
<main class="main p-6">
<div class="container mx-auto px-4 py-6">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="flex flex-col md:flex-row items-center md:items-start gap-6">
            <?php if (!empty($student['photo'])): ?>
                <img src="<?php echo $student['photo']; ?>" 
                     alt="<?php echo htmlspecialchars($student['full_name']); ?>" 
                     class="profile-avatar">
            <?php else: ?>
                <div class="avatar-placeholder">
                    <i class="fas fa-user-graduate text-white text-3xl"></i>
                </div>
            <?php endif; ?>
            
            <div class="flex-1 text-center md:text-left">
                <h1 class="text-2xl md:text-3xl font-bold mb-2"><?php echo htmlspecialchars($student['full_name']); ?></h1>
                <p class="text-blue-100 mb-3">Student ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
                
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-3">
                    <?php if ($student['status'] == 'active'): ?>
                        <span class="status-badge status-active">Active</span>
                    <?php elseif ($student['status'] == 'inactive'): ?>
                        <span class="status-badge status-inactive">Inactive</span>
                    <?php elseif ($student['status'] == 'graduated'): ?>
                        <span class="status-badge status-graduated">Graduated</span>
                    <?php elseif ($student['status'] == 'transferred'): ?>
                        <span class="status-badge status-transferred">Transferred</span>
                    <?php endif; ?>
                    
                    <span class="text-blue-100">
                        <i class="fas fa-graduation-cap mr-1"></i> 
                        <?php echo htmlspecialchars($student['class_name']); ?> - <?php echo htmlspecialchars($student['section_name']); ?>
                    </span>
                    
                    <span class="text-blue-100">
                        <i class="fas fa-hashtag mr-1"></i> 
                        Roll: <?php echo htmlspecialchars($student['roll_number']); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Personal Information -->
    <div class="profile-card">
        <h3 class="section-title">Personal Information</h3>
        <table class="info-table">
            <tr>
                <td class="font-medium text-gray-800 w-1/4">Date of Birth</td>
                <td><?php echo !empty($student['dob']) ? date('F j, Y', strtotime($student['dob'])) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Gender</td>
                <td><?php echo !empty($student['gender']) ? ucfirst($student['gender']) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Nationality</td>
                <td><?php echo !empty($student['nationality']) ? htmlspecialchars($student['nationality']) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">ID Number</td>
                <td><?php echo !empty($student['id_number']) ? htmlspecialchars($student['id_number']) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Blood Group</td>
                <td><?php echo !empty($student['blood_group']) ? htmlspecialchars($student['blood_group']) : 'Not provided'; ?></td>
            </tr>
        </table>
    </div>

    <!-- Contact Information -->
    <div class="profile-card">
        <h3 class="section-title">Contact Information</h3>
        <table class="info-table">
            <tr>
                <td class="font-medium text-gray-800 w-1/4">Address</td>
                <td><?php echo !empty($student['address']) ? htmlspecialchars($student['address']) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Phone</td>
                <td><?php echo !empty($student['phone']) ? htmlspecialchars($student['phone']) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Email</td>
                <td><?php echo !empty($student['email']) ? htmlspecialchars($student['email']) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Emergency Contact</td>
                <td>
                    <?php if (!empty($student['emergency_contact'])): ?>
                        <?php echo htmlspecialchars($student['emergency_contact']); ?>
                        <?php if (!empty($student['emergency_phone'])): ?>
                            <span class="text-gray-500 ml-2">(<?php echo htmlspecialchars($student['emergency_phone']); ?>)</span>
                        <?php endif; ?>
                    <?php else: ?>
                        Not provided
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>

    <!-- Academic Information -->
    <div class="profile-card">
        <h3 class="section-title">Academic Information</h3>
        <table class="info-table">
            <tr>
                <td class="font-medium text-gray-800 w-1/4">Admission Date</td>
                <td><?php echo !empty($student['admission_date']) ? date('F j, Y', strtotime($student['admission_date'])) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Class</td>
                <td><?php echo htmlspecialchars($student['class_name']); ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Section</td>
                <td><?php echo htmlspecialchars($student['section_name']); ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Roll Number</td>
                <td><?php echo htmlspecialchars($student['roll_number']); ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Previous School</td>
                <td><?php echo !empty($student['previous_school']) ? htmlspecialchars($student['previous_school']) : 'Not provided'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Previous Grades</td>
                <td><?php echo !empty($student['previous_grades']) ? htmlspecialchars($student['previous_grades']) : 'Not provided'; ?></td>
            </tr>
        </table>
    </div>

    <!-- Medical Information -->
    <div class="profile-card">
        <h3 class="section-title">Medical Information</h3>
        <table class="info-table">
            <tr>
                <td class="font-medium text-gray-800 w-1/4">Medical Conditions</td>
                <td><?php echo !empty($student['medical_conditions']) ? nl2br(htmlspecialchars($student['medical_conditions'])) : 'None'; ?></td>
            </tr>
            <tr>
                <td class="font-medium text-gray-800">Allergies</td>
                <td><?php echo !empty($student['allergies']) ? nl2br(htmlspecialchars($student['allergies'])) : 'None'; ?></td>
            </tr>
        </table>
    </div>

    <!-- Parent/Guardian Information -->
    <div class="profile-card">
        <h3 class="section-title">Parent/Guardian Information</h3>
        <table class="info-table">
            <?php if ($parent_info): ?>
                <!-- Display parent information from parents table -->
                <tr>
                    <td class="font-medium text-gray-800 w-1/4">Parent Name</td>
                    <td><?php echo htmlspecialchars($parent_info['fullname']); ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Email</td>
                    <td><?php echo htmlspecialchars($parent_info['email']); ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Contact</td>
                    <td><?php echo !empty($parent_info['contact']) ? htmlspecialchars($parent_info['contact']) : 'Not provided'; ?></td>
                </tr>
            <?php else: ?>
                <!-- Fallback to student table parent fields if no parent_id exists -->
                <tr>
                    <td class="font-medium text-gray-800 w-1/4">Father's Name</td>
                    <td><?php echo !empty($student['father_name']) ? htmlspecialchars($student['father_name']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Father's Occupation</td>
                    <td><?php echo !empty($student['father_occupation']) ? htmlspecialchars($student['father_occupation']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Father's Phone</td>
                    <td><?php echo !empty($student['father_phone']) ? htmlspecialchars($student['father_phone']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Father's Email</td>
                    <td><?php echo !empty($student['father_email']) ? htmlspecialchars($student['father_email']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Mother's Name</td>
                    <td><?php echo !empty($student['mother_name']) ? htmlspecialchars($student['mother_name']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Mother's Occupation</td>
                    <td><?php echo !empty($student['mother_occupation']) ? htmlspecialchars($student['mother_occupation']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Mother's Phone</td>
                    <td><?php echo !empty($student['mother_phone']) ? htmlspecialchars($student['mother_phone']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Mother's Email</td>
                    <td><?php echo !empty($student['mother_email']) ? htmlspecialchars($student['mother_email']) : 'Not provided'; ?></td>
                </tr>
                <?php if (!empty($student['guardian_name'])): ?>
                <tr>
                    <td class="font-medium text-gray-800">Guardian's Name</td>
                    <td><?php echo htmlspecialchars($student['guardian_name']); ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Relationship</td>
                    <td><?php echo !empty($student['guardian_relation']) ? htmlspecialchars($student['guardian_relation']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Guardian's Phone</td>
                    <td><?php echo !empty($student['guardian_phone']) ? htmlspecialchars($student['guardian_phone']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Guardian's Email</td>
                    <td><?php echo !empty($student['guardian_email']) ? htmlspecialchars($student['guardian_email']) : 'Not provided'; ?></td>
                </tr>
                <tr>
                    <td class="font-medium text-gray-800">Guardian's Address</td>
                    <td><?php echo !empty($student['guardian_address']) ? htmlspecialchars($student['guardian_address']) : 'Not provided'; ?></td>
                </tr>
                <?php endif; ?>
            <?php endif; ?>
        </table>
    </div>
</div>
</main>

<?php include 'include/footer.php'; ?>