<?php
include 'include/header.php';
include '../config/conn.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if student ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: students.php');
    exit();
}

$student_id = mysqli_real_escape_string($conn, $_GET['id']);

// Fetch student data with class and section names
$sql = "SELECT s.*, c.class_name, sec.section_name 
        FROM students s 
        LEFT JOIN classes c ON s.class = c.id 
        LEFT JOIN sections sec ON s.section = sec.id 
        WHERE s.id = '$student_id'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo "<div class='bg-white p-4'><div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4'>Student not found.</div><a href='student.php' class='inline-flex items-center text-blue-600 hover:text-blue-800'><i class='fas fa-arrow-left mr-2'></i> Back to Students</a></div>";
    include 'include/footer.php';
    exit();
}

$student = mysqli_fetch_assoc($result);

// Fetch parent information if parent_id exists
$parent_info = null;
if (!empty($student['parent_id'])) {
    $parent_id = mysqli_real_escape_string($conn, $student['parent_id']);
    $parent_sql = "SELECT * FROM parents WHERE id = '$parent_id'";
    $parent_result = mysqli_query($conn, $parent_sql);
    
    if (mysqli_num_rows($parent_result) > 0) {
        $parent_info = mysqli_fetch_assoc($parent_result);
    }
}

// Fetch admin name who created this record
$created_by = $student['created_by'];
$admin_sql = "SELECT name FROM users WHERE id = '$created_by'";
$admin_result = mysqli_query($conn, $admin_sql);
$admin_name = "Unknown";
if (mysqli_num_rows($admin_result) > 0) {
    $admin_data = mysqli_fetch_assoc($admin_result);
    $admin_name = $admin_data['name'];
}
?>

