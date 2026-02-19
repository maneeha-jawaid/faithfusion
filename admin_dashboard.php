<?php
// admin_dashboard.php - Main admin dashboard with overview
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only admin users can access this page
if (!isLoggedIn() || getUserRole() !== 'admin') {
    header("Location: index.php");
    exit();
}

$adminId = getUserId();

// Fetch key metrics
$totalUsers = $conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$pendingAdmins = $conn->query("SELECT COUNT(*) FROM admin_approvals WHERE status = 'pending'")->fetch_row()[0];
$totalLessons = $conn->query("SELECT COUNT(*) FROM lessons")->fetch_row()[0];
$totalQuizzes = $conn->query("SELECT COUNT(*) FROM quizzes")->fetch_row()[0];
$totalStories = $conn->query("SELECT COUNT(*) FROM prophet_stories")->fetch_row()[0];
$pendingForumPosts = $conn->query("SELECT COUNT(*) FROM forum_posts WHERE status = 'pending'")->fetch_row()[0];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-100 font-sans flex">

    <?php include 'admin_sidebar.php'; ?>

    <div id="main-content" class="flex-1 p-8 ml-[250px]">
        <h1 class="text-4xl font-bold text-gray-800 mb-6">Admin Dashboard</h1>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <!-- Total Users Card -->
            <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4">
                <div class="p-4 bg-blue-100 text-blue-600 rounded-full">
                    <i class="fas fa-users text-2xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Total Users</p>
                    <h2 class="text-3xl font-bold text-gray-900"><?php echo $totalUsers; ?></h2>
                </div>
            </div>

            <!-- Pending Admins Card -->
            <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4">
                <div class="p-4 bg-yellow-100 text-yellow-600 rounded-full">
                    <i class="fas fa-user-clock text-2xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Pending Admins</p>
                    <h2 class="text-3xl font-bold text-gray-900"><?php echo $pendingAdmins; ?></h2>
                </div>
            </div>

            <!-- Pending Forum Posts Card -->
            <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4">
                <div class="p-4 bg-purple-100 text-purple-600 rounded-full">
                    <i class="fas fa-comments text-2xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Pending Forum Posts</p>
                    <h2 class="text-3xl font-bold text-gray-900"><?php echo $pendingForumPosts; ?></h2>
                </div>
            </div>

            <!-- Total Lessons Card -->
            <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4">
                <div class="p-4 bg-green-100 text-green-600 rounded-full">
                    <i class="fas fa-book-open text-2xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Total Lessons</p>
                    <h2 class="text-3xl font-bold text-gray-900"><?php echo $totalLessons; ?></h2>
                </div>
            </div>

            <!-- Total Quizzes Card -->
            <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4">
                <div class="p-4 bg-red-100 text-red-600 rounded-full">
                    <i class="fas fa-question text-2xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Total Quizzes</p>
                    <h2 class="text-3xl font-bold text-gray-900"><?php echo $totalQuizzes; ?></h2>
                </div>
            </div>
            
            <!-- Total Stories Card -->
            <div class="bg-white p-6 rounded-xl shadow-md flex items-center space-x-4">
                <div class="p-4 bg-teal-100 text-teal-600 rounded-full">
                    <i class="fas fa-quran text-2xl"></i>
                </div>
                <div>
                    <p class="text-gray-500">Prophet Stories</p>
                    <h2 class="text-3xl font-bold text-gray-900"><?php echo $totalStories; ?></h2>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-md">
            <h3 class="text-2xl font-bold text-gray-800 mb-4">Quick Actions</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                <a href="admin_lessons.php" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 px-6 rounded-lg text-center transition duration-300">
                    <i class="fas fa-plus-circle mr-2"></i> Add New Lesson
                </a>
                <a href="admin_quizzes.php" class="bg-green-500 hover:bg-green-600 text-white font-bold py-3 px-6 rounded-lg text-center transition duration-300">
                    <i class="fas fa-plus-circle mr-2"></i> Add New Quiz
                </a>
                <a href="admin_prophet_stories.php" class="bg-purple-500 hover:bg-purple-600 text-white font-bold py-3 px-6 rounded-lg text-center transition duration-300">
                    <i class="fas fa-plus-circle mr-2"></i> Add New Story
                </a>
            </div>
        </div>
    </div>

    <!-- Message Box for alerts/confirmations -->
    <div id="message-box" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center hidden z-50">
        <div class="bg-white p-8 rounded-lg shadow-xl text-center max-w-sm w-full">
            <h3 id="message-box-title" class="text-2xl font-bold text-gray-800 mb-4"></h3>
            <p id="message-box-content" class="text-gray-700 mb-6"></p>
            <div id="message-box-actions" class="flex justify-center space-x-4">
                <button id="message-box-ok" class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300">OK</button>
                <button id="message-box-cancel" class="bg-gray-400 hover:bg-gray-500 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300 hidden">Cancel</button>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
</body>
</html>
