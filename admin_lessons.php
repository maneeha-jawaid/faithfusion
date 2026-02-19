<?php
// admin_lessons.php - Admin's lesson management page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only admin users can access this page
if (!isLoggedIn() || getUserRole() !== 'admin') {
    header("Location: index.php");
    exit();
}

$adminId = getUserId();
$editLesson = null;

// Handle AJAX requests for lesson management
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'add_lesson' || $_POST['action'] === 'update_lesson') {
        $lessonId = $_POST['lesson_id'] ?? null;
        $title = $_POST['title'] ?? '';
        $content = $_POST['content'] ?? '';

        if (empty($title) || empty($content)) {
            echo json_encode(['success' => false, 'message' => 'Lesson title and content are required.']);
            exit();
        }

        if ($_POST['action'] === 'add_lesson') {
            $stmt = $conn->prepare("INSERT INTO lessons (title, content, created_by) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $title, $content, $adminId);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Lesson added successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add lesson: ' . $stmt->error]);
            }
            $stmt->close();
        } elseif ($_POST['action'] === 'update_lesson') {
            // Check if the lesson belongs to the current admin
            $stmt_check = $conn->prepare("SELECT created_by FROM lessons WHERE id = ?");
            $stmt_check->bind_param("i", $lessonId);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();
            $lessonData = $result_check->fetch_assoc();
            $stmt_check->close();

            // FIX: Added a check to ensure the lesson exists before trying to access its data.
            // This prevents a null pointer and ensures the logic is sound.
            if (!$lessonData || (int)$lessonData['created_by'] !== (int)$adminId) {
                echo json_encode(['success' => false, 'message' => 'Failed to update lesson. You cannot update lessons created by other admins.']);
                exit();
            }

            $stmt = $conn->prepare("UPDATE lessons SET title = ?, content = ? WHERE id = ?");
            $stmt->bind_param("ssi", $title, $content, $lessonId);
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Lesson updated successfully!']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update lesson: ' . $stmt->error]);
            }
            $stmt->close();
        }
    } elseif ($_POST['action'] === 'delete_lesson') {
        $lessonId = $_POST['lesson_id'] ?? 0;

        // Check ownership before deleting
        $stmt_check = $conn->prepare("SELECT created_by FROM lessons WHERE id = ?");
        $stmt_check->bind_param("i", $lessonId);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        $lessonData = $result_check->fetch_assoc();
        $stmt_check->close();

        if (!$lessonData || (int)$lessonData['created_by'] !== (int)$adminId) {
            echo json_encode(['success' => false, 'message' => 'You cannot delete lessons created by other admins.']);
            exit();
        }
        
        $stmt = $conn->prepare("DELETE FROM lessons WHERE id = ?");
        $stmt->bind_param("i", $lessonId);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Lesson deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete lesson: ' . $stmt->error]);
        }
        $stmt->close();
    }
    exit();
}

// Fetch all lessons from the database
$lessons = [];
$stmt = $conn->prepare("SELECT id, title, content, created_by FROM lessons ORDER BY id ASC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $lessons[] = $row;
}
$stmt->close();

// Check if an edit ID is provided in the URL
if (isset($_GET['edit_id'])) {
    $editId = $_GET['edit_id'];
    $stmt = $conn->prepare("SELECT id, title, content, created_by FROM lessons WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $result = $stmt->get_result();
    $editLesson = $result->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Lessons - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhai+2:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Baloo Bhai 2', sans-serif;
            background-color: #f0f4f8;
        }
        .main-content {
            margin-left: 250px; /* Same width as the sidebar */
            padding: 2rem;
            min-height: 100vh;
        }
        .lesson-card {
            background-color: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .lesson-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.15);
        }
        #lesson-form-container {
            transition: transform 0.5s ease-in-out, opacity 0.5s ease-in-out;
        }
        .hidden {
            display: none;
        }
        /* Custom message box styles */
        .message-box {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 100;
        }
    </style>
