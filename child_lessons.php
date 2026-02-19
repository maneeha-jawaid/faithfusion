<?php
// child_lessons.php - Child's lessons page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only child or admin users can access this page
if (!isLoggedIn() || (getUserRole() !== 'child' && getUserRole() !== 'admin')) {
    header("Location: index.php");
    exit();
}

$userId = getUserId();
$currentAvatar = getUserAvatar();

// Handle AJAX requests for lesson content, quiz questions, and quiz submission
if (isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'complete_lesson') {
        $lessonId = $_POST['lesson_id'] ?? 0;

        // Check if lesson is already completed by this user
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM user_lesson_progress WHERE user_id = ? AND lesson_id = ?");
        $stmt_check->bind_param("ii", $userId, $lessonId);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count == 0) {
            // Mark lesson as completed and give points
            $stmt_insert = $conn->prepare("INSERT INTO user_lesson_progress (user_id, lesson_id) VALUES (?, ?)");
            $stmt_insert->bind_param("ii", $userId, $lessonId);
            $stmt_insert->execute();
            $stmt_insert->close();

            // Give points for completing the lesson
            $points = 10;
            $stmt_points = $conn->prepare("UPDATE users SET lessons_completed = lessons_completed + 1, points = points + ? WHERE id = ?");
            $stmt_points->bind_param("ii", $points, $userId);
            $stmt_points->execute();
            $stmt_points->close();

            echo json_encode(['success' => true, 'message' => 'Lesson completed! You earned 10 points!', 'points' => $points]);
        } else {
            echo json_encode(['success' => true, 'message' => 'You have already completed this lesson.']);
        }
    } elseif ($_POST['action'] === 'get_lesson_content') {
        $lessonId = $_POST['lesson_id'] ?? 0;
        $stmt = $conn->prepare("SELECT title, content FROM lessons WHERE id = ?");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $result = $stmt->get_result();
        $lesson = $result->fetch_assoc();
        $stmt->close();

        if ($lesson) {
            echo json_encode(['success' => true, 'lesson' => $lesson]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Lesson not found.']);
        }
    } elseif ($_POST['action'] === 'get_quiz_questions') {
        $lessonId = $_POST['lesson_id'] ?? 0;

        // Find the quiz linked to this lesson
        $stmt_quiz = $conn->prepare("SELECT id FROM quizzes WHERE lesson_id = ?");
        $stmt_quiz->bind_param("i", $lessonId);
        $stmt_quiz->execute();
        $result_quiz = $stmt_quiz->get_result();
        $quiz = $result_quiz->fetch_assoc();
        $stmt_quiz->close();

        if (!$quiz) {
            echo json_encode(['success' => false, 'message' => 'No quiz found for this lesson.']);
            exit();
        }

        $quizId = $quiz['id'];

        // Fetch questions and options for the quiz
        $questions = [];
        $stmt_q = $conn->prepare("SELECT id, question_text FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
        $stmt_q->bind_param("i", $quizId);
        $stmt_q->execute();
        $result_q = $stmt_q->get_result();

        while ($questionRow = $result_q->fetch_assoc()) {
            $questionId = $questionRow['id'];
            $questionRow['options'] = [];
            $stmt_o = $conn->prepare("SELECT id, option_text, is_correct FROM quiz_options WHERE question_id = ? ORDER BY id ASC");
            $stmt_o->bind_param("i", $questionId);
            $stmt_o->execute();
            $result_o = $stmt_o->get_result();
            while ($optionRow = $result_o->fetch_assoc()) {
                $questionRow['options'][] = $optionRow;
            }
            $stmt_o->close();
            $questions[] = $questionRow;
        }
        $stmt_q->close();

        if (!empty($questions)) {
            echo json_encode(['success' => true, 'quiz_id' => $quizId, 'questions' => $questions]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Quiz questions not found.']);
        }
    } elseif ($_POST['action'] === 'submit_quiz') {
        $quizId = $_POST['quiz_id'] ?? 0;
        $answers = json_decode($_POST['answers'], true) ?? [];
        $score = 0;
        $totalQuestions = 0;

        // Fetch correct answers from the database
        $stmt_correct = $conn->prepare("
            SELECT q.id, o.id as correct_option_id 
            FROM quiz_questions q
            JOIN quiz_options o ON q.id = o.question_id
            WHERE q.quiz_id = ? AND o.is_correct = 1
        ");
        $stmt_correct->bind_param("i", $quizId);
        $stmt_correct->execute();
        $result_correct = $stmt_correct->get_result();
        $correctAnswers = [];
        while ($row = $result_correct->fetch_assoc()) {
            $correctAnswers[$row['id']] = $row['correct_option_id'];
        }
        $stmt_correct->close();

        $totalQuestions = count($correctAnswers);

        // Check user's answers against correct ones
        foreach ($answers as $questionId => $selectedOptionId) {
            if (isset($correctAnswers[$questionId]) && $correctAnswers[$questionId] == $selectedOptionId) {
                $score++;
            }
        }

        $passed = ($score / $totalQuestions) >= 0.8; // Passing score is 80%

        if ($passed) {
            // Check if quiz is already passed by this user
            $stmt_check = $conn->prepare("SELECT COUNT(*) FROM user_quiz_progress WHERE user_id = ? AND quiz_id = ?");
            $stmt_check->bind_param("ii", $userId, $quizId);
            $stmt_check->execute();
            $stmt_check->bind_result($count);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count == 0) {
                // Mark quiz as passed and give points
                $stmt_insert = $conn->prepare("INSERT INTO user_quiz_progress (user_id, quiz_id) VALUES (?, ?)");
                $stmt_insert->bind_param("ii", $userId, $quizId);
                $stmt_insert->execute();
                $stmt_insert->close();

                $points = 20;
                $stmt_points = $conn->prepare("UPDATE users SET quizzes_passed = quizzes_passed + 1, points = points + ? WHERE id = ?");
                $stmt_points->bind_param("ii", $points, $userId);
                $stmt_points->execute();
                $stmt_points->close();

                echo json_encode([
                    'success' => true,
                    'message' => "Quiz Passed! You scored {$score} out of {$totalQuestions} and earned {$points} points!",
                    'score' => $score,
                    'total' => $totalQuestions,
                    'passed' => true,
                    'points' => $points
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'message' => "You have already passed this quiz. Your score was {$score} out of {$totalQuestions}.",
                    'score' => $score,
                    'total' => $totalQuestions,
                    'passed' => true
                ]);
            }
        } else {
            echo json_encode([
                'success' => true,
                'message' => "Quiz Failed. You scored {$score} out of {$totalQuestions}. Try again!",
                'score' => $score,
                'total' => $totalQuestions,
                'passed' => false
            ]);
        }
    }
    exit();
}

// Fetch all lessons
$lessons = [];
$stmt = $conn->prepare("
    SELECT 
        l.id, 
        l.title, 
        l.content,
        l.created_at, 
        (SELECT COUNT(*) FROM user_lesson_progress WHERE user_id = ? AND lesson_id = l.id) AS is_completed,
        (SELECT COUNT(*) FROM quizzes WHERE lesson_id = l.id) AS has_quiz
    FROM lessons l 
    ORDER BY l.created_at DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $lessons[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lessons - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhai+2:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .lesson-card {
            transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
        }

        .lesson-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .completed-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(46, 204, 113, 0.8);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
            border-radius: 1rem;
            z-index: 10;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-teal-50 to-amber-50 min-h-screen flex flex-col">

    <?php include 'navbar.php'; ?>

    <main class="flex-grow main-content p-8 pt-28">
        <div class="container mx-auto">
            <h1 class="text-5xl font-bold text-gray-800 text-center mb-8">Lessons</h1>
            <p class="text-xl text-gray-600 text-center mb-12">Expand your knowledge with our Islamic lessons. Complete a lesson to unlock its quiz and earn points!</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (empty($lessons)): ?>
                    <p class="text-center text-gray-600 lg:col-span-3">No lessons available yet. Please check back later!</p>
                <?php else: ?>
                    <?php foreach ($lessons as $lesson): ?>
                        <div class="lesson-card bg-white rounded-xl shadow-lg p-6 relative" data-lesson-id="<?= htmlspecialchars($lesson['id']); ?>">
                            <?php if ($lesson['is_completed'] > 0): ?>
                                <div class="completed-overlay flex-col space-y-2">
                                    <i class="fas fa-check-circle text-4xl mb-2"></i>
                                    <span>Lesson Completed</span>
                                </div>
                            <?php endif; ?>
                            <h2 class="text-2xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($lesson['title']); ?></h2>
                            <p class="text-gray-600 mb-4">
                                <?= substr(htmlspecialchars($lesson['content']), 0, 150); ?>...
                            </p>
                            <div class="flex flex-col space-y-2">
                                <button class="read-lesson-btn bg-teal-500 hover:bg-teal-600 text-white font-semibold py-2 px-4 rounded-full shadow-lg transition duration-300">
                                    <i class="fas fa-book-reader mr-2"></i> Read Lesson
                                </button>
                                <button class="take-quiz-btn bg-orange-500 text-white font-semibold py-2 px-4 rounded-full shadow-lg transition duration-300 <?= ($lesson['is_completed'] > 0 && $lesson['has_quiz'] > 0) ? '' : 'opacity-50 cursor-not-allowed'; ?>" 
                                    <?= ($lesson['is_completed'] > 0 && $lesson['has_quiz'] > 0) ? '' : 'disabled'; ?>>
                                    <i class="fas fa-question-circle mr-2"></i> Take Quiz
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

  

    <!-- Lesson Modal -->
    <div id="lesson-modal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center hidden z-50">
        <div class="bg-white p-8 rounded-lg shadow-xl text-center max-w-2xl w-full mx-4 relative overflow-y-auto max-h-[90vh]">
            <button id="close-lesson-modal-btn" class="absolute top-4 right-4 text-gray-500 hover:text-gray-700">
                <i class="fas fa-times-circle text-3xl"></i>
            </button>
            <h3 id="lesson-modal-title" class="text-4xl font-bold text-gray-800 mb-4"></h3>
            <div id="lesson-modal-content" class="text-gray-700 text-left leading-relaxed"></div>
        </div>
    </div>

    <!-- Quiz Modal -->
    <div id="quiz-modal" class="fixed inset-0 bg-gray-900 bg-opacity-75 flex items-center justify-center hidden z-50">
        <div class="bg-white p-8 rounded-lg shadow-xl text-center max-w-xl w-full mx-4 relative overflow-y-auto max-h-[90vh]">
            <button id="close-quiz-modal-btn" class="absolute top-4 right-4 text-gray-500 hover:text-gray-700">
                <i class="fas fa-times-circle text-3xl"></i>
            </button>
            <h3 class="text-4xl font-bold text-gray-800 mb-6">Quiz Time!</h3>
            <div id="quiz-questions-container" class="space-y-6 text-left">
                <!-- Quiz questions will be inserted here by JavaScript -->
            </div>
            <button id="submit-quiz-btn" class="mt-8 bg-teal-600 hover:bg-teal-700 text-white font-bold py-3 px-6 rounded-full shadow-lg transition duration-300 w-full">
                Submit Quiz
            </button>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const lessonModal = document.getElementById('lesson-modal');
            const lessonModalTitle = document.getElementById('lesson-modal-title');
            const lessonModalContent = document.getElementById('lesson-modal-content');
            const closeLessonModalBtn = document.getElementById('close-lesson-modal-btn');
            const quizModal = document.getElementById('quiz-modal');
            const quizQuestionsContainer = document.getElementById('quiz-questions-container');
            const submitQuizBtn = document.getElementById('submit-quiz-btn');
            const closeQuizModalBtn = document.getElementById('close-quiz-modal-btn');

            let currentLessonId = null;
            let currentQuizId = null;

            // Handle "Read Lesson" button click
            document.querySelectorAll('.read-lesson-btn').forEach(button => {
                button.addEventListener('click', async (e) => {
                    const card = e.currentTarget.closest('.lesson-card');
                    currentLessonId = card.dataset.lessonId;

                    try {
                        const response = await fetch('child_lessons.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `action=get_lesson_content&lesson_id=${currentLessonId}`
                        });
                        const data = await response.json();
                        if (data.success) {
                            lessonModalTitle.innerHTML = htmlspecialchars_decode(data.lesson.title);
                            lessonModalContent.innerHTML = htmlspecialchars_decode(data.lesson.content);
                            lessonModal.classList.remove('hidden');

                            // Mark lesson as read/completed
                            const completeResponse = await fetch('child_lessons.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=complete_lesson&lesson_id=${currentLessonId}`
                            });
                            const completeData = await completeResponse.json();
                            if (completeData.success) {
                                // Check if this is the first time completing the lesson
                                if (completeData.message.includes("You earned")) {
                                    App.showMessage('Lesson Completed!', completeData.message);
                                }
                                // Dynamically enable the quiz button for this card
                                const quizBtn = card.querySelector('.take-quiz-btn');
                                quizBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                                quizBtn.removeAttribute('disabled');
                                
                                // Show completed overlay if it's the first time
                                const completedOverlay = card.querySelector('.completed-overlay');
                                if (!completedOverlay) {
                                    const overlayDiv = document.createElement('div');
                                    overlayDiv.className = 'completed-overlay flex-col space-y-2';
                                    overlayDiv.innerHTML = '<i class="fas fa-check-circle text-4xl mb-2"></i><span>Lesson Completed</span>';
                                    card.appendChild(overlayDiv);
                                }

                            } else {
                                App.showMessage('Error', completeData.message);
                            }

                        } else {
                            App.showMessage('Error', data.message);
                        }
                    } catch (error) {
                        console.error('Error fetching lesson:', error);
                        App.showMessage('Error', 'An error occurred while fetching the lesson.');
                    }
                });
            });

            // Handle "Take Quiz" button click
            document.querySelectorAll('.take-quiz-btn').forEach(button => {
                button.addEventListener('click', async (e) => {
                    if (e.currentTarget.hasAttribute('disabled')) {
                        App.showMessage('Heads up!', 'You must complete the lesson first to take the quiz!');
                        return;
                    }

                    const card = e.currentTarget.closest('.lesson-card');
                    const lessonId = card.dataset.lessonId;

                    try {
                        const response = await fetch('child_lessons.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `action=get_quiz_questions&lesson_id=${lessonId}`
                        });
                        const data = await response.json();

                        if (data.success) {
                            currentQuizId = data.quiz_id;
                            renderQuiz(data.questions);
                            quizModal.classList.remove('hidden');
                        } else {
                            App.showMessage('Error', data.message);
                        }
                    } catch (error) {
                        console.error('Error fetching quiz:', error);
                        App.showMessage('Error', 'An error occurred while fetching the quiz.');
                    }
                });
            });

            // Handle Quiz Submission
            submitQuizBtn.addEventListener('click', async () => {
                const answers = {};
                document.querySelectorAll('#quiz-questions-container .question').forEach(questionDiv => {
                    const questionId = questionDiv.dataset.questionId;
                    const selectedOption = questionDiv.querySelector('input[type="radio"]:checked');
                    if (selectedOption) {
                        answers[questionId] = selectedOption.value;
                    }
                });

                if (Object.keys(answers).length === 0) {
                    App.showMessage('Warning', 'Please select at least one answer.');
                    return;
                }
                
                try {
                    const response = await fetch('child_lessons.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=submit_quiz&quiz_id=${currentQuizId}&answers=${encodeURIComponent(JSON.stringify(answers))}`
                    });
                    const data = await response.json();
                    if (data.success) {
                        App.showMessage(data.passed ? 'Quiz Passed!' : 'Quiz Failed!', data.message, 'info', () => {
                            if (data.passed) {
                                quizModal.classList.add('hidden');
                                window.location.reload(); // Reload to update quiz passed status
                            }
                        });
                    } else {
                        App.showMessage('Error', data.message || 'Failed to submit quiz.');
                    }
                } catch (error) {
                    console.error('Error submitting quiz:', error);
                    App.showMessage('Error', 'An error occurred while submitting the quiz.');
                }
            });

            // Close Lesson Modal
            closeLessonModalBtn.addEventListener('click', () => {
                lessonModal.classList.add('hidden');
            });
            
            // Close Quiz Modal
            closeQuizModalBtn.addEventListener('click', () => {
                quizModal.classList.add('hidden');
            });

            // Function to render the quiz questions dynamically
            function renderQuiz(questions) {
                quizQuestionsContainer.innerHTML = ''; // Clear previous questions
                questions.forEach((question, index) => {
                    const questionDiv = document.createElement('div');
                    questionDiv.className = 'bg-gray-100 p-6 rounded-lg shadow-sm question';
                    questionDiv.dataset.questionId = question.id;
                    
                    const questionText = document.createElement('p');
                    questionText.className = 'text-lg font-semibold text-gray-800 mb-4';
                    questionText.innerHTML = `${index + 1}. ${htmlspecialchars_decode(question.question_text)}`;
                    questionDiv.appendChild(questionText);

                    const optionsDiv = document.createElement('div');
                    optionsDiv.className = 'space-y-3';
                    question.options.forEach(option => {
                        const optionLabel = document.createElement('label');
                        optionLabel.className = 'flex items-center space-x-3 text-gray-700 cursor-pointer p-3 rounded-lg hover:bg-teal-50 transition duration-200';
                        
                        const optionInput = document.createElement('input');
                        optionInput.type = 'radio';
                        optionInput.name = `question_${question.id}`;
                        optionInput.value = option.id;
                        optionInput.className = 'form-radio h-5 w-5 text-teal-600 focus:ring-teal-500';
                        
                        const optionText = document.createElement('span');
                        optionText.innerHTML = htmlspecialchars_decode(option.option_text);
                        
                        optionLabel.appendChild(optionInput);
                        optionLabel.appendChild(optionText);
                        optionsDiv.appendChild(optionLabel);
                    });
                    questionDiv.appendChild(optionsDiv);
                    quizQuestionsContainer.appendChild(questionDiv);
                });
            }

            // Helper for HTML escaping
            function htmlspecialchars(str) {
                if (typeof str !== 'string') return str;
                return str.replace(/&/g, '&amp;')
                          .replace(/</g, '&lt;')
                          .replace(/>/g, '&gt;')
                          .replace(/"/g, '&quot;')
                          .replace(/'/g, '&#039;');
            }
             // Helper for HTML un-escaping
            function htmlspecialchars_decode(str) {
                if (typeof str !== 'string') return str;
                return str.replace(/&amp;/g, '&')
                          .replace(/&lt;/g, '<')
                          .replace(/&gt;/g, '>')
                          .replace(/&quot;/g, '"')
                          .replace(/&#039;/g, "'");
            }
        });
    </script>
</body>
</html>
