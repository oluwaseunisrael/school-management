<?php
session_start();
include 'config/conn.php';
include"include/header.php";

// Initialize variables
$success = '';
$error = '';
$form_data = [];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data
        $parentData = [
            'title' => $_POST['title'] ?? '',
            'forename' => $_POST['forename'] ?? '',
            'surname' => $_POST['surname'] ?? '',
            'email' => $_POST['email'] ?? '',
            'mobile' => $_POST['mobile'] ?? '',
            'alternative' => $_POST['alternative'] ?? '',
            'relation' => $_POST['relation'] ?? '',
            'country' => $_POST['country'] ?? '',
            'city' => $_POST['city'] ?? '',
            'postcode' => $_POST['postcode'] ?? '',
            'address1' => $_POST['address1'] ?? '',
            'address2' => $_POST['address2'] ?? '',
            'address3' => $_POST['address3'] ?? '',
            'profession' => $_POST['profession'] ?? '',
            'employer' => $_POST['employer'] ?? '',
            'jobtitle' => $_POST['jobtitle'] ?? '',
            'nationality' => $_POST['nationality'] ?? '',
            'language' => $_POST['language'] ?? '',
            'hearabout' => $_POST['hearabout'] ?? '',
            'referral' => $_POST['referral'] ?? ''
        ];
        
        $childData = [
            'childTitle' => $_POST['childTitle'] ?? '',
            'childForename' => $_POST['childForename'] ?? '',
            'childSurname' => $_POST['childSurname'] ?? '',
            'childDob' => $_POST['childDob'] ?? '',
            'childGender' => $_POST['childGender'] ?? '',
            'childNationality' => $_POST['childNationality'] ?? '',
            'passportNumber' => $_POST['passportNumber'] ?? '',
            'passportCountry' => $_POST['passportCountry'] ?? '',
            'passportIssue' => $_POST['passportIssue'] ?? '',
            'passportExpiry' => $_POST['passportExpiry'] ?? ''
        ];
        
        $parent2Data = [
            'parent2Title' => $_POST['parent2Title'] ?? '',
            'parent2Forename' => $_POST['parent2Forename'] ?? '',
            'parent2Surname' => $_POST['parent2Surname'] ?? '',
            'parent2Email' => $_POST['parent2Email'] ?? '',
            'parent2Mobile' => $_POST['parent2Mobile'] ?? '',
            'parent2Relation' => $_POST['parent2Relation'] ?? ''
        ];
        
        // Validate required fields
        $requiredFields = [
            'title', 'forename', 'surname', 'email', 'mobile', 'relation',
            'country', 'city', 'postcode', 'address1', 'profession', 'employer',
            'jobtitle', 'nationality', 'hearabout', 'childTitle', 'childForename',
            'childSurname', 'childDob', 'childGender', 'childNationality',
            'passportNumber', 'passportCountry', 'passportIssue', 'passportExpiry'
        ];
        
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields. Missing: $field");
            }
        }
        
        // Validate email
        if (!filter_var($parentData['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Please enter a valid email address");
        }
        
        // Validate mobile number (basic validation)
        if (!preg_match('/^[0-9+\-\s()]{10,20}$/', $parentData['mobile'])) {
            throw new Exception("Please enter a valid mobile number");
        }
        
        // Check if email already exists in database
        $checkEmailQuery = "SELECT id FROM applications WHERE email = ?";
        $checkStmt = $conn->prepare($checkEmailQuery);
        $checkStmt->bind_param("s", $parentData['email']);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            throw new Exception("An application with this email already exists");
        }
        
        // Start transaction
        $conn->begin_transaction();
        
      $query = "INSERT INTO applications (
    title, forename, surname, email, mobile, alternative_number, relation_to_child,
    country, city, postcode, address1, address2, address3, profession, employer,
    job_title, nationality, language, hear_about, referral_name,
    child_title, child_forename, child_surname, child_dob, child_gender, child_nationality,
    passport_number, passport_country, passport_issue_date, passport_expiry_date,
    parent2_title, parent2_forename, parent2_surname, parent2_email, parent2_mobile, parent2_relation
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt->bind_param(
    "sssssssssssssssssssssssssssssssssss", // 35 's' characters
    $parentData['title'], $parentData['forename'], $parentData['surname'], 
    $parentData['email'], $parentData['mobile'], $parentData['alternative'],
    $parentData['relation'], $parentData['country'], $parentData['city'],
    $parentData['postcode'], $parentData['address1'], $parentData['address2'],
    $parentData['address3'], $parentData['profession'], $parentData['employer'],
    $parentData['jobtitle'], $parentData['nationality'], $parentData['language'],
    $parentData['hearabout'], $parentData['referral'], $childData['childTitle'],
    $childData['childForename'], $childData['childSurname'], $childData['childDob'],
    $childData['childGender'], $childData['childNationality'], $childData['passportNumber'],
    $childData['passportCountry'], $childData['passportIssue'], $childData['passportExpiry'],
    $parent2Data['parent2Title'], $parent2Data['parent2Forename'], $parent2Data['parent2Surname'],
    $parent2Data['parent2Email'], $parent2Data['parent2Mobile'], $parent2Data['parent2Relation']
);
        if (!$stmt->execute()) {
            throw new Exception("Error saving application: " . $stmt->error);
        }
        
        $applicationId = $conn->insert_id;
        
        // Handle file uploads
        $uploadDir = "../uploads/applications/$applicationId/";
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileFields = [
            'birthCertificate' => 'birth_certificate',
            'passportBio' => 'passport_bio',
            'passportPhoto' => 'passport_photo',
            'schoolReport' => 'school_report'
        ];
        
        $filePaths = [];
        
        foreach ($fileFields as $field => $dbField) {
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES[$field];
                $fileExt = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = $dbField . '_' . time() . '.' . $fileExt;
                $filePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    $filePaths[$dbField] = "uploads/applications/$applicationId/$fileName";
                }
            }
        }
        
        // Handle multiple additional documents
        if (isset($_FILES['additionalDocs'])) {
            $additionalFiles = $_FILES['additionalDocs'];
            $additionalPaths = [];
            
            for ($i = 0; $i < count($additionalFiles['name']); $i++) {
                if ($additionalFiles['error'][$i] === UPLOAD_ERR_OK) {
                    $fileExt = pathinfo($additionalFiles['name'][$i], PATHINFO_EXTENSION);
                    $fileName = 'additional_' . time() . '_' . $i . '.' . $fileExt;
                    $filePath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($additionalFiles['tmp_name'][$i], $filePath)) {
                        $additionalPaths[] = "uploads/applications/$applicationId/$fileName";
                    }
                }
            }
            
            if (!empty($additionalPaths)) {
                $filePaths['additional_docs'] = json_encode($additionalPaths);
            }
        }
        
        // Update application with file paths if any files were uploaded
        if (!empty($filePaths)) {
            $updateQuery = "UPDATE applications SET ";
            $updateParams = [];
            $updateTypes = "";
            
            foreach ($filePaths as $field => $path) {
                $updateQuery .= "$field = ?, ";
                $updateParams[] = $path;
                $updateTypes .= "s";
            }
            
            $updateQuery = rtrim($updateQuery, ", ") . " WHERE id = ?";
            $updateParams[] = $applicationId;
            $updateTypes .= "i";
            
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param($updateTypes, ...$updateParams);
            $updateStmt->execute();
            $updateStmt->close();
        }
        
        // Commit transaction
        $conn->commit();
        
        // Send confirmation email
        $to = $parentData['email'];
        $subject = "Adinoheight College - Application Received";
        $message = "
            <html>
            <head>
                <title>Application Received</title>
            </head>
            <body>
                <h2>Thank you for your application to Adinoheight College</h2>
                <p>Dear {$parentData['forename']} {$parentData['surname']},</p>
                <p>We have received your application for {$childData['childForename']} {$childData['childSurname']}.</p>
                <p>Your application reference number is: <strong>APP{$applicationId}</strong></p>
                <p>We will review your application and contact you within 5-7 business days.</p>
                <p>If you have any questions, please contact our admissions team.</p>
                <br>
                <p>Best regards,<br>Adinoheight College Admissions Team</p>
            </body>
            </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: admissions@adinoheightcollege.com" . "\r\n";
        
        // Uncomment to actually send email
        // mail($to, $subject, $message, $headers);
        
        $success = "Application submitted successfully! Your reference number is APP$applicationId";
        
        // Clear form data
        $form_data = [];
        
    } catch (Exception $e) {
        // Rollback transaction on error
        if (isset($conn) && $conn->begin_transaction()) {
            $conn->rollback();
        }
        
        $error = $e->getMessage();
        
        // Preserve form data
        $form_data = $_POST;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adinoheight College - Application Form</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-50: #eff6ff;
            --primary-100: #dbeafe;
            --primary-200: #bfdbfe;
            --primary-300: #93c5fd;
            --primary-400: #60a5fa;
            --primary-500: #3b82f6;
            --primary-600: #2563eb;
            --primary-700: #1d4ed8;
            --primary-800: #1e40af;
            --primary-900: #1e3a8a;
        }
        
        .containerss {
            margin: 0 2%;
            padding: 20px;
        }
        
        .intro {
            max-width: 800px;
            margin: 0 auto 30px;
            padding: 20px;
            background-color: white;
            border-radius: 8px;
           
        }
        
        .application-container {
            background: white;
            border-radius: 8px;
           
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .form-section {
            padding: 30px;
            border-bottom: 1px solid var(--primary-100);
        }
        
        .section-title {
            color: var(--primary-800);
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary-400);
            display: flex;
            align-items: center;
        }
        
        .section-title i {
            margin-right: 10px;
            font-size: 1.5rem;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px 15px;
        }
        
        .form-group {
            flex: 1 0 300px;
            margin: 0 10px 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary-800);
        }
        
        .required::after {
            content: '*';
            color: #dc3545;
            margin-left: 4px;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--primary-200);
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--primary-500);
           
        }
        
        .upload-area {
            border: 2px dashed var(--primary-300);
            border-radius: 5px;
            padding: 20px;
            text-align: center;
            margin-bottom: 15px;
            transition: border-color 0.3s;
            background-color: var(--primary-50);
        }
        
        .upload-area:hover {
            border-color: var(--primary-500);
        }
        
        .upload-icon {
            font-size: 2.5rem;
            color: var(--primary-500);
            margin-bottom: 10px;
        }
        
        .file-input {
            display: none;
        }
        
        .file-label {
            display: inline-block;
            background: var(--primary-600);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .file-label:hover {
            background: var(--primary-700);
        }
        
        .file-list {
            margin-top: 15px;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            padding: 10px;
            background: var(--primary-50);
            border-radius: 5px;
            margin-bottom: 8px;
            border-left: 3px solid var(--primary-500);
        }
        
        .file-icon {
            margin-right: 10px;
            color: var(--primary-600);
        }
        
        .btn-container {
            display: flex;
            justify-content: space-between;
            padding: 20px 30px;
            background-color: var(--primary-50);
        }
        
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-prev {
            background: var(--primary-400);
            color: white;
        }
        
        .btn-prev:hover {
            background: var(--primary-500);
        }
        
        .btn-next {
            background: var(--primary-600);
            color: white;
        }
        
        .btn-next:hover {
            background: var(--primary-700);
        }
        
        .btn-submit {
            background: var(--primary-800);
            color: white;
        }
        
        .btn-submit:hover {
            background: var(--primary-900);
        }
        
        .form-navigation {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .nav-item {
            padding: 10px 20px;
            margin: 5px;
            background: var(--primary-100);
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            color: var(--primary-800);
            transition: all 0.3s;
        }
        
        .nav-item.active {
            background: var(--primary-600);
            color: white;
        }
        
        .form-section {
            display: none;
        }
        
        .form-section.active {
            display: block;
        }
        
        @media (max-width: 768px) {
            .form-group {
                flex: 1 0 100%;
            }
            
            .btn-container {
                flex-direction: column;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
            }
            
            .form-navigation {
                flex-direction: column;
            }
            
            .nav-item {
                text-align: center;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php if (!empty($success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 relative mb-4 mx-4 mt-4" role="alert">
            <strong class="font-bold">Success!</strong>
            <span class="block sm:inline"><?php echo $success; ?></span>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 relative mb-4 mx-4 mt-4" role="alert">
            <strong class="font-bold">Error!</strong>
            <span class="block sm:inline"><?php echo $error; ?></span>
        </div>
    <?php endif; ?>

    <div class="containerss">
        <div class="intro">
            <h2 class="text-2xl font-bold text-gray-800 mb-4">Application Form</h2>
            <p class="text-gray-600 mb-3">Thank you for your interest in Adinoheightschool. To apply for a place at the school, please complete the form below. You will need to upload the required information/documentation to support your child's application.</p>
            <p class="font-semibold mb-2">Required documents:</p>
            <ul class="list-disc list-inside mb-3 text-gray-600">
                <li>Your child's passport details (compulsory fields in form)</li>
                <li>Birth Certificate *</li>
                <li>Bio data page of your child's passport *</li>
                <li>Passport sized colour photograph *</li>
                <li>A copy of your child's most recent school report *</li>
            </ul>
            <p class="text-sm italic text-gray-500">* These documents must be uploaded to this form or sent via email to our Admissions Team following submission. A placement offer can't be made to a student without these supporting documents.</p>
        </div>

        <div class="application-container">
            <div class="form-navigation">
                <div class="nav-item active" data-target="section1">1. Parent/Guardian</div>
                <div class="nav-item" data-target="section2">2. Child Details</div>
                <div class="nav-item" data-target="section3">3. Additional Parent</div>
                <div class="nav-item" data-target="section4">4. Documents</div>
            </div>

            <form id="applicationForm" method="POST" enctype="multipart/form-data">
                <!-- Section 1: Parent/Guardian Details -->
                <div class="form-section active" id="section1">
                    <h3 class="section-title"><i class="fas fa-user"></i> Parent/Guardian Details</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="title" class="required">Title</label>
                            <select id="title" name="title" required>
                                <option value="">Select Option</option>
                                <option value="Mr" <?php echo isset($form_data['title']) && $form_data['title'] == 'Mr' ? 'selected' : ''; ?>>Mr</option>
                                <option value="Mrs" <?php echo isset($form_data['title']) && $form_data['title'] == 'Mrs' ? 'selected' : ''; ?>>Mrs</option>
                                <option value="Miss" <?php echo isset($form_data['title']) && $form_data['title'] == 'Miss' ? 'selected' : ''; ?>>Miss</option>
                                <option value="Dr" <?php echo isset($form_data['title']) && $form_data['title'] == 'Dr' ? 'selected' : ''; ?>>Dr</option>
                                <option value="Prof" <?php echo isset($form_data['title']) && $form_data['title'] == 'Prof' ? 'selected' : ''; ?>>Prof</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="forename" class="required">Forename</label>
                            <input type="text" id="forename" name="forename" value="<?php echo isset($form_data['forename']) ? htmlspecialchars($form_data['forename']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="surname" class="required">Surname</label>
                            <input type="text" id="surname" name="surname" value="<?php echo isset($form_data['surname']) ? htmlspecialchars($form_data['surname']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="email" class="required">E-mail Address</label>
                            <input type="email" id="email" name="email" value="<?php echo isset($form_data['email']) ? htmlspecialchars($form_data['email']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="mobile" class="required">Mobile Number</label>
                            <input type="tel" id="mobile" name="mobile" value="<?php echo isset($form_data['mobile']) ? htmlspecialchars($form_data['mobile']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="alternative">Alternative Number</label>
                            <input type="tel" id="alternative" name="alternative" value="<?php echo isset($form_data['alternative']) ? htmlspecialchars($form_data['alternative']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="relation" class="required">Relation to Child</label>
                            <select id="relation" name="relation" required>
                                <option value="">Select Option</option>
                                <option value="Father" <?php echo isset($form_data['relation']) && $form_data['relation'] == 'Father' ? 'selected' : ''; ?>>Father</option>
                                <option value="Mother" <?php echo isset($form_data['relation']) && $form_data['relation'] == 'Mother' ? 'selected' : ''; ?>>Mother</option>
                                <option value="Guardian" <?php echo isset($form_data['relation']) && $form_data['relation'] == 'Guardian' ? 'selected' : ''; ?>>Guardian</option>
                                <option value="Other" <?php echo isset($form_data['relation']) && $form_data['relation'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="country" class="required">Country of Residence</label>
                            <select id="country" name="country" required>
                                <option value="Nigeria" <?php echo isset($form_data['country']) && $form_data['country'] == 'Nigeria' ? 'selected' : 'selected'; ?>>Nigeria</option>
                                <option value="Other" <?php echo isset($form_data['country']) && $form_data['country'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="city" class="required">Town/City</label>
                            <input type="text" id="city" name="city" value="<?php echo isset($form_data['city']) ? htmlspecialchars($form_data['city']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="postcode" class="required">Postcode</label>
                            <input type="text" id="postcode" name="postcode" value="<?php echo isset($form_data['postcode']) ? htmlspecialchars($form_data['postcode']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="address1" class="required">Address 1</label>
                            <input type="text" id="address1" name="address1" value="<?php echo isset($form_data['address1']) ? htmlspecialchars($form_data['address1']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="address2">Address 2</label>
                            <input type="text" id="address2" name="address2" value="<?php echo isset($form_data['address2']) ? htmlspecialchars($form_data['address2']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="address3">Address 3</label>
                            <input type="text" id="address3" name="address3" value="<?php echo isset($form_data['address3']) ? htmlspecialchars($form_data['address3']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="profession" class="required">Profession</label>
                            <input type="text" id="profession" name="profession" value="<?php echo isset($form_data['profession']) ? htmlspecialchars($form_data['profession']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="employer" class="required">Company/Employer</label>
                            <input type="text" id="employer" name="employer" value="<?php echo isset($form_data['employer']) ? htmlspecialchars($form_data['employer']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="jobtitle" class="required">Job Title</label>
                            <input type="text" id="jobtitle" name="jobtitle" value="<?php echo isset($form_data['jobtitle']) ? htmlspecialchars($form_data['jobtitle']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nationality" class="required">Nationality</label>
                            <select id="nationality" name="nationality" required>
                                <option value="">Select Option</option>
                                <option value="Nigerian" <?php echo isset($form_data['nationality']) && $form_data['nationality'] == 'Nigerian' ? 'selected' : ''; ?>>Nigerian</option>
                                <option value="Other" <?php echo isset($form_data['nationality']) && $form_data['nationality'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="language">Language</label>
                            <select id="language" name="language">
                                <option value="English" <?php echo isset($form_data['language']) && $form_data['language'] == 'English' ? 'selected' : 'selected'; ?>>English</option>
                                <option value="Other" <?php echo isset($form_data['language']) && $form_data['language'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="hearabout" class="required">How did you hear about us?</label>
                            <select id="hearabout" name="hearabout" required>
                                <option value="">Select Option</option>
                                <option value="Friend" <?php echo isset($form_data['hearabout']) && $form_data['hearabout'] == 'Friend' ? 'selected' : ''; ?>>Friend/Relative</option>
                                <option value="Website" <?php echo isset($form_data['hearabout']) && $form_data['hearabout'] == 'Website' ? 'selected' : ''; ?>>Website</option>
                                <option value="Social Media" <?php echo isset($form_data['hearabout']) && $form_data['hearabout'] == 'Social Media' ? 'selected' : ''; ?>>Social Media</option>
                                <option value="Advertisement" <?php echo isset($form_data['hearabout']) && $form_data['hearabout'] == 'Advertisement' ? 'selected' : ''; ?>>Advertisement</option>
                                <option value="Other" <?php echo isset($form_data['hearabout']) && $form_data['hearabout'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="referral">Were you referred by an Adinoheight College parent or an agent? If so, please indicate their name</label>
                            <input type="text" id="referral" name="referral" value="<?php echo isset($form_data['referral']) ? htmlspecialchars($form_data['referral']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="btn-container">
                        <div></div> <!-- Empty div for alignment -->
                        <button type="button" class="btn btn-next" data-next="section2">Next <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Section 2: Child Details -->
                <div class="form-section" id="section2">
                    <h3 class="section-title"><i class="fas fa-child"></i> Child Details</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="childTitle" class="required">Title</label>
                            <select id="childTitle" name="childTitle" required>
                                <option value="">Select Option</option>
                                <option value="Master" <?php echo isset($form_data['childTitle']) && $form_data['childTitle'] == 'Master' ? 'selected' : ''; ?>>Master</option>
                                <option value="Miss" <?php echo isset($form_data['childTitle']) && $form_data['childTitle'] == 'Miss' ? 'selected' : ''; ?>>Miss</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="childForename" class="required">Forename</label>
                            <input type="text" id="childForename" name="childForename" value="<?php echo isset($form_data['childForename']) ? htmlspecialchars($form_data['childForename']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="childSurname" class="required">Surname</label>
                            <input type="text" id="childSurname" name="childSurname" value="<?php echo isset($form_data['childSurname']) ? htmlspecialchars($form_data['childSurname']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="childDob" class="required">Date of Birth</label>
                            <input type="date" id="childDob" name="childDob" value="<?php echo isset($form_data['childDob']) ? htmlspecialchars($form_data['childDob']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="childGender" class="required">Gender</label>
                            <select id="childGender" name="childGender" required>
                                <option value="">Select Option</option>
                                <option value="Male" <?php echo isset($form_data['childGender']) && $form_data['childGender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo isset($form_data['childGender']) && $form_data['childGender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="childNationality" class="required">Nationality</label>
                            <select id="childNationality" name="childNationality" required>
                                <option value="">Select Option</option>
                                <option value="Nigerian" <?php echo isset($form_data['childNationality']) && $form_data['childNationality'] == 'Nigerian' ? 'selected' : ''; ?>>Nigerian</option>
                                <option value="Other" <?php echo isset($form_data['childNationality']) && $form_data['childNationality'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <h4 style="margin: 20px 0 15px; color: var(--primary-700);">Passport Details</h4>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="passportNumber" class="required">Passport Number</label>
                            <input type="text" id="passportNumber" name="passportNumber" value="<?php echo isset($form_data['passportNumber']) ? htmlspecialchars($form_data['passportNumber']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="passportCountry" class="required">Country of Issue</label>
                            <input type="text" id="passportCountry" name="passportCountry" value="<?php echo isset($form_data['passportCountry']) ? htmlspecialchars($form_data['passportCountry']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="passportIssue" class="required">Issue Date</label>
                            <input type="date" id="passportIssue" name="passportIssue" value="<?php echo isset($form_data['passportIssue']) ? htmlspecialchars($form_data['passportIssue']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="passportExpiry" class="required">Expiry Date</label>
                            <input type="date" id="passportExpiry" name="passportExpiry" value="<?php echo isset($form_data['passportExpiry']) ? htmlspecialchars($form_data['passportExpiry']) : ''; ?>" required>
                        </div>
                    </div>
                    
                    <div class="btn-container">
                        <button type="button" class="btn btn-prev" data-prev="section1"><i class="fas fa-arrow-left"></i> Previous</button>
                        <button type="button" class="btn btn-next" data-next="section3">Next <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Section 3: Additional Parent/Guardian Details -->
                <div class="form-section" id="section3">
                    <h3 class="section-title"><i class="fas fa-users"></i> Additional Parent/Guardian Details</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="parent2Title">Title</label>
                            <select id="parent2Title" name="parent2Title">
                                <option value="">Select Option</option>
                                <option value="Mr" <?php echo isset($form_data['parent2Title']) && $form_data['parent2Title'] == 'Mr' ? 'selected' : ''; ?>>Mr</option>
                                <option value="Mrs" <?php echo isset($form_data['parent2Title']) && $form_data['parent2Title'] == 'Mrs' ? 'selected' : ''; ?>>Mrs</option>
                                <option value="Miss" <?php echo isset($form_data['parent2Title']) && $form_data['parent2Title'] == 'Miss' ? 'selected' : ''; ?>>Miss</option>
                                <option value="Dr" <?php echo isset($form_data['parent2Title']) && $form_data['parent2Title'] == 'Dr' ? 'selected' : ''; ?>>Dr</option>
                                <option value="Prof" <?php echo isset($form_data['parent2Title']) && $form_data['parent2Title'] == 'Prof' ? 'selected' : ''; ?>>Prof</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="parent2Forename">Forename</label>
                            <input type="text" id="parent2Forename" name="parent2Forename" value="<?php echo isset($form_data['parent2Forename']) ? htmlspecialchars($form_data['parent2Forename']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="parent2Surname">Surname</label>
                            <input type="text" id="parent2Surname" name="parent2Surname" value="<?php echo isset($form_data['parent2Surname']) ? htmlspecialchars($form_data['parent2Surname']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="parent2Email">E-mail Address</label>
                            <input type="email" id="parent2Email" name="parent2Email" value="<?php echo isset($form_data['parent2Email']) ? htmlspecialchars($form_data['parent2Email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="parent2Mobile">Mobile Number</label>
                            <input type="tel" id="parent2Mobile" name="parent2Mobile" value="<?php echo isset($form_data['parent2Mobile']) ? htmlspecialchars($form_data['parent2Mobile']) : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="parent2Relation">Relation to Child</label>
                            <select id="parent2Relation" name="parent2Relation">
                                <option value="">Select Option</option>
                                <option value="Father" <?php echo isset($form_data['parent2Relation']) && $form_data['parent2Relation'] == 'Father' ? 'selected' : ''; ?>>Father</option>
                                <option value="Mother" <?php echo isset($form_data['parent2Relation']) && $form_data['parent2Relation'] == 'Mother' ? 'selected' : ''; ?>>Mother</option>
                                <option value="Guardian" <?php echo isset($form_data['parent2Relation']) && $form_data['parent2Relation'] == 'Guardian' ? 'selected' : ''; ?>>Guardian</option>
                                <option value="Other" <?php echo isset($form_data['parent2Relation']) && $form_data['parent2Relation'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="btn-container">
                        <button type="button" class="btn btn-prev" data-prev="section2"><i class="fas fa-arrow-left"></i> Previous</button>
                        <button type="button" class="btn btn-next" data-next="section4">Next <i class="fas fa-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Section 4: Document Upload -->
                <div class="form-section" id="section4">
                    <h3 class="section-title"><i class="fas fa-file-upload"></i> Document Upload</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="required">Birth Certificate *</label>
                            <div class="upload-area">
                                <i class="fas fa-file-pdf upload-icon"></i>
                                <p>Upload a scanned copy of the birth certificate</p>
                                <input type="file" id="birthCertificate" name="birthCertificate" class="file-input" accept=".pdf,.jpg,.jpeg,.png" required>
                                <label for="birthCertificate" class="file-label">Choose File</label>
                            </div>
                            <div class="file-list" id="birthCertificateList"></div>
                        </div>
                        
                        <div class="form-group">
                            <label class="required">Passport Bio Data Page *</label>
                            <div class="upload-area">
                                <i class="fas fa-file-image upload-icon"></i>
                                <p>Upload the bio data page of the passport</p>
                                <input type="file" id="passportBio" name="passportBio" class="file-input" accept=".pdf,.jpg,.jpeg,.png" required>
                                <label for="passportBio" class="file-label">Choose File</label>
                            </div>
                            <div class="file-list" id="passportBioList"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="required">Passport Photograph *</label>
                            <div class="upload-area">
                                <i class="fas fa-camera upload-icon"></i>
                                <p>Upload a passport-sized color photograph</p>
                                <input type="file" id="passportPhoto" name="passportPhoto" class="file-input" accept=".jpg,.jpeg,.png" required>
                                <label for="passportPhoto" class="file-label">Choose File</label>
                            </div>
                            <div class="file-list" id="passportPhotoList"></div>
                        </div>
                        
                        <div class="form-group">
                            <label class="required">School Report *</label>
                            <div class="upload-area">
                                <i class="fas fa-file-alt upload-icon"></i>
                                <p>Upload the most recent school report</p>
                                <input type="file" id="schoolReport" name="schoolReport" class="file-input" accept=".pdf,.jpg,.jpeg,.png" required>
                                <label for="schoolReport" class="file-label">Choose File</label>
                            </div>
                            <div class="file-list" id="schoolReportList"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Additional Documents (Optional)</label>
                            <div class="upload-area">
                                <i class="fas fa-file-upload upload-icon"></i>
                                <p>Upload any additional supporting documents</p>
                                <input type="file" id="additionalDocs" name="additionalDocs[]" class="file-input" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                <label for="additionalDocs" class="file-label">Choose Files</label>
                            </div>
                            <div class="file-list" id="additionalDocsList"></div>
                        </div>
                    </div>
                    
                    <div class="btn-container">
                        <button type="button" class="btn btn-prev" data-prev="section3"><i class="fas fa-arrow-left"></i> Previous</button>
                        <button type="submit" class="btn btn-submit">Submit Application</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Navigation functionality
            const navItems = document.querySelectorAll('.nav-item');
            const formSections = document.querySelectorAll('.form-section');
            
            navItems.forEach(item => {
                item.addEventListener('click', function() {
                    const target = this.getAttribute('data-target');
                    
                    // Update navigation
                    navItems.forEach(nav => nav.classList.remove('active'));
                    this.classList.add('active');
                    
                    // Update form sections
                    formSections.forEach(section => {
                        section.classList.remove('active');
                        if (section.id === target) {
                            section.classList.add('active');
                        }
                    });
                });
            });
            
            // Next/Previous button functionality
            const nextButtons = document.querySelectorAll('.btn-next');
            const prevButtons = document.querySelectorAll('.btn-prev');
            
            nextButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const nextSection = this.getAttribute('data-next');
                    
                    // Validate current section before proceeding
                    const currentSection = this.closest('.form-section');
                    const inputs = currentSection.querySelectorAll('input[required], select[required]');
                    let isValid = true;
                    
                    inputs.forEach(input => {
                        if (!input.value.trim()) {
                            isValid = false;
                            input.style.borderColor = '#dc3545';
                        } else {
                            input.style.borderColor = '';
                        }
                    });
                    
                    if (!isValid) {
                        alert('Please fill in all required fields before proceeding.');
                        return;
                    }
                    
                    // Update navigation
                    navItems.forEach(nav => {
                        nav.classList.remove('active');
                        if (nav.getAttribute('data-target') === nextSection) {
                            nav.classList.add('active');
                        }
                    });
                    
                    // Update form sections
                    formSections.forEach(section => {
                        section.classList.remove('active');
                        if (section.id === nextSection) {
                            section.classList.add('active');
                        }
                    });
                    
                    // Scroll to top of form
                    document.querySelector('.application-container').scrollIntoView({ behavior: 'smooth' });
                });
            });
            
            prevButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const prevSection = this.getAttribute('data-prev');
                    
                    // Update navigation
                    navItems.forEach(nav => {
                        nav.classList.remove('active');
                        if (nav.getAttribute('data-target') === prevSection) {
                            nav.classList.add('active');
                        }
                    });
                    
                    // Update form sections
                    formSections.forEach(section => {
                        section.classList.remove('active');
                        if (section.id === prevSection) {
                            section.classList.add('active');
                        }
                    });
                    
                    // Scroll to top of form
                    document.querySelector('.application-container').scrollIntoView({ behavior: 'smooth' });
                });
            });
            
            // File upload functionality
            const fileInputs = document.querySelectorAll('.file-input');
            
            fileInputs.forEach(input => {
                input.addEventListener('change', function() {
                    const fileListId = this.id + 'List';
                    const fileList = document.getElementById(fileListId);
                    
                    fileList.innerHTML = '';
                    
                    if (this.files.length > 0) {
                        if (this.multiple) {
                            // Multiple files
                            for (let i = 0; i < this.files.length; i++) {
                                const file = this.files[i];
                                addFileToList(file, fileList);
                            }
                        } else {
                            // Single file
                            addFileToList(this.files[0], fileList);
                        }
                    }
                });
            });
            
            function addFileToList(file, fileList) {
                const fileItem = document.createElement('div');
                fileItem.className = 'file-item';
                
                const fileIcon = document.createElement('i');
                fileIcon.className = 'fas fa-file file-icon';
                
                const fileName = document.createElement('span');
                fileName.textContent = file.name;
                
                fileItem.appendChild(fileIcon);
                fileItem.appendChild(fileName);
                fileList.appendChild(fileItem);
            }
            
            // Form submission with validation
            const form = document.getElementById('applicationForm');
            
            form.addEventListener('submit', function(e) {
                // Basic validation
                let isValid = true;
                const requiredFields = form.querySelectorAll('[required]');
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        isValid = false;
                        field.style.borderColor = '#dc3545';
                    } else {
                        field.style.borderColor = '';
                    }
                });
                
                // Check file uploads
                const requiredFiles = ['birthCertificate', 'passportBio', 'passportPhoto', 'schoolReport'];
                let filesUploaded = true;
                
                requiredFiles.forEach(fileId => {
                    const fileInput = document.getElementById(fileId);
                    if (fileInput.files.length === 0) {
                        filesUploaded = false;
                        fileInput.parentElement.style.borderColor = '#dc3545';
                    } else {
                        fileInput.parentElement.style.borderColor = '';
                    }
                });
                
                if (!isValid || !filesUploaded) {
                    e.preventDefault();
                    alert('Please fill in all required fields and upload all required documents.');
                    return;
                }
                
                // If validation passes, the form will submit traditionally
                // Show a simple loading message
                const submitBtn = form.querySelector('button[type="submit"]');
                submitBtn.disabled = true;
                submitBtn.innerHTML = 'Submitting...';
            });
        });
    </script>
</body>
</html>
<?php include"include/footer.php"?>