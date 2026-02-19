<?php
// admin_forum.php - Admin's forum management page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only admin users can access this page
if (!isLoggedIn() || getUserRole() !== 'admin') {
    header("Location: index.php");
    exit();
}

$adminId = getUserId();

// Handle AJAX requests for forum post management
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'approve_post') {
        $postId = $_POST['post_id'] ?? 0;
        $stmt = $conn->prepare("UPDATE forum_posts SET status = 'approved' WHERE id = ?");
        $stmt->bind_param("i", $postId);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Post approved successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to approve post: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    } elseif ($_POST['action'] === 'delete_post') {
        $postId = $_POST['post_id'] ?? 0;
        $stmt = $conn->prepare("DELETE FROM forum_posts WHERE id = ?");
        $stmt->bind_param("i", $postId);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Post deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete post: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    }
}

// --- Fetch all forum posts for display ---

// Fetch pending forum posts
$pendingPosts = [];
$stmt = $conn->prepare("
    SELECT fp.id, fp.post_content, fp.created_at, u.username, u.avatar_url
    FROM forum_posts fp
    JOIN users u ON fp.user_id = u.id
    WHERE fp.status = 'pending'
    ORDER BY fp.created_at DESC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pendingPosts[] = $row;
}
$stmt->close();

// Fetch approved forum posts
$approvedPosts = [];
$stmt = $conn->prepare("
    SELECT fp.id, fp.post_content, fp.created_at, u.username, u.avatar_url
    FROM forum_posts fp
    JOIN users u ON fp.user_id = u.id
    WHERE fp.status = 'approved'
    ORDER BY fp.created_at DESC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $approvedPosts[] = $row;
}
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Forum Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-100 font-sans flex antialiased">

    <?php include 'admin_sidebar.php'; ?>

    <div class="flex-grow p-10 md:ml-[250px] transition-all duration-300 pt-[10px]">
        <h2 class="text-4xl font-extrabold text-gray-800 mb-8">Forum Management</h2>

        <!-- Pending Posts Section -->
        <div class="bg-white p-8 rounded-xl shadow-lg mb-8">
            <h3 class="text-2xl font-bold text-gray-700 mb-6 border-b-2 pb-2 border-orange-500">Pending Forum Posts</h3>
            <?php if (empty($pendingPosts)): ?>
                <p class="text-gray-600">No new posts are pending approval.</p>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($pendingPosts as $post): ?>
                        <div class="bg-gray-50 p-6 rounded-lg shadow-sm border-l-4 border-orange-400">
                            <div class="flex items-start space-x-4 mb-4">
                                <img src="<?php echo htmlspecialchars($post['avatar_url']); ?>" onerror="this.onerror=null;this.src='https://placehold.co/150x150/20c997/ffffff?text=Default';" alt="User Avatar" class="w-12 h-12 rounded-full object-cover">
                                <div class="flex-1">
                                    <p class="font-bold text-gray-800"><?php echo htmlspecialchars($post['username']); ?></p>
                                    <p class="text-sm text-gray-500">Posted on: <?php echo date('M j, Y', strtotime($post['created_at'])); ?></p>
                                </div>
                            </div>
                            <div class="prose max-w-none text-gray-700 mb-4">
                                <p><?php echo nl2br(htmlspecialchars($post['post_content'])); ?></p>
                            </div>
                            <div class="flex space-x-2 justify-end">
                                <button class="approve-post-btn bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300" data-post-id="<?php echo htmlspecialchars($post['id']); ?>">Approve</button>
                                <button class="delete-post-btn bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300" data-post-id="<?php echo htmlspecialchars($post['id']); ?>">Delete</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Approved Posts Section -->
        <div class="bg-white p-8 rounded-xl shadow-lg">
            <h3 class="text-2xl font-bold text-gray-700 mb-6 border-b-2 pb-2 border-teal-500">Approved Forum Posts</h3>
            <?php if (empty($approvedPosts)): ?>
                <p class="text-gray-600">There are no approved posts to display yet.</p>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($approvedPosts as $post): ?>
                        <div class="bg-gray-50 p-6 rounded-lg shadow-sm border-l-4 border-teal-400">
                            <div class="flex items-start space-x-4 mb-4">
                                <img src="<?php echo htmlspecialchars($post['avatar_url']); ?>" onerror="this.onerror=null;this.src='https://placehold.co/150x150/20c997/ffffff?text=Default';" alt="User Avatar" class="w-12 h-12 rounded-full object-cover">
                                <div class="flex-1">
                                    <p class="font-bold text-gray-800"><?php echo htmlspecialchars($post['username']); ?></p>
                                    <p class="text-sm text-gray-500">Posted on: <?php echo date('M j, Y', strtotime($post['created_at'])); ?></p>
                                </div>
                            </div>
                            <div class="prose max-w-none text-gray-700 mb-4">
                                <p><?php echo nl2br(htmlspecialchars($post['post_content'])); ?></p>
                            </div>
                            <div class="flex space-x-2 justify-end">
                                <button class="delete-post-btn bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300" data-post-id="<?php echo htmlspecialchars($post['id']); ?>">Delete</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Message Box for alerts/confirmations (kept for global App.showMessage) -->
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

    <script>
        // Global App object for messaging
        const App = {
            showMessage: function(title, message, type = 'info', onConfirm = () => {}) {
                const modal = document.getElementById('message-box');
                document.getElementById('message-box-title').innerText = title;
                document.getElementById('message-box-content').innerText = message;
                const okBtn = document.getElementById('message-box-ok');
                const cancelBtn = document.getElementById('message-box-cancel');

                modal.classList.remove('hidden');

                if (type === 'confirm') {
                    okBtn.innerText = 'Confirm';
                    cancelBtn.classList.remove('hidden');
                    okBtn.onclick = () => {
                        modal.classList.add('hidden');
                        onConfirm();
                    };
                    cancelBtn.onclick = () => {
                        modal.classList.add('hidden');
                    };
                } else {
                    okBtn.innerText = 'OK';
                    cancelBtn.classList.add('hidden');
                    okBtn.onclick = () => {
                        modal.classList.add('hidden');
                        if (type === 'info') onConfirm();
                    };
                }
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.approve-post-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    const postId = e.target.dataset.postId;
                    App.showMessage('Confirm Approval', 'Are you sure you want to approve this forum post?', 'confirm', async () => {
                        try {
                            const response = await fetch('admin_forum.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=approve_post&post_id=${postId}`
                            });
                            const data = await response.json();
                            if (data.success) {
                                App.showMessage('Success', data.message, 'info', () => {
                                    window.location.reload();
                                });
                            } else {
                                App.showMessage('Error', data.message);
                            }
                        } catch (error) {
                            console.error('Error approving post:', error);
                            App.showMessage('Error', 'An error occurred during post approval.');
                        }
                    });
                });
            });
            
            document.querySelectorAll('.delete-post-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    const postId = e.target.dataset.postId;
                    App.showMessage('Confirm Delete', 'Are you sure you want to delete this forum post? This action cannot be undone.', 'confirm', async () => {
                        try {
                            const response = await fetch('admin_forum.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=delete_post&post_id=${postId}`
                            });
                            const data = await response.json();
                            if (data.success) {
                                App.showMessage('Success', data.message, 'info', () => {
                                    window.location.reload();
                                });
                            } else {
                                App.showMessage('Error', data.message);
                            }
                        } catch (error) {
                            console.error('Error deleting post:', error);
                            App.showMessage('Error', 'An error occurred during post deletion.');
                        }
                    });
                });
            });
        });
    </script>
</body>
</html>
