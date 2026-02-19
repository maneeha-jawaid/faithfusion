<?php
// admin_prophet_stories.php - Admin's prophet stories management page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only admin users can access this page
if (!isLoggedIn() || getUserRole() !== 'admin') {
    header("Location: index.php");
    exit();
}

$adminId = getUserId();
$editStory = null;

// Handle AJAX requests for prophet story management
if (isset($_POST['action'])) {
    header('Content-Type: application/json');

    // Helper function to handle file uploads
    function handleFileUpload($file, $targetDir, $allowedExtensions, $maxSize = 100 * 1024 * 1024) { // Max 100MB
        if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Upload error: ' . $file['error']];
        }

        // Check file size
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'message' => 'File is too large. Max size is 100MB.'];
        }

        $fileExtension = strtolower(pathinfo(basename($file['name']), PATHINFO_EXTENSION));
        if (!in_array($fileExtension, $allowedExtensions)) {
            return ['success' => false, 'message' => 'Invalid file type.'];
        }

        // Create directory if it doesn't exist
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $fileName = uniqid() . '.' . $fileExtension;
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            return ['success' => true, 'url' => $targetFile];
        } else {
            return ['success' => false, 'message' => 'Failed to move uploaded file. Check directory permissions.'];
        }
    }

    if ($_POST['action'] === 'add_story' || $_POST['action'] === 'update_story') {
        $storyId = $_POST['story_id'] ?? null;
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $current_image_url = $_POST['current_image_url'] ?? '';
        $current_video_url = $_POST['current_video_url'] ?? '';

        if (empty($title) || empty($description)) {
            echo json_encode(['success' => false, 'message' => 'Story title and description are required.']);
            exit();
        }

        // Initialize file URLs
        $new_image_url = $current_image_url;
        $new_video_url = $current_video_url;

        // Handle image file upload
        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $imageUpload = handleFileUpload($_FILES['image_file'], 'uploads/images/', ['jpg', 'jpeg', 'png', 'gif']);
            if ($imageUpload['success']) {
                $new_image_url = $imageUpload['url'];
            } else {
                echo json_encode(['success' => false, 'message' => 'Image upload failed: ' . $imageUpload['message']]);
                exit();
            }
        }

        // Handle video file upload
        if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            $videoUpload = handleFileUpload($_FILES['video_file'], 'uploads/videos/', ['mp4', 'webm', 'mov']);
            if ($videoUpload['success']) {
                $new_video_url = $videoUpload['url'];
            } else {
                echo json_encode(['success' => false, 'message' => 'Video upload failed: ' . $videoUpload['message']]);
                exit();
            }
        }

        if ($_POST['action'] === 'add_story') {
            $stmt = $conn->prepare("INSERT INTO prophet_stories (title, description, image_url, video_url) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $title, $description, $new_image_url, $new_video_url);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Story added successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add story: ' . $stmt->error]);
            }
            $stmt->close();
        } else { // update_story
            $stmt = $conn->prepare("UPDATE prophet_stories SET title = ?, description = ?, image_url = ?, video_url = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $title, $description, $new_image_url, $new_video_url, $storyId);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Story updated successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update story: ' . $stmt->error]);
            }
            $stmt->close();
        }
        exit();

    } elseif ($_POST['action'] === 'delete_story') {
        $storyId = $_POST['story_id'] ?? 0;

        // Fetch file paths before deleting the record
        $stmt_fetch = $conn->prepare("SELECT image_url, video_url FROM prophet_stories WHERE id = ?");
        $stmt_fetch->bind_param("i", $storyId);
        $stmt_fetch->execute();
        $result = $stmt_fetch->get_result();
        $story = $result->fetch_assoc();
        $stmt_fetch->close();

        if ($story) {
            // Delete the files from the server
            if (!empty($story['image_url']) && file_exists($story['image_url'])) {
                unlink($story['image_url']);
            }
            if (!empty($story['video_url']) && file_exists($story['video_url'])) {
                unlink($story['video_url']);
            }
        }

        // Delete the database record
        $stmt = $conn->prepare("DELETE FROM prophet_stories WHERE id = ?");
        $stmt->bind_param("i", $storyId);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Story deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete story: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    }
}