<main class="main p-6">
<div class=" bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm">
        <div class="container mx-auto px-4 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <a href="student.php" class="flex items-center text-blue-600 hover:text-blue-800">
                        <i class="fas fa-arrow-left text-lg"></i>
                    </a>
                    <div>
                        <h1 class="text-xl font-bold text-gray-800">Student Profile</h1>
                        <p class="text-sm text-gray-600">View detailed information</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2">
                    <span class="px-3 py-1 rounded-full text-xs font-medium <?php 
                        echo $student['status'] == 'active' ? 'bg-green-100 text-green-800' : 
                            ($student['status'] == 'inactive' ? 'bg-red-100 text-red-800' : 
                            ($student['status'] == 'graduated' ? 'bg-yellow-100 text-yellow-800' : 'bg-indigo-100 text-indigo-800'));
                    ?>">
                        <?php echo ucfirst($student['status']); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Student Profile Card -->
    <div class="container mx-auto px-2 py-2">
        <div class="bg-white shadow-sm overflow-hidden">
            <!-- Profile Header -->
            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 p-6">
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <?php if (!empty($student['photo'])): ?>
                            <img src="<?php echo $student['photo']; ?>" alt="<?php echo $student['full_name']; ?>" class="w-20 h-20 rounded-full border-4 border-white shadow-md object-cover">
                        <?php else: ?>
                            <div class="w-20 h-20 rounded-full bg-blue-100 border-4 border-white shadow-md flex items-center justify-center">
                                <i class="fas fa-user-graduate text-blue-500 text-2xl"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($student['full_name']); ?></h2>
                        <div class="flex flex-wrap items-center gap-2 mt-2">
                            <span class="text-blue-100 text-sm">
                                <i class="fas fa-id-card mr-1"></i> <?php echo htmlspecialchars($student['student_id']); ?>
                            </span>
                            <span class="text-blue-100 text-sm">
                                <i class="fas fa-graduation-cap mr-1"></i> <?php echo htmlspecialchars($student['class_name']); ?> - <?php echo htmlspecialchars($student['section_name']); ?>
                            </span>
                            <span class="text-blue-100 text-sm">
                                <i class="fas fa-hashtag mr-1"></i> Roll: <?php echo htmlspecialchars($student['roll_number']); ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Information Tabs -->
            <div class="border-b border-gray-200">
                <nav class="flex overflow-x-auto hide-scrollbar">
                    <button data-tab="personal" class="tab-btn active flex-shrink-0 px-6 py-4 text-sm font-medium text-gray-600 border-b-2 border-transparent hover:text-blue-600 hover:border-blue-600 transition-colors">
                        <i class="fas fa-user mr-2"></i> Personal
                    </button>
                    <button data-tab="academic" class="tab-btn flex-shrink-0 px-6 py-4 text-sm font-medium text-gray-600 border-b-2 border-transparent hover:text-blue-600 hover:border-blue-600 transition-colors">
                        <i class="fas fa-graduation-cap mr-2"></i> Academic
                    </button>
                    <button data-tab="contact" class="tab-btn flex-shrink-0 px-6 py-4 text-sm font-medium text-gray-600 border-b-2 border-transparent hover:text-blue-600 hover:border-blue-600 transition-colors">
                        <i class="fas fa-address-book mr-2"></i> Contact
                    </button>
                    <button data-tab="parents" class="tab-btn flex-shrink-0 px-6 py-4 text-sm font-medium text-gray-600 border-b-2 border-transparent hover:text-blue-600 hover:border-blue-600 transition-colors">
                        <i class="fas fa-users mr-2"></i> Parents
                    </button>
                    <button data-tab="medical" class="tab-btn flex-shrink-0 px-6 py-4 text-sm font-medium text-gray-600 border-b-2 border-transparent hover:text-blue-600 hover:border-blue-600 transition-colors">
                        <i class="fas fa-heartbeat mr-2"></i> Medical
                    </button>
                </nav>
            </div>

            <!-- Tab Content -->
            <div class="p-6">
                <!-- Personal Information Tab -->
                <div id="personal-tab" class="tab-content active">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Basic Info -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-info-circle text-blue-500 mr-2"></i> Basic Information
                            </h3>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                    <span class="text-gray-600">Date of Birth</span>
                                    <span class="font-medium text-gray-800"><?php echo !empty($student['dob']) ? date('F j, Y', strtotime($student['dob'])) : 'Not provided'; ?></span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                    <span class="text-gray-600">Gender</span>
                                    <span class="font-medium text-gray-800"><?php echo !empty($student['gender']) ? ucfirst($student['gender']) : 'Not provided'; ?></span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                    <span class="text-gray-600">Nationality</span>
                                    <span class="font-medium text-gray-800"><?php echo !empty($student['nationality']) ? htmlspecialchars($student['nationality']) : 'Not provided'; ?></span>
                                </div>
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                    <span class="text-gray-600">ID Number</span>
                                    <span class="font-medium text-gray-800"><?php echo !empty($student['id_number']) ? htmlspecialchars($student['id_number']) : 'Not provided'; ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Medical Info -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-medkit text-red-500 mr-2"></i> Medical Information
                            </h3>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                    <span class="text-gray-600">Blood Group</span>
                                    <span class="font-medium text-gray-800"><?php echo !empty($student['blood_group']) ? htmlspecialchars($student['blood_group']) : 'Not provided'; ?></span>
                                </div>
                                <div class="p-3 bg-gray-50 rounded-lg">
                                    <span class="text-gray-600 block mb-2">Medical Conditions</span>
                                    <span class="font-medium text-gray-800"><?php echo !empty($student['medical_conditions']) ? htmlspecialchars($student['medical_conditions']) : 'None'; ?></span>
                                </div>
                                <div class="p-3 bg-gray-50 rounded-lg">
                                    <span class="text-gray-600 block mb-2">Allergies</span>
                                    <span class="font-medium text-gray-800"><?php echo !empty($student['allergies']) ? htmlspecialchars($student['allergies']) : 'None'; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academic Information Tab -->
                <div id="academic-tab" class="tab-content hidden">
                    <div class="space-y-6">
                        <!-- Current Academic Info -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-university text-green-500 mr-2"></i> Current Academic Information
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="p-4 bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl border border-green-100">
                                    <div class="flex items-center mb-2">
                                        <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                                            <i class="fas fa-graduation-cap text-green-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Class</p>
                                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars($student['class_name']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-4 bg-gradient-to-r from-blue-50 to-cyan-50 rounded-xl border border-blue-100">
                                    <div class="flex items-center mb-2">
                                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                            <i class="fas fa-users text-blue-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Section</p>
                                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars($student['section_name']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-4 bg-gradient-to-r from-purple-50 to-violet-50 rounded-xl border border-purple-100">
                                    <div class="flex items-center mb-2">
                                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                                            <i class="fas fa-hashtag text-purple-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Roll Number</p>
                                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars($student['roll_number']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-4 bg-gradient-to-r from-yellow-50 to-amber-50 rounded-xl border border-yellow-100">
                                    <div class="flex items-center mb-2">
                                        <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center mr-3">
                                            <i class="fas fa-calendar-alt text-yellow-600"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-600">Admission Date</p>
                                            <p class="font-bold text-gray-800"><?php echo !empty($student['admission_date']) ? date('F j, Y', strtotime($student['admission_date'])) : 'Not provided'; ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Previous Education -->
                        <?php if (!empty($student['previous_school']) || !empty($student['previous_grades'])): ?>
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-school text-indigo-500 mr-2"></i> Previous Education
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <?php if (!empty($student['previous_school'])): ?>
                                <div class="p-4 bg-gray-50 rounded-xl">
                                    <p class="text-sm text-gray-600 mb-1">Previous School</p>
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($student['previous_school']); ?></p>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($student['previous_grades'])): ?>
                                <div class="p-4 bg-gray-50 rounded-xl">
                                    <p class="text-sm text-gray-600 mb-1">Previous Grades</p>
                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($student['previous_grades']); ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Contact Information Tab -->
                <div id="contact-tab" class="tab-content hidden">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Contact Details -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-address-card text-blue-500 mr-2"></i> Contact Details
                            </h3>
                            <div class="space-y-4">
                                <div class="p-4 bg-blue-50 rounded-xl">
                                    <div class="flex items-start">
                                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3 mt-1">
                                            <i class="fas fa-map-marker-alt text-blue-600"></i>
                                        </div>
                                        <div class="flex-1">
                                            <p class="text-sm text-gray-600 mb-1">Address</p>
                                            <p class="font-medium text-gray-800"><?php echo !empty($student['address']) ? htmlspecialchars($student['address']) : 'Not provided'; ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="p-4 bg-gray-50 rounded-xl">
                                        <p class="text-sm text-gray-600 mb-1">Phone</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['phone']) ? htmlspecialchars($student['phone']) : 'Not provided'; ?></p>
                                    </div>
                                    <div class="p-4 bg-gray-50 rounded-xl">
                                        <p class="text-sm text-gray-600 mb-1">Email</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['email']) ? htmlspecialchars($student['email']) : 'Not provided'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Emergency Contact -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-phone-alt text-red-500 mr-2"></i> Emergency Contact
                            </h3>
                            <div class="p-4 bg-red-50 rounded-xl">
                                <div class="flex items-start">
                                    <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center mr-3 mt-1">
                                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-600 mb-1">Emergency Contact</p>
                                        <p class="font-medium text-gray-800 mb-2">
                                            <?php if (!empty($student['emergency_contact'])): ?>
                                                <?php echo htmlspecialchars($student['emergency_contact']); ?>
                                                <?php if (!empty($student['emergency_phone'])): ?>
                                                    <br><span class="text-sm text-gray-600"><?php echo htmlspecialchars($student['emergency_phone']); ?></span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                Not provided
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Parent Information Tab -->
                <div id="parents-tab" class="tab-content hidden">
                    <?php if ($parent_info): ?>
                        <!-- Display parent information from parents table -->
                        <div class="space-y-6">
                            <div class="p-6 bg-gradient-to-r from-indigo-50 to-purple-50 rounded-xl border border-indigo-100">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fas fa-user-tie text-indigo-500 mr-2"></i> Parent Information
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">Full Name</p>
                                        <p class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($parent_info['fullname']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Username</p>
                                        <p class="font-medium text-gray-800">@<?php echo htmlspecialchars($parent_info['username']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Email</p>
                                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($parent_info['email']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Contact</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($parent_info['contact']) ? htmlspecialchars($parent_info['contact']) : 'Not provided'; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Gender</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($parent_info['gender']) ? ucfirst($parent_info['gender']) : 'Not provided'; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Date of Birth</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($parent_info['birth']) ? date('F j, Y', strtotime($parent_info['birth'])) : 'Not provided'; ?></p>
                                    </div>
                                    <div class="md:col-span-2">
                                        <p class="text-sm text-gray-600">Address</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($parent_info['address']) ? htmlspecialchars($parent_info['address']) : 'Not provided'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Fallback to student table parent fields -->
                        <div class="space-y-6">
                            <!-- Father's Information -->
                            <?php if (!empty($student['father_name'])): ?>
                            <div class="p-6 bg-gradient-to-r from-blue-50 to-cyan-50 rounded-xl border border-blue-100">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fas fa-male text-blue-500 mr-2"></i> Father's Information
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">Name</p>
                                        <p class="font-bold text-gray-800"><?php echo htmlspecialchars($student['father_name']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Occupation</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['father_occupation']) ? htmlspecialchars($student['father_occupation']) : 'Not provided'; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Phone</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['father_phone']) ? htmlspecialchars($student['father_phone']) : 'Not provided'; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Email</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['father_email']) ? htmlspecialchars($student['father_email']) : 'Not provided'; ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Mother's Information -->
                            <?php if (!empty($student['mother_name'])): ?>
                            <div class="p-6 bg-gradient-to-r from-pink-50 to-rose-50 rounded-xl border border-pink-100">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fas fa-female text-pink-500 mr-2"></i> Mother's Information
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">Name</p>
                                        <p class="font-bold text-gray-800"><?php echo htmlspecialchars($student['mother_name']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Occupation</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['mother_occupation']) ? htmlspecialchars($student['mother_occupation']) : 'Not provided'; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Phone</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['mother_phone']) ? htmlspecialchars($student['mother_phone']) : 'Not provided'; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Email</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['mother_email']) ? htmlspecialchars($student['mother_email']) : 'Not provided'; ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Guardian's Information -->
                            <?php if (!empty($student['guardian_name'])): ?>
                            <div class="p-6 bg-gradient-to-r from-amber-50 to-orange-50 rounded-xl border border-amber-100">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                    <i class="fas fa-user-shield text-amber-500 mr-2"></i> Guardian's Information
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">Name</p>
                                        <p class="font-bold text-gray-800"><?php echo htmlspecialchars($student['guardian_name']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Relationship</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['guardian_relation']) ? htmlspecialchars($student['guardian_relation']) : 'Not provided'; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Phone</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['guardian_phone']) ? htmlspecialchars($student['guardian_phone']) : 'Not provided'; ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Email</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['guardian_email']) ? htmlspecialchars($student['guardian_email']) : 'Not provided'; ?></p>
                                    </div>
                                    <div class="md:col-span-2">
                                        <p class="text-sm text-gray-600">Address</p>
                                        <p class="font-medium text-gray-800"><?php echo !empty($student['guardian_address']) ? htmlspecialchars($student['guardian_address']) : 'Not provided'; ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Medical Information Tab -->
                <div id="medical-tab" class="tab-content hidden">
                    <div class="space-y-6">
                        <!-- Medical Summary -->
                        <div class="p-6 bg-gradient-to-r from-red-50 to-rose-50 rounded-xl border border-red-100">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-heartbeat text-red-500 mr-2"></i> Medical Summary
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div class="text-center p-4 bg-white rounded-lg shadow-sm">
                                    <div class="text-2xl font-bold text-red-600 mb-2"><?php echo !empty($student['blood_group']) ? htmlspecialchars($student['blood_group']) : 'N/A'; ?></div>
                                    <p class="text-sm text-gray-600">Blood Group</p>
                                </div>
                                <div class="text-center p-4 bg-white rounded-lg shadow-sm">
                                    <div class="text-xl font-bold text-gray-800 mb-2">
                                        <?php echo !empty($student['medical_conditions']) ? 'Yes' : 'No'; ?>
                                    </div>
                                    <p class="text-sm text-gray-600">Medical Conditions</p>
                                </div>
                                <div class="text-center p-4 bg-white rounded-lg shadow-sm">
                                    <div class="text-xl font-bold text-gray-800 mb-2">
                                        <?php echo !empty($student['allergies']) ? 'Yes' : 'No'; ?>
                                    </div>
                                    <p class="text-sm text-gray-600">Allergies</p>
                                </div>
                            </div>
                        </div>

                        <!-- Detailed Information -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php if (!empty($student['medical_conditions'])): ?>
                            <div class="p-6 bg-white rounded-xl border border-gray-200">
                                <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                                    <i class="fas fa-file-medical text-red-500 mr-2"></i> Medical Conditions
                                </h4>
                                <p class="text-gray-700"><?php echo htmlspecialchars($student['medical_conditions']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($student['allergies'])): ?>
                            <div class="p-6 bg-white rounded-xl border border-gray-200">
                                <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                                    <i class="fas fa-allergies text-orange-500 mr-2"></i> Allergies
                                </h4>
                                <p class="text-gray-700"><?php echo htmlspecialchars($student['allergies']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Information Footer -->
            <div class="bg-gray-50 border-t border-gray-200 p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="text-center">
                        <p class="text-sm text-gray-600">Registered On</p>
                        <p class="font-medium text-gray-800"><?php echo date('F j, Y', strtotime($student['created_at'])); ?></p>
                    </div>
                    <div class="text-center">
                        <p class="text-sm text-gray-600">Registered By</p>
                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($admin_name); ?></p>
                    </div>
                    <div class="text-center">
                        <p class="text-sm text-gray-600">Last Updated</p>
                        <p class="font-medium text-gray-800"><?php echo date('F j, Y', strtotime($student['updated_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</main>
<style>
.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.hide-scrollbar::-webkit-scrollbar {
    display: none;
}

.tab-btn {
    position: relative;
    transition: all 0.3s ease;
}

.tab-btn.active {
    color: #2563eb;
    border-bottom-color: #2563eb;
}

.tab-btn.active::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 0;
    right: 0;
    height: 2px;
    background-color: #2563eb;
}

.tab-content {
    display: none;
    animation: fadeIn 0.3s ease-in-out;
}

.tab-content.active {
    display: block;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Smooth transitions */
* {
    transition: background-color 0.3s ease, border-color 0.3s ease;
}

</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tab switching functionality
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const tabId = this.getAttribute('data-tab');
            
            // Remove active class from all tabs
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            document.getElementById(`${tabId}-tab`).classList.add('active');
        });
    });
    
    // Initialize first tab as active
    if (tabButtons.length > 0) {
        tabButtons[0].classList.add('active');
        tabContents[0].classList.add('active');
    }
    
    // Add smooth scrolling for mobile
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
});
</script>

<?php include 'include/footer.php'; ?>