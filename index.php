<?php
// index.php - Landing page with About section, video, and login/signup forms

// Include authentication functions
require_once 'auth.php';

// If user is already logged in, redirect to their dashboard
if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === 'child') {
        header("Location: dashboard.php");
    } elseif ($role === 'parent') {
        header("Location: parent_dashboard.php");
    } elseif ($role === 'admin') {
        header("Location: admin_dashboard.php"); // Admins go to user management by default
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faith Fusion - Ignite Your Faith</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhai+2:wght@400..800&display=swap" rel="stylesheet">
    <style>
    .font-baloo {
        font-family: 'Baloo Bhai 2', sans-serif;
    }

    .main-content-padding {
        padding-top: 100px;
        /* To account for the fixed navbar height */
    }

    @media (max-width: 768px) {
        .main-content-padding {
            padding-top: 80px;
        }
    }
    </style>
</head>

<body class="bg-gradient-to-br from-teal-50 to-amber-50 min-h-screen flex flex-col font-baloo">

    <?php include 'navbar.php'; ?>

    <main class="flex-grow main-content-padding">
        <section
            class="relative bg-gradient-to-r from-teal-500 to-green-500 text-white py-20 md:py-32 overflow-hidden shadow-xl rounded-b-3xl">
            <div class="absolute inset-0 bg-texture opacity-20"></div>
            <div class="container mx-auto px-6 lg:px-12 relative z-10 flex flex-col md:flex-row items-center">
                <div class="md:w-1/2 mb-10 md:mb-0 text-center md:text-left">
                    <h1 class="text-4xl md:text-6xl font-extrabold leading-tight mb-4">
                        Ignite Your Faith, One Lesson at a Time
                    </h1>
                    <p class="text-lg md:text-xl mb-8 opacity-90">
                        Faith Fusion is an interactive platform designed for Muslim children and parents to learn about
                        Islam in a fun, engaging, and comprehensive way.
                    </p>
                    <a href="#login"
                        class="bg-white text-teal-600 font-bold py-3 px-8 rounded-full shadow-lg hover:bg-gray-100 transition duration-300 transform hover:scale-105">
                        Get Started
                    </a>
                </div>
                <div class="md:w-1/2 flex justify-center">
                    <div class="md:w-1/2 flex justify-center mt-8">
                        <div
                            class="w-64 h-64 md:w-60 md:h-60 rounded-full flex items-center justify-center bg-white shadow-lg">
                            <img src="./ff-logo.png" alt="Faith Fusion Logo"
                                class="w-48 md:w-64 h-auto animate-pulse-slow">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16 md:py-24 bg-white">
            <div class="container mx-auto px-6 lg:px-12">
                <div class="text-center mb-12">
                    <h2 class="text-3xl md:text-4xl font-extrabold text-gray-800 mb-4">What We Offer</h2>
                    <p class="text-gray-600 max-w-2xl mx-auto">
                        Explore our rich content designed to make learning a joyful experience.
                    </p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
                    <div
                        class="bg-indigo-50 p-8 rounded-2xl shadow-lg transition transform hover:-translate-y-2 hover:shadow-2xl">
                        <i class="fas fa-book-open text-5xl text-indigo-500 mb-4"></i>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Interactive Lessons</h3>
                        <p class="text-gray-600">Engaging lessons covering Quran, Hadith, Salah, and more.</p>
                    </div>
                    <div
                        class="bg-green-50 p-8 rounded-2xl shadow-lg transition transform hover:-translate-y-2 hover:shadow-2xl">
                        <i class="fas fa-gamepad text-5xl text-green-500 mb-4"></i>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Fun Games</h3>
                        <p class="text-gray-600">Educational games to test knowledge and earn rewards.</p>
                    </div>
                    <div
                        class="bg-amber-50 p-8 rounded-2xl shadow-lg transition transform hover:-translate-y-2 hover:shadow-2xl">
                        <i class="fas fa-users text-5xl text-amber-500 mb-4"></i>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">Parental Supervision</h3>
                        <p class="text-gray-600">Parents can track their child's progress and achievements.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16 md:py-24 bg-gradient-to-r from-teal-500 to-green-500 w-full rounded-2xl shadow-inner">
            <div class="container mx-auto px-6 lg:px-12">
                <div class="text-center mb-12">
                    <h2 class="text-3xl md:text-4xl font-extrabold text-white mb-4">FAITH FUSION</h2>
                    <p class="text-gray-100 max-w-2xl mx-auto">
                        See how Faith Fusion makes learning about Islam an exciting journey for everyone.
                    </p>
                </div>
                <div class="relative w-full h-[800px] rounded-2xl overflow-hidden shadow-2xl">
                    <iframe src="./indexvid.mp4" frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                        allowfullscreen class="w-full h-full"></iframe>
                </div>
            </div>
        </section>


        <section id="login" class="py-16 md:py-24 bg-gradient-to-br from-white to-gray-50 rounded-t-3xl shadow-inner">
            <div class="container mx-auto px-6 lg:px-12 flex flex-col md:flex-row justify-center items-center">
                <div class="w-full md:w-1/2 lg:w-1/3">
                    <div id="login-form" class="bg-white p-8 md:p-10 rounded-3xl shadow-xl border border-gray-200">
                        <h2 class="text-3xl font-extrabold text-gray-800 text-center mb-6">Log In</h2>
                        <form id="loginForm">
                            <div class="mb-4">
                                <label for="login-email" class="block text-gray-700 font-semibold mb-2">Email</label>
                                <input type="email" id="login-email" name="email"
                                    class="w-full p-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-teal-500 transition duration-200"
                                    required>
                            </div>
                            <div class="mb-6">
                                <label for="login-password"
                                    class="block text-gray-700 font-semibold mb-2">Password</label>
                                <input type="password" id="login-password" name="password"
                                    class="w-full p-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-teal-500 transition duration-200"
                                    required>
                            </div>
                            <button type="submit"
                                class="w-full bg-teal-600 text-white font-bold py-3 px-4 rounded-full shadow-lg hover:bg-teal-700 transition duration-300 transform hover:scale-105">
                                Login
                            </button>
                        </form>
                        <p id="show-signup-link" class="text-center mt-4 text-gray-600">
                            Don't have an account? <a href="#" class="text-teal-600 font-bold hover:underline">Sign up
                                here</a>
                        </p>
                    </div>

                    <div id="signup-form"
                        class="bg-white p-8 md:p-10 rounded-3xl shadow-xl border border-gray-200 hidden">
                        <h2 class="text-3xl font-extrabold text-gray-800 text-center mb-6">Join Us</h2>
                        <form id="signupForm">
                            <div class="mb-4">
                                <label for="signup-username"
                                    class="block text-gray-700 font-semibold mb-2">Username</label>
                                <input type="text" id="signup-username" name="username"
                                    class="w-full p-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-teal-500 transition duration-200"
                                    required>
                            </div>
                            <div class="mb-4">
                                <label for="signup-email" class="block text-gray-700 font-semibold mb-2">Email</label>
                                <input type="email" id="signup-email" name="email"
                                    class="w-full p-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-teal-500 transition duration-200"
                                    required>
                            </div>
                            <div class="mb-4">
                                <label for="signup-password"
                                    class="block text-gray-700 font-semibold mb-2">Password</label>
                                <input type="password" id="signup-password" name="password"
                                    class="w-full p-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-teal-500 transition duration-200"
                                    required>
                            </div>
                            <div class="mb-6">
                                <label for="signup-role" class="block text-gray-700 font-semibold mb-2">I am
                                    a...</label>
                                <select id="signup-role" name="role"
                                    class="w-full p-3 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-teal-500 transition duration-200"
                                    required>
                                    <option value="child">Child</option>
                                    <option value="parent">Parent</option>
                                    <option value="admin">Admin (Requires Approval)</option>
                                </select>
                            </div>
                            <button type="submit"
                                class="w-full bg-green-600 text-white font-bold py-3 px-4 rounded-full shadow-lg hover:bg-green-700 transition duration-300 transform hover:scale-105">
                                Create Account
                            </button>
                        </form>
                        <p id="show-login-link" class="text-center mt-4 text-gray-600">
                            Already have an account? <a href="#" class="text-green-600 font-bold hover:underline">Login
                                here</a>
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-gradient-to-r from-teal-500 to-green-500 text-white py-6 mt-8 w-full rounded-2xl shadow-inner">
        <div class="container mx-auto px-6 text-center">
            <p>&copy; 2025 Faith Fusion. All rights reserved-MANEEHA JAWAID.</p>
        </div>
    </footer>

    <div id="message-box" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center hidden z-50">
        <div class="bg-white p-8 rounded-lg shadow-xl text-center max-w-sm w-full">
            <h3 id="message-box-title" class="text-2xl font-bold text-gray-800 mb-4"></h3>
            <p id="message-box-content" class="text-gray-700 mb-6"></p>
            <div id="message-box-actions" class="flex justify-center space-x-4">
                <button id="message-box-ok"
                    class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300">OK</button>
                <button id="message-box-cancel"
                    class="bg-gray-400 hover:bg-gray-500 text-white font-bold py-2 px-4 rounded-full shadow-md transition duration-300 hidden">Cancel</button>
            </div>
        </div>
    </div>

    <script>
    const App = {
        // Reusable message box utility
        showMessage(title, content, type = 'info', onConfirm = null) {
            const box = document.getElementById('message-box');
            const titleEl = document.getElementById('message-box-title');
            const contentEl = document.getElementById('message-box-content');
            const okBtn = document.getElementById('message-box-ok');
            const cancelBtn = document.getElementById('message-box-cancel');

            titleEl.textContent = title;
            contentEl.textContent = content;

            if (type === 'confirm') {
                okBtn.textContent = 'Confirm';
                cancelBtn.classList.remove('hidden');
                okBtn.onclick = () => {
                    box.classList.add('hidden');
                    if (onConfirm) onConfirm();
                };
                cancelBtn.onclick = () => {
                    box.classList.add('hidden');
                };
            } else {
                okBtn.textContent = 'OK';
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
        const loginForm = document.getElementById('login-form');
        const signupForm = document.getElementById('signup-form');
        const showSignupLink = document.getElementById('show-signup-link');
        const showLoginLink = document.getElementById('show-login-link');
        const loginEmailInput = document.getElementById('login-email');
        const loginPasswordInput = document.getElementById('login-password');
        const signupUsernameInput = document.getElementById('signup-username');
        const signupEmailInput = document.getElementById('signup-email');
        const signupPasswordInput = document.getElementById('signup-password');

        // Toggle between login and signup forms
        showSignupLink.addEventListener('click', (e) => {
            e.preventDefault();
            loginForm.classList.add('hidden');
            showSignupLink.classList.add('hidden');
            signupForm.classList.remove('hidden');
            showLoginLink.classList.remove('hidden');
        });

        showLoginLink.addEventListener('click', (e) => {
            e.preventDefault();
            signupForm.classList.add('hidden');
            showLoginLink.classList.add('hidden');
            loginForm.classList.remove('hidden');
            showSignupLink.classList.remove('hidden');
        });

        // Handle Login Form Submission
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const email = loginEmailInput.value;
            const password = loginPasswordInput.value;

            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=login&email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}`
                });
                const data = await response.json();
                if (data.success) {
                    if (data.role === 'child') {
                        window.location.href = 'dashboard.php';
                    } else if (data.role === 'parent') {
                        window.location.href = 'parent_dashboard.php';
                    } else if (data.role === 'admin') {
                        window.location.href = 'admin_dashboard.php';
                    }
                } else {
                    App.showMessage('Login Failed', data.message);
                }
            } catch (error) {
                console.error('Login Error:', error);
                App.showMessage('Error', 'An error occurred during login.');
            }
        });

        // Handle Signup Form Submission
        document.getElementById('signupForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const username = signupUsernameInput.value;
            const email = signupEmailInput.value;
            const password = signupPasswordInput.value;
            const role = document.getElementById('signup-role').value;

            try {
                const response = await fetch('auth.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=signup&username=${encodeURIComponent(username)}&email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}&role=${encodeURIComponent(role)}`
                });
                const data = await response.json();
                if (data.success) {
                    App.showMessage('Signup Successful', data.message, 'info', () => {
                        // After showing message, always switch back to login form for all roles
                        signupForm.classList.add('hidden');
                        showLoginLink.classList.add('hidden');
                        loginForm.classList.remove('hidden');
                        showSignupLink.classList.remove('hidden');
                    });
                } else {
                    App.showMessage('Signup Failed', data.message);
                }
            } catch (error) {
                console.error('Signup Error:', error);
                App.showMessage('Error', 'An error occurred during signup.');
            }
        });
    });
    </script>
</body>

</html>