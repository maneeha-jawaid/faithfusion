// script.js

// The global App object contains all the core functionality for the client-side
// of the application, including game logic and UI helpers.
const App = {
    // ============================
    // Game Data
    // ============================
    memoryGameCards: ['Allah', 'Prophet Muhammad', 'Quran', 'Kaaba', 'Salah', 'Zakat', 'Sawm', 'Hajj', 'Shahada', 'Hadith'],
    wordScrambleWords: ['Mosque', 'Imam', 'Wudu', 'Dua', 'Sunnah', 'Jannah', 'Ramadan', 'Islam'],
    hajjSteps: [
        {
            text: "Step 1: Ihram. We begin Hajj by entering a state of consecration called Ihram. We wear special simple clothes.",
            image: "https://placehold.co/600x400/20c997/ffffff?text=Ihram"
        },
        {
            text: "Step 2: Tawaf. We walk around the Kaaba seven times in a counter-clockwise direction.",
            image: "https://placehold.co/600x400/20c997/ffffff?text=Tawaf"
        },
        {
            text: "Step 3: Sa'i. We walk back and forth between the hills of Safa and Marwah seven times.",
            image: "https://placehold.co/600x400/20c997/ffffff?text=Sa'i"
        },
        {
            text: "Step 4: Arafat. We gather on the plains of Mount Arafat to pray and reflect. This is the most important part of Hajj.",
            image: "https://placehold.co/600x400/20c997/ffffff?text=Arafat"
        },
        {
            text: "Step 5: Rami al-Jamarat. We throw pebbles at three stone pillars to symbolically repel evil.",
            image: "https://placehold.co/600x400/20c997/ffffff?text=Rami"
        },
        {
            text: "Step 6: Eid al-Adha. We celebrate the 'Festival of Sacrifice' and complete the major rites.",
            image: "https://placehold.co/600x400/20c997/ffffff?text=Eid"
        }
    ],

    // ============================
    // UI Helper Functions
    // ============================

    /**
     * Displays a custom modal message box instead of using alert() or confirm().
     * @param {string} title The title of the message box.
     * @param {string} message The main message content.
     * @param {string} type 'info' for a simple message, 'confirm' for a confirmation prompt.
     * @param {Function} [callback] The function to execute if the 'OK' or 'Yes' button is clicked.
     */
    showMessage: function(title, message, type = 'info', callback = null) {
        const box = document.getElementById('message-box');
        const titleEl = document.getElementById('message-box-title');
        const contentEl = document.getElementById('message-box-content');
        const okBtn = document.getElementById('message-box-ok');
        const cancelBtn = document.getElementById('message-box-cancel');

        titleEl.innerText = title;
        contentEl.innerText = message;
        
        cancelBtn.classList.add('hidden');
        okBtn.innerText = 'OK';
        okBtn.onclick = () => {
            box.classList.add('hidden');
            if (callback) callback();
        };

        if (type === 'confirm') {
            cancelBtn.classList.remove('hidden');
            okBtn.innerText = 'Yes';
            cancelBtn.onclick = () => {
                box.classList.add('hidden');
            };
        }
        box.classList.remove('hidden');
    },

    // ============================
    // Memory Game
    // ============================
    initMemoryGame: function() {
        const gameContainer = document.getElementById('memory-game');
        if (!gameContainer) return;
        
        gameContainer.innerHTML = `
            <div id="memory-grid" class="grid grid-cols-4 gap-4 p-4 md:grid-cols-5 lg:grid-cols-6 max-w-5xl mx-auto"></div>
            <div id="memory-message" class="text-xl font-bold text-center mt-4 text-green-700"></div>
            <div class="flex justify-center mt-6">
                <button id="memory-reset-btn" class="bg-teal-500 hover:bg-teal-600 text-white font-bold py-2 px-6 rounded-full shadow-lg transition duration-300">Reset Game</button>
            </div>
        `;
        
        const grid = document.getElementById('memory-grid');
        const message = document.getElementById('memory-message');
        const resetBtn = document.getElementById('memory-reset-btn');
        let cards = [...this.memoryGameCards, ...this.memoryGameCards];
        let flippedCards = [];
        let matchedPairs = 0;
        let isProcessing = false;

        cards.sort(() => 0.5 - Math.random());

        cards.forEach(cardText => {
            const card = document.createElement('div');
            card.classList.add('memory-card', 'bg-teal-200', 'rounded-lg', 'shadow-md', 'p-4', 'flex', 'items-center', 'justify-center', 'cursor-pointer', 'transform', 'transition-all', 'duration-300', 'hover:scale-105');
            card.dataset.cardText = cardText;
            card.innerHTML = `<span class="font-bold text-gray-800 hidden">${cardText}</span>`;
            
            card.addEventListener('click', () => {
                if (isProcessing || flippedCards.length >= 2 || card.classList.contains('matched') || card.classList.contains('flipped')) {
                    return;
                }
                
                card.classList.add('flipped');
                card.querySelector('span').classList.remove('hidden');
                flippedCards.push(card);
                
                if (flippedCards.length === 2) {
                    isProcessing = true;
                    if (flippedCards[0].dataset.cardText === flippedCards[1].dataset.cardText) {
                        matchedPairs++;
                        flippedCards[0].classList.add('matched');
                        flippedCards[1].classList.add('matched');
                        isProcessing = false;
                        flippedCards = [];
                        if (matchedPairs === this.memoryGameCards.length) {
                            message.innerText = "Congratulations! You won!";
                        }
                    } else {
                        setTimeout(() => {
                            flippedCards[0].classList.remove('flipped');
                            flippedCards[1].classList.remove('flipped');
                            flippedCards[0].querySelector('span').classList.add('hidden');
                            flippedCards[1].querySelector('span').classList.add('hidden');
                            flippedCards = [];
                            isProcessing = false;
                        }, 1000);
                    }
                }
            });
            grid.appendChild(card);
        });

        resetBtn.addEventListener('click', this.initMemoryGame.bind(this));
    },

    // ============================
    // Word Scramble Game
    // ============================
    currentScrambleWord: null,
    nextScrambleWord: function() {
        const gameContainer = document.getElementById('word-scramble-game-container');
        if (!gameContainer) return;

        const wordDisplay = document.getElementById('scramble-word-display');
        const feedback = document.getElementById('scramble-feedback');
        const input = document.getElementById('scramble-input');
        const submitBtn = document.getElementById('scramble-submit-btn');

        // Get a random word from the list
        let word = this.wordScrambleWords[Math.floor(Math.random() * this.wordScrambleWords.length)];
        this.currentScrambleWord = word.toLowerCase();
        
        // Scramble the word
        let scrambledWord = word.split('').sort(() => 0.5 - Math.random()).join('');
        // Ensure the scrambled word isn't the same as the original
        while (scrambledWord === word) {
             scrambledWord = word.split('').sort(() => 0.5 - Math.random()).join('');
        }
        wordDisplay.innerText = scrambledWord;
        feedback.innerText = '';
        input.value = '';
        input.focus();
    },

    initWordScrambleGame: function() {
        const gameContainer = document.getElementById('word-scramble-game-container');
        if (!gameContainer) return;
        
        const feedback = document.getElementById('scramble-feedback');
        const input = document.getElementById('scramble-input');
        const submitBtn = document.getElementById('scramble-submit-btn');
        const nextBtn = document.getElementById('scramble-next-btn');

        submitBtn.addEventListener('click', () => {
            const userAnswer = input.value.trim().toLowerCase();
            if (userAnswer === this.currentScrambleWord) {
                feedback.innerText = 'Correct! Great job!';
                feedback.classList.remove('text-red-500');
                feedback.classList.add('text-green-500');
            } else {
                feedback.innerText = 'Oops! Try again.';
                feedback.classList.remove('text-green-500');
                feedback.classList.add('text-red-500');
            }
        });

        nextBtn.addEventListener('click', () => {
            this.nextScrambleWord();
        });

        // Initialize the first word
        this.nextScrambleWord();
    },

    // ============================
    // Collect Items Game
    // ============================
    initCollectItemsGame: function() {
        const gameContainer = document.getElementById('collect-items-game-container');
        if (!gameContainer) return;
        
        const items = ['⭐️', '🌙', '🕌', '📖', '🤲'];
        let score = 0;
        let timer = 30;
        let itemInterval;
        let timerInterval;

        const scoreEl = document.getElementById('collect-score');
        const timerEl = document.getElementById('collect-timer');
        const startBtn = document.getElementById('collect-start-btn');
        const gameArea = document.getElementById('collect-game-area');

        scoreEl.innerText = `Score: ${score}`;
        timerEl.innerText = `Time: ${timer}`;
        gameArea.innerHTML = '';

        const spawnItem = () => {
            if (timer <= 0) return;
            const item = document.createElement('div');
            item.className = 'absolute text-4xl cursor-pointer transition-all duration-300 transform hover:scale-125';
            item.innerText = items[Math.floor(Math.random() * items.length)];
            item.style.left = `${Math.random() * (gameArea.offsetWidth - 50)}px`;
            item.style.top = `${Math.random() * (gameArea.offsetHeight - 50)}px`;
            
            item.addEventListener('click', () => {
                score++;
                scoreEl.innerText = `Score: ${score}`;
                item.remove();
            });
            
            gameArea.appendChild(item);
            
            setTimeout(() => {
                if (item.parentNode) {
                    item.remove();
                }
            }, 3000);
        };
        
        const startGame = () => {
            score = 0;
            timer = 30;
            scoreEl.innerText = `Score: ${score}`;
            timerEl.innerText = `Time: ${timer}`;
            gameArea.innerHTML = '';
            
            startBtn.classList.add('hidden');
            
            timerInterval = setInterval(() => {
                timer--;
                timerEl.innerText = `Time: ${timer}`;
                if (timer <= 0) {
                    clearInterval(timerInterval);
                    clearInterval(itemInterval);
                    this.showMessage('Game Over!', `You collected ${score} items.`, 'info', () => {
                        startBtn.classList.remove('hidden');
                    });
                }
            }, 1000);
            
            itemInterval = setInterval(spawnItem, 1000);
        };
        
        startBtn.addEventListener('click', startGame);
    },

    // ============================
    // Calligraphy Tracing Game
    // ============================
    initCalligraphyGame: function() {
        const gameContainer = document.getElementById('calligraphy-tracing-game-container');
        if (!gameContainer) return;

        const canvas = document.getElementById('calligraphy-canvas');
        const ctx = canvas.getContext('2d');
        const clearBtn = document.getElementById('calligraphy-clear-btn');
        let isDrawing = false;
        
        // Resize canvas to fit container
        const resizeCanvas = () => {
            canvas.width = gameContainer.clientWidth - 40; // Subtract padding
            canvas.height = Math.min(400, gameContainer.clientHeight - 40);
        };
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        // Define a simple shape to trace (e.g., Arabic letter 'Alif' represented as a line)
        const tracePaths = [{
            path: [
                { x: canvas.width / 2, y: canvas.height * 0.8 },
                { x: canvas.width / 2, y: canvas.height * 0.2 }
            ],
            strokeColor: '#3498db'
        }];

        const drawTracePath = () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.lineWidth = 10;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            
            tracePaths.forEach(pathData => {
                ctx.strokeStyle = pathData.strokeColor;
                ctx.beginPath();
                ctx.moveTo(pathData.path[0].x, pathData.path[0].y);
                pathData.path.forEach(point => {
                    ctx.lineTo(point.x, point.y);
                });
                ctx.stroke();
            });
        };
        
        drawTracePath();

        const startDrawing = (e) => {
            isDrawing = true;
            ctx.beginPath();
            ctx.moveTo(e.offsetX, e.offsetY);
        };
        
        const stopDrawing = () => {
            isDrawing = false;
            ctx.closePath();
        };

        const draw = (e) => {
            if (!isDrawing) return;
            ctx.strokeStyle = '#e74c3c'; // User's drawing color
            ctx.lineWidth = 10;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.lineTo(e.offsetX, e.offsetY);
            ctx.stroke();
        };

        canvas.addEventListener('mousedown', startDrawing);
        canvas.addEventListener('mouseup', stopDrawing);
        canvas.addEventListener('mousemove', draw);
        canvas.addEventListener('mouseout', stopDrawing);
        
        // Touch events for mobile
        canvas.addEventListener('touchstart', (e) => {
            e.preventDefault();
            const touch = e.touches[0];
            const rect = canvas.getBoundingClientRect();
            startDrawing({ offsetX: touch.clientX - rect.left, offsetY: touch.clientY - rect.top });
        });
        canvas.addEventListener('touchend', stopDrawing);
        canvas.addEventListener('touchmove', (e) => {
            e.preventDefault();
            const touch = e.touches[0];
            const rect = canvas.getBoundingClientRect();
            draw({ offsetX: touch.clientX - rect.left, offsetY: touch.clientY - rect.top });
        });
        
        clearBtn.addEventListener('click', drawTracePath);
    },

    // ============================
    // Hajj Simulator
    // ============================
    currentHajjStepIndex: 0,
    initHajjSimulator: function() {
        const gameContainer = document.getElementById('hajj-simulator-game-container');
        if (!gameContainer) return;
        
        const stepTextEl = document.getElementById('hajj-step-text');
        const stepImageEl = document.getElementById('hajj-step-image');
        const nextBtn = document.getElementById('hajj-next-btn');
        const prevBtn = document.getElementById('hajj-prev-btn');
        
        this.currentHajjStepIndex = 0;
        this.updateHajjStep(stepTextEl, stepImageEl, nextBtn, prevBtn);

        nextBtn.addEventListener('click', () => {
            if (this.currentHajjStepIndex < this.hajjSteps.length - 1) {
                this.currentHajjStepIndex++;
                this.updateHajjStep(stepTextEl, stepImageEl, nextBtn, prevBtn);
            }
        });

        prevBtn.addEventListener('click', () => {
            if (this.currentHajjStepIndex > 0) {
                this.currentHajjStepIndex--;
                this.updateHajjStep(stepTextEl, stepImageEl, nextBtn, prevBtn);
            }
        });
    },

    updateHajjStep: function(stepTextEl, stepImageEl, nextBtn, prevBtn) {
        const currentStep = this.hajjSteps[this.currentHajjStepIndex];
        stepTextEl.innerText = currentStep.text;
        stepImageEl.src = currentStep.image;
        stepImageEl.alt = currentStep.text;

        nextBtn.disabled = this.currentHajjStepIndex === this.hajjSteps.length - 1;
        prevBtn.disabled = this.currentHajjStepIndex === 0;
        
        nextBtn.classList.toggle('opacity-50', nextBtn.disabled);
        nextBtn.classList.toggle('cursor-not-allowed', nextBtn.disabled);
        prevBtn.classList.toggle('opacity-50', prevBtn.disabled);
        prevBtn.classList.toggle('cursor-not-allowed', prevBtn.disabled);
    },

    // ============================
    // Quiz Challenge Game
    // ============================
    quizData: [
        {
            question: "Which of the following is NOT one of the five pillars of Islam?",
            options: ["Salah (Prayer)", "Sawm (Fasting)", "Wudu (Ablution)", "Shahada (Declaration of faith)"],
            answer: "Wudu (Ablution)"
        },
        {
            question: "Who is known as the 'Seal of the Prophets'?",
            options: ["Prophet Musa (Moses)", "Prophet Muhammad (PBUH)", "Prophet Isa (Jesus)", "Prophet Adam"],
            answer: "Prophet Muhammad (PBUH)"
        },
        {
            question: "What is the name of the holy book of Islam?",
            options: ["The Bible", "The Torah", "The Quran", "The Vedas"],
            answer: "The Quran"
        }
    ],
    
    currentQuizIndex: 0,
    correctAnswers: 0,
    
    initGameQuiz: function() {
        const gameContainer = document.getElementById('quiz-challenge-game-container');
        if (!gameContainer) return;
        
        const startBtn = document.getElementById('quiz-start-btn');
        const quizContent = document.getElementById('quiz-content');
        const resultEl = document.getElementById('quiz-result');
        
        startBtn.classList.remove('hidden');
        quizContent.classList.add('hidden');
        resultEl.classList.add('hidden');
        
        startBtn.onclick = () => {
            this.currentQuizIndex = 0;
            this.correctAnswers = 0;
            quizContent.classList.remove('hidden');
            startBtn.classList.add('hidden');
            this.loadQuizQuestion();
        };
    },
    
    loadQuizQuestion: function() {
        const quizContent = document.getElementById('quiz-content');
        const resultEl = document.getElementById('quiz-result');
        
        if (this.currentQuizIndex >= this.quizData.length) {
            resultEl.innerText = `Quiz Complete! You got ${this.correctAnswers} out of ${this.quizData.length} correct.`;
            resultEl.classList.remove('hidden');
            quizContent.classList.add('hidden');
            return;
        }
        
        const currentQuestion = this.quizData[this.currentQuizIndex];
        const questionEl = document.getElementById('quiz-question');
        const optionsContainer = document.getElementById('quiz-options');
        
        questionEl.innerText = currentQuestion.question;
        optionsContainer.innerHTML = '';
        
        currentQuestion.options.forEach(option => {
            const optionBtn = document.createElement('button');
            optionBtn.className = 'bg-gray-100 hover:bg-gray-200 text-gray-800 font-semibold py-3 px-6 rounded-lg transition duration-300 transform hover:scale-105 shadow-md';
            optionBtn.innerText = option;
            optionBtn.onclick = () => this.checkQuizAnswer(option);
            optionsContainer.appendChild(optionBtn);
        });
    },
    
    checkQuizAnswer: function(selectedOption) {
        const currentQuestion = this.quizData[this.currentQuizIndex];
        if (selectedOption === currentQuestion.answer) {
            this.correctAnswers++;
            this.showMessage('Correct!', 'You got it right! Good job.', 'info', () => {
                this.currentQuizIndex++;
                this.loadQuizQuestion();
            });
        } else {
            this.showMessage('Incorrect', `The correct answer was "${currentQuestion.answer}".`, 'info', () => {
                this.currentQuizIndex++;
                this.loadQuizQuestion();
            });
        }
    }
};

