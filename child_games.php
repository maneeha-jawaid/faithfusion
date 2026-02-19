<?php
// child_games.php - Child's games page
require_once 'auth.php';

// Ensure only child users can access this page
if (!isLoggedIn() || getUserRole() !== 'child') {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Games - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhai+2:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* This file contains a simplified version of the game card styles, as the games themselves have their own dedicated styles. */
        body {
            font-family: 'Baloo Bhai 2', cursive;
        }
        .game-card {
            background-color: #ffffff;
            border-radius: 1.5rem;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            overflow: hidden;
            cursor: pointer;
            width: 100%;
            height: 250px;
        }
        .game-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-teal-50 to-amber-50 min-h-screen flex flex-col">

    <?php include 'navbar.php'; ?>

    <main class="flex-grow main-content p-8">
        <div class="container mx-auto mt-24">
            <h1 class="text-4xl font-bold text-center text-gray-800 mb-2 mt-8">Fun & Learning Games</h1>
            <p class="text-center text-gray-600 mb-10 text-lg">Choose a game to play and test your knowledge!</p>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">

                <!-- Quiz Game Card -->
                <a href="quiz.html" class="game-card flex flex-col items-center justify-center p-6 text-center">
                    <div class="mb-4">
                        <i class="fas fa-question-circle text-5xl text-teal-500"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Quiz Challenge</h2>
                    <p class="text-gray-500 mt-2">Test your Islamic knowledge with a fun quiz.</p>
                </a>

                <!-- Collector Game Card -->
                <a href="game.html" class="game-card flex flex-col items-center justify-center p-6 text-center">
                    <div class="mb-4">
                        <i class="fas fa-coins text-5xl text-amber-500"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Collector Game</h2>
                    <p class="text-gray-500 mt-2">Collect good deeds and avoid bad ones.</p>
                </a>

                <!-- Memory Game Card -->
                <a href="haha.html" class="game-card flex flex-col items-center justify-center p-6 text-center">
                    <div class="mb-4">
                        <i class="fas fa-brain text-5xl text-blue-500"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Memory Match</h2>
                    <p class="text-gray-500 mt-2">Match pairs of Islamic words and concepts.</p>
                </a>

                <!-- Word Scramble Game Card -->
                <a href="jaba.html" class="game-card flex flex-col items-center justify-center p-6 text-center">
                    <div class="mb-4">
                        <i class="fas fa-spell-check text-5xl text-purple-500"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800">Word Scramble</h2>
                    <p class="text-gray-500 mt-2">Unscramble the letters to find the hidden word.</p>
                </a>

            </div>
        </div>
    </main>

    

</body>
</html>
