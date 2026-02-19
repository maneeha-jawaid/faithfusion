<?php
// parent_dashboard.php - Parent's dashboard page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only parent users can access this page
if (!isLoggedIn() || getUserRole() !== 'parent') {
    header("Location: index.php");
    exit();
}

$parentId = getUserId();
$parentUsername = getUsername();

// Handle AJAX requests for linking child
if (isset($_POST['action']) && $_POST['action'] === 'link_child') {
    $childEmail = $_POST['child_email'] ?? '';

    if (empty($childEmail)) {
        echo json_encode(['success' => false, 'message' => 'Child email is required.']);
        exit();
    }

    // Find child user by email
    $stmt_child = $conn->prepare("SELECT id, role FROM users WHERE email = ?");
    $stmt_child->bind_param("s", $childEmail);
    $stmt_child->execute();
    $result_child = $stmt_child->get_result();

    if ($result_child->num_rows > 0) {
        $childData = $result_child->fetch_assoc();
        $childId = $childData['id'];
        $childRole = $childData['role'];

        if ($childRole !== 'child') {
            echo json_encode(['success' => false, 'message' => 'The provided email does not belong to a child account.']);
            exit();
        }

        // Check if already linked
        $stmt_check_link = $conn->prepare("SELECT COUNT(*) FROM linked_children WHERE parent_id = ? AND child_id = ?");
        $stmt_check_link->bind_param("ii", $parentId, $childId);
        $stmt_check_link->execute();
        $stmt_check_link->bind_result($count);
        $stmt_check_link->fetch();
        $stmt_check_link->close();

        if ($count > 0) {
            echo json_encode(['success' => false, 'message' => 'This child is already linked to your account.']);
            exit();
        }

        // Link child account
        $stmt_link = $conn->prepare("INSERT INTO linked_children (parent_id, child_id) VALUES (?, ?)");
        $stmt_link->bind_param("ii", $parentId, $childId);
        if ($stmt_link->execute()) {
            echo json_encode(['success' => true, 'message' => 'Child account linked successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to link child account.']);
        }
        $stmt_link->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Child account with this email not found.']);
    }
    $stmt_child->close();
    exit();
}

// Fetch linked children's progress
$linkedChildren = [];
$stmt_linked = $conn->prepare("
    SELECT u.id, u.username, u.avatar_url, u.points, u.streak, u.lessons_completed, u.quizzes_passed, u.total_lessons, u.total_quizzes
    FROM linked_children lc
    JOIN users u ON lc.child_id = u.id
    WHERE lc.parent_id = ?
");
$stmt_linked->bind_param("i", $parentId);
$stmt_linked->execute();
$result_linked = $stmt_linked->get_result();
while ($row = $result_linked->fetch_assoc()) {
    $linkedChildren[] = $row;
}
$stmt_linked->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Dashboard - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gradient-to-br from-teal-50 to-amber-50 min-h-screen flex flex-col">

    <?php include 'navbar.php'; ?>

    <main class="flex-grow main-content-padding container py-8">
        <h2 class="text-4xl font-extrabold text-blue-800 mb-8 text-center">Parent Dashboard</h2>

        <div class="bg-white p-6 rounded-2xl shadow-lg mt-8">
            <h3 class="text-2xl font-bold text-blue-700 mb-4 flex items-center"><i class="fas fa-users mr-2 text-purple-500"></i>Manage Children</h3>
            <div class="flex flex-col md:flex-row items-center space-y-4 md:space-y-0 md:space-x-4 mb-6">
                <input type="email" id="child-email-input" placeholder="Child's Email to Link" class="flex-grow p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-400 focus:border-transparent transition duration-200">
                <button id="link-child-btn" class="bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 px-6 rounded-xl shadow-md transition duration-300 transform hover:scale-105">Link Child Account</button>
            </div>
            <p id="link-child-message" class="text-center text-sm mt-2"></p>

            <h3 class="text-2xl font-bold text-blue-700 mt-8 mb-4 flex items-center"><i class="fas fa-child mr-2 text-blue-500"></i>Linked Children's Progress</h3>
            <div id="parent-linked-children-progress" class="space-y-6">
                <?php if (empty($linkedChildren)): ?>
                    <p class="text-gray-600 text-center">No children linked yet. Use the form above to link a child's account.</p>
                <?php else: ?>
                    <?php foreach ($linkedChildren as $child):
                        $childLessonProgress = ($child['total_lessons'] > 0) ? round(($child['lessons_completed'] / $child['total_lessons']) * 100) : 0;
                        $childQuizSuccessRate = ($child['total_quizzes'] > 0) ? round(($child['quizzes_passed'] / $child['total_quizzes']) * 100) : 0;
                    ?>
                        <div class="bg-gray-50 p-4 rounded-lg shadow-sm flex flex-col md:flex-row items-center md:justify-between">
                            <div class="flex items-center mb-4 md:mb-0">
                                <img src="<?php echo htmlspecialchars($child['avatar_url']); ?>" alt="Child Avatar" class="w-16 h-16 rounded-full border-2 border-teal-400 mr-4 object-cover">
                                <div>
                                    <p class="font-bold text-gray-800 text-xl"><?php echo htmlspecialchars($child['username']); ?></p>
                                    <p class="text-sm text-gray-600">Points: <span class="font-semibold text-green-600"><?php echo htmlspecialchars($child['points']); ?></span> | Streak: <span class="font-semibold text-red-500"><?php echo htmlspecialchars($child['streak']); ?></span> days</p>
                                </div>
                            </div>
                            <div class="w-full md:w-1/2 space-y-2">
                                <div>
                                    <p class="text-gray-700 text-sm">Lesson Progress:</p>
                                    <div class="w-full bg-gray-200 rounded-full h-3">
                                        <div class="bg-teal-500 h-3 rounded-full" style="width: <?php echo $childLessonProgress; ?>%;"></div>
                                    </div>
                                    <p class="text-right text-xs text-gray-600"><?php echo $childLessonProgress; ?>%</p>
                                </div>
                                <div>
                                    <p class="text-gray-700 text-sm">Quiz Success Rate:</p>
                                    <div class="w-full bg-gray-200 rounded-full h-3">
                                        <div class="bg-pink-500 h-3 rounded-full" style="width: <?php echo $childQuizSuccessRate; ?>%;"></div>
                                    </div>
                                    <p class="text-right text-xs text-gray-600"><?php echo $childQuizSuccessRate; ?>%</p>
                                </div>
                            </div>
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
            const linkChildBtn = document.getElementById('link-child-btn');
            const childEmailInput = document.getElementById('child-email-input');
            const linkChildMessage = document.getElementById('link-child-message');

            linkChildBtn.addEventListener('click', async () => {
                const childEmail = childEmailInput.value.trim();
                if (!childEmail) {
                    App.showMessage('Error', 'Please enter your child\'s email.');
                    return;
                }

                try {
                    const response = await fetch('parent_dashboard.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=link_child&child_email=${encodeURIComponent(childEmail)}`
                    });
                    const data = await response.json();
                    if (data.success) {
                        App.showMessage('Success', data.message, 'info', () => {
                            window.location.reload(); // Reload to show linked child
                        });
                    } else {
                        App.showMessage('Error', data.message);
                    }
                } catch (error) {
                    console.error('Error linking child:', error);
                    App.showMessage('Error', 'An error occurred while linking child account.');
                }
            });
        });
    </script>
</body>
</html>
