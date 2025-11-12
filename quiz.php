<?php
require 'config.php';
require 'functions.php';
redirect_if_not_logged_in();

// Buscar as configurações do quiz definidas no painel administrativo
$quiz_settings = $_SESSION['quiz_settings'] ?? [
    'tf_questions' => 2,
    'mc_questions' => 3,
    'total_questions' => 5
];

$total_questions = $quiz_settings['total_questions'];
$tf_count = $quiz_settings['tf_questions'];
$mc_count = $quiz_settings['mc_questions'];

// Buscar perguntas aleatórias baseadas nas configurações
$questions = [];

// Buscar perguntas Verdadeiro/Falso
if ($tf_count > 0) {
    $tf_questions = $pdo->prepare("SELECT * FROM questions WHERE type = 'tf' ORDER BY RAND() LIMIT ?");
    $tf_questions->execute([$tf_count]);
    $questions = array_merge($questions, $tf_questions->fetchAll());
}

// Buscar perguntas Múltipla Escolha
if ($mc_count > 0) {
    $mc_questions = $pdo->prepare("SELECT * FROM questions WHERE type = 'mc' ORDER BY RAND() LIMIT ?");
    $mc_questions->execute([$mc_count]);
    $questions = array_merge($questions, $mc_questions->fetchAll());
}

// Baralhar as perguntas
shuffle($questions);

