<?php
require 'config.php';
require 'functions.php';
redirect_if_not_logged_in();

$user_id = $_SESSION['user_id'];
$score = 0;
$total = 0;

$stmt = $pdo->prepare("INSERT INTO attempts (user_id, score, total) VALUES (?, ?, ?)");
$stmt->execute([$user_id, 0, 0]);
$attempt_id = $pdo->lastInsertId();

foreach ($_POST as $q => $choice_id) {
    $total++;
    $question_id = (int) str_replace('q', '', $q);
    $stmtCheck = $pdo->prepare("SELECT is_correct FROM choices WHERE id = ?");
    $stmtCheck->execute([$choice_id]);
    $is_correct = (int) $stmtCheck->fetchColumn();

    if ($is_correct) $score++;

    $stmt2 = $pdo->prepare("INSERT INTO answers (attempt_id, question_id, choice_id, is_correct) VALUES (?, ?, ?, ?)");
    $stmt2->execute([$attempt_id, $question_id, $choice_id, $is_correct]);
}

$pdo->prepare("UPDATE attempts SET score = ?, total = ? WHERE id = ?")->execute([$score, $total, $attempt_id]);

// Calcular porcentagem
$percentage = $total > 0 ? round(($score / $total) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #676469ff 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .result-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            padding: 40px;
            text-align: center;
            max-width: 500px;
            width: 100%;
        }

        .result-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .result-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea, #5e5962ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .score {
            font-size: 3rem;
            font-weight: 800;
            color: #667eea;
            margin: 20px 0;
        }

        .percentage {
            font-size: 1.5rem;
            color: #64748b;
            margin-bottom: 30px;
        }

        .actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        @media (max-width: 768px) {
            .result-container {
                padding: 30px 20px;
            }
            
            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="result-container">
        <div class="result-icon">
            <?php if ($percentage >= 70): ?>
                🎉
            <?php elseif ($percentage >= 50): ?>
                👍
            <?php else: ?>
                💪
            <?php endif; ?>
        </div>
        
        <h1 class="result-title">Quiz Concluído!</h1>
        
        <div class="score"><?= $score ?>/<?= $total ?></div>
        
        <div class="percentage"><?= $percentage ?>% de acerto</div>
        
        <div class="actions">
            <a href="quiz.php" class="btn btn-primary">Tentar Novamente</a>
            <a href="index.php" class="btn btn-outline">Sair</a>
        </div>
    </div>
</body>
</html>