</head>
<body class="bg-gray-100 flex">

    <?php include 'admin_sidebar.php'; ?>

    <div class="main-content flex-grow">
        <h1 class="text-4xl font-extrabold text-gray-800 mb-8 mt-4"><?php echo $editLesson ? 'Edit Lesson' : 'Add New Lesson'; ?></h1>
        
        <!-- Lesson Form -->
        <div id="lesson-form-container" class="bg-white p-8 rounded-xl shadow-lg mb-8">
            <form id="lesson-form" method="POST">
                <input type="hidden" name="lesson_id" id="lesson-id" value="<?php echo htmlspecialchars($editLesson['id'] ?? ''); ?>">
                <input type="hidden" name="action" id="form-action" value="<?php echo $editLesson ? 'update_lesson' : 'add_lesson'; ?>">

                <div class="mb-6">
                    <label for="lesson-title" class="block text-gray-700 font-semibold mb-2">Lesson Title</label>
                    <input type="text" id="lesson-title" name="title" value="<?php echo htmlspecialchars($editLesson['title'] ?? ''); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors" required>
                </div>
                <div class="mb-6">
                    <label for="lesson-content" class="block text-gray-700 font-semibold mb-2">Lesson Content</label>
                    <textarea id="lesson-content" name="content" rows="10" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 transition-colors" required><?php echo htmlspecialchars($editLesson['content'] ?? ''); ?></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-3 px-6 rounded-full shadow-md transition-transform transform hover:scale-105">
                        <i class="fas fa-save mr-2"></i> <?php echo $editLesson ? 'Update Lesson' : 'Save Lesson'; ?>
                    </button>
                    <?php if ($editLesson): ?>
                        <a href="admin_lessons.php" class="ml-4 bg-gray-400 hover:bg-gray-500 text-white font-bold py-3 px-6 rounded-full shadow-md transition-transform transform hover:scale-105">
                            Cancel Edit
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <h2 class="text-3xl font-bold text-gray-800 mb-6">Existing Lessons</h2>
        
        <?php if (empty($lessons)): ?>
            <p class="text-gray-600 text-center">No lessons found. Add your first lesson above!</p>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($lessons as $lesson): ?>
                    <div class="lesson-card p-6 flex flex-col justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($lesson['title']); ?></h3>
                            <p class="text-gray-600 line-clamp-4 mb-4"><?php echo htmlspecialchars($lesson['content']); ?></p>
                        </div>
                        <div class="mt-4 flex space-x-2">
                            <?php if ($lesson['created_by'] == $adminId): ?>
                            <a href="admin_lessons.php?edit_id=<?php echo htmlspecialchars($lesson['id']); ?>" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <button type="button" class="delete-lesson-btn bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300" data-id="<?php echo htmlspecialchars($lesson['id']); ?>">
                                <i class="fas fa-trash-alt"></i> Delete
                            </button>
                            <?php else: ?>
                            <span class="text-gray-500 italic text-sm">Created by another admin.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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

    <!-- Centralized App Object for utility functions -->
    <script>
        const App = {
            showMessage: function(title, message, type = 'info', onConfirm = null) {
                const box = document.getElementById('message-box');
                document.getElementById('message-box-title').innerText = title;
                document.getElementById('message-box-content').innerText = message;
                const okBtn = document.getElementById('message-box-ok');
                const cancelBtn = document.getElementById('message-box-cancel');

                if (type === 'confirm') {
                    cancelBtn.classList.remove('hidden');
                    okBtn.onclick = () => {
                        box.classList.add('hidden');
                        if (onConfirm) onConfirm();
                    };
                    cancelBtn.onclick = () => {
                        box.classList.add('hidden');
                    };
                } else {
                    cancelBtn.classList.add('hidden');
                    okBtn.onclick = () => {
                        box.classList.add('hidden');
                        if (onConfirm) onConfirm();
                    };
                }
                box.classList.remove('hidden');
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            const lessonForm = document.getElementById('lesson-form');
            const lessonIdInput = document.getElementById('lesson-id');
            const formActionInput = document.getElementById('form-action');

            // Handle form submission for adding or updating a lesson
            lessonForm.addEventListener('submit', async (e) => {
                e.preventDefault();

                try {
                    const formData = new URLSearchParams(new FormData(lessonForm)).toString();
                    
                    const response = await fetch('admin_lessons.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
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
                    console.error('Error submitting lesson form:', error);
                    App.showMessage('Error', 'An error occurred during form submission.');
                }
            });

            // Handle delete button click
            document.querySelectorAll('.delete-lesson-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    const lessonId = e.currentTarget.dataset.id;
                    App.showMessage('Confirm Delete', 'Are you sure you want to delete this lesson? This action cannot be undone.', 'confirm', async () => {
                        try {
                            const response = await fetch('admin_lessons.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=delete_lesson&lesson_id=${lessonId}`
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
                            console.error('Error deleting lesson:', error);
                            App.showMessage('Error', 'An error occurred during lesson deletion.');
                        }
                    });
                });
            });

            // Helper for HTML escaping
            function htmlspecialchars(str) {
                if (typeof str !== 'string') return str;
                return str.replace(/&/g, '&amp;')
                          .replace(/</g, '&lt;')
                          .replace(/>/g, '&gt;')
                          .replace(/"/g, '&quot;')
                          .replace(/'/g, '&#039;');
            }
        });
    </script>
</body>
</html>
