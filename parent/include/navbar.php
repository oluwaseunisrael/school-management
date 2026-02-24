<!-- Header -->
<header class="header">
    <div class="flex items-center justify-between px-6 py-4">
        <!-- Left side - Mobile menu toggle and breadcrumb -->
        <div class="flex items-center gap-4">
            <button id="mobileMenuToggle" class="lg:hidden text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-bars text-xl"></i>
                <span class="sr-only">Toggle Menu</span>
            </button>
            
            <div class="hidden md:block">
                <h2 class="text-xl font-bold text-gray-900 dark:text-white">parent Dashboard</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">Welcome back, <?php echo $_SESSION['username'] ?></p>
            </div>
        </div>
        
        <!-- Center - Search -->
        <div class="flex-1 max-w-2xl mx-4">
            <div class="relative">
                <input type="text" placeholder="Search students, teachers, records..." class="search-bar">
                <i class="fas fa-search absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
            </div>
        </div>
        
        <!-- Right side - Actions -->
        <div class="flex items-center gap-4">
            <!-- Dark Mode Toggle -->
            <button id="darkModeToggle" class="w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center transition-colors hover:bg-gray-200 dark:hover:bg-gray-600">
                <i id="sunIcon" class="fas fa-sun text-yellow-500 hidden"></i>
                <i id="moonIcon" class="fas fa-moon text-gray-600 dark:text-gray-300"></i>
            </button>
            
            <!-- Notifications -->
            <div class="relative">
                <button class="w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center transition-colors relative hover:bg-gray-200 dark:hover:bg-gray-600">
                    <i class="fas fa-bell text-gray-600 dark:text-gray-300"></i>
                    <span class="notification-badge">5</span>
                </button>
            </div>
            
           
    </div>
    
    <!-- Tabs -->
    
</header>