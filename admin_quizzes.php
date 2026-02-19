<?php
// admin_quizzes.php - Admin's quiz management page
require_once 'auth.php';
require_once 'db_connect.php';

// Ensure only admin users can access this page
if (!isLoggedIn() || getUserRole() !== 'admin') {
    header("Location: index.php");
    exit();
}

$adminId = getUserId();

// Handle AJAX requests for quiz management
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'add_quiz' && isset($_POST['lesson_id'])) {
        $lessonId = $_POST['lesson_id'];

        // Start a transaction to ensure all questions and options are inserted together
        $conn->begin_transaction();

        try {
            // Check if a quiz already exists for this lesson
            $stmt_check = $conn->prepare("SELECT COUNT(*) FROM quizzes WHERE lesson_id = ?");
            $stmt_check->bind_param("i", $lessonId);
            $stmt_check->execute();
            $stmt_check->bind_result($count);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count > 0) {
                throw new Exception('A quiz for this lesson already exists. Please choose a different lesson or delete the existing quiz.');
            }

            // Insert the quiz linked to the lesson
            $stmt_quiz = $conn->prepare("INSERT INTO quizzes (lesson_id, created_by) VALUES (?, ?)");
            $stmt_quiz->bind_param("ii", $lessonId, $adminId);
            $stmt_quiz->execute();
            $quizId = $conn->insert_id;
            $stmt_quiz->close();

            // Insert questions and options
            $questions = json_decode($_POST['questions'], true);
            foreach ($questions as $questionData) {
                $questionText = htmlspecialchars($questionData['question_text'], ENT_QUOTES, 'UTF-8');
                $correctOptionText = htmlspecialchars($questionData['correct_option'], ENT_QUOTES, 'UTF-8');
                $otherOptions = array_map('htmlspecialchars', $questionData['options'], array_fill(0, count($questionData['options']), ENT_QUOTES), array_fill(0, count($questionData['options']), 'UTF-8'));
                $allOptions = array_merge([$correctOptionText], $otherOptions);

                $stmt_q = $conn->prepare("INSERT INTO quiz_questions (quiz_id, question_text) VALUES (?, ?)");
                $stmt_q->bind_param("is", $quizId, $questionText);
                $stmt_q->execute();
                $questionId = $conn->insert_id;
                $stmt_q->close();

                foreach ($allOptions as $optionText) {
                    $isCorrect = ($optionText === $correctOptionText);
                    $stmt_o = $conn->prepare("INSERT INTO quiz_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                    $stmt_o->bind_param("isi", $questionId, $optionText, $isCorrect);
                    $stmt_o->execute();
                    $stmt_o->close();
                }
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Quiz added successfully!']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed to add quiz: ' . $e->getMessage()]);
        }
        exit();
    } elseif ($_POST['action'] === 'delete_quiz') {
        $quizId = $_POST['quiz_id'] ?? 0;

        // Start transaction for deletion
        $conn->begin_transaction();

        try {
            // Delete quiz and all related questions and options via CASCADE
            $stmt = $conn->prepare("DELETE FROM quizzes WHERE id = ?");
            $stmt->bind_param("i", $quizId);
            $stmt->execute();
            $stmt->close();
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Quiz deleted successfully.']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed to delete quiz: ' . $e->getMessage()]);
        }
        exit();
    }
}

// Fetch all quizzes with their linked lesson titles
$quizzes = [];
$stmt = $conn->prepare("
    SELECT 
        q.id, 
        l.title as lesson_title,
        COUNT(qq.id) as num_questions
    FROM quizzes q
    JOIN lessons l ON q.lesson_id = l.id
    LEFT JOIN quiz_questions qq ON q.id = qq.quiz_id
    GROUP BY q.id
    ORDER BY q.id DESC
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $quizzes[] = $row;
}
$stmt->close();

