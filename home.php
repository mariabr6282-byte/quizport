<?php
session_start();
require 'config.php';
require 'functions.php';

// Verificar se o utilizador está logado
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$is_admin = isset($_SESSION['admin_id']);

// Processar logout
if (isset($_POST['logout'])) {
    logout();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Fernando Pessoa - Menu Principal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #7b7780ff 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            max-width: 1000px;
            width: 100%;
        }

        .header {
            text-align: center;
            margin-bottom: 50px;
            color: white;
        }

        .header h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #fff, #f0f0f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .user-info {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 15px 25px;
            border-radius: 15px;
            margin-bottom: 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }

        .user-info .welcome {
            font-size: 1.1rem;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .menu-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 280px;
        }

        .menu-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .card-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: #333;
        }

        .card-description {
            font-size: 1.1rem;
            color: #666;
            line-height: 1.5;
        }

        /* Cores específicas para cada card */
        .card-quiz {
            border-top: 6px solid #45b7d1;
        }

        .card-quiz .card-icon {
            background: linear-gradient(135deg, #45b7d1, #357a93);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .card-ranking {
            border-top: 6px solid #ff6b6b;
        }

        .card-ranking .card-icon {
            background: linear-gradient(135deg, #ff6b6b, #c44545);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .card-analytics {
            border-top: 6px solid #4ecdc4;
        }

        .card-analytics .card-icon {
            background: linear-gradient(135deg, #4ecdc4, #3a9c95);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

    

        /* Responsive */
        @media (max-width: 768px) {
            .menu-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .header h1 {
                font-size: 2.2rem;
            }

            .menu-card {
                padding: 30px 20px;
                min-height: 250px;
            }

            .card-icon {
                font-size: 3rem;
            }

            .card-title {
                font-size: 1.5rem;
            }

            .user-info {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 15px;
            }

            .header h1 {
                font-size: 1.8rem;
            }

            .menu-card {
                padding: 25px 15px;
                min-height: 220px;
            }

            .card-title {
                font-size: 1.3rem;
            }

            .card-description {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Quiz Fernando Pessoa</h1>
            <p>Escolhe uma opção para continuar</p>
        </div>

        <div class="user-info">
            <div class="welcome">
                Olá, <strong><?php echo htmlspecialchars($username); ?></strong>!
            </div>
            <form method="POST" style="display: inline;">
                <button type="submit" name="logout" class="logout-btn">Terminar Sessão</button>
            </form>
        </div>

        <div class="menu-grid">
            <!-- Card 1: Iniciar Quiz -->
            <a href="quiz.php" class="menu-card card-quiz">
                <div class="card-icon">🎯</div>
                <div class="card-title">Iniciar Quiz</div>
                <div class="card-description">
                    Testa os teus conhecimentos sobre Fernando Pessoa e os seus heterónimos
                </div>
            </a>

            <!-- Card 2: Melhores Jogadores -->
            <a href="leaderboard.php" class="menu-card card-ranking">
                <div class="card-icon">🏆</div>
                <div class="card-title">Melhores Jogadores</div>
                <div class="card-description">
                    Consulta o top 10 dos jogadores com melhor pontuação
                </div>
            </a>

            <!-- Card 3: Dashboard Analytics -->
            <a href="dashboard.php" class="menu-card card-analytics">
                <div class="card-icon">📊</div>
                <div class="card-title">Dashboard</div>
                <div class="card-description">
                    Visualiza gráficos e análises detalhadas sobre o desempenho
                </div>
            </a>
        </div>
    </div>
</body>
</html>