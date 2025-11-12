<?php
require 'config.php';
require 'functions.php';
redirect_if_not_admin();

$message = '';

// Handle adding questions
if (isset($_POST['add_question'])) {
    $text = sanitize($_POST['question']);
    $type = $_POST['type'];
    $stmt = $pdo->prepare("INSERT INTO questions (text, type) VALUES (?, ?)");
    $stmt->execute([$text, $type]);
    $question_id = $pdo->lastInsertId();

    // Para perguntas Verdadeiro/Falso, garantir que temos as opções corretas
    if ($type == 'tf') {
        $choices = ['Verdadeiro', 'Falso'];
        $correct_index = (int)$_POST['correct'];
        
        foreach ($choices as $index => $choice_text) {
            $is_correct = ($index === $correct_index) ? 1 : 0;
            $stmt2 = $pdo->prepare("INSERT INTO choices (question_id, text, is_correct) VALUES (?, ?, ?)");
            $stmt2->execute([$question_id, $choice_text, $is_correct]);
        }
    } else {
        // Para múltipla escolha, usar as opções do formulário
        foreach ($_POST['choice'] as $index => $choice_text) {
            if (trim($choice_text) == '') continue;
            $is_correct = ((int)$_POST['correct'] === $index) ? 1 : 0;
            $stmt2 = $pdo->prepare("INSERT INTO choices (question_id, text, is_correct) VALUES (?, ?, ?)");
            $stmt2->execute([$question_id, sanitize($choice_text), $is_correct]);
        }
    }

    $message = "Pergunta adicionada com sucesso!";
}

// Handle deleting questions
if (isset($_POST['delete_question'])) {
    $question_id = (int)$_POST['question_id'];
    $pdo->prepare("DELETE FROM choices WHERE question_id = ?")->execute([$question_id]);
    $pdo->prepare("DELETE FROM questions WHERE id = ?")->execute([$question_id]);
    $message = "Pergunta apagada com sucesso!";
}

// Handle deleting users
if (isset($_POST['delete_user'])) {
    $user_id = (int)$_POST['user_id'];
    
    try {
        // Iniciar transação para garantir consistência
        $pdo->beginTransaction();
        
        // Primeiro, eliminar os attempts (resultados) do utilizador
        $pdo->prepare("DELETE FROM attempts WHERE user_id = ?")->execute([$user_id]);
        
        // Depois, eliminar o utilizador
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        $message = "Utilizador eliminado com sucesso!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Erro ao eliminar utilizador: " . $e->getMessage();
    }
}

// Get all questions
$questions = $pdo->query("SELECT * FROM questions ORDER BY created_at DESC")->fetchAll();

// Count questions by type
$tf_questions_count = $pdo->query("SELECT COUNT(*) FROM questions WHERE type = 'tf'")->fetchColumn();
$mc_questions_count = $pdo->query("SELECT COUNT(*) FROM questions WHERE type = 'mc'")->fetchColumn();
$total_questions_count = count($questions);