// Fetch all prophet stories for the display table
$stories = [];
$stmt = $conn->prepare("SELECT id, title, description, image_url, video_url FROM prophet_stories ORDER BY id DESC");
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
    <title>Manage Prophet Stories - Faith Fusion Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhai+2:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body class="bg-gray-100 flex min-h-screen font-sans">
    <?php include 'admin_sidebar.php'; ?>

    <main id="main-content" class="flex-1 p-8 ml-[250px] transition-all duration-300">
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-4xl font-bold text-gray-800">Manage Prophet Stories</h1>
        </div>

        <!-- Add/Edit Story Form -->
        <div class="bg-white rounded-2xl shadow-lg p-8 mb-8">
            <h2 id="form-title" class="text-2xl font-bold text-gray-700 mb-6">Add New Story</h2>
            <form id="story-form" method="POST" enctype="multipart/form-data">
                <input type="hidden" id="story-id" name="story_id">
                <input type="hidden" id="current-image-url" name="current_image_url">
                <input type="hidden" id="current-video-url" name="current_video_url">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="col-span-1">
                        <label for="title" class="block text-lg font-medium text-gray-600 mb-2">Story Title</label>
                        <input type="text" id="title" name="title" required class="w-full p-3 border border-gray-300 rounded-xl focus:ring-teal-500 focus:border-teal-500 transition duration-300">
                    </div>
                    <div class="col-span-1">
                        <label for="image_file" class="block text-lg font-medium text-gray-600 mb-2">Story Image</label>
                        <input type="file" id="image_file" name="image_file" accept="image/*" class="w-full p-3 border border-gray-300 rounded-xl focus:ring-teal-500 focus:border-teal-500 transition duration-300">
                    </div>
                    <div class="col-span-2">
                        <label for="description" class="block text-lg font-medium text-gray-600 mb-2">Description</label>
                        <textarea id="description" name="description" rows="6" required class="w-full p-3 border border-gray-300 rounded-xl focus:ring-teal-500 focus:border-teal-500 transition duration-300"></textarea>
                    </div>
                    <div class="col-span-2">
                        <label for="video_file" class="block text-lg font-medium text-gray-600 mb-2">Story Video</label>
                        <input type="file" id="video_file" name="video_file" accept="video/mp4,video/webm,video/mov" class="w-full p-3 border border-gray-300 rounded-xl focus:ring-teal-500 focus:border-teal-500 transition duration-300">
                    </div>
                </div>

                <div class="mt-6 flex justify-end space-x-4">
                    <div id="loading-indicator" class="hidden flex items-center space-x-2 text-teal-600">
                        <i class="fas fa-spinner fa-spin"></i>
                        <span>Uploading...</span>
                    </div>
                    <button type="button" id="cancel-edit-btn" class="bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 px-6 rounded-xl transition duration-300 hidden">Cancel</button>
                    <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-3 px-6 rounded-xl transition duration-300">
                        <i class="fas fa-plus-circle mr-2"></i> Save Story
                    </button>
                </div>
            </form>
        </div>

        <!-- Stories Table -->
        <div class="bg-white rounded-2xl shadow-lg p-8">
            <h2 class="text-2xl font-bold text-gray-700 mb-6">Existing Stories</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border-separate" style="border-spacing: 0 1rem;">
                    <thead>
                        <tr class="bg-gray-200 text-left text-gray-600 uppercase text-sm leading-normal rounded-xl">
                            <th class="py-3 px-6 rounded-l-xl">ID</th>
                            <th class="py-3 px-6">Title</th>
                            <th class="py-3 px-6">Image</th>
                            <th class="py-3 px-6">Video URL</th>
                            <th class="py-3 px-6 rounded-r-xl">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600 text-sm font-light">
                        <?php foreach ($stories as $story): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-100 rounded-xl transition duration-200">
                                <td class="py-3 px-6 text-left whitespace-nowrap rounded-l-xl"><?php echo htmlspecialchars($story['id']); ?></td>
                                <td class="py-3 px-6 text-left"><?php echo htmlspecialchars($story['title']); ?></td>
                                <td class="py-3 px-6">
                                    <?php if (!empty($story['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($story['image_url']); ?>" alt="Story Image" class="w-20 h-auto rounded-lg">
                                    <?php else: ?>
                                        <span class="text-gray-500">No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-6"><?php echo !empty($story['video_url']) ? htmlspecialchars($story['video_url']) : 'N/A'; ?></td>
                                <td class="py-3 px-6 text-center rounded-r-xl">
                                    <div class="flex item-center justify-center space-x-2">
                                        <button data-story-id="<?php echo htmlspecialchars($story['id']); ?>"
                                            data-title="<?php echo htmlspecialchars($story['title']); ?>"
                                            data-description="<?php echo htmlspecialchars($story['description']); ?>"
                                            data-image-url="<?php echo htmlspecialchars($story['image_url']); ?>"
                                            data-video-url="<?php echo htmlspecialchars($story['video_url']); ?>"
                                            class="edit-story-btn w-8 h-8 rounded-full bg-blue-500 hover:bg-blue-600 text-white flex items-center justify-center transition duration-300">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button data-story-id="<?php echo htmlspecialchars($story['id']); ?>" class="delete-story-btn w-8 h-8 rounded-full bg-red-500 hover:bg-red-600 text-white flex items-center justify-center transition duration-300">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Message Box for alerts/confirmations -->
        <div id="message-box" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center hidden z-50">
            <div class="bg-white p-8 rounded-2xl shadow-2xl text-center max-w-sm w-full">
                <h3 id="message-box-title" class="text-2xl font-bold text-gray-800 mb-4"></h3>
                <p id="message-box-content" class="text-gray-700 mb-6"></p>
                <div id="message-box-actions" class="flex justify-center space-x-4">
                    <button id="message-box-ok" class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-2 px-4 rounded-xl transition duration-300">OK</button>
                    <button id="message-box-cancel" class="bg-gray-400 hover:bg-gray-500 text-white font-bold py-2 px-4 rounded-xl transition duration-300 hidden">Cancel</button>
                </div>
            </div>
        </div>

    </main>
    <script src="script.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const storyForm = document.getElementById('story-form');
        const formTitle = document.getElementById('form-title');
        const storyIdInput = document.getElementById('story-id');
        const titleInput = document.getElementById('title');
        const descriptionTextarea = document.getElementById('description');
        const currentImageUrlInput = document.getElementById('current-image-url');
        const currentVideoUrlInput = document.getElementById('current-video-url');
        const cancelEditBtn = document.getElementById('cancel-edit-btn');
        const loadingIndicator = document.getElementById('loading-indicator');

        // Function to reset the form
        function resetForm() {
            storyForm.reset();
            formTitle.textContent = 'Add New Story';
            storyIdInput.value = '';
            currentImageUrlInput.value = '';
            currentVideoUrlInput.value = '';
            cancelEditBtn.classList.add('hidden');
        }

        // Edit button click handler
        document.querySelectorAll('.edit-story-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                const story = e.currentTarget.dataset;
                formTitle.textContent = `Edit Story: ${story.title}`;
                storyIdInput.value = story.storyId;
                titleInput.value = story.title;
                descriptionTextarea.value = story.description;
                currentImageUrlInput.value = story.imageUrl;
                currentVideoUrlInput.value = story.videoUrl;
                cancelEditBtn.classList.remove('hidden');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });

        // Cancel Edit button handler
        cancelEditBtn.addEventListener('click', resetForm);

        // Delete button click handler
        document.querySelectorAll('.delete-story-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                const storyId = e.currentTarget.dataset.storyId;
                App.showMessage('Confirm Deletion', 'Are you sure you want to delete this story? This action cannot be undone.', 'confirm', async () => {
                    loadingIndicator.classList.remove('hidden');
                    try {
                        const response = await fetch('admin_prophet_stories.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `action=delete_story&story_id=${storyId}`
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
                        console.error('Error deleting story:', error);
                        App.showMessage('Error', 'An error occurred during story deletion.');
                    } finally {
                        loadingIndicator.classList.add('hidden');
                    }
                });
            });
        });

        // Add/Edit Story form submission
        storyForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const action = storyIdInput.value ? 'update_story' : 'add_story';
            const formData = new FormData(storyForm);
            formData.append('action', action);

            loadingIndicator.classList.remove('hidden');
            try {
                const response = await fetch('admin_prophet_stories.php', {
                    method: 'POST',
                    body: formData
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
                console.error('Error submitting story form:', error);
                App.showMessage('Error', 'An error occurred during form submission.');
            } finally {
                loadingIndicator.classList.add('hidden');
            }
        });
    });
    </script>
</body>
</html>
