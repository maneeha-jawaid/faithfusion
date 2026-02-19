<?php
// admin_users.php - Admin's user management page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only admin users can access this page
if (!isLoggedIn() || getUserRole() !== 'admin') {
    header("Location: index.php");
    exit();
}

$adminId = getUserId();

// Handle AJAX requests for user management
if (isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_user') {
        $userIdToDelete = $_POST['user_id'] ?? 0;

        // Prevent admin from deleting themselves
        if ($userIdToDelete == $adminId) {
            echo json_encode(['success' => false, 'message' => 'You cannot delete your own admin account.']);
            exit();
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userIdToDelete);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete user: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    } elseif ($_POST['action'] === 'update_user_role') {
        $userIdToUpdate = $_POST['user_id'] ?? 0;
        $newRole = $_POST['new_role'] ?? '';

        // Prevent changing your own role
        if ($userIdToUpdate == $adminId) {
            echo json_encode(['success' => false, 'message' => 'You cannot change your own role.']);
            exit();
        }
        
        // Validate new role
        if (!in_array($newRole, ['child', 'parent', 'admin'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid role specified.']);
            exit();
        }

        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $newRole, $userIdToUpdate);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'User role updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update user role: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    } elseif ($_POST['action'] === 'approve_admin') {
        $userIdToApprove = $_POST['user_id'] ?? 0;
        
        $conn->begin_transaction();
        
        try {
            // 1. Update the user's role to 'admin'
            $stmt1 = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
            $stmt1->bind_param("i", $userIdToApprove);
            $stmt1->execute();
            $stmt1->close();

            // 2. Update the admin_approvals table
            $stmt2 = $conn->prepare("UPDATE admin_approvals SET status = 'approved', approved_at = NOW(), approved_by = ? WHERE user_id = ?");
            $stmt2->bind_param("ii", $adminId, $userIdToApprove);
            $stmt2->execute();
            $stmt2->close();
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Admin request approved successfully.']);
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed to approve admin request. Error: ' . $e->getMessage()]);
        }
        exit();
    } elseif ($_POST['action'] === 'reject_admin') {
        $userIdToReject = $_POST['user_id'] ?? 0;
        
        $stmt = $conn->prepare("UPDATE admin_approvals SET status = 'rejected', approved_at = NOW(), approved_by = ? WHERE user_id = ?");
        $stmt->bind_param("ii", $adminId, $userIdToReject);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Admin request rejected successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reject admin request: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    }
}
// End of AJAX request handling

// Fetch all users and pending admin requests
$users = [];
$pendingAdminRequests = [];

// Fetch all users
$stmt = $conn->prepare("SELECT id, username, email, role, lessons_completed, quizzes_passed FROM users");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$stmt->close();

