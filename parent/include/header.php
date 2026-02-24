
<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);




// Check if user is logged in and is a parent
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_type'] !== 'parent') {
    // Redirect to correct dashboards
    if (isset($_SESSION['user_type'])) {
        if ($_SESSION['user_type'] === 'student') {
            header('Location: ../student/index.php');
        } elseif ($_SESSION['user_type'] === 'teacher') {
            header('Location: ../teacher/index.php');
        }
    }
    exit();
}

// Session timeout (30 minutes)
$inactive = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $inactive)) {
    session_unset();
    session_destroy();
    header('Location: ../index.php?error=timeout');
    exit();
}
$_SESSION['last_activity'] = time();

// Regenerate session ID every 30 minutes
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
} elseif (time() - $_SESSION['created'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// Set parent variables
$user_type = $_SESSION['user_type'];
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$full_name = $_SESSION['full_name'];

// Include database connection
include '../config/conn.php';

// Fetch parent info securely
$query = "SELECT id, fullname, username, email, gender, birth, address, contact, picture 
          FROM parents 
          WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    session_unset();
    session_destroy();
    header('Location: ../index.php');
    exit();
}

$parent = $result->fetch_assoc();
$stmt->close();

// Optional logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adinoheight School -parent Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
   <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap');
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            min-height: 100vh;
            transition: background 0.3s ease;
        }
        
        .dashboard-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            grid-template-rows: auto 1fr auto;
            grid-template-areas:
                "sidebar header"
                "sidebar main"
                "sidebar footer";
            min-height: 100vh;
        }
        
        /* Enhanced Mobile Sidebar Styles */
        @media (max-width: 1024px) {
            .dashboard-container {
                grid-template-columns: 1fr;
                grid-template-areas:
                    "header"
                    "main"
                    "footer";
            }
            
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                left: 0;
                top: 0;
                z-index: 1000;
                height: 100%;
                width: 280px;
                transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
              
                overflow-y: auto;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .sidebar-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 24px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }
            
            .sidebar-close {
                display: flex;
                align-items: center;
                justify-content: center;
                background: rgba(255, 255, 255, 0.1);
                border: none;
                color: white;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            .sidebar-close:hover {
                background: rgba(255, 255, 255, 0.2);
            }
            
            .overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                backdrop-filter: blur(2px);
                z-index: 999;
                animation: fadeIn 0.3s ease;
            }
            
            .overlay.active {
                display: block;
            }
            
            /* Mobile menu toggle animation */
            #mobileMenuToggle i {
                transition: transform 0.3s ease;
            }
            
            .menu-toggled #mobileMenuToggle i {
                transform: rotate(90deg);
            }
        }
        
        /* Desktop sidebar */
        @media (min-width: 1025px) {
            .sidebar-header {
                padding: 24px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }
            
            .sidebar-close {
                display: none !important;
            }
        }
        
        /* Sidebar scrollbar styling */
        .sidebar::-webkit-scrollbar {
            width: 4px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 4px;
        }
        
        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.4);
        }
        
        /* Smooth transitions */
        .sidebar, .overlay, .dashboard-container {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Prevent body scroll when sidebar is open */
        body.sidebar-open {
            overflow: hidden;
            position: fixed;
            width: 100%;
            height: 100%;
        }
        
        /* Animation for overlay */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Enhanced menu item hover effects */
        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            color: #dbeafe;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            margin: 4px 16px;
            border-radius: 8px;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }
        
        .menu-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }
        
        .menu-item:hover::before {
            left: 100%;
        }
        
        .menu-item:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border-left-color: #fbbf24;
            transform: translateX(4px);
        }
        
        .menu-item.active {
            background: rgba(251, 191, 36, 0.2);
            color: white;
            border-left-color: #fbbf24;
           
        }
        
        /* Sidebar Styles */
        .sidebar {
            grid-area: sidebar;
            background: linear-gradient(180deg, #1d4ed8 0%, #1e40af 100%);
            color: white;
        }
        
        .header {
            grid-area: header;
            background: white;
            
            position: sticky;
            top: 0;
            z-index: 50;
        }
           .search-bar {
        padding: 0.5rem !important;
        font-size: 0.875rem !important;
    }
    html {
        font-size: 14px !important;
    }
    
 
    
    .dashboard-card {
        padding: 1rem !important;
    }
    
    .btn-primary, .btn-secondary {
        padding: 0.5rem 0.75rem !important;
        font-size: 0.875rem !important;
    }
    
    .search-bar {
        padding: 0.5rem !important;
        font-size: 0.875rem !important;
    }
    

}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

