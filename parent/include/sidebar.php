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
                <p class="text-xs text-blue-100">Parent Portal</p>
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
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">ACADEMICS</h3>
            <div class="space-y-1">
                <a href="view_attendance" class="menu-item">
                    <i class="fas fa-user-check"></i>
                    <span>Child Attendance</span>
                </a>
                <a href="result" class="menu-item">
                    <i class="fas fa-graduation-cap"></i>
                    <span>Report Card</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">SCHOOL INFORMATION</h3>
            <div class="space-y-1">
                <a href="teacher" class="menu-item">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Teachers</span>
                </a>
                <a href="notices" class="menu-item">
                    <i class="fas fa-bullhorn"></i>
                    <span>School Notices</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">FINANCE</h3>
            <div class="space-y-1">
                <a href="view_fees" class="menu-item">
                    <i class="fas fa-wallet"></i>
                    <span>Fee Payment</span>
                </a>
            </div>
        </div>
        
        <div class="mb-6">
            <h3 class="text-xs font-semibold text-blue-200 uppercase tracking-wider px-6 mb-4">ACCOUNT</h3>
            <div class="space-y-1">
                <a href="profile.php" class="menu-item">
                    <i class="fas fa-user"></i>
                    <span>My Profile</span>
                </a>
                <a href="edit_profile.php" class="menu-item">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="logout.php" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </nav>
</aside>

<!-- Overlay for mobile -->