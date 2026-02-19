<?php
// child_avatar.php - Child's avatar selection page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only child users can access this page
if (!isLoggedIn() || getUserRole() !== 'child') {
    header("Location: index.php");
    exit();
}

$userId = getUserId();
$currentAvatarUrl = getUserAvatar();

// Handle AJAX request to save avatar
if (isset($_POST['action']) && $_POST['action'] === 'save_avatar') {
    $newAvatarUrl = $_POST['avatar_url'] ?? '';

    if (!empty($newAvatarUrl)) {
        $stmt = $conn->prepare("UPDATE users SET avatar_url = ? WHERE id = ?");
        $stmt->bind_param("si", $newAvatarUrl, $userId);
        if ($stmt->execute()) {
            $_SESSION['avatar_url'] = $newAvatarUrl; // Update session
            echo json_encode(['success' => true, 'message' => 'Avatar updated successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update avatar.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid avatar URL.']);
    }
    exit();
}

// Avatar options
$girlsAvatars = [
    ['name' => 'Girl 1', 'url' => './g1.jfif'],
    ['name' => 'Girl 2', 'url' => './g2.jfif'],
    ['name' => 'Girl 3', 'url' => './g3.jpg'],
    ['name' => 'Girl 4', 'url' => './g4.jpg'],
    ['name' => 'Girl 5', 'url' => './g5.jpg'],
    ['name' => 'Girl 6', 'url' => './g6.jpg'],
];
$boysAvatars = [
    ['name' => 'Boy 1', 'url' => './b1.jfif'],
    ['name' => 'Boy 2', 'url' => './b2.jfif'],
    ['name' => 'Boy 3', 'url' => './b3.jfif'],
    ['name' => 'Boy 4', 'url' => './b4.jfif'],
    ['name' => 'Boy 5', 'url' => './b5.jfif'],
    ['name' => 'Boy 6', 'url' => './b6.jfif'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Avatar - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .avatar-option {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .avatar-option:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .avatar-option.selected {
            transform: scale(1.1);
            border: 4px solid #34D399; /* Tailwind's green-400 */
            box-shadow: 0 0 15px rgba(52, 211, 153, 0.8);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-emerald-50 to-lime-50 min-h-screen flex flex-col">

    <?php include 'navbar.php'; ?>

    <main class="flex-grow main-content-padding container py-8">
        <h2 class="text-4xl font-extrabold text-blue-800 mb-8 text-center">Choose Your Avatar</h2>

        <div class="bg-white p-6 md:p-10 rounded-3xl shadow-2xl max-w-6xl mx-auto flex flex-col lg:flex-row items-center space-y-8 lg:space-y-0 lg:space-x-8">
            <!-- Current Avatar Section -->
            <div class="w-full lg:w-1/3 text-center">
                <p class="text-xl font-bold text-gray-700 mb-4">Your Current Avatar:</p>
                <div class="relative w-48 h-48 mx-auto rounded-full overflow-hidden border-4 border-teal-500 shadow-lg">
                    <img id="current-avatar-display" src="<?php echo htmlspecialchars($currentAvatarUrl); ?>" alt="Current Avatar" class="w-full h-full object-cover">
                    <div class="absolute inset-0 rounded-full ring-4 ring-white"></div>
                </div>
            </div>

            <!-- Avatar Selection Grid -->
            <div class="w-full lg:w-2/3">
                <h3 class="text-2xl font-bold text-gray-700 mb-4 text-center">Girls' Avatars</h3>
                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-4 justify-items-center mb-8">
                    <?php
                        foreach ($girlsAvatars as $avatar) {
                            echo '<div class="avatar-option rounded-full overflow-hidden w-20 h-20 md:w-24 md:h-24 cursor-pointer relative shadow-md" data-avatar-url="' . htmlspecialchars($avatar['url']) . '">';
                            echo '<img src="' . htmlspecialchars($avatar['url']) . '" alt="' . htmlspecialchars($avatar['name']) . '" class="w-full h-full object-cover">';
                            echo '</div>';
                        }
                    ?>
                </div>

                <h3 class="text-2xl font-bold text-gray-700 mb-4 text-center">Boys' Avatars</h3>
                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-4 justify-items-center">
                    <?php
                        foreach ($boysAvatars as $avatar) {
                            echo '<div class="avatar-option rounded-full overflow-hidden w-20 h-20 md:w-24 md:h-24 cursor-pointer relative shadow-md" data-avatar-url="' . htmlspecialchars($avatar['url']) . '">';
                            echo '<img src="' . htmlspecialchars($avatar['url']) . '" alt="' . htmlspecialchars($avatar['name']) . '" class="w-full h-full object-cover">';
                            echo '</div>';
                        }
                    ?>
                </div>
            </div>
        </div>

        <div class="flex justify-center mt-8">
            <button id="save-avatar-btn" class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-3 px-8 rounded-full shadow-lg transition duration-300 transform hover:scale-105">
                Save Avatar
            </button>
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
    <script>
        const App = {
            showMessage: function(title, message, type = 'info', onConfirm = null) {
                const messageBox = document.getElementById('message-box');
                document.getElementById('message-box-title').innerText = title;
                document.getElementById('message-box-content').innerText = message;
                const okBtn = document.getElementById('message-box-ok');
                const cancelBtn = document.getElementById('message-box-cancel');

                if (type === 'confirm') {
                    cancelBtn.classList.remove('hidden');
                    okBtn.onclick = () => {
                        messageBox.classList.add('hidden');
                        if (onConfirm) onConfirm();
                    };
                    cancelBtn.onclick = () => {
                        messageBox.classList.add('hidden');
                    };
                } else {
                    cancelBtn.classList.add('hidden');
                    okBtn.onclick = () => {
                        messageBox.classList.add('hidden');
                        if (onConfirm) onConfirm();
                    };
                }
                messageBox.classList.remove('hidden');
            }
        };
        document.addEventListener('DOMContentLoaded', () => {
            const avatarOptions = document.querySelectorAll('.avatar-option');
            const saveAvatarBtn = document.getElementById('save-avatar-btn');
            const currentAvatarDisplay = document.getElementById('current-avatar-display');
            let selectedAvatarUrl = null;

            // Mark current avatar as selected on page load
            const currentUrl = currentAvatarDisplay.src.split('?')[0]; // Remove query params for comparison
            avatarOptions.forEach(option => {
                if (option.dataset.avatarUrl === currentUrl) {
                    option.classList.add('selected');
                    selectedAvatarUrl = option.dataset.avatarUrl;
                }
            });

            avatarOptions.forEach(option => {
                option.addEventListener('click', () => {
                    // Remove selected class from all options
                    avatarOptions.forEach(opt => opt.classList.remove('selected'));
                    // Add selected class to the clicked option
                    option.classList.add('selected');
                    selectedAvatarUrl = option.dataset.avatarUrl;
                    currentAvatarDisplay.src = selectedAvatarUrl; // Update preview
                });
            });

            saveAvatarBtn.addEventListener('click', async () => {
                if (!selectedAvatarUrl) {
                    App.showMessage('Error', 'Please select an avatar first.');
                    return;
                }

                try {
                    const response = await fetch('child_avatar.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=save_avatar&avatar_url=${encodeURIComponent(selectedAvatarUrl)}`
                    });
                    const data = await response.json();
                    if (data.success) {
                        App.showMessage('Success', data.message, 'info', () => {
                            // Optionally, refresh dashboard or just confirm
                            // window.location.href = 'child_dashboard.php'; // Redirect to dashboard
                        });
                    } else {
                        App.showMessage('Error', data.message);
                    }
                } catch (error) {
                    console.error('Error saving avatar:', error);
                    App.showMessage('Error', 'Failed to save avatar.');
                }
            });
        });
    </script>
</body>
</html>