.modal.active {
    display: flex;
}

.modal-content {
    background-color: white;
    border-radius: 0.75rem;
    max-height: 90vh;
    overflow-y: auto;
    width: 100%;
    max-width: 800px;
}

.dark .modal-content {
    background-color: #1f2937;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #e5e7eb;
}

.dark .modal-header {
    border-bottom-color: #374151;
}

.modal-body {
    padding: 1.5rem;
}

/* Badge styles */
.badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.025em;
}

.badge-info {
    background-color: #dbeafe;
    color: #1e40af;
}

.dark .badge-info {
    background-color: #1e40af;
    color: #dbeafe;
}

/* Button styles */
.btn-primary {
    background-color: #3b82f6;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
}

.btn-primary:hover {
    background-color: #2563eb;
}

.btn-secondary {
    background-color: #6b7280;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 0.375rem;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
}

.btn-secondary:hover {
    background-color: #4b5563;
}

.search-bar {
    padding: 0.5rem 0.75rem;
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
    background-color: white;
    width: 100%;
}

.dark .search-bar {
    background-color: #374151;
    border-color: #4b5563;
    color: white;
}

.dashboard-card {
    background-color: white;
    border-radius: 0.5rem;
    padding: 1.5rem;
    
}

.dark .dashboard-card {
    background-color: #374151;
}

.tab-button {
    padding: 0.75rem 1.5rem;
    border: none;
    background-color: #e5e7eb;
    color: #374151;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    border-radius: 0.5rem 0.5rem 0 0;
    margin-right: 0.25rem;
}

.tab-button.active {
    background-color: #3b82f6;
    color: white;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

#attendanceContainer > div {
    animation: fadeIn 0.5s ease-out;
}

.calendar-day {
    min-height: 100px;
    border: 1px solid #e5e7eb;
    border-radius: 0.375rem;
    padding: 0.5rem;
    transition: all 0.2s ease;
    cursor: pointer;
}

.calendar-day:hover {
    background-color: #f3f4f6;
    transform: scale(1.02);
}

.dark .calendar-day {
    border-color: #4b5563;
}