// Get all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
// Get quiz attempts
$attempts = $pdo->query("
    SELECT a.*, u.username 
    FROM attempts a 
    JOIN users u ON a.user_id = u.id 
    ORDER BY a.created_at DESC
")->fetchAll();

// Handle settings update
if (isset($_POST['save_settings'])) {
    $tf_questions = (int)$_POST['tf_questions'];
    $mc_questions = (int)$_POST['mc_questions'];
    $time_per_question = (int)$_POST['time_per_question'];
    
    // Validate that we don't exceed available questions
    if ($tf_questions > $tf_questions_count) {
        $message = "Erro: Só existem $tf_questions_count perguntas V/F disponíveis!";
    } elseif ($mc_questions > $mc_questions_count) {
        $message = "Erro: Só existem $mc_questions_count perguntas de múltipla escolha disponíveis!";
    } elseif (($tf_questions + $mc_questions) > $total_questions_count) {
        $message = "Erro: Só existem $total_questions_count perguntas no total!";
    } else {
        // Update settings in database or session
        $_SESSION['quiz_settings'] = [
            'tf_questions' => $tf_questions,
            'mc_questions' => $mc_questions,
            'time_per_question' => $time_per_question,
            'total_questions' => $tf_questions + $mc_questions
        ];
        
        $message = "Definições guardadas com sucesso!";
    }
}

// Get current settings or set defaults
$current_settings = $_SESSION['quiz_settings'] ?? [
    'tf_questions' => min(2, $tf_questions_count),
    'mc_questions' => min(3, $mc_questions_count),
    'time_per_question' => 30,
    'total_questions' => min(5, $total_questions_count)
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        :root {
            --primary: #c5d0feff;
            --primary-dark: #787a82ff;
            --secondary: #764ba2;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --background: #f8fafc;
            --surface: #ffffff;
            --text: #1e293b;
            --text-light: #64748b;
        }

        body {
            background: var(--background);
            color: var(--text);
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Navigation Bar */
        .nav-bar {
            width: 260px;
            background: var(--surface);
            border-right: 1px solid #e2e8f0;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .nav-header {
            padding: 0 25px 25px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }

        .nav-title {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 5px;
        }

        .nav-subtitle {
            color: var(--text-light);
            font-size: 0.875rem;
        }

        .nav-tabs {
            display: flex;
            flex-direction: column;
            gap: 5px;
            padding: 0 15px;
        }

        .nav-tab {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            border: none;
            background: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-light);
            font-weight: 500;
            text-align: left;
            width: 100%;
        }

        .nav-tab:hover {
            background: #f1f5f9;
            color: var(--text);
            transform: translateX(5px);
        }

        .nav-tab.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }

        .content-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 30px;
        }

        .welcome-message h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .welcome-message p {
            color: var(--text-light);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Cards */
        .card {
            background: var(--surface);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
            margin-bottom: 25px;
        }

        .card-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text);
        }

        /* Forms */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text);
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-control[readonly] {
            background-color: #f8f9fa;
            border-color: #e2e8f0;
            color: #64748b;
            cursor: not-allowed;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 14px;
        }

        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .table th {
            background: #f8fafc;
            font-weight: 600;
            color: var(--text-light);
        }

        .table tr:hover {
            background: #f8fafc;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--surface);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border-left: 4px solid var(--primary);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--text-light);
            font-size: 0.875rem;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .choice-row {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
        }

        .choice-row input {
            flex: 1;
        }

        .logout-btn {
            position: fixed;
            bottom: 20px;
            left: 20px;
            background: var(--danger);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            z-index: 1000;
        }

        .logout-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }

        .total-display {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-top: 10px;
            font-weight: 600;
        }

        .question-count-info {
            font-size: 0.875rem;
            color: var(--text-light);
            margin-top: 5px;
        }

        .max-limit {
            color: var(--danger);
            font-weight: 600;
        }

        .input-with-info {
            margin-bottom: 5px;
        }

        .actions-column {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .warning-text {
            color: var(--warning);
            font-size: 0.875rem;
            font-style: italic;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Navigation Bar -->
        <nav class="nav-bar">
            <div class="nav-header">
                <div class="nav-title">QuizAdmin</div>
                <div class="nav-subtitle">Painel de Control</div>
            </div>
            
            <div class="nav-tabs">
                <button class="nav-tab active" data-tab="dashboard">
                    📊 Dashboard
                </button>
                <button class="nav-tab" data-tab="questions">
                    ❓ Gerir Perguntas
                </button>
                <button class="nav-tab" data-tab="users">
                    👥 Gerir Utilizadores
                </button>
                <button class="nav-tab" data-tab="results">
                    📈 Resultados
                </button>
                <button class="nav-tab" data-tab="settings">
                    ⚙️ Definições
                </button>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-header">
                <div class="welcome-message">
                    <h1>Bem-vindo, <?= htmlspecialchars($_SESSION['admin_name']) ?>!</h1>
                    <p>Painel de administração do sistema de quiz</p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="message <?= strpos($message, 'Erro:') === 0 ? 'error' : 'success' ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <!-- Dashboard Tab -->
            <div class="tab-content active" id="dashboard">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?= $total_questions_count ?></div>
                        <div class="stat-label">Total de Perguntas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $tf_questions_count ?></div>
                        <div class="stat-label">Perguntas V/F</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= $mc_questions_count ?></div>
                        <div class="stat-label">Perguntas Múltipla Escolha</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= count($users) ?></div>
                        <div class="stat-label">Utilizadores Registados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?= count($attempts) ?></div>
                        <div class="stat-label">Tentativas de Quiz</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">
                            <?= count($attempts) > 0 ? round(array_sum(array_column($attempts, 'score')) / array_sum(array_column($attempts, 'total')) * 100, 1) : 0 ?>%
                        </div>
                        <div class="stat-label">Taxa de Acerto Média</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Visão Geral Rápida</h2>
                    </div>
                    <p>Bem-vindo ao painel de administração. Use a barra de navegação à esquerda para gerir diferentes aspetos do sistema.</p>
                </div>
            </div>

            <!-- Questions Tab -->
            <div class="tab-content" id="questions">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Adicionar Nova Pergunta</h2>
                    </div>
                    <form method="POST" id="questionForm">
                        <div class="form-group">
                            <label class="form-label">Texto da Pergunta</label>
                            <input type="text" name="question" class="form-control" placeholder="Digite a pergunta..." required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Tipo de Pergunta</label>
                            <select name="type" id="questionType" class="form-control" required>
                                <option value="mc">Múltipla Escolha</option>
                                <option value="tf">Verdadeiro/Falso</option>
                            </select>
                        </div>

                        <div class="form-group" id="optionsGroup">
                            <label class="form-label">Opções de Resposta</label>
                            <div id="optionsContainer">
                                <!-- Opções para múltipla escolha -->
                                <div class="choice-row">
                                    <input type="text" name="choice[]" class="form-control" placeholder="Opção 1" required>
                                </div>
                                <div class="choice-row">
                                    <input type="text" name="choice[]" class="form-control" placeholder="Opção 2" required>
                                </div>
                                <div class="choice-row">
                                    <input type="text" name="choice[]" class="form-control" placeholder="Opção 3">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" id="correctLabel">Opção Correta (índice 1-3)</label>
                            <select name="correct" id="correctSelect" class="form-control" required>
                                <option value="0">Opção 1</option>
                                <option value="1">Opção 2</option>
                                <option value="2">Opção 3</option>
                            </select>
                        </div>

                        <button type="submit" name="add_question" class="btn btn-primary">Adicionar Pergunta</button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Perguntas Existentes</h2>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pergunta</th>
                                <th>Tipo</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($questions as $q): ?>
                                <tr>
                                    <td><?= $q['id'] ?></td>
                                    <td><?= htmlspecialchars($q['text']) ?></td>
                                    <td>
                                        <?php if ($q['type'] == 'tf'): ?>
                                            <span style="color: var(--primary);">Verdadeiro/Falso</span>
                                        <?php else: ?>
                                            <span style="color: var(--secondary);">Múltipla Escolha</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                                            <button type="submit" name="delete_question" class="btn btn-danger btn-sm" onclick="return confirm('Tem certeza que deseja eliminar esta pergunta?')">Eliminar</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Users Tab -->
            <div class="tab-content" id="users">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Utilizadores Registados</h2>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Data de Registo</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= $user['id'] ?></td>
                                    <td><?= htmlspecialchars($user['username']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                                    <td class="actions-column">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" name="delete_user" class="btn btn-danger btn-sm" 
                                                    onclick="return confirm('Tem certeza que deseja eliminar o utilizador <?= htmlspecialchars(addslashes($user['username'])) ?>? Todos os resultados deste utilizador serão eliminados.')">
                                                Eliminar
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="warning-text">
                        ⚠️ Atenção: Eliminar um utilizador irá remover permanentemente todos os seus resultados e tentativas de quiz.
                    </div>
                </div>
            </div>

            <!-- Results Tab -->
            <div class="tab-content" id="results">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Resultados dos Quizzes</h2>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Utilizador</th>
                                <th>Pontuação</th>
                                <th>Total</th>
                                <th>Percentagem</th>
                                <th>Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attempts as $attempt): ?>
                                <tr>
                                    <td><?= htmlspecialchars($attempt['username']) ?></td>
                                    <td><?= $attempt['score'] ?></td>
                                    <td><?= $attempt['total'] ?></td>
                                    <td>
                                        <?php if ($attempt['total'] > 0): ?>
                                            <?= round(($attempt['score'] / $attempt['total']) * 100, 1) ?>%
                                        <?php else: ?>
                                            0%
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($attempt['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Settings Tab -->
            <div class="tab-content" id="settings">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Definições do Sistema</h2>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label class="form-label">Nome do Sistema</label>
                            <input type="text" class="form-control" value="Quiz" readonly>
                        </div>
                        
                        <div class="settings-grid">
                            <div class="form-group">
                                <label class="form-label">Número de Perguntas V/F por Quiz</label>
                                <div class="input-with-info">
                                    <input type="number" name="tf_questions" class="form-control" 
                                           value="<?= $current_settings['tf_questions'] ?>" 
                                           min="0" max="<?= $tf_questions_count ?>" 
                                           data-max="<?= $tf_questions_count ?>" required>
                                </div>
                                <div class="question-count-info">
                                    Máximo disponível: <span class="max-limit"><?= $tf_questions_count ?></span> perguntas V/F
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Número de Perguntas Múltipla Escolha por Quiz</label>
                                <div class="input-with-info">
                                    <input type="number" name="mc_questions" class="form-control" 
                                           value="<?= $current_settings['mc_questions'] ?>" 
                                           min="0" max="<?= $mc_questions_count ?>" 
                                           data-max="<?= $mc_questions_count ?>" required>
                                </div>
                                <div class="question-count-info">
                                    Máximo disponível: <span class="max-limit"><?= $mc_questions_count ?></span> perguntas Múltipla Escolha
                                </div>
                            </div>
                        </div>
                        
                        <div class="total-display">
                            Total de Perguntas por Quiz: <span id="totalQuestions"><?= $current_settings['total_questions'] ?></span>
                            <div style="font-size: 0.875rem; margin-top: 5px;">
                                (Máximo total: <?= $total_questions_count ?> perguntas)
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Tempo Limite por Pergunta (segundos)</label>
                            <input type="number" name="time_per_question" class="form-control" 
                                   value="<?= $current_settings['time_per_question'] ?>" 
                                   min="10" max="120" required>
                        </div>
                        
                        <button type="submit" name="save_settings" class="btn btn-primary">Guardar Definições</button>
                    </form>
                </div>
            </div>
        </main>

        <a href="index.php" class="logout-btn">🚪 Sair</a>
    </div>

    <script>
        // Dynamic Tab Navigation
        const navTabs = document.querySelectorAll('.nav-tab');
        const tabContents = document.querySelectorAll('.tab-content');

        navTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const targetTab = tab.getAttribute('data-tab');
                
                // Update active tab
                navTabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                
                // Show target content
                tabContents.forEach(content => {
                    content.classList.remove('active');
                    if (content.id === targetTab) {
                        content.classList.add('active');
                    }
                });
            });
        });

        // Função para alternar entre Múltipla Escolha e Verdadeiro/Falso
        function toggleOptions() {
            const questionType = document.getElementById('questionType').value;
            const optionsContainer = document.getElementById('optionsContainer');
            const correctSelect = document.getElementById('correctSelect');
            const correctLabel = document.getElementById('correctLabel');

            if (questionType === 'tf') {
                // Modo Verdadeiro/Falso
                optionsContainer.innerHTML = `
                    <div class="choice-row">
                        <input type="text" name="choice[]" class="form-control" value="Verdadeiro" readonly>
                    </div>
                    <div class="choice-row">
                        <input type="text" name="choice[]" class="form-control" value="Falso" readonly>
                    </div>
                `;
                
                correctSelect.innerHTML = `
                    <option value="0">Verdadeiro</option>
                    <option value="1">Falso</option>
                `;
                correctLabel.textContent = 'Resposta Correta';
                
            } else {
                // Modo Múltipla Escolha
                optionsContainer.innerHTML = `
                    <div class="choice-row">
                        <input type="text" name="choice[]" class="form-control" placeholder="Opção 1" required>
                    </div>
                    <div class="choice-row">
                        <input type="text" name="choice[]" class="form-control" placeholder="Opção 2" required>
                    </div>
                    <div class="choice-row">
                        <input type="text" name="choice[]" class="form-control" placeholder="Opção 3">
                    </div>
                    <div class="choice-row">
                        <input type="text" name="choice[]" class="form-control" placeholder="Opção 4">
                    </div>
                `;
                
                correctSelect.innerHTML = `
                    <option value="0">Opção 1</option>
                    <option value="1">Opção 2</option>
                    <option value="2">Opção 3</option>
                    <option value="3">Opção 4</option>
                `;
                correctLabel.textContent = 'Opção Correta (índice 1-4)';
            }
        }

        // Adicionar evento de change ao select do tipo de pergunta
        document.getElementById('questionType').addEventListener('change', toggleOptions);

        // Calcular total de perguntas automaticamente e validar limites
        const tfInput = document.querySelector('input[name="tf_questions"]');
        const mcInput = document.querySelector('input[name="mc_questions"]');
        const totalDisplay = document.getElementById('totalQuestions');

        function updateTotalAndValidate() {
            const tfMax = parseInt(tfInput.getAttribute('data-max')) || 0;
            const mcMax = parseInt(mcInput.getAttribute('data-max')) || 0;
            const totalMax = tfMax + mcMax;
            
            let tf = parseInt(tfInput.value) || 0;
            let mc = parseInt(mcInput.value) || 0;
            
            // Validar e ajustar valores se necessário
            if (tf > tfMax) {
                tf = tfMax;
                tfInput.value = tfMax;
            }
            
            if (mc > mcMax) {
                mc = mcMax;
                mcInput.value = mcMax;
            }
            
            const total = tf + mc;
            
            // Se o total exceder o máximo disponível, ajustar proporcionalmente
            if (total > totalMax) {
                const ratio = totalMax / total;
                tf = Math.floor(tf * ratio);
                mc = totalMax - tf;
                
                tfInput.value = tf;
                mcInput.value = mc;
            }
            
            totalDisplay.textContent = tf + mc;
        }

        tfInput.addEventListener('input', updateTotalAndValidate);
        mcInput.addEventListener('input', updateTotalAndValidate);

        // Add some interactive effects
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
        });

        // Auto-hide success message after 5 seconds
        const successMessage = document.querySelector('.message.success');
        if (successMessage) {
            setTimeout(() => {
                successMessage.style.display = 'none';
            }, 5000);
        }

        // Confirmação para eliminar perguntas
        document.querySelectorAll('form[style="display: inline;"]').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!confirm('Tem certeza que deseja eliminar este item?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>