// Fetch all lessons for the "Add Quiz" form dropdown
$lessons = [];
$lessons_query = $conn->query("SELECT id, title FROM lessons ORDER BY title ASC");
while ($row = $lessons_query->fetch_assoc()) {
    $lessons[] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes - Faith Fusion</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Bhai+2:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-gray-900 to-gray-800 min-h-screen text-gray-300">

    <?php include 'admin_sidebar.php'; ?>

    <div class="ml-[250px] p-8 pt-12">
        <h1 class="text-4xl font-bold text-center mb-8 text-white">Manage Quizzes</h1>

        <!-- Add Quiz Section -->
        <div class="bg-gray-800 p-8 rounded-xl shadow-lg mb-10">
            <h2 class="text-3xl font-bold text-white mb-6 text-center">Add New Quiz</h2>
            <form id="add-quiz-form" class="space-y-6">
                <div>
                    <label for="lesson-select" class="block text-gray-400 font-semibold mb-2">Select Associated Lesson:</label>
                    <select id="lesson-select" name="lesson_id" required class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="">-- Choose a Lesson --</option>
                        <?php foreach ($lessons as $lesson): ?>
                            <option value="<?= htmlspecialchars($lesson['id']); ?>"><?= htmlspecialchars($lesson['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="questions-container" class="space-y-6">
                    <!-- Dynamic Question Inputs will be added here -->
                </div>

                <div class="flex justify-center space-x-4">
                    <button type="button" id="add-question-btn" class="bg-purple-500 hover:bg-purple-600 text-white font-bold py-2 px-4 rounded-full shadow-lg transition duration-300 flex items-center">
                        <i class="fas fa-plus-circle mr-2"></i> Add Question
                    </button>
                    <button type="submit" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-full shadow-lg transition duration-300 flex items-center">
                        <i class="fas fa-save mr-2"></i> Save Quiz
                    </button>
                </div>
            </form>
        </div>

        <!-- Quizzes List Section -->
        <div class="bg-gray-800 p-8 rounded-xl shadow-lg">
            <h2 class="text-3xl font-bold text-white mb-6 text-center">Existing Quizzes</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-gray-700 rounded-lg shadow-inner">
                    <thead>
                        <tr class="bg-gray-600 text-gray-200 uppercase text-sm leading-normal">
                            <th class="py-3 px-6 text-left">Lesson Title</th>
                            <th class="py-3 px-6 text-left">Questions</th>
                            <th class="py-3 px-6 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-300 text-sm font-light">
                        <?php if (empty($quizzes)): ?>
                            <tr class="hover:bg-gray-700">
                                <td colspan="3" class="py-3 px-6 text-center italic">No quizzes found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($quizzes as $quiz): ?>
                                <tr class="border-b border-gray-600 hover:bg-gray-700">
                                    <td class="py-4 px-6 font-medium text-white"><?= htmlspecialchars($quiz['lesson_title']); ?></td>
                                    <td class="py-4 px-6"><?= htmlspecialchars($quiz['num_questions']); ?></td>
                                    <td class="py-4 px-6 text-center">
                                        <button class="delete-quiz-btn text-red-400 hover:text-red-500 transition duration-300" data-id="<?= htmlspecialchars($quiz['id']); ?>">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

 
    <script src="script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const addQuizForm = document.getElementById('add-quiz-form');
            const questionsContainer = document.getElementById('questions-container');
            const addQuestionBtn = document.getElementById('add-question-btn');
            
            let questionCount = 0;

            const createQuestionBlock = () => {
                questionCount++;
                const questionHtml = `
                    <div class="question-block bg-gray-700 p-6 rounded-lg shadow-inner relative">
                        <button type="button" class="remove-question-btn absolute top-3 right-3 text-red-400 hover:text-red-500 transition duration-300">
                            <i class="fas fa-times-circle text-xl"></i>
                        </button>
                        <h4 class="text-xl font-semibold text-white mb-4">Question #${questionCount}</h4>
                        <div class="space-y-4">
                            <div>
                                <label for="question-text-${questionCount}" class="block text-gray-400 font-medium mb-1">Question Text:</label>
                                <textarea id="question-text-${questionCount}" name="question_text" rows="2" class="w-full p-3 rounded-lg bg-gray-600 border border-gray-500 text-white focus:outline-none focus:ring-2 focus:ring-purple-500" required></textarea>
                            </div>
                            <div>
                                <label for="correct-option-${questionCount}" class="block text-gray-400 font-medium mb-1">Correct Answer:</label>
                                <input type="text" id="correct-option-${questionCount}" name="correct_option" class="w-full p-3 rounded-lg bg-gray-600 border border-gray-500 text-white focus:outline-none focus:ring-2 focus:ring-purple-500" required>
                            </div>
                            <div class="flex items-center space-x-2">
                                <label class="text-gray-400 font-medium">Other Options:</label>
                                <button type="button" class="add-option-btn bg-blue-500 hover:bg-blue-600 text-white text-sm py-1 px-3 rounded-full transition duration-300">
                                    <i class="fas fa-plus-square mr-1"></i> Add
                                </button>
                            </div>
                            <div class="other-options-container space-y-2">
                                <!-- Other options will be added here dynamically -->
                            </div>
                        </div>
                    </div>
                `;
                questionsContainer.insertAdjacentHTML('beforeend', questionHtml);
            };

            const addOptionInput = (container) => {
                const optionHtml = `
                    <div class="flex items-center space-x-2">
                        <input type="text" name="other_option[]" class="w-full p-3 rounded-lg bg-gray-600 border border-gray-500 text-white focus:outline-none focus:ring-2 focus:ring-purple-500" required>
                        <button type="button" class="remove-option-btn text-red-400 hover:text-red-500 transition duration-300"><i class="fas fa-minus-circle"></i></button>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', optionHtml);
            };

            // Initial question block
            createQuestionBlock();

            // Add new question block
            addQuestionBtn.addEventListener('click', () => {
                createQuestionBlock();
            });

            // Handle dynamically added button events
            questionsContainer.addEventListener('click', (e) => {
                if (e.target.closest('.remove-question-btn')) {
                    const block = e.target.closest('.question-block');
                    block.remove();
                } else if (e.target.closest('.add-option-btn')) {
                    const container = e.target.closest('.question-block').querySelector('.other-options-container');
                    addOptionInput(container);
                } else if (e.target.closest('.remove-option-btn')) {
                    e.target.closest('.flex').remove();
                }
            });

            // Form submission
            addQuizForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const lessonId = document.getElementById('lesson-select').value;
                if (!lessonId) {
                    App.showMessage('Error', 'Please select a lesson for this quiz.');
                    return;
                }

                const questions = [];
                let isValid = true;
                document.querySelectorAll('.question-block').forEach(block => {
                    const questionText = block.querySelector('textarea[name="question_text"]').value.trim();
                    const correctOption = block.querySelector('input[name="correct_option"]').value.trim();
                    const otherOptions = Array.from(block.querySelectorAll('input[name="other_option[]"]')).map(input => input.value.trim());

                    if (!questionText || !correctOption || otherOptions.some(opt => !opt)) {
                        isValid = false;
                        App.showMessage('Error', 'Please fill in all question and option fields.');
                        return;
                    }
                    
                    questions.push({
                        question_text: questionText,
                        correct_option: correctOption,
                        options: otherOptions
                    });
                });
                
                if (!isValid) return;

                if (questions.length === 0) {
                    App.showMessage('Error', 'Please add at least one question.');
                    return;
                }

                try {
                    const response = await fetch('admin_quizzes.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=add_quiz&lesson_id=${lessonId}&questions=${encodeURIComponent(JSON.stringify(questions))}`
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
                    console.error('Error submitting quiz form:', error);
                    App.showMessage('Error', 'An error occurred during form submission.');
                }
            });

            // Delete Quiz link/button click
            document.querySelectorAll('.delete-quiz-btn').forEach(button => {
                button.addEventListener('click', (e) => {
                    const quizId = e.currentTarget.dataset.id;
                    App.showMessage('Confirm Delete', 'Are you sure you want to delete this quiz?', 'confirm', async () => {
                        try {
                            const response = await fetch('admin_quizzes.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: `action=delete_quiz&quiz_id=${quizId}`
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
                            console.error('Error deleting quiz:', error);
                            App.showMessage('Error', 'An error occurred during quiz deletion.');
                        }
                    });
                });
            });
        });
    </script>
</body>
</html>
