<?php
// navbar.php - Reusable navigation bar

// Ensure session is started for auth functions
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'auth.php'; // Include auth functions

$current_role = getUserRole();
?>
<nav class="bg-white shadow-md px-6 fixed w-full z-10 h-[100px]">
    <div class="container flex justify-between items-center h-full">
        <div class="flex items-center space-x-6">
            <a href="index.php" class="flex items-center">
                <img src="./ff-logo.png" alt="Faith Fusion Logo" class="logo h-[100px] w-[200px] transition-transform duration-300 hover:scale-105">
            </a>
            <?php if ($current_role): // Only show these links if logged in ?>
            <?php if ($current_role === 'child' || $current_role === 'parent' || $current_role === 'admin'): ?>
            <a href="dashboard.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Dashboard</a>
            <?php endif; ?>
            <?php if ($current_role === 'child' || $current_role === 'admin'): ?>
            <a href="child_lessons.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Lessons</a>
            <a href="child_games.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Games</a>
            <a href="child_prophet_stories.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Prophet Stories</a>
            <a href="child_avatar.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Avatar</a>
            <?php endif; ?>
            <?php if ($current_role === 'parent'): ?>
            <a href="parent_dashboard.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">My Children</a>
            <a href="parent_forum.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Community Forum</a>
            <?php endif; ?>
            <?php if ($current_role === 'admin'): ?>
            <a href="admin_users.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Manage Users</a>
            <a href="admin_forum.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Manage Forum</a>
            <a href="admin_lessons.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Manage Lessons</a>
            <a href="admin_prophet_stories.php" class="nav-link text-lg font-semibold text-gray-700 hover:text-teal-600 transition duration-300">Manage Stories</a>
            <?php endif; ?>
            <?php endif; ?>
        </div>

        <div id="nav-links" class="flex space-x-6 nav-links-container items-center">
            <?php if ($current_role): // Only show logout button if logged in ?>
            <button id="logout-btn-nav" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-full shadow-lg transition duration-300">Logout</button>
            <?php else: // Show signup/signin button if not logged in ?>
            <a href="#login">
                <button type="button" style="color: white; background-color: teal; border-radius: 10px; height: 60px; width: 120px;">Signup / Signin</button>
            </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
// JavaScript for logout button in navbar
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
                    App.showMessage('Logout Failed', data.message);
                }
            } catch (error) {
                console.error('Error during logout:', error);
                App.showMessage('Error', 'An error occurred during logout.');
            }
        });
    }
});
</script>

</html>