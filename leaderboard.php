<?php
require 'config.php';
require 'functions.php';

// Get top 10 players based on their best attempt percentage
$top_players = $pdo->query("
    SELECT 
        u.username,
        MAX(a.score) as best_score,
        MAX(a.total) as total_questions,
        MAX((a.score * 100.0 / a.total)) as best_percentage,
        COUNT(a.id) as attempts_count,
        MAX(a.created_at) as last_attempt
    FROM users u
    LEFT JOIN attempts a ON u.id = a.user_id
    WHERE a.score IS NOT NULL
    GROUP BY u.id, u.username
    HAVING best_percentage IS NOT NULL
    ORDER BY best_percentage DESC, attempts_count DESC, last_attempt DESC
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Top 10 Melhores Jogadores - Quiz</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        :root {
            --primary: #667eea;
            --primary-dark: #293052ff;
            --secondary: #868488ff;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --gold: #fbbf24;
            --silver: #9ca3af;
            --bronze: #b45309;
            --background: #f8fafc;
            --surface: #ffffff;
            --text: #1e293b;
            --text-light: #64748b;
        }

        body {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .leaderboard-container {
            background: var(--surface);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            padding: 40px;
            max-width: 800px;
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .leaderboard-header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
        }

        .leaderboard-title {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }

        .leaderboard-subtitle {
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .player-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .player-card {
            display: flex;
            align-items: center;
            background: var(--surface);
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .player-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-color: var(--primary);
        }

        .player-card.top-1 {
            border-color: var(--gold);
            background: linear-gradient(135deg, #fffbf0, #ffffff);
        }

        .player-card.top-2 {
            border-color: var(--silver);
            background: linear-gradient(135deg, #f8fafc, #ffffff);
        }

        .player-card.top-3 {
            border-color: var(--bronze);
            background: linear-gradient(135deg, #fef7ed, #ffffff);
        }

        .player-rank {
            font-size: 1.5rem;
            font-weight: 800;
            width: 50px;
            text-align: center;
            margin-right: 20px;
        }

        .player-card.top-1 .player-rank {
            color: var(--gold);
            text-shadow: 0 2px 4px rgba(251, 191, 36, 0.3);
        }

        .player-card.top-2 .player-rank {
            color: var(--silver);
            text-shadow: 0 2px 4px rgba(156, 163, 175, 0.3);
        }

        .player-card.top-3 .player-rank {
            color: var(--bronze);
            text-shadow: 0 2px 4px rgba(121, 107, 96, 0.3);
        }

        .player-card:not(.top-1):not(.top-2):not(.top-3) .player-rank {
            color: var(--text-light);
        }

        .player-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            margin-right: 20px;
        }

        .player-info {
            flex: 1;
        }

        .player-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 5px;
        }

        .player-stats {
            display: flex;
            gap: 20px;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .player-percentage {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--success);
            min-width: 80px;
            text-align: right;
        }

        .player-card.top-1 .player-percentage {
            color: var(--gold);
        }

        .player-card.top-2 .player-percentage {
            color: var(--silver);
        }

        .player-card.top-3 .player-percentage {
            color: var(--bronze);
        }

        .medal {
            position: absolute;
            top: -10px;
            right: -10px;
            width: 60px;
            height: 60px;
            background: var(--gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            transform: rotate(45deg);
        }

        .player-card.top-1 .medal {
            background: var(--gold);
        }

        .player-card.top-2 .medal {
            background: var(--silver);
        }

        .player-card.top-3 .medal {
            background: var(--bronze);
        }

        .player-card:not(.top-1):not(.top-2):not(.top-3) .medal {
            display: none;
        }

        .back-button {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 30px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-align: center;
        }

        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .no-players {
            text-align: center;
            padding: 40px;
            color: var(--text-light);
            font-size: 1.1rem;
        }

        .trophy-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            display: block;
        }

        @media (max-width: 768px) {
            .leaderboard-container {
                padding: 20px;
            }
            
            .leaderboard-title {
                font-size: 2rem;
            }
            
            .player-card {
                padding: 15px;
            }
            
            .player-avatar {
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }
            
            .player-name {
                font-size: 1.1rem;
            }
            
            .player-stats {
                flex-direction: column;
                gap: 5px;
            }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
    </style>
</head>
<body>
    <div class="leaderboard-container">
        <div class="leaderboard-header">
            <h1 class="leaderboard-title">🏆 Top 10 Melhores Jogadores</h1>
            <p class="leaderboard-subtitle">Classificação baseada na melhor pontuação percentual</p>
        </div>

        <div class="player-list">
            <?php if (empty($top_players)): ?>
                <div class="no-players">
                    <span class="trophy-icon">🏆</span>
                    <p>Ainda não há jogadores no ranking!</p>
                    <p>Seja o primeiro a completar o quiz!</p>
                </div>
            <?php else: ?>
                <?php foreach ($top_players as $index => $player): ?>
                    <?php 
                    $rank = $index + 1;
                    $percentage = round($player['best_percentage'], 1);
                    $first_letter = strtoupper(substr($player['username'], 0, 1));
                    ?>
                    <div class="player-card <?= $rank <= 3 ? 'top-' . $rank . ' pulse' : '' ?>">
                        <div class="player-rank">#<?= $rank ?></div>
                        <div class="player-avatar"><?= $first_letter ?></div>
                        <div class="player-info">
                            <div class="player-name"><?= htmlspecialchars($player['username']) ?></div>
                            <div class="player-stats">
                                <span>Melhor: <?= $player['best_score'] ?>/<?= $player['total_questions'] ?></span>
                                <span>Tentativas: <?= $player['attempts_count'] ?></span>
                                <span>Última: <?= date('d/m/Y', strtotime($player['last_attempt'])) ?></span>
                            </div>
                        </div>
                        <div class="player-percentage"><?= $percentage ?>%</div>
                        <?php if ($rank <= 3): ?>
                            <div class="medal">
                                <?= $rank == 1 ? '🥇' : ($rank == 2 ? '🥈' : '🥉') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div style="text-align: center;">
            <a href="home.php" class="back-button">← Voltar ao Menu</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="quiz.php" class="back-button" style="margin-left: 10px;">🎯 Fazer Quiz</a>
            <?php endif; ?>
        </div>

        <div class="footer">
            <p>Sistema de Quiz - <?= date('Y') ?></p>
        </div>
    </div>

    <script>
        // Add some interactive effects
        document.querySelectorAll('.player-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-5px)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });
        });

        // Add confetti effect for top 3 players
        const topCards = document.querySelectorAll('.player-card.top-1, .player-card.top-2, .player-card.top-3');
        topCards.forEach(card => {
            card.addEventListener('click', function() {
                this.classList.add('pulse');
                setTimeout(() => {
                    this.classList.remove('pulse');
                }, 1000);
            });
        });
    </script>
</body>
</html>