// ============================
// Event Listeners
// ============================

document.addEventListener('DOMContentLoaded', () => {
    // Select all game card elements
    const gameCards = document.querySelectorAll('.game-card');
    // Select all game container elements
    const gameContainers = document.querySelectorAll('[id$="-game-container"]');

    gameCards.forEach(card => {
        card.addEventListener('click', (e) => {
            const gameId = e.currentTarget.dataset.game;

            // Log the gameId to confirm the click is registered
            console.log("Game card clicked:", gameId);

            // Hide all game containers first
            gameContainers.forEach(container => {
                container.classList.add('hidden');
            });

            // Show the selected game container
            const selectedGameContainer = document.getElementById(`${gameId}-game-container`);
            if (selectedGameContainer) {
                selectedGameContainer.classList.remove('hidden');
                console.log("Showing game container:", `${gameId}-game-container`);

                // Initialize the specific game based on its ID
                switch (gameId) {
                    case 'memory-game':
                        App.initMemoryGame();
                        break;
                    case 'word-scramble':
                        App.initWordScrambleGame();
                        break;
                    case 'collect-items':
                        App.initCollectItemsGame();
                        break;
                    case 'calligraphy-tracing':
                        App.initCalligraphyGame();
                        break;
                    case 'hajj-simulator':
                        App.initHajjSimulator();
                        break;
                    case 'quiz-challenge':
                        App.initGameQuiz();
                        break;
                    default:
                        console.error(`Unknown game ID: ${gameId}`);
                }
            } else {
                console.error(`Container for gameId "${gameId}" not found.`);
            }
        });
    });
});
