<?php
// admin_sidebar.php - Admin sidebar navigation
require_once 'auth.php'; // Make sure auth is included to get user info

$current_role = getUserRole();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="fixed top-0 left-0 h-full w-[250px] bg-gray-800 text-white p-6 flex flex-col z-50 shadow-lg">
    <div class="flex items-center mb-8">
        <div class="flex-shrink-0 mr-4">
            <img src="./ff-logo.png" alt="Faith Fusion Logo" class="w-12 h-12 rounded-full">
        </div>
        <div class="text-2xl font-bold">Admin Portal</div>
    </div>

    <nav class="flex-1">
        <ul class="space-y-2">
            <li>
                <a href="admin_dashboard.php" class="flex items-center p-3 rounded-lg transition duration-200 hover:bg-gray-700 <?php echo ($current_page == 'admin_dashboard.php') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-home mr-3"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="admin_users.php" class="flex items-center p-3 rounded-lg transition duration-200 hover:bg-gray-700 <?php echo ($current_page == 'admin_users.php') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-users mr-3"></i> Manage Users
                </a>
            </li>
            <li>
                <a href="admin_lessons.php" class="flex items-center p-3 rounded-lg transition duration-200 hover:bg-gray-700 <?php echo ($current_page == 'admin_lessons.php') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-book-open mr-3"></i> Manage Lessons
                </a>
            </li>
            <li>
                <a href="admin_quizzes.php" class="flex items-center p-3 rounded-lg transition duration-200 hover:bg-gray-700 <?php echo ($current_page == 'admin_quizzes.php') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-question-circle mr-3"></i> Manage Quizzes
                </a>
            </li>
            <li>
                <a href="admin_prophet_stories.php" class="flex items-center p-3 rounded-lg transition duration-200 hover:bg-gray-700 <?php echo ($current_page == 'admin_prophet_stories.php') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-quran mr-3"></i> Prophet Stories
                </a>
            </li>
            <li>
                <a href="admin_forum.php" class="flex items-center p-3 rounded-lg transition duration-200 hover:bg-gray-700 <?php echo ($current_page == 'admin_forum.php') ? 'bg-gray-700' : ''; ?>">
                    <i class="fas fa-comments mr-3"></i> Forum Posts
                </a>
            </li>
        </ul>
    </nav>
    <div class="mt-8">
        <button id="logout-btn-nav" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-lg shadow-lg transition duration-300">
            <i class="fas fa-sign-out-alt mr-2"></i> Logout
        </button>
    </div>
</aside>
<script>
    // JavaScript for logout button in sidebar
    document.addEventListener('DOMContentLoaded', () => {
        const logoutBtnNav = document.getElementById('logout-btn-nav');
        if (logoutBtnNav) {
            logoutBtnNav.addEventListener('click', async () => {
                try {
                    const response = await fetch('auth.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=logout'
                    });
                    const data = await response.json();
                    if (data.success) {
                        window.location.href = 'index.php'; // Redirect to home page after logout
                    } else {
                        // Use the custom message box instead of alert
                        App.showMessage('Logout Failed', 'An error occurred during logout.', 'error');
                    }
                } catch (error) {
                    console.error('Error during logout:', error);
                    // Use the custom message box instead of alert
                    App.showMessage('Error', 'An error occurred during logout.', 'error');
                }
            });
        }
    });
</script>