.dark .calendar-day:hover {
    background-color: #374151;
}
        .main {
            grid-area: main;
            padding: 24px;
            overflow-y: auto;
        }
        
        .footer {
            grid-area: footer;
            background: white;
            border-top: 1px solid #e5e7eb;
        }
        
        /* Card Styles */
        .dashboard-card {
            background: white;
 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        
  
        
        .stat-card {
            position: relative;
            overflow: hidden;
            padding: 24px;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 6px;
            height: 100%;
            background: linear-gradient(to bottom, var(--gradient-start), var(--gradient-end));
        }
        
        .stat-card.students {
            --gradient-start: #1d4ed8;
            --gradient-end: #3b82f6;
        }
        
        .stat-card.teachers {
            --gradient-start: #f59e0b;
            --gradient-end: #fbbf24;
        }
        
        .stat-card.parents {
            --gradient-start: #10b981;
            --gradient-end: #34d399;
        }
        
        .stat-card.classes {
            --gradient-start: #8b5cf6;
            --gradient-end: #a78bfa;
        }
        
        /* Button Styles */
        .btn-primary {
            background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%);
            color: white;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(29, 78, 216, 0.2);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(29, 78, 216, 0.3);
        }
        
        .btn-secondary {
            background: rgba(29, 78, 216, 0.1);
            color: #1d4ed8;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        
        .btn-secondary:hover {
            background: rgba(29, 78, 216, 0.2);
        }
        
        /* Badge Styles */
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .badge-success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
        }
        
        .badge-warning {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            color: #92400e;
        }
        
        .badge-info {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #1e40af;
        }
        
        .badge-danger {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
        }
        
        .menu-item i {
            width: 20px;
            text-align: center;
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        /* Header Styles */
     .search-bar {
    padding: 0.5rem 0.75rem;
    border: 1px solid #d1d5db;
    border-radius: 0.375rem;
    background-color: white;
    width: 100%;
}

.dark .search-bar {
    background-color: #374151;
    border-color: #4b5563;
    color: white;
}
        .search-bar {
        padding: 0.5rem !important;
        font-size: 0.875rem !important;
    }
       
        /* Notification Styles */
        .notification-badge {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 20px;
            height: 20px;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            font-size: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: #f9fafb;
            padding: 16px;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .data-table td {
            padding: 16px;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .data-table tr:hover {
            background: #f9fafb;
        }
        
        /* Dark Mode Styles */
        .dark .dashboard-card {
            background: #1f2937;
            border-color: #374151;
        }
        
        .dark .header {
            background: #111827;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.2);
        }
        
        .dark .main {
            background: #0f172a;
        }
        
        .dark .footer {
            background: #111827;
            border-color: #374151;
        }
        
        .dark .search-bar {
            background: #374151;
            color: white;
        }
        
        .dark .data-table th {
            background: #1f2937;
            color: #d1d5db;
            border-color: #374151;
        }
        
        .dark .data-table td {
            border-color: #374151;
        }
        
        .dark .data-table tr:hover {
            background: #1f2937;
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        .dark ::-webkit-scrollbar-track {
            background: #1f2937;
        }
        
        .dark ::-webkit-scrollbar-thumb {
            background: #4b5563;
        }
        
        .dark ::-webkit-scrollbar-thumb:hover {
            background: #6b7280;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .main {
                padding: 16px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .btn-primary, .btn-secondary {
                padding: 10px 16px;
                font-size: 14px;
            }
            
            .search-bar {
                max-width: 300px;
            }
        }
        
        @media (max-width: 640px) {
            .stat-cards {
                grid-template-columns: 1fr !important;
            }
            
            .search-bar {
                max-width: 200px;
            }
            
            .header-buttons {
                flex-wrap: wrap;
                gap: 8px;
            }
        }
        
        @media (max-width: 480px) {
            .search-bar {
                max-width: 150px;
            }
            
            .header-actions {
                gap: 12px;
            }
        }
        
        /* Loading Animation */
        .loading-shimmer {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        
        /* Tab Styles */
        .tab-container {
            border-bottom: 2px solid #e5e7eb;
        }
        
        .tab-button {
            padding: 12px 24px;
            font-weight: 600;
            color: #6b7280;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
            white-space: nowrap;
        }
        
        .tab-button:hover {
            color: #374151;
        }
        
        .tab-button.active {
            color: #1d4ed8;
            border-bottom-color: #1d4ed8;
        }
        
        .dark .tab-container {
            border-color: #374151;
        }
        
        .dark .tab-button {
            color: #9ca3af;
        }
        
        .dark .tab-button:hover {
            color: #d1d5db;
        }
        
        .dark .tab-button.active {
            color: #3b82f6;
        }
        
        /* School-specific colors */
        .bg-school-blue {
            background-color: #1d4ed8;
        }
        
        .text-school-blue {
            color: #1d4ed8;
        }
        
        .border-school-blue {
            border-color: #1d4ed8;
        }
    </style>
</head>
<body class="dark:bg-gray-900">
    <div class="dashboard-container">
        <!-- Overlay for mobile sidebar -->
        <div class="overlay" id="sidebarOverlay"></div>
        <?php include"include/sidebar.php"?>
         <?php include"include/navbar.php"?>