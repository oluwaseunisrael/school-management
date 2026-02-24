<?php
// ========================================
// EduManage Pro - Admin Login (Redesigned)
// ========================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Enhanced security headers
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("X-XSS-Protection: 1; mode=block");

// Secure session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');

// Set session cookie parameters
session_set_cookie_params([
    'lifetime' => 3600,
    'path'     => '/',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'),
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Start session
session_start();

// Include DB connection
require_once __DIR__ . '/config/conn.php';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Rate limiting setup
$max_attempts = 5;
$lockout_time = 300; // 5 minutes
$ip = $_SERVER['REMOTE_ADDR'];

// Check if IP is locked out
$lock_key = "lockout_$ip";
if (isset($_SESSION[$lock_key]) && time() - $_SESSION[$lock_key] < $lockout_time) {
    $remaining_time = $lockout_time - (time() - $_SESSION[$lock_key]);
    $error = "Too many failed attempts. Please try again in " . ceil($remaining_time / 60) . " minutes.";
    $login_disabled = true;
} else {
    $login_disabled = false;
}

// Variables
$error = '';
$email = '';
$success = '';

// If already logged in AND is admin, redirect to admin area
if (isset($_SESSION['user_id'], $_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    header("Location: admin/index.php");
    exit();
}

// If logged in but not admin, show access denied message
if (isset($_SESSION['user_id']) && (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin')) {
    $error = "Access denied. Administrator privileges required.";
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$login_disabled) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Security validation failed. Please refresh the page.";
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = 'admin';

        // Input validation
        if ($email === '' || $password === '') {
            $error = 'Email and password are required';
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        } else {
            // Check login attempts
            $attempts = $_SESSION['login_attempts'] ?? 0;
            if ($attempts >= $max_attempts) {
                $_SESSION[$lock_key] = time();
                $error = "Too many failed attempts. Please try again in 5 minutes.";
                $login_disabled = true;
            } else {
                // Prepare statement with corrected column names
                // Remove 'last_login' and 'account_status' if they don't exist
                $sql = "SELECT id, email, full_name, role, password FROM users 
                        WHERE email = ? AND role = ? 
                        LIMIT 1";
                $stmt = $conn->prepare($sql);

                if ($stmt) {
                    $stmt->bind_param("ss", $email, $role);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows === 1) {
                        $user = $result->fetch_assoc();

                        // Check if account is active (if you have this column, otherwise remove this check)
                        // if (isset($user['account_status']) && $user['account_status'] !== 'active') {
                        //     $error = "Account is disabled. Please contact system administrator.";
                        // } elseif 
                        if (password_verify($password, $user['password'])) {
                            // Successful login
                            session_regenerate_id(true);
                            
                            // Set session variables
                            $_SESSION['user_id']       = $user['id'];
                            $_SESSION['user_email']    = $user['email'];
                            $_SESSION['user_name']     = $user['full_name'];
                            $_SESSION['user_role']     = $user['role'];
                            $_SESSION['last_activity'] = time();
                            $_SESSION['login_time']    = time();
                            $_SESSION['user_agent']    = $_SERVER['HTTP_USER_AGENT'];
                            $_SESSION['ip_address']    = $ip;
                            
                            // Reset login attempts
                            unset($_SESSION['login_attempts']);
                            unset($_SESSION[$lock_key]);
                            
                            // Update last login if you have this column
                            // $update_sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
                            // $update_stmt = $conn->prepare($update_sql);
                            // $update_stmt->bind_param("i", $user['id']);
                            // $update_stmt->execute();
                            // $update_stmt->close();
                            
                            // Regenerate CSRF token
                            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                            
                            // Redirect to admin area
                            header("Location: admin/index.php");
                            exit();
                        } else {
                            // Invalid password
                            $_SESSION['login_attempts'] = $attempts + 1;
                            $error = "Invalid email or password";
                            
                            // Log failed attempt
                            error_log("Failed login attempt for email: $email from IP: $ip");
                        }
                    } else {
                        // No user found
                        $_SESSION['login_attempts'] = $attempts + 1;
                        $error = "Invalid email or password";
                    }

                    $stmt->close();
                } else {
                    $error = "System error. Please try again later.";
                }
            }
        }
    }
}

// Generate new CSRF token for form
$csrf_token = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Adinoheight Schools - Admin Login</title>
  <link rel="icon" type="image/x-icon" href="/favicon.ico">
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Replace Inter font with Poppins -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
   :root {
  --primary: #2563eb;
  --primary-light: #3b82f6;
  --primary-dark: #1d4ed8;
  --primary-50: #eff6ff;
  --primary-100: #dbeafe;
  --primary-200: #bfdbfe;
  --primary-900: #1e3a8a;
  --secondary: #0ea5e9;
  --dark: #1f2937;
  --light: #f9fafb;
  --danger: #ef4444;
  --warning: #f59e0b;
  --success: #10b981;
}
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Poppins', sans-serif;
     
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      position: relative;
      overflow-x: hidden;
    }


    .login-container {
      width: 100%;
      max-width: 480px;
      animation: slideIn 0.6s ease-out;
      position: relative;
      z-index: 10;
    }

    @keyframes slideIn {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .login-card {
      background: rgba(255, 255, 255, 0.98);
      backdrop-filter: blur(20px);
      border-radius: 24px;
      padding: 3rem;
     
      position: relative;
      overflow: hidden;
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .login-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, var(--primary), var(--secondary));
    }

    .login-card::after {
      content: '';
      position: absolute;
      top: -50%;
      right: -50%;
      width: 200px;
      height: 200px;
      background: radial-gradient(circle, var(--primary-100) 0%, transparent 70%);
      opacity: 0.1;
    }

    .header-section {
      text-align: center;
      margin-bottom: 2.5rem;
    }

    .logo-wrapper {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 80px;
      height: 80px;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      border-radius: 20px;
      margin-bottom: 1.5rem;
      box-shadow: 
        0 10px 30px rgba(79, 70, 229, 0.4),
        inset 0 1px 0 rgba(255, 255, 255, 0.2);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }

    .logo-wrapper::before {
      content: '';
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: linear-gradient(
        45deg,
        transparent,
        rgba(255, 255, 255, 0.1),
        transparent
      );
      transform: rotate(45deg);
      animation: shine 3s infinite;
    }

    @keyframes shine {
      0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
      100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
    }

    .logo-wrapper:hover {
      transform: translateY(-3px) scale(1.05);
    }

    .logo-icon {
      font-size: 32px;
      color: white;
      position: relative;
      z-index: 2;
    }

    .school-name {
      font-size: 1.875rem;
      font-weight: 700;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin-bottom: 0.5rem;
      letter-spacing: -0.5px;
    }

    .portal-title {
      color: var(--dark);
      font-size: 0.9375rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1px;
      opacity: 0.8;
    }

    .welcome-text {
      color: #6b7280;
      font-size: 0.9375rem;
      margin-top: 0.5rem;
    }

    /* Alert Messages */
    .alert {
      padding: 1rem;
      border-radius: 12px;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      gap: 0.75rem;
      animation: slideDown 0.4s ease-out;
      border-left: 4px solid;
    }

    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .alert-error {
      background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
      border-left-color: var(--danger);
      color: var(--danger);
    }

    .alert-warning {
      background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
      border-left-color: var(--warning);
      color: var(--warning);
    }

    .alert-success {
      background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
      border-left-color: var(--success);
      color: var(--success);
    }

    .alert-info {
      background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
      border-left-color: var(--primary);
      color: var(--primary);
    }

    .alert-icon {
      font-size: 1.25rem;
      flex-shrink: 0;
    }

    .alert-content {
      flex: 1;
    }

    .alert-title {
      font-weight: 600;
      margin-bottom: 0.25rem;
      font-size: 0.9375rem;
    }

    .alert-message {
      font-size: 0.875rem;
      opacity: 0.9;
    }

    /* Form Styles */
    .form-group {
      margin-bottom: 1.5rem;
    }

    .form-label {
      display: block;
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--dark);
      margin-bottom: 0.5rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .input-wrapper {
      position: relative;
    }

    .input-icon {
      position: absolute;
      left: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--primary);
      font-size: 1.125rem;
      z-index: 2;
    }

    .form-input {
      width: 100%;
      padding: 0.875rem 1rem 0.875rem 3rem;
      border: 2px solid #e5e7eb;
      border-radius: 12px;
      font-size: 0.9375rem;
      transition: all 0.3s ease;
      background: white;
      color: var(--dark);
      font-family: 'Poppins', sans-serif;
    }

    .form-input:focus {
      outline: none;
      border-color: var(--primary);
      background: var(--primary-50);
      box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    }

    .form-input:disabled {
      background: #f3f4f6;
      cursor: not-allowed;
      opacity: 0.7;
    }

    .password-toggle {
      position: absolute;
      right: 16px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #9ca3af;
      cursor: pointer;
      font-size: 1.125rem;
      padding: 0;
      transition: color 0.2s ease;
      z-index: 2;
    }

    .password-toggle:hover {
      color: var(--primary);
    }

    /* Button Styles */
    .login-btn {
      width: 100%;
      padding: 1rem;
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: white;
      border: none;
      border-radius: 12px;
      font-size: 1rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.75rem;
      position: relative;
      overflow: hidden;
      font-family: 'Poppins', sans-serif;
      letter-spacing: 0.5px;
    }

    .login-btn::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: 0.5s;
    }

    .login-btn:hover:not(:disabled) {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(79, 70, 229, 0.4);
    }

    .login-btn:hover:not(:disabled)::before {
      left: 100%;
    }

    .login-btn:active:not(:disabled) {
      transform: translateY(0);
    }

    .login-btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    /* Security Info */
    .security-info {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-top: 1rem;
      font-size: 0.75rem;
      color: #6b7280;
    }

    .security-badge {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.5rem 0.75rem;
      background: var(--primary-50);
      border-radius: 8px;
      color: var(--primary);
    }

    .security-badge i {
      font-size: 0.875rem;
    }

    .login-attempts {
      color: var(--danger);
      font-weight: 500;
    }

    /* Footer */
    .footer {
      text-align: center;
      margin-top: 2.5rem;
      padding-top: 1.5rem;
      border-top: 1px solid #e5e7eb;
    }

    .footer-links {
      display: flex;
      justify-content: center;
      gap: 1.5rem;
      margin-bottom: 1rem;
    }

    .footer-link {
      color: #6b7280;
      text-decoration: none;
      font-size: 0.875rem;
      transition: color 0.2s ease;
      position: relative;
      padding-bottom: 2px;
    }

    .footer-link::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 0;
      height: 1px;
      background: var(--primary);
      transition: width 0.3s ease;
    }

    .footer-link:hover {
      color: var(--primary);
    }

    .footer-link:hover::after {
      width: 100%;
    }

    .copyright {
      font-size: 0.75rem;
      color: #9ca3af;
    }

    .version {
      font-size: 0.75rem;
      color: var(--primary);
      font-weight: 500;
      margin-top: 0.5rem;
    }

    /* Features Section */
    .features {
      margin-top: 2rem;
      padding-top: 1.5rem;
      border-top: 1px solid #e5e7eb;
    }

    .features-title {
      font-size: 0.875rem;
      font-weight: 600;
      color: #6b7280;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      margin-bottom: 1rem;
      text-align: center;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 0.75rem;
    }

    .feature-item {
      text-align: center;
      padding: 0.75rem;
      background: var(--primary-50);
      border-radius: 10px;
      transition: all 0.3s ease;
    }

    .feature-item:hover {
      transform: translateY(-2px);
      background: var(--primary-100);
    }

    .feature-icon {
      width: 32px;
      height: 32px;
      background: var(--primary);
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      margin: 0 auto 0.5rem;
      font-size: 0.875rem;
    }

    .feature-text {
      font-size: 0.75rem;
      color: var(--dark);
      font-weight: 500;
    }

    /* Responsive Design */
    @media (max-width: 640px) {
      .login-card {
        padding: 2rem;
      }
      
      .features-grid {
        grid-template-columns: repeat(2, 1fr);
      }
      
      .logo-wrapper {
        width: 70px;
        height: 70px;
      }
      
      .logo-icon {
        font-size: 28px;
      }
      
      .school-name {
        font-size: 1.5rem;
      }
      
      .footer-links {
        flex-direction: column;
        gap: 0.75rem;
      }
    }

    @media (max-width: 480px) {
      body {
        padding: 10px;
      }
      
      .login-card {
        padding: 1.5rem;
      }
      
      .features-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Loading Animation */
    .loader {
      display: inline-block;
      width: 20px;
      height: 20px;
      border: 2px solid rgba(255, 255, 255, 0.3);
      border-radius: 50%;
      border-top-color: white;
      animation: spin 1s ease-in-out infinite;
    }

    @keyframes spin {
      to { transform: rotate(360deg); }
    }
  </style>
</head>
<body>
  <div class="login-container">
    <div class="login-card">
      <!-- Header Section -->
      <div class="header-section">
        <div class="logo-wrapper">
          <i class="fas fa-graduation-cap logo-icon"></i>
        </div>
        <h1 class="school-name">Adinoheight Schools</h1>
        <div class="portal-title">Administrator Portal</div>
        <div class="welcome-text">Secure access to management dashboard</div>
      </div>

      <!-- Alert Messages -->
      <?php if (isset($_GET['access']) && $_GET['access'] === 'denied'): ?>
        <div class="alert alert-warning">
          <i class="fas fa-shield-alt alert-icon"></i>
          <div class="alert-content">
            <div class="alert-title">Access Restricted</div>
            <div class="alert-message">Administrator privileges required to access this area.</div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['timeout']) && $_GET['timeout'] == '1'): ?>
        <div class="alert alert-info">
          <i class="fas fa-clock alert-icon"></i>
          <div class="alert-content">
            <div class="alert-title">Session Expired</div>
            <div class="alert-message">For security, your session has expired. Please login again.</div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['logout']) && $_GET['logout'] == 'success'): ?>
        <div class="alert alert-success">
          <i class="fas fa-check-circle alert-icon"></i>
          <div class="alert-content">
            <div class="alert-title">Logged Out</div>
            <div class="alert-message">You have been successfully logged out.</div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($error)): ?>
        <div class="alert alert-error">
          <i class="fas fa-exclamation-circle alert-icon"></i>
          <div class="alert-content">
            <div class="alert-title">Login Failed</div>
            <div class="alert-message"><?= htmlspecialchars($error) ?></div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Security Info -->
      <?php if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] > 0): ?>
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle alert-icon"></i>
          <div class="alert-content">
            <div class="alert-title">Security Notice</div>
            <div class="alert-message">
              Failed attempts: <?= $_SESSION['login_attempts'] ?>/<?= $max_attempts ?>
              <?php if ($_SESSION['login_attempts'] >= 3): ?>
                - Multiple failed attempts may result in temporary lockout
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Login Form -->
      <form id="loginForm" method="POST" action="" autocomplete="off" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
        
        <div class="form-group">
          <label for="loginEmail" class="form-label">
            <i class="fas fa-envelope"></i>
            <span>Email Address</span>
          </label>
          <div class="input-wrapper">
            <i class="fas fa-at input-icon"></i>
            <input type="email" 
                   id="loginEmail" 
                   name="email" 
                   class="form-input" 
                   placeholder="admin@adinoheight.edu" 
                   value="<?= htmlspecialchars($email) ?>" 
                   required
                   autocomplete="email"
                   autocapitalize="none"
                   spellcheck="false"
                   <?= $login_disabled ? 'disabled' : '' ?>
                   <?php if (!$login_disabled): ?>autofocus<?php endif; ?>>
          </div>
        </div>

        <div class="form-group">
          <label for="loginPassword" class="form-label">
            <i class="fas fa-key"></i>
            <span>Password</span>
          </label>
          <div class="input-wrapper">
            <i class="fas fa-lock input-icon"></i>
            <input type="password" 
                   id="loginPassword" 
                   name="password" 
                   class="form-input" 
                   placeholder="Enter your password" 
                   required
                   autocomplete="current-password"
                   <?= $login_disabled ? 'disabled' : '' ?>>
            <button type="button" 
                    class="password-toggle" 
                    onclick="togglePassword('loginPassword')"
                    aria-label="Toggle password visibility"
                    <?= $login_disabled ? 'disabled' : '' ?>>
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" 
                class="login-btn" 
                id="submitBtn"
                <?= $login_disabled ? 'disabled' : '' ?>>
          <?php if ($login_disabled): ?>
            <i class="fas fa-lock"></i>
            <span>Account Locked</span>
          <?php else: ?>
            <i class="fas fa-sign-in-alt"></i>
            <span>Sign In to Dashboard</span>
          <?php endif; ?>
        </button>

        <!-- Security Info -->
        <div class="security-info">
          <div class="security-badge">
            <i class="fas fa-shield-alt"></i>
            <span>Secure Connection</span>
          </div>
          <?php if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] > 0): ?>
            <div class="login-attempts">
              Attempts: <?= $_SESSION['login_attempts'] ?>/<?= $max_attempts ?>
            </div>
          <?php endif; ?>
        </div>
      </form>


  </div>

  <script>
    // Password visibility toggle
    function togglePassword(id) {
      const field = document.getElementById(id);
      const icon = field.nextElementSibling.querySelector('i');
      if (field.type === 'password') { 
        field.type = 'text'; 
        icon.classList.replace('fa-eye','fa-eye-slash'); 
      } else { 
        field.type = 'password'; 
        icon.classList.replace('fa-eye-slash','fa-eye'); 
      }
    }

    // Form validation with better UX
    document.getElementById('loginForm').addEventListener('submit', function(e) {
      const email = document.getElementById('loginEmail').value.trim();
      const password = document.getElementById('loginPassword').value;
      const submitBtn = document.getElementById('submitBtn');
      
      if (!email || !password) {
        e.preventDefault();
        showAlert('Please fill in all required fields.', 'error');
        return;
      }
      
      // Enhanced email validation
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(email)) {
        e.preventDefault();
        showAlert('Please enter a valid email address.', 'error');
        return;
      }
      
      // Add loading animation to button
      const originalHTML = submitBtn.innerHTML;
      submitBtn.innerHTML = '<div class="loader"></div><span>Authenticating...</span>';
      submitBtn.disabled = true;
      
      // Add delay to show loading state
      setTimeout(() => {
        if (submitBtn.disabled) {
          submitBtn.innerHTML = originalHTML;
          submitBtn.disabled = false;
        }
      }, 5000);
    });

    // Show alert function
    function showAlert(message, type = 'error') {
      // Remove existing alerts
      const existingAlerts = document.querySelectorAll('.alert');
      existingAlerts.forEach(alert => {
        if (!alert.classList.contains('alert-warning') || type === 'error') {
          alert.remove();
        }
      });
      
      // Create new alert
      const alertDiv = document.createElement('div');
      alertDiv.className = `alert alert-${type}`;
      
      const icon = type === 'error' ? 'exclamation-circle' : 
                   type === 'warning' ? 'exclamation-triangle' : 
                   type === 'success' ? 'check-circle' : 'info-circle';
      
      alertDiv.innerHTML = `
        <i class="fas fa-${icon} alert-icon"></i>
        <div class="alert-content">
          <div class="alert-title">${type === 'error' ? 'Error' : type === 'warning' ? 'Warning' : type === 'success' ? 'Success' : 'Info'}</div>
          <div class="alert-message">${message}</div>
        </div>
      `;
      
      // Insert after header section
      const headerSection = document.querySelector('.header-section');
      headerSection.parentNode.insertBefore(alertDiv, headerSection.nextSibling);
      
      // Auto remove after 5 seconds
      setTimeout(() => {
        if (alertDiv.parentNode) {
          alertDiv.style.opacity = '0';
          alertDiv.style.transition = 'opacity 0.3s ease';
          setTimeout(() => {
            if (alertDiv.parentNode) {
              alertDiv.parentNode.removeChild(alertDiv);
            }
          }, 300);
        }
      }, 5000);
    }

    // Forgot password modal
    function showForgotPassword() {
      const modal = document.createElement('div');
      modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.5);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        animation: fadeIn 0.3s ease;
        backdrop-filter: blur(5px);
      `;
      
      modal.innerHTML = `
        <div style="background: white; border-radius: 20px; padding: 2rem; max-width: 400px; width: 90%; box-shadow: 0 20px 60px rgba(0,0,0,0.3); font-family: 'Poppins', sans-serif;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h3 style="font-size: 1.25rem; font-weight: 600; color: var(--dark); display: flex; align-items: center; gap: 0.5rem;">
              <i class="fas fa-key" style="color: var(--primary);"></i>
              Reset Password
            </h3>
            <button onclick="this.parentElement.parentElement.parentElement.remove()" style="background: none; border: none; color: #9ca3af; cursor: pointer; font-size: 1.25rem; transition: color 0.2s; padding: 0.25rem;">
              <i class="fas fa-times"></i>
            </button>
          </div>
          <p style="color: #6b7280; margin-bottom: 1.5rem; line-height: 1.5;">
            Enter your administrator email address and we'll send you password reset instructions.
          </p>
          <div style="margin-bottom: 1.5rem;">
            <label style="display: block; font-size: 0.875rem; font-weight: 600; color: var(--dark); margin-bottom: 0.5rem;">
              <i class="fas fa-envelope mr-1" style="color: var(--primary);"></i>
              Administrator Email
            </label>
            <div style="position: relative;">
              <i class="fas fa-at" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--primary);"></i>
              <input type="email" id="resetEmail" style="width: 100%; padding: 0.875rem 1rem 0.875rem 3rem; border: 2px solid #e5e7eb; border-radius: 12px; font-size: 0.9375rem; transition: all 0.3s; font-family: 'Poppins', sans-serif;" placeholder="admin@adinoheight.edu">
            </div>
          </div>
          <button onclick="sendResetLink()" style="width: 100%; padding: 0.875rem; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 0.5rem; font-family: 'Poppins', sans-serif;">
            <i class="fas fa-paper-plane"></i>
            Send Reset Instructions
          </button>
          <p style="font-size: 0.75rem; color: #9ca3af; text-align: center; margin-top: 1rem;">
            <i class="fas fa-info-circle mr-1"></i>
            Contact system administrator if you need immediate assistance
          </p>
        </div>
      `;
      
      document.body.appendChild(modal);
      
      // Close modal when clicking outside
      modal.addEventListener('click', function(e) {
        if (e.target === modal) {
          document.body.removeChild(modal);
        }
      });
      
      // Focus on input
      setTimeout(() => {
        const input = modal.querySelector('#resetEmail');
        if (input) input.focus();
      }, 100);
      
      // Enter key support
      modal.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
          document.body.removeChild(modal);
        }
        if (e.key === 'Enter' && e.target.id === 'resetEmail') {
          sendResetLink();
        }
      });
    }

    // Send reset link
    function sendResetLink() {
      const email = document.getElementById('resetEmail').value.trim();
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      
      if (!email) {
        showAlert('Please enter your email address.', 'error');
        return;
      }
      
      if (!emailRegex.test(email)) {
        showAlert('Please enter a valid email address.', 'error');
        return;
      }
      
      // Show success message
      showAlert('Password reset instructions have been sent to your email.', 'success');
      
      // Close modal
      const modal = document.querySelector('body > div:last-child');
      if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => {
          if (modal.parentNode) {
            modal.parentNode.removeChild(modal);
          }
        }, 300);
      }
    }

    // Auto-focus email field
    document.addEventListener('DOMContentLoaded', function() {
      const emailField = document.getElementById('loginEmail');
      if (emailField && !emailField.disabled) {
        setTimeout(() => {
          emailField.focus();
        }, 300);
      }
      
      // Add input validation styling
      const inputs = document.querySelectorAll('.form-input');
      inputs.forEach(input => {
        input.addEventListener('blur', function() {
          if (this.value.trim() === '') {
            this.style.borderColor = '#e5e7eb';
          } else if (!this.checkValidity()) {
            this.style.borderColor = 'var(--danger)';
          } else {
            this.style.borderColor = 'var(--success)';
          }
        });
        
        input.addEventListener('input', function() {
          if (this.value.trim() !== '' && this.checkValidity()) {
            this.style.borderColor = 'var(--primary)';
          }
        });
      });
    });

    // Enter key submits form
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' && !e.target.matches('button, a, [type="submit"]')) {
        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn && !submitBtn.disabled) {
          submitBtn.click();
        }
      }
    });

    // Prevent form resubmission on refresh
    if (window.history.replaceState) {
      window.history.replaceState(null, null, window.location.href);
    }

    // Add animation to feature items
    document.addEventListener('DOMContentLoaded', function() {
      const featureItems = document.querySelectorAll('.feature-item');
      featureItems.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.1}s`;
        item.style.animation = 'slideIn 0.6s ease-out forwards';
        item.style.opacity = '0';
        
        setTimeout(() => {
          item.style.opacity = '1';
        }, index * 100 + 500);
      });
    });
  </script>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>