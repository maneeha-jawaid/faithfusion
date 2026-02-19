<?php
// parent_forum.php - Parent's forum page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only parent users can access this page
if (!isLoggedIn() || getUserRole() !== 'parent') {
    header("Location: index.php");
    exit();
}

$userId = getUserId();

// Handle AJAX requests for forum posts
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'submit_post') {
        $postContent = $_POST['post_content'] ?? '';

        if (empty($postContent)) {
            echo json_encode(['success' => false, 'message' => 'Post content cannot be empty.']);
            exit();
        }

        // Insert new forum post (status 'pending' for admin approval)
        $stmt = $conn->prepare("INSERT INTO forum_posts (user_id, post_content, status) VALUES (?, ?, 'pending')");
        $stmt->bind_param("is", $userId, $postContent);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Your post has been submitted for admin review.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to submit post.']);
        }
        $stmt->close();
        exit();
    }
}

// Fetch approved forum posts
$forumPosts = [];
$stmt = $conn->prepare("
    SELECT fp.id, fp.post_content, fp.created_at, u.username
    FROM forum_posts fp
    JOIN users u ON fp.user_id = u.id
    WHERE fp.status = 'approved'
    ORDER BY fp.created_at DESC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $forumPosts[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Forum - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gradient-to-br from-teal-50 to-amber-50 min-h-screen flex flex-col">

    <?php include 'navbar.php'; ?>

    <main class="flex-grow main-content-padding container py-8">
        <h2 class="text-4xl font-extrabold text-blue-800 mb-8 text-center">Parent Forum</h2>
        <div class="bg-white p-8 rounded-2xl shadow-lg">
            <h3 class="text-2xl font-bold text-teal-700 mb-4 flex items-center"><i class="fas fa-comments mr-2 text-teal-500"></i>Share Your Thoughts</h3>
            <textarea id="forum-post-content" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-400 focus:border-transparent transition duration-200 mb-4" rows="4" placeholder="Write your post here..."></textarea>
            <button id="submit-forum-post-btn" class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-3 px-6 rounded-xl shadow-md transition duration-300">Post to Forum</button>
            <p id="forum-post-message" class="mt-4 text-green-500"></p>

            <h3 class="text-2xl font-bold text-teal-700 mt-8 mb-4 flex items-center"><i class="fas fa-list-alt mr-2 text-teal-500"></i>Recent Posts</h3>
            <div id="forum-posts-list" class="forum-posts space-y-4">
                <?php if (empty($forumPosts)): ?>
                    <p class="text-gray-600 text-center">No approved forum posts yet.</p>
                <?php else: ?>
                    <?php foreach ($forumPosts as $post): ?>
                        <div class="bg-gray-50 p-4 rounded-lg shadow-sm">
                            <p class="font-bold text-gray-800"><?php echo htmlspecialchars($post['username']); ?></p>
                            <p class="text-gray-700 text-sm"><?php echo nl2br(htmlspecialchars($post['post_content'])); ?></p>
                            <p class="text-xs text-gray-500 text-right"><?php echo date('F j, Y, g:i a', strtotime($post['created_at'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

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
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const submitForumPostBtn = document.getElementById('submit-forum-post-btn');
            const forumPostContent = document.getElementById('forum-post-content');
            const forumPostMessage = document.getElementById('forum-post-message');

            submitForumPostBtn.addEventListener('click', async () => {
                const content = forumPostContent.value.trim();
                if (!content) {
                    App.showMessage('Error', 'Please write something before posting.');
                    return;
                }

                try {
                    const response = await fetch('parent_forum.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=submit_post&post_content=${encodeURIComponent(content)}`
                    });
                    const data = await response.json();
                    if (data.success) {
                        App.showMessage('Success', data.message, 'info', () => {
                            forumPostContent.value = ''; // Clear textarea
                            window.location.reload(); // Reload to show updated posts (after admin approval)
                        });
                    } else {
                        App.showMessage('Error', data.message);
                    }
                } catch (error) {
                    console.error('Error submitting forum post:', error);
                    App.showMessage('Error', 'An error occurred while submitting your post.');
                }
            });
        });
    </script>
</body>
</html>