// Se não houver perguntas suficientes, redirecionar
if (count($questions) === 0) {
    $_SESSION['error'] = "Não há perguntas disponíveis para o quiz.";
    header('Location: home.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Interativo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #6f6e70ff 100%);
            min-height: 100vh;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .quiz-container {
            width: 100%;
            max-width: 500px;
            position: relative;
        }

        /* CARROSSEL */
        .carousel {
            position: relative;
            overflow: hidden;
        }

        .carousel-inner {
            display: flex;
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .quiz-card {
            min-width: 100%;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 0;
            margin-bottom: 0;
            overflow: hidden;
            border: none;
            display: none;
        }

        .quiz-card.active {
            display: block;
        }

        /* CABEÇALHO */
        .card-header {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            padding: 30px;
            position: relative;
            overflow: hidden;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            transform: rotate(45deg);
        }

        .card-number {
            font-size: 14px;
            font-weight: 600;
            opacity: 0.9;
            margin-bottom: 8px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            line-height: 1.4;
            color: white;
            position: relative;
            z-index: 2;
        }

        /* CONTEÚDO DA PERGUNTA */
        .card-content {
            padding: 35px 30px;
        }

        .options-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .option {
            display: flex;
            align-items: center;
            padding: 18px 20px;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .option::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 0;
            background: linear-gradient(90deg, #4361ee, #3a0ca3);
            transition: width 0.3s ease;
            z-index: 1;
        }

        .option:hover {
            background: #f1f5f9;
            border-color: #cbd5e0;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .option:hover::before {
            width: 4px;
        }

        .option.selected {
            background: white;
            border-color: #4361ee;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.2);
        }

        .option.selected::before {
            width: 6px;
        }

        .option input[type="radio"] {
            margin-right: 16px;
            width: 20px;
            height: 20px;
            accent-color: #4361ee;
            position: relative;
            z-index: 2;
        }

        .option-label {
            font-weight: 500;
            font-size: 16px;
            color: #4a5568;
            position: relative;
            z-index: 2;
            transition: color 0.3s ease;
        }

        .option.selected .option-label {
            color: #2d3748;
            font-weight: 600;
        }

        /* CONTROLES DO CARROSSEL */
        .carousel-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 25px 30px;
            margin-top: 25px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: none;
        }

        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            color: white;
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.3);
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(67, 97, 238, 0.4);
        }

        .btn-outline {
            background: white;
            color: #4361ee;
            border: 2px solid #4361ee;
        }

        .btn-outline:hover {
            background: #4361ee;
            color: white;
            transform: translateY(-2px);
        }


        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }

        .progress-info {
            text-align: center;
            flex: 1;
            margin: 0 30px;
        }

        .progress-text {
            color: #718096;
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            border-radius: 10px;
            transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .navigation-buttons {
            display: flex;
            gap: 12px;
        }

        .main-buttons {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .question-indicators {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 25px;
        }

        .indicator {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: #cbd5e0;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .indicator.active {
            background: #4361ee;
            transform: scale(1.2);
        }

        .indicator.answered {
            background: #10b981;
        }

        .menu-btn {
            position: absolute;
            top: -60px;
            left: 0;
            background: rgba(255, 255, 255, 0.9);
            color: #4361ee;
            border: 2px solid #4361ee;
            padding: 12px 20px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .menu-btn:hover {
            background: #4361ee;
            color: white;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            body {
                padding: 20px 15px;
            }

            .carousel-controls {
                flex-direction: column;
                gap: 20px;
            }

            .progress-info {
                margin: 10px 0;
                width: 100%;
            }

            .navigation-buttons {
                width: 100%;
                justify-content: space-between;
            }

            .main-buttons {
                width: 100%;
                justify-content: space-between;
            }

            .card-header {
                padding: 25px;
            }

            .card-content {
                padding: 25px;
            }

            .menu-btn {
                position: relative;
                top: 0;
                margin-bottom: 20px;
                align-self: flex-start;
            }
        }

        /* Animações */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .quiz-card.active {
            animation: fadeInUp 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }
    </style>
</head>
<body>
    <div class="quiz-container">
        <!-- Botão para voltar ao menu -->
        <a href="home.php" class="menu-btn">
            <span>←</span>
            Voltar ao Menu
        </a>

        <form method="POST" action="result.php" id="quizForm">
            <div class="carousel">
                <div class="carousel-inner">
                    <?php foreach ($questions as $index => $q): ?>
                        <div class="quiz-card" data-question="<?= $index ?>" id="question-<?= $index ?>">
                            <div class="card-header">
                                <div class="card-number">PERGUNTA <?= $index + 1 ?> DE <?= count($questions) ?></div>
                                <div class="card-title"><?= htmlspecialchars($q['text']) ?></div>
                            </div>
                            <div class="card-content">
                                <div class="options-container">
                                    <?php
                                    $choices = $pdo->prepare("SELECT * FROM choices WHERE question_id = ?");
                                    $choices->execute([$q['id']]);
                                    $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
                                    $letter_index = 0;
                                    foreach ($choices as $c):
                                    ?>
                                        <label class="option">
                                            <input type="radio" name="q<?= $q['id'] ?>" value="<?= $c['id'] ?>" required>
                                            <span class="option-label"><?= $letters[$letter_index++] ?>. <?= htmlspecialchars($c['text']) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Indicadores de perguntas -->
                <div class="question-indicators">
                    <?php foreach ($questions as $index => $q): ?>
                        <div class="indicator" data-question="<?= $index ?>"></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="carousel-controls">
                <div class="main-buttons">
                    <div class="navigation-buttons">
                        <button type="button" class="btn btn-outline" id="prevBtn" disabled>
                            <span>←</span>
                            Anterior
                        </button>
                        <button type="button" class="btn btn-outline" id="nextBtn">
                            Seguinte
                            <span>→</span>
                        </button>
                    </div>
                    
                    
                </div>
                
                <div class="progress-info">
                    <div class="progress-text">
                        Pergunta <span id="currentQuestion">1</span> de <?= count($questions) ?>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progressFill" style="width: <?= (1/count($questions))*100 ?>%"></div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" id="submitBtn" style="display: none;">
                    <span>✓</span>
                    Submeter Respostas
                </button>
            </div>
        </form>
    </div>

    <script>
        class QuizCarousel {
            constructor() {
                this.currentQuestion = 0;
                this.totalQuestions = <?= count($questions) ?>;
                this.answeredQuestions = new Set();
                
                this.elements = {
                    prevBtn: document.getElementById('prevBtn'),
                    nextBtn: document.getElementById('nextBtn'),
                    submitBtn: document.getElementById('submitBtn'),
                    currentQuestion: document.getElementById('currentQuestion'),
                    progressFill: document.getElementById('progressFill'),
                    indicators: document.querySelectorAll('.indicator'),
                    cards: document.querySelectorAll('.quiz-card')
                };

                this.init();
            }

            init() {
                this.showQuestion(this.currentQuestion);
                this.setupEventListeners();
                this.updateNavigation();
            }

            setupEventListeners() {
                this.elements.prevBtn.addEventListener('click', () => this.previousQuestion());
                this.elements.nextBtn.addEventListener('click', () => this.nextQuestion());
                
                // Event listeners para as opções
                document.querySelectorAll('.option').forEach(option => {
                    option.addEventListener('click', (e) => {
                        this.selectOption(e.currentTarget);
                    });
                });

                // Event listeners para os indicadores
                this.elements.indicators.forEach(indicator => {
                    indicator.addEventListener('click', (e) => {
                        const questionIndex = parseInt(e.target.getAttribute('data-question'));
                        this.showQuestion(questionIndex);
                    });
                });
            }

            showQuestion(index) {
                // Esconde todas as perguntas
                this.elements.cards.forEach(card => {
                    card.classList.remove('active');
                });

                // Mostra a pergunta atual
                this.elements.cards[index].classList.add('active');
                this.currentQuestion = index;

                // Atualiza a interface
                this.updateNavigation();
                this.updateProgress();
                this.updateIndicators();
            }

            selectOption(option) {
                const card = option.closest('.quiz-card');
                const questionIndex = parseInt(card.getAttribute('data-question'));
                
                // Remove seleção de todas as opções da mesma pergunta
                card.querySelectorAll('.option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                
                // Seleciona a opção atual
                option.classList.add('selected');
                const radio = option.querySelector('input[type="radio"]');
                radio.checked = true;

                // Marca como respondida
                this.answeredQuestions.add(questionIndex);
                this.updateIndicators();
                this.updateNavigation();
            }

            previousQuestion() {
                if (this.currentQuestion > 0) {
                    this.showQuestion(this.currentQuestion - 1);
                }
            }

            nextQuestion() {
                if (this.currentQuestion < this.totalQuestions - 1) {
                    this.showQuestion(this.currentQuestion + 1);
                }
            }

            updateNavigation() {
                // Botão anterior
                this.elements.prevBtn.disabled = this.currentQuestion === 0;

                // Botão seguinte
                this.elements.nextBtn.disabled = this.currentQuestion === this.totalQuestions - 1;

                // Botão de submeter (mostra apenas na última pergunta)
                if (this.currentQuestion === this.totalQuestions - 1) {
                    this.elements.nextBtn.style.display = 'none';
                    this.elements.submitBtn.style.display = 'inline-flex';
                } else {
                    this.elements.nextBtn.style.display = 'inline-flex';
                    this.elements.submitBtn.style.display = 'none';
                }

                // Atualiza número da pergunta atual
                this.elements.currentQuestion.textContent = this.currentQuestion + 1;
            }

            updateProgress() {
                const progress = ((this.currentQuestion + 1) / this.totalQuestions) * 100;
                this.elements.progressFill.style.width = `${progress}%`;
            }

            updateIndicators() {
                this.elements.indicators.forEach((indicator, index) => {
                    indicator.classList.toggle('active', index === this.currentQuestion);
                    indicator.classList.toggle('answered', this.answeredQuestions.has(index));
                });
            }
        }

        // Inicializar o carrossel quando a página carregar
        document.addEventListener('DOMContentLoaded', () => {
            new QuizCarousel();
        });

        // Validação antes de submeter
        document.getElementById('quizForm').addEventListener('submit', function(e) {
            const totalQuestions = <?= count($questions) ?>;
            const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
            
            if (answeredQuestions < totalQuestions) {
                e.preventDefault();
                alert(`Por favor, responda a todas as ${totalQuestions} perguntas antes de submeter. Já respondeu a ${answeredQuestions} de ${totalQuestions}.`);
                return false;
            }
        });

        // Confirmação ao sair do quiz
        document.querySelectorAll('a[href="home.php"]').forEach(link => {
            link.addEventListener('click', function(e) {
                const answeredQuestions = document.querySelectorAll('input[type="radio"]:checked').length;
                if (answeredQuestions > 0) {
                    if (!confirm('Tem a certeza que pretende sair? O seu progresso será perdido.')) {
                        e.preventDefault();
                    }
                }
            });
        });
    </script>
</body>
</html>