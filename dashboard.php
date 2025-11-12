<?php
session_start();
require 'config.php';
require 'functions.php';
redirect_if_not_logged_in();

// Estatísticas gerais
$stats = $pdo->query("
    SELECT 
        COUNT(DISTINCT u.id) as total_players,
        COUNT(a.id) as total_attempts,
        COALESCE(AVG(a.score), 0) as avg_score,
        COALESCE(MAX(a.score), 0) as max_score
    FROM users u 
    LEFT JOIN attempts a ON u.id = a.user_id
")->fetch();

// Distribuição de pontuações - CORRIGIDO
$score_distribution = $pdo->query("
    SELECT 
        CASE 
            WHEN score = 0 THEN '0'
            WHEN score <= 2 THEN '1-2'
            WHEN score <= 4 THEN '3-4' 
            WHEN score <= 6 THEN '5-6'
            ELSE '7+'
        END as score_range,
        COUNT(*) as player_count
    FROM attempts 
    WHERE score IS NOT NULL
    GROUP BY score_range
    ORDER BY 
        CASE score_range
            WHEN '0' THEN 1
            WHEN '1-2' THEN 2
            WHEN '3-4' THEN 3
            WHEN '5-6' THEN 4
            ELSE 5
        END
")->fetchAll();



// Respostas corretas vs incorretas - CORRIGIDO
$correct_vs_wrong = $pdo->query("
    SELECT 
        COALESCE(COUNT(CASE WHEN is_correct = 1 THEN 1 END), 0) as total_correct,
        COALESCE(COUNT(CASE WHEN is_correct = 0 THEN 1 END), 0) as total_wrong
    FROM answers
    WHERE is_correct IS NOT NULL
")->fetch();



// Dias mais jogados - CORRIGIDO
$most_played_days = $pdo->query("
    SELECT 
        DATE(created_at) as play_date,
        COUNT(*) as attempts_count
    FROM attempts 
    WHERE created_at IS NOT NULL
    GROUP BY DATE(created_at)
    ORDER BY attempts_count DESC
    LIMIT 7
")->fetchAll();



// Taxa de acerto por questão - CORRIGIDO: MOSTRAR TODAS AS QUESTÕES
$question_success_rates = $pdo->query("
    SELECT 
        q.id as question_id,
        COALESCE(SUBSTRING(q.text, 1, 30), 'Pergunta ' || q.id) as question_short,
        COALESCE(ROUND((COUNT(CASE WHEN ans.is_correct = 1 THEN 1 END) / COUNT(ans.id)) * 100, 1), 0) as success_rate,
        COUNT(ans.id) as total_attempts,
        COUNT(CASE WHEN ans.is_correct = 1 THEN 1 END) as correct_count,
        COUNT(CASE WHEN ans.is_correct = 0 THEN 1 END) as wrong_count
    FROM questions q
    LEFT JOIN answers ans ON q.id = ans.question_id
    WHERE ans.id IS NOT NULL
    GROUP BY q.id, q.text
    HAVING total_attempts >= 1
    ORDER BY q.id ASC
")->fetchAll();



// Melhores jogadores - CORRIGIDO
$best_players = $pdo->query("
    SELECT u.username, 
           COALESCE(MAX(a.score), 0) as best_score,
           COALESCE(MAX(a.total), 6) as total_questions
    FROM users u 
    LEFT JOIN attempts a ON u.id = a.user_id 
    GROUP BY u.id 
    HAVING COUNT(a.id) >= 1 OR MAX(a.score) IS NOT NULL
    ORDER BY best_score DESC 
    LIMIT 3
")->fetchAll();

// Piores jogadores - CORRIGIDO  
$worst_players = $pdo->query("
    SELECT u.username, 
           COALESCE(MIN(a.score), 0) as worst_score,
           COALESCE(MAX(a.total), 6) as total_questions
    FROM users u 
    LEFT JOIN attempts a ON u.id = a.user_id 
    GROUP BY u.id 
    HAVING COUNT(a.id) >= 1 OR MIN(a.score) IS NOT NULL
    ORDER BY worst_score ASC 
    LIMIT 3
")->fetchAll();

// Perguntas mais acertadas - CORRIGIDO
$most_correct = $pdo->query("
    SELECT 
        COALESCE(SUBSTRING(q.text, 1, 50), 'Pergunta ' || q.id) as text,
        COALESCE(ROUND((COUNT(CASE WHEN ans.is_correct = 1 THEN 1 END) / COUNT(ans.id)) * 100, 1), 0) as success_rate
    FROM questions q
    LEFT JOIN answers ans ON q.id = ans.question_id
    WHERE ans.id IS NOT NULL
    GROUP BY q.id, q.text
    HAVING COUNT(ans.id) >= 1
    ORDER BY success_rate DESC
    LIMIT 5
")->fetchAll();

// Perguntas mais erradas - CORRIGIDO
$most_wrong = $pdo->query("
    SELECT 
        COALESCE(SUBSTRING(q.text, 1, 50), 'Pergunta ' || q.id) as text,
        COALESCE(ROUND((COUNT(CASE WHEN ans.is_correct = 0 THEN 1 END) / COUNT(ans.id)) * 100, 1), 0) as error_rate
    FROM questions q
    LEFT JOIN answers ans ON q.id = ans.question_id
    WHERE ans.id IS NOT NULL
    GROUP BY q.id, q.text
    HAVING COUNT(ans.id) >= 1
    ORDER BY error_rate DESC
    LIMIT 5
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Quiz Fernando Pessoa</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
        }

        .back-btn {
            background: white;
            color: #667eea;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: #f8fafc;
            transform: translateY(-2px);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            color: white;
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        /* Gráfico das questões ocupa linha inteira */
        .full-width-chart {
            grid-column: 1 / -1;
        }

        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
        }

        .small-chart {
            height: 400px;
        }

        .large-chart {
            height: 500px;
        }

        .chart-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
            text-align: center;
        }

        .chart-wrapper {
            flex: 1;
            position: relative;
        }

        .no-data {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #64748b;
            font-style: italic;
        }

        .lists-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .list-container {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .list-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 8px;
        }

        .list-item {
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .list-item:last-child {
            border-bottom: none;
        }

        .player-name {
            font-weight: 500;
        }

        .score-good {
            color: #10b981;
            font-weight: 600;
        }

        .score-bad {
            color: #ef4444;
            font-weight: 600;
        }

        .question-text {
            flex: 1;
            font-size: 0.85rem;
            line-height: 1.3;
        }

        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .full-width-chart {
                grid-column: 1;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .small-chart, .large-chart {
                height: 300px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="home.php" class="back-btn">← Voltar ao Menu</a>
        
        <div class="header">
            <h1>📊 Dashboard</h1>
            <p>Estatísticas detalhadas do quiz</p>
        </div>

        <!-- Estatísticas Gerais -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_players']; ?></div>
                <div class="stat-label">Total de Jogadores</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_attempts']; ?></div>
                <div class="stat-label">Tentativas Realizadas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo round($stats['avg_score'], 1); ?></div>
                <div class="stat-label">Pontuação Média</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['max_score']; ?></div>
                <div class="stat-label">Melhor Pontuação</div>
            </div>
        </div>

        <!-- 3 Gráficos Pequenos -->
        <div class="charts-grid">
            <!-- Gráfico 1: Distribuição de Pontuações -->
            <div class="chart-container small-chart">
                <div class="chart-title">📈 Distribuição de Pontuações</div>
                <div class="chart-wrapper">
                    <canvas id="scoreDistributionChart"></canvas>
                </div>
            </div>

            <!-- Gráfico 2: Respostas Corretas vs Incorretas -->
            <div class="chart-container small-chart">
                <div class="chart-title">🎯 Respostas Corretas vs Incorretas</div>
                <div class="chart-wrapper">
                    <canvas id="correctWrongChart"></canvas>
                </div>
            </div>

            <!-- Gráfico 3: Dias Mais Jogados -->
            <div class="chart-container small-chart">
                <div class="chart-title">📅 Dias Mais Jogados</div>
                <div class="chart-wrapper">
                    <canvas id="daysChart"></canvas>
                </div>
            </div>

            <!-- Gráfico 4: Taxa de Acerto por Questão (OCUPA LINHA INTEIRA) -->
            <div class="chart-container large-chart full-width-chart">
                <div class="chart-title">✅ Taxa de Acerto por Questão (Todas as Questões)</div>
                <div class="chart-wrapper">
                    <canvas id="questionSuccessChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Listas -->
        <div class="lists-grid">
            <!-- Melhores Jogadores -->
            <div class="list-container">
                <div class="list-title">🥇 Melhores Jogadores</div>
                <?php if (!empty($best_players)): ?>
                    <?php foreach ($best_players as $index => $player): ?>
                        <div class="list-item">
                            <span class="player-name">
                                <?php if ($index === 0): ?>🥇
                                <?php elseif ($index === 1): ?>🥈
                                <?php elseif ($index === 2): ?>🥉
                                <?php endif; ?>
                                <?php echo htmlspecialchars($player['username']); ?>
                            </span>
                            <span class="score-good"><?php echo $player['best_score']; ?>/<?php echo $player['total_questions']; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="list-item">
                        <span class="player-name">Sem dados disponíveis</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Piores Jogadores -->
            <div class="list-container">
                <div class="list-title">📉 Piores Jogadores</div>
                <?php if (!empty($worst_players)): ?>
                    <?php foreach ($worst_players as $player): ?>
                        <div class="list-item">
                            <span class="player-name"><?php echo htmlspecialchars($player['username']); ?></span>
                            <span class="score-bad"><?php echo $player['worst_score']; ?>/<?php echo $player['total_questions']; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="list-item">
                        <span class="player-name">Sem dados disponíveis</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Perguntas Mais Acertadas -->
            <div class="list-container">
                <div class="list-title">✅ Perguntas Mais Acertadas</div>
                <?php if (!empty($most_correct)): ?>
                    <?php foreach ($most_correct as $question): ?>
                        <div class="list-item">
                            <span class="question-text"><?php echo htmlspecialchars($question['text']); ?></span>
                            <span class="score-good"><?php echo $question['success_rate']; ?>%</span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="list-item">
                        <span class="question-text">Sem dados disponíveis</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Perguntas Mais Erradas -->
            <div class="list-container">
                <div class="list-title">❌ Perguntas Mais Erradas</div>
                <?php if (!empty($most_wrong)): ?>
                    <?php foreach ($most_wrong as $question): ?>
                        <div class="list-item">
                            <span class="question-text"><?php echo htmlspecialchars($question['text']); ?></span>
                            <span class="score-bad"><?php echo $question['error_rate']; ?>%</span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="list-item">
                        <span class="question-text">Sem dados disponíveis</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Cores para os gráficos
        const colors = {
            primary: '#667eea',
            success: '#10b981',
            danger: '#ef4444',
            warning: '#f59e0b',
            info: '#3b82f6',
            purple: '#8b5cf6'
        };

        // Gráfico 1: Distribuição de Pontuações
        const scoreCtx = document.getElementById('scoreDistributionChart').getContext('2d');
        new Chart(scoreCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($score_distribution, 'score_range')); ?>,
                datasets: [{
                    label: 'Número de Jogadores',
                    data: <?php echo json_encode(array_column($score_distribution, 'player_count')); ?>,
                    backgroundColor: [
                        colors.danger,
                        colors.warning,
                        colors.info,
                        colors.success,
                        colors.primary
                    ],
                    borderColor: [
                        colors.danger,
                        colors.warning,
                        colors.info,
                        colors.success,
                        colors.primary
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Número de Jogadores'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Intervalo de Pontuações'
                        }
                    }
                }
            }
        });

        // Gráfico 2: Respostas Corretas vs Incorretas (Rosca)
        const correctWrongCtx = document.getElementById('correctWrongChart').getContext('2d');
        new Chart(correctWrongCtx, {
            type: 'doughnut',
            data: {
                labels: ['Respostas Corretas', 'Respostas Incorretas'],
                datasets: [{
                    data: [
                        <?php echo $correct_vs_wrong['total_correct']; ?>,
                        <?php echo $correct_vs_wrong['total_wrong']; ?>
                    ],
                    backgroundColor: [colors.success, colors.danger],
                    borderColor: ['#0da271', '#dc2626'],
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                },
                cutout: '60%'
            }
        });

        // Gráfico 3: Dias Mais Jogados
        const daysCtx = document.getElementById('daysChart').getContext('2d');
        new Chart(daysCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_map(function($day) { 
                    return date('d/m', strtotime($day['play_date'])); 
                }, $most_played_days)); ?>,
                datasets: [{
                    label: 'Tentativas',
                    data: <?php echo json_encode(array_column($most_played_days, 'attempts_count')); ?>,
                    backgroundColor: colors.primary + '20',
                    borderColor: colors.primary,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Número de Tentativas'
                        }
                    }
                }
            }
        });

        // Gráfico 4: Taxa de Acerto por Questão (GRANDE - TODAS AS QUESTÕES)
        const questionCtx = document.getElementById('questionSuccessChart').getContext('2d');
        
        // Preparar dados para o gráfico
        const questionLabels = <?php echo json_encode(array_map(function($q) { 
            return 'Q' . $q['question_id']; 
        }, $question_success_rates)); ?>;
        
        const questionData = <?php echo json_encode(array_column($question_success_rates, 'success_rate')); ?>;
        
        // Criar array de cores baseado na taxa de sucesso
        const questionColors = questionData.map(rate => {
            if (rate >= 80) return colors.success;
            if (rate >= 60) return colors.info;
            if (rate >= 40) return colors.warning;
            return colors.danger;
        });

        new Chart(questionCtx, {
            type: 'bar',
            data: {
                labels: questionLabels,
                datasets: [{
                    label: 'Taxa de Acerto (%)',
                    data: questionData,
                    backgroundColor: questionColors,
                    borderColor: questionColors.map(color => color),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const question = <?php echo json_encode($question_success_rates); ?>[context.dataIndex];
                                return [
                                    `Taxa de Acerto: ${context.raw}%`,
                                    `Tentativas: ${question.total_attempts}`,
                                    `Acertos: ${question.correct_count}`,
                                    `Erros: ${question.wrong_count}`,
                                    `Pergunta: ${question.question_short}`
                                ];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Taxa de Acerto (%)'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Questões (Todas)'
                        },
                        ticks: {
                            autoSkip: false,
                            maxRotation: 45,
                            minRotation: 45
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>