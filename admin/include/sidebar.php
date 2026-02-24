<!-- Sidebar -->
<aside class="sidebar">
    <!-- Sidebar Header with Close Button for Mobile -->
    <div class="sidebar-header">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 bg-gradient-to-br from-blue-600 to-blue-500 rounded-xl flex items-center justify-center shadow-lg">
                <!-- Logo image -->
                <img src="../img/logotone.png" alt="Adinoheight Logo" class="w-10 h-10 object-contain">
            </div>
            <div>
                <h1 class="text-xl font-bold text-white">Adinoheightschool</h1>
                <p class="text-xs text-blue-100">Admin Portal</p>
            </div>
        </div>
        <button class="sidebar-close" id="sidebarClose">
            <i class="fas fa-times"></i>
        </button>
    </div>
    
    <!-- Menu -->
    <nav class="py-6">
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">MAIN</h3>
            <div class="space-y-1">
                <a href="index" class="menu-item active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">STUDENT MANAGEMENT</h3>
            <div class="space-y-1">
                <a href="add_student" class="menu-item">
                    <i class="fas fa-user-plus"></i>
                    <span>Add New Student</span>
                </a>
                <a href="student_table" class="menu-item">
                    <i class="fas fa-user-graduate"></i>
                    <span>View Students</span>
                </a>
                <a href="promote" class="menu-item">
                    <i class="fas fa-graduation-cap"></i>
                    <span>Student Promotion</span>
                </a>
                <a href="student_attendance" class="menu-item">
                    <i class="fas fa-calendar-check"></i>
                    <span>Attendance</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">TEACHER MANAGEMENT</h3>
            <div class="space-y-1">
                <a href="add_teacher" class="menu-item">
                    <i class="fas fa-user-plus"></i>
                    <span>Add Teachers</span>
                </a>
                <a href="teachers" class="menu-item">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>View Teachers</span>
                </a>
                <a href="teacher_attendance" class="menu-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Attendance</span>
                </a>
                <a href="admin_leave" class="menu-item">
                    <i class="fas fa-umbrella-beach"></i>
                    <span>Leave</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">PARENT MANAGEMENT</h3>
            <div class="space-y-1">
                <a href="add_parent" class="menu-item">
                    <i class="fas fa-user-plus"></i>
                    <span>Add Parent</span>
                </a>
                <a href="parents" class="menu-item">
                    <i class="fas fa-users"></i>
                    <span>View Parents</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">EXAMINATIONS</h3>
            <div class="space-y-1">
                <a href="terms" class="menu-item">
                    <i class="fas fa-file-alt"></i>
                    <span>Manage Terms</span>
                </a>
                <a href="add_score" class="menu-item">
                    <i class="fas fa-upload"></i>
                    <span>Result Upload</span>
                </a>
                <a href="logo" class="menu-item">
                    <i class="fas fa-image"></i>
                    <span>Upload Logo</span>
                </a>
                <a href="result" class="menu-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Examination Results</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">ACADEMIC</h3>
            <div class="space-y-1">
                <a href="classes" class="menu-item">
                    <i class="fas fa-school"></i>
                    <span>Classes</span>
                </a>
                <a href="subject" class="menu-item">
                    <i class="fas fa-book-open"></i>
                    <span>Subjects</span>
                </a>
                <a href="timetable" class="menu-item">
                    <i class="fas fa-clock"></i>
                    <span>Timetable</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">FINANCE</h3>
            <div class="space-y-1">
                <a href="payment" class="menu-item">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <span>Create Invoice</span>
                </a>
                <a href="view_invoices" class="menu-item">
                    <i class="fas fa-receipt"></i>
                    <span>Invoice</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">CBT</h3>
            <div class="space-y-1">
                <a href="quiz" class="menu-item">
                    <i class="fas fa-laptop-code"></i>
                    <span>Quiz</span>
                </a>
                <a href="release" class="menu-item">
                    <i class="fas fa-chart-line"></i>
                    <span>Result</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">COMMUNICATION</h3>
            <div class="space-y-1">
                <a href="noticeboard" class="menu-item">
                    <i class="fas fa-bullhorn"></i>
                    <span>Noticeboard</span>
                </a>
                <a href="cctv" class="menu-item">
                    <i class="fas fa-video"></i>
                    <span>CCTV</span>
                </a>
                <a href="events" class="menu-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Event</span>
                </a>
                <!-- BLOG LINKS ADDED HERE -->
                <a href="categories" class="menu-item">
                    <i class="fas fa-tags"></i>
                    <span>Blog Categories</span>
                </a>
                <a href="blog" class="menu-item">
                    <i class="fas fa-newspaper"></i>
                    <span>Blog Posts</span>
                </a>
                <a href="blog-edit" class="menu-item">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add Blog Post</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">ADMIN</h3>
            <div class="space-y-1">
                <a href="edit_profile" class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="profile" class="menu-item">
                    <i class="fas fa-user"></i>
                    <span>My Profile</span>
                </a>
                <a href="logout" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </nav>

</aside>

<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>