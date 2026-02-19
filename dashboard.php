<?php
// dashboard.php - Child's dashboard page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only child or admin users can access this page
if (!isLoggedIn() || (getUserRole() !== 'child' && getUserRole() !== 'admin')) {
    header("Location: index.php");
    exit();
}

$userId = getUserId();
$userAvatar = getUserAvatar();

// Fetch user data
$stmt = $conn->prepare("SELECT username, role, lessons_completed, quizzes_passed, points FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Calculate total lessons and quizzes available
$totalLessons = 0;
$stmt = $conn->prepare("SELECT COUNT(*) FROM lessons");
$stmt->execute();
$stmt->bind_result($totalLessons);
$stmt->fetch();
$stmt->close();

$totalQuizzes = 0;
$stmt = $conn->prepare("SELECT COUNT(*) FROM quizzes");
$stmt->execute();
$stmt->bind_result($totalQuizzes);
$stmt->fetch();
$stmt->close();

// Calculate progress percentages
$lessonProgress = ($totalLessons > 0) ? round(($user['lessons_completed'] / $totalLessons) * 100) : 0;
$quizProgress = ($totalQuizzes > 0) ? round(($user['quizzes_passed'] / $totalQuizzes) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhai+2:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body class="bg-gradient-to-br from-teal-50 to-amber-50 min-h-screen flex flex-col">

    <?php include 'navbar.php'; ?>

    <main class="flex-grow main-content p-6 flex flex-col items-center justify-center">
        <div class="w-full max-w-7xl mt-20 mx-auto">
            <!-- User Info and Welcome Section -->
            <div class="bg-white rounded-3xl shadow-xl p-8 mb-8 flex flex-col md:flex-row items-center space-y-4 md:space-y-0 md:space-x-8">
                <div class="flex-shrink-0">
                    <img src="<?php echo htmlspecialchars($userAvatar); ?>" alt="User Avatar" class="w-32 h-32 rounded-full border-4 border-amber-400 object-cover shadow-lg">
                </div>
                <div class="flex-grow text-center md:text-left">
                    <h1 class="text-4xl font-bold text-gray-800">Welcome, <?php echo htmlspecialchars($user['username']); ?>!</h1>
                    <p class="text-lg text-gray-600 mt-2">Your journey to knowledge and faith continues. Keep up the great work!</p>
                    <div class="mt-4">
                        <span class="inline-block bg-teal-200 text-teal-800 text-lg font-semibold px-4 py-2 rounded-full shadow-md">
                            <i class="fas fa-star mr-2"></i> Your Points: <?php echo $user['points']; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Progress and Cards Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Lessons Card -->
                <div class="bg-gradient-to-br from-green-100 to-lime-100 rounded-2xl shadow-lg p-6 flex flex-col items-center justify-center text-center transition-transform transform hover:scale-105 active:scale-95 cursor-pointer game-card">
                    <i class="fas fa-book-open text-5xl text-green-600 mb-4 animate-bounce-slow"></i>
                    <h3 class="text-2xl font-bold text-gray-800">Lessons</h3>
                    <p class="text-sm text-gray-600 mt-2">Learn new topics and expand your knowledge!</p>
                    <div class="mt-4 w-full">
                        <div class="w-full bg-gray-200 rounded-full h-2.5">
                            <div class="bg-green-600 h-2.5 rounded-full" style="width: <?php echo $lessonProgress; ?>%;"></div>
                        </div>
                        <p class="text-sm font-semibold text-gray-600 mt-1"><?php echo $user['lessons_completed']; ?>/<?php echo $totalLessons; ?> Lessons Completed</p>
                    </div>
                    <a href="child_lessons.php" class="mt-4 w-full bg-green-500 text-white py-2 px-4 rounded-full font-semibold hover:bg-green-600 transition duration-300">Start Learning</a>
                </div>

                <!-- Quizzes Card -->
                <div class="bg-gradient-to-br from-purple-100 to-indigo-100 rounded-2xl shadow-lg p-6 flex flex-col items-center justify-center text-center transition-transform transform hover:scale-105 active:scale-95 cursor-pointer game-card">
                    <i class="fas fa-question-circle text-5xl text-purple-600 mb-4 animate-bounce-slow"></i>
                    <h3 class="text-2xl font-bold text-gray-800">Quizzes</h3>
                    <p class="text-sm text-gray-600 mt-2">Test your knowledge with fun quizzes!</p>
                    <div class="mt-4 w-full">
                        <div class="w-full bg-gray-200 rounded-full h-2.5">
                            <div class="bg-purple-600 h-2.5 rounded-full" style="width: <?php echo $quizProgress; ?>%;"></div>
                        </div>
                        <p class="text-sm font-semibold text-gray-600 mt-1"><?php echo $user['quizzes_passed']; ?>/<?php echo $totalQuizzes; ?> Quizzes Passed</p>
                    </div>
                </div>

                <!-- Games Card -->
                <a href="child_games.php" class="game-card block bg-gradient-to-br from-blue-100 to-cyan-100 rounded-2xl shadow-lg p-6 flex flex-col items-center justify-center text-center transition-transform transform hover:scale-105 active:scale-95">
                    <i class="fas fa-gamepad text-5xl text-blue-600 mb-4 animate-bounce-slow"></i>
                    <h3 class="text-2xl font-bold text-gray-800">Games</h3>
                    <p class="text-sm text-gray-600 mt-2">Play and learn at the same time!</p>
                    <button class="mt-4 w-full bg-blue-500 text-white py-2 px-4 rounded-full font-semibold hover:bg-blue-600 transition duration-300">Play Games</button>
                </a>

                <!-- Stories Card -->
                <a href="child_prophet_stories.php" class="game-card block bg-gradient-to-br from-amber-100 to-orange-100 rounded-2xl shadow-lg p-6 flex flex-col items-center justify-center text-center transition-transform transform hover:scale-105 active:scale-95">
                    <i class="fas fa-mosque text-5xl text-orange-600 mb-4 animate-bounce-slow"></i>
                    <h3 class="text-2xl font-bold text-gray-800">Prophet Stories</h3>
                    <p class="text-sm text-gray-600 mt-2">Discover stories of the Prophets.</p>
                    <button class="mt-4 w-full bg-amber-500 text-white py-2 px-4 rounded-full font-semibold hover:bg-amber-600 transition duration-300">Read Stories</button>
                </a>

                <!-- Forum Card -->
                <a href="parent_forum.php" class="game-card block bg-gradient-to-br from-pink-100 to-red-100 rounded-2xl shadow-lg p-6 flex flex-col items-center justify-center text-center transition-transform transform hover:scale-105 active:scale-95">
                    <i class="fas fa-comments text-5xl text-red-600 mb-4 animate-bounce-slow"></i>
                    <h3 class="text-2xl font-bold text-gray-800">Community Forum</h3>
                    <p class="text-sm text-gray-600 mt-2">Connect with other users!</p>
                    <button class="mt-4 w-full bg-red-500 text-white py-2 px-4 rounded-full font-semibold hover:bg-red-600 transition duration-300">Join Forum</button>
                </a>
                
                 <!-- Avatar Card -->
                <a href="child_avatar.php" class="game-card block bg-gradient-to-br from-teal-100 to-cyan-100 rounded-2xl shadow-lg p-6 flex flex-col items-center justify-center text-center transition-transform transform hover:scale-105 active:scale-95">
                    <i class="fas fa-user-circle text-5xl text-teal-600 mb-4 animate-bounce-slow"></i>
                    <h3 class="text-2xl font-bold text-gray-800">Customize Avatar</h3>
                    <p class="text-sm text-gray-600 mt-2">Change your profile picture!</p>
                    <button class="mt-4 w-full bg-teal-500 text-white py-2 px-4 rounded-full font-semibold hover:bg-teal-600 transition duration-300">Change Avatar</button>
                </a>
            </div>
        </div>
    </main>
    


    <script src="script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            App.showMessage = (title, message, type = 'info', callback = null) => {
                const box = document.getElementById('message-box');
                const titleEl = document.getElementById('message-box-title');
                const contentEl = document.getElementById('message-box-content');
                const okBtn = document.getElementById('message-box-ok');
                const cancelBtn = document.getElementById('message-box-cancel');

                cancelBtn.classList.add('hidden');
                okBtn.innerText = 'OK';
                okBtn.onclick = () => {
                    box.classList.add('hidden');
                    if (callback) callback();
                };

                if (type === 'confirm') {
                    cancelBtn.classList.remove('hidden');
                    okBtn.innerText = 'Yes';
                    cancelBtn.onclick = () => {
                        box.classList.add('hidden');
                    };
                }
                box.classList.remove('hidden');
            };

            // Tailwind CSS animation for card icons
            // This is a simple animation applied via CSS classes
            const style = document.createElement('style');
            style.innerHTML = `
            @keyframes bounce-slow {
                0%, 100% {
                    transform: translateY(-5%);
                    animation-timing-function: cubic-bezier(0.8, 0, 1, 1);
                }
                50% {
                    transform: translateY(0);
                    animation-timing-function: cubic-bezier(0, 0, 0.2, 1);
                }
            }
            .animate-bounce-slow {
                animation: bounce-slow 3s infinite;
            }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>

</html>