// Fetch pending admin requests with user details
$stmt = $conn->prepare("SELECT a.user_id, u.username, u.email FROM admin_approvals a JOIN users u ON a.user_id = u.id WHERE a.status = 'pending'");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pendingAdminRequests[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - User Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .role-child {
            background-color: #e0f2fe; /* light-blue-100 */
            color: #0369a1; /* sky-700 */
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-weight: bold;
        }
        .role-parent {
            background-color: #f0fdf4; /* emerald-100 */
            color: #047857; /* emerald-700 */
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-weight: bold;
        }
        .role-admin {
            background-color: #fef2f2; /* red-100 */
            color: #dc2626; /* red-700 */
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-gray-100 font-sans flex antialiased">

    <?php include 'admin_sidebar.php'; ?>

    <!-- Main content container - adjusted padding-top -->
    <div class="flex-grow p-10 pt-[10px] md:ml-[250px] transition-all duration-300">
        <h2 class="text-4xl font-extrabold text-gray-800 mb-8">User Management</h2>
        
        <!-- Pending Admin Requests Section -->
        <div class="bg-white p-8 rounded-xl shadow-lg mb-8">
            <h3 class="text-2xl font-bold text-gray-700 mb-6 border-b-2 pb-2 border-teal-500">Pending Admin Requests</h3>
            <?php if (empty($pendingAdminRequests)): ?>
                <p class="text-gray-600">No pending admin requests at this time.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white">
                        <thead>
                            <tr class="bg-gray-50 text-gray-600 uppercase text-sm leading-normal">
                                <th class="py-4 px-6 text-left">User ID</th>
                                <th class="py-4 px-6 text-left">Username</th>
                                <th class="py-4 px-6 text-left">Email</th>
                                <th class="py-4 px-6 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm font-light">
                            <?php foreach ($pendingAdminRequests as $request): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="py-4 px-6 text-left"><?php echo htmlspecialchars($request['user_id']); ?></td>
                                <td class="py-4 px-6 text-left"><?php echo htmlspecialchars($request['username']); ?></td>
                                <td class="py-4 px-6 text-left"><?php echo htmlspecialchars($request['email']); ?></td>
                                <td class="py-4 px-6 text-center">
                                    <div class="flex item-center justify-center space-x-2">
                                        <button data-user-id="<?php echo htmlspecialchars($request['user_id']); ?>" class="approve-admin-btn bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300">Approve</button>
                                        <button data-user-id="<?php echo htmlspecialchars($request['user_id']); ?>" class="reject-admin-btn bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300">Reject</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- All Users Section -->
        <div class="bg-white p-8 rounded-xl shadow-lg">
            <h3 class="text-2xl font-bold text-gray-700 mb-6 border-b-2 pb-2 border-teal-500">All Users</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white">
                    <thead>
                        <tr class="bg-gray-50 text-gray-600 uppercase text-sm leading-normal">
                            <th class="py-4 px-6 text-left">ID</th>
                            <th class="py-4 px-6 text-left">Username</th>
                            <th class="py-4 px-6 text-left">Email</th>
                            <th class="py-4 px-6 text-left">Role</th>
                            <th class="py-4 px-6 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600 text-sm font-light">
                        <?php foreach ($users as $user): ?>
                        <tr class="border-b border-gray-200 hover:bg-gray-50">
                            <td class="py-4 px-6 text-left"><?php echo htmlspecialchars($user['id']); ?></td>
                            <td class="py-4 px-6 text-left"><?php echo htmlspecialchars($user['username']); ?></td>
                            <td class="py-4 px-6 text-left"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td class="py-4 px-6 text-left">
                                <span class="role-<?php echo htmlspecialchars($user['role']); ?>">
                                    <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <div class="flex item-center justify-center space-x-2">
                                    <?php if ($user['id'] != $adminId): // Cannot delete or change own role ?>
                                        <button data-user-id="<?php echo htmlspecialchars($user['id']); ?>" class="delete-user-btn bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300">Delete</button>
                                        <select data-user-id="<?php echo htmlspecialchars($user['id']); ?>" class="update-role-select bg-gray-200 text-gray-700 py-2 px-4 rounded-full shadow-md appearance-none transition duration-300 hover:bg-gray-300">
                                            <option value="child" <?php echo ($user['role'] == 'child') ? 'selected' : ''; ?>>Child</option>
                                            <option value="parent" <?php echo ($user['role'] == 'parent') ? 'selected' : ''; ?>>Parent</option>
                                            <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-xs italic">N/A</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
            const deleteUserBtns = document.querySelectorAll('.delete-user-btn');
            const updateRoleSelects = document.querySelectorAll('.update-role-select');
            const approveAdminBtns = document.querySelectorAll('.approve-admin-btn');
            const rejectAdminBtns = document.querySelectorAll('.reject-admin-btn');
            
            deleteUserBtns.forEach(button => {
                button.addEventListener('click', (e) => {
                    const userId = e.target.dataset.userId;
                    App.showMessage('Confirm Delete', 'Are you sure you want to delete this user? This action cannot be undone.', 'confirm', async () => {
                        try {
                            const response = await fetch('admin_users.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=delete_user&user_id=${userId}`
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
                            console.error('Error deleting user:', error);
                            App.showMessage('Error', 'An error occurred during user deletion.');
                        }
                    });
                });
            });

            updateRoleSelects.forEach(select => {
                select.addEventListener('change', async (e) => {
                    const userId = e.target.dataset.userId;
                    const newRole = e.target.value;
                    App.showMessage('Confirm Role Change', `Are you sure you want to change this user's role to ${newRole}?`, 'confirm', async () => {
                        try {
                            const response = await fetch('admin_users.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=update_user_role&user_id=${userId}&new_role=${newRole}`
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
                            console.error('Error updating role:', error);
                            App.showMessage('Error', 'An error occurred during role update.');
                        }
                    });
                });
            });

            approveAdminBtns.forEach(button => {
                button.addEventListener('click', (e) => {
                    const userId = e.target.dataset.userId;
                    App.showMessage('Approve Admin', 'Are you sure you want to approve this user as an admin?', 'confirm', async () => {
                        try {
                            const response = await fetch('admin_users.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=approve_admin&user_id=${userId}`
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
                            console.error('Error approving admin:', error);
                            App.showMessage('Error', 'An error occurred during admin approval.');
                        }
                    });
                });
            });

            rejectAdminBtns.forEach(button => {
                button.addEventListener('click', (e) => {
                    const userId = e.target.dataset.userId;
                    App.showMessage('Reject Admin', 'Are you sure you want to reject this admin account? This will mark the request as rejected.', 'confirm', async () => {
                        try {
                            const response = await fetch('admin_users.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=reject_admin&user_id=${userId}`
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
                            console.error('Error rejecting admin:', error);
                            App.showMessage('Error', 'An error occurred during admin rejection.');
                        }
                    });
                });
            });
        });
    </script>
</body>
</html>
