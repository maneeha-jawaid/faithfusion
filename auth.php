<?php
// auth.php - Handles user authentication and session management

session_start(); // Start the session at the very beginning of the script

// Include database connection
require_once 'db_connect.php';

// Function to hash passwords
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

// Function to verify passwords
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Function to check if a user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to get current user's role
function getUserRole() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
}

// Function to get current user's ID
function getUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

// Function to get current user's username
function getUsername() {
    return isset($_SESSION['username']) ? $_SESSION['username'] : null;
}

// Function to get current user's avatar URL
function getUserAvatar() {
    return isset($_SESSION['avatar_url']) ? $_SESSION['avatar_url'] : 'https://placehold.co/150x150/20c997/ffffff?text=Default';
}

// Handle Login Request
if (isset($_POST['action']) && $_POST['action'] == 'login') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Find user by email
    $stmt = $conn->prepare("SELECT id, username, password_hash, role, avatar_url FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user && verifyPassword($password, $user['password_hash'])) {
        // Check for pending admin approval
        if ($user['role'] === 'admin') {
            $stmt_approval = $conn->prepare("SELECT status FROM admin_approvals WHERE user_id = ?");
            $stmt_approval->bind_param("i", $user['id']);
            $stmt_approval->execute();
            $result_approval = $stmt_approval->get_result();
            $approval = $result_approval->fetch_assoc();
            $stmt_approval->close();

            if ($approval && $approval['status'] === 'pending') {
                echo json_encode(['success' => false, 'message' => 'Your admin account is pending approval. Please wait for an existing admin to approve your request.']);
                exit();
            }
        }
        
        // Login successful
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['avatar_url'] = $user['avatar_url'];

        // Determine the correct redirect URL based on role
        $redirect_url = 'dashboard.php';
        if ($user['role'] === 'parent') {
            $redirect_url = 'parent_dashboard.php';
        } elseif ($user['role'] === 'admin') {
            $redirect_url = 'admin_dashboard.php';
        }

        echo json_encode(['success' => true, 'role' => $user['role'], 'redirect' => $redirect_url, 'message' => 'Login successful!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    }
    exit();
}

// Handle Signup Request
if (isset($_POST['action']) && $_POST['action'] == 'signup') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'child'; // Default role is 'child'

    if (empty($username) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit();
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already registered.']);
        $stmt->close();
        exit();
    }
    $stmt->close();

    $hashed_password = hashPassword($password);
    $is_approved = ($role === 'child' || $role === 'parent'); // Auto-approve children and parents

    // Check if an admin avatar is available, otherwise use a placeholder
    $avatar_url = 'https://placehold.co/150x150/20c997/ffffff?text=Default';
    if ($role === 'admin') {
        $avatar_url = 'https://placehold.co/150x150/11a337/ffffff?text=Admin'; // A different placeholder for admins
    }

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, role, avatar_url, is_approved) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssi", $username, $email, $hashed_password, $role, $avatar_url, $is_approved);
    
    if ($stmt->execute()) {
        $new_user_id = $conn->insert_id;
        
        // If the user signed up as admin, create a pending approval entry
        if ($role === 'admin') {
            $stmt_admin_approval = $conn->prepare("INSERT INTO admin_approvals (user_id) VALUES (?)");
            $stmt_admin_approval->bind_param("i", $new_user_id);
            $stmt_admin_approval->execute();
            $stmt_admin_approval->close();
        }

        // Auto-login after successful signup (except for pending admins)
        if ($is_approved) {
            $_SESSION['user_id'] = $new_user_id;
            $_SESSION['username'] = $username;
            $_SESSION['user_role'] = $role;
            $_SESSION['avatar_url'] = $avatar_url;
            $redirect_url = ($role === 'parent') ? 'parent_dashboard.php' : 'dashboard.php';
            echo json_encode(['success' => true, 'role' => $role, 'redirect' => $redirect_url, 'message' => 'Signup successful!']);
        } else {
            echo json_encode(['success' => true, 'role' => $role, 'message' => 'Signup successful! Your admin account is pending approval.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error during signup: ' . $stmt->error]);
    }
    $stmt->close();
    exit();
}

// Handle Logout Request
if (isset($_POST['action']) && $_POST['action'] == 'logout') {
    session_unset();   // Unset all session variables
    session_destroy(); // Destroy the session
    echo json_encode(['success' => true]);
    exit();
}

// If this file is included on a protected page, ensure user is logged in
// This part will run if the script is not terminated by an AJAX request
function requireAuth($role = null) {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit();
    }
    if ($role && getUserRole() !== $role) {
        // Redirect to a dashboard based on role if they try to access a page they shouldn't
        $currentRole = getUserRole();
        if ($currentRole === 'child') {
            header("Location: dashboard.php");
        } elseif ($currentRole === 'parent') {
            header("Location: parent_dashboard.php");
        } elseif ($currentRole === 'admin') {
            header("Location: admin_dashboard.php");
        }
        exit();
    }
}
?>
