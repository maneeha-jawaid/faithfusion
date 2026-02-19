<?php
// child_prophet_stories.php - Child's prophet stories page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only child or admin users can access this page
if (!isLoggedIn() || (getUserRole() !== 'child' && getUserRole() !== 'admin')) {
    header("Location: index.php");
    exit();
}

$userId = getUserId();

// Fetch all prophet stories, including video_url
$stories = [];
$stmt = $conn->prepare("SELECT id, title, description, image_url, video_url FROM prophet_stories ORDER BY id ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $stories[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prophet Stories - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhai+2:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body class="bg-gradient-to-br from-teal-50 to-amber-50 min-h-screen flex flex-col">

    <?php include 'navbar.php'; ?>

    <main class="flex-grow main-content p-6 flex flex-col items-center">
        <div class="w-full max-w-7xl mx-auto">
            <div class="page-header text-center mb-12">
                <h1 class="text-5xl font-extrabold text-teal-800 mb-20 drop-shadow-md">Prophet Stories</h1>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">Watch and learn about the lives of the Prophets (peace be upon them) with these engaging videos.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (empty($stories)) : ?>
                    <div class="col-span-full text-center py-20">
                        <p class="text-xl text-gray-500">No stories available yet. Please check back later!</p>
                    </div>
                <?php else : ?>
                    <?php foreach ($stories as $story) : ?>
                        <div class="story-card bg-white rounded-3xl shadow-xl overflow-hidden transition-all duration-300 hover:scale-105 hover:shadow-2xl">
                            <div class="relative w-full h-48 sm:h-56 overflow-hidden">
                                <img src="<?= htmlspecialchars($story['image_url']) ?>" onerror="this.onerror=null;this.src='https://placehold.co/600x400/20c997/ffffff?text=Video+Thumbnail';" alt="<?= htmlspecialchars($story['title']) ?> thumbnail" class="w-full h-full object-cover transition-transform duration-500 hover:scale-110">
                            </div>
                            <div class="p-6">
                                <h2 class="text-2xl font-bold text-teal-700 mb-2"><?= htmlspecialchars($story['title']) ?></h2>
                                <p class="text-gray-600 mb-4 line-clamp-3"><?= nl2br(htmlspecialchars($story['description'])) ?></p>
                                <div class="text-center">
                                    <!-- Styled "Watch Now" button with green colors -->
                                    <button class="watch-now-btn bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold py-3 px-8 rounded-full shadow-lg transform transition-all duration-300 hover:scale-105" data-video-url="<?= htmlspecialchars($story['video_url']) ?>">
                                        <i class="fas fa-play-circle mr-2"></i> Watch Now
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    

    <!-- Modal for Video Player -->
    <div id="video-player-modal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center hidden z-50">
        <div class="bg-gray-800 p-4 rounded-xl shadow-2xl max-w-4xl w-full mx-4">
            <div class="flex justify-end mb-2">
                <button id="close-video-player" class="text-gray-400 hover:text-white text-3xl transition-colors duration-200">&times;</button>
            </div>
            <div class="relative" style="padding-top: 56.25%;">
                <video id="story-video-player" class="absolute top-0 left-0 w-full h-full rounded-lg" controls playsinline></video>
            </div>
        </div>
    </div>

    <!-- Reusable Message Box -->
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
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const videoModal = document.getElementById('video-player-modal');
        const videoPlayer = document.getElementById('story-video-player');
        const closeVideoBtn = document.getElementById('close-video-player');
        const watchNowBtns = document.querySelectorAll('.watch-now-btn');

        // Handle "Watch Now" button clicks
        watchNowBtns.forEach(button => {
            button.addEventListener('click', (e) => {
                const videoUrl = e.currentTarget.dataset.videoUrl;
                if (videoUrl) {
                    videoPlayer.src = videoUrl;
                    videoModal.classList.remove('hidden');
                    videoPlayer.play();
                } else {
                    App.showMessage('Error', 'Video not found. Please contact the administrator.');
                }
            });
        });

        // Handle "Go Back" button click
        closeVideoBtn.addEventListener('click', () => {
            videoModal.classList.add('hidden');
            videoPlayer.pause();
            videoPlayer.currentTime = 0; // Reset video to the beginning
        });
    });
    </script>
</body>

</html>
