<?php
require 'config.php';
require 'functions.php';

$message = '';

if (isset($_POST['action'])) {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];

    if ($_POST['action'] == 'register') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            $stmt->execute([$username, $hash]);
            $message = "Conta criada! Faça login.";
        } catch (PDOException $e) {
            $message = "Utilizador já existe ou erro ao registrar.";
        }
    }

    if ($_POST['action'] == 'login') {
        // Primeiro tenta fazer login como admin
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['username'];
            header("Location: admin.php");
            exit;
        }
        
        // Se não for admin, tenta como utilizador normal
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
       if ($user && password_verify($password, $user['password'])) {
           $_SESSION['user_id'] = $user['id'];
           $_SESSION['username'] = $user['username'];
           header("Location: home.php"); // MUDAR PARA home.php
           exit;
}
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz - Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        body {
            background: #0f172a;
            min-height: 100vh;
            display: flex;
        }

        .carousel-section {
            flex: 1;
            position: relative;
            overflow: hidden;
        }

        .carousel {
            width: 100%;
            height: 100%;
            position: relative;
        }

        .carousel-slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1s ease-in-out;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .carousel-slide.active {
            opacity: 1;
        }

        .carousel-slide::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(15, 23, 42, 0.8), rgba(15, 23, 42, 0.4));
        }

        .carousel-content {
            position: relative;
            z-index: 2;
            color: white;
            padding: 40px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .carousel-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #667eea, #79777cff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .carousel-subtitle {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        .carousel-quote {
            font-size: 1rem;
            font-style: italic;
            opacity: 0.8;
            margin-top: 1.5rem;
            border-left: 3px solid #667eea;
            padding-left: 15px;
        }

        .login-section {
            width: 450px;
            background: white;
            padding: 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea, #737175ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .logo .subtitle {
            color: #64748b;
            font-size: 0.95rem;
        }

        .form-container {
            width: 100%;
        }

        .form-toggle {
            display: flex;
            background: #f1f5f9;
            border-radius: 12px;
            padding: 4px;
            margin-bottom: 25px;
        }

        .toggle-btn {
            flex: 1;
            padding: 12px;
            text-align: center;
            border: none;
            background: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .toggle-btn.active {
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .form-content {
            display: none;
        }

        .form-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #374151;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #868686ff);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .message {
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 500;
            font-size: 14px;
        }

        .error {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .success {
            background: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        /* === MOBILE (até 768px) === */
        @media (max-width: 768px) {
            body {
                flex-direction: column;
                min-height: 100vh;
            }
            
            .carousel-section {
                height: 40vh;
                min-height: 300px;
            }
            
            .carousel {
                height: 100%;
            }
            
            .login-section {
                width: 100%;
                flex: 1;
                padding: 25px 20px;
            }

            .carousel-content {
                padding: 25px;
                text-align: center;
            }

            .carousel-title {
                font-size: 2rem;
            }

            .carousel-subtitle {
                font-size: 1.1rem;
            }

            .carousel-quote {
                font-size: 0.95rem;
                margin-top: 1rem;
            }

            .logo {
                margin-bottom: 25px;
            }

            .logo h1 {
                font-size: 2rem;
            }
        }

        /* === TABLET (769px - 1024px) === */
        @media (min-width: 769px) and (max-width: 1024px) {
            .login-section {
                width: 400px;
                padding: 25px;
            }

            .carousel-content {
                padding: 30px;
            }

            .carousel-title {
                font-size: 2.2rem;
            }

            .carousel-subtitle {
                font-size: 1.1rem;
            }
        }

        /* === DESKTOP (acima de 1024px) === */
        @media (min-width: 1025px) {
            .carousel-title {
                font-size: 3.5rem;
            }

            .carousel-subtitle {
                font-size: 1.5rem;
            }

            .carousel-quote {
                font-size: 1.2rem;
            }

            .login-section {
                width: 650px;
                padding: 40px;
            }

            .logo h1 {
                font-size: 2.5rem;
            }

            .logo .subtitle {
                font-size: 1rem;
            }

            .toggle-btn {
                padding: 12px;
                font-size: 16px;
            }

            .form-group {
                margin-bottom: 20px;
            }

            .form-group label {
                font-size: 16px;
            }

            .form-control {
                padding: 14px;
                font-size: 16px;
            }

            .btn {
                padding: 14px;
                font-size: 16px;
            }

            .message {
                padding: 12px;
                margin-bottom: 20px;
                font-size: 16px;
            }
        }

        /* === DISPOSITIVOS MUITO PEQUENOS (até 480px) === */
        @media (max-width: 480px) {
            .carousel-section {
                height: 35vh;
                min-height: 250px;
            }
            
            .login-section {
                padding: 20px 15px;
            }

            .carousel-content {
                padding: 20px;
            }

            .carousel-title {
                font-size: 1.8rem;
            }

            .carousel-subtitle {
                font-size: 1rem;
            }

            .carousel-quote {
                font-size: 0.9rem;
            }

            .logo h1 {
                font-size: 1.8rem;
            }

            .logo .subtitle {
                font-size: 0.85rem;
            }

            .form-toggle {
                margin-bottom: 20px;
            }
        }

        /* === ALTURAS MUITO PEQUENAS === */
        @media (max-height: 600px) and (max-width: 768px) {
            .carousel-section {
                height: 35vh;
                min-height: 200px;
            }
            
            .login-section {
                padding: 15px;
            }

            .logo {
                margin-bottom: 15px;
            }

            .form-group {
                margin-bottom: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="carousel-section">
        <div class="carousel">
            <!-- Slide 1 - Fernando Pessoa Retrato -->
            <div class="carousel-slide active" style="background-image: url('imagens/fernandopessoa1.jpg')">
                <div class="carousel-content">
                    <h1 class="carousel-title">Fernando Pessoa</h1>
                    <p class="carousel-subtitle">Poeta, filósofo e dramaturgo português<br>1888-1935</p>
                    <p class="carousel-quote">"Tenho em mim todos os sonhos do mundo"</p>
                </div>
            </div>

            <!-- Slide 2 - Fernando Pessoa Wikiquote -->
            <div class="carousel-slide" style="background-image: url('imagens/fernandopessoa3.jpg')">
                <div class="carousel-content">
                    <h1 class="carousel-title">Pessoa & Heterónimos</h1>
                    <p class="carousel-subtitle">Criador de múltiplas personalidades literárias<br>Álvaro de Campos, Ricardo Reis, Alberto Caeiro</p>
                    <p class="carousel-quote">"O poeta é um fingidor. Finge tão completamente que chega a fingir que é dor a dor que deveras sente."</p>
                </div>
            </div>

            <!-- Slide 3 - Retratos de Fernando Pessoa -->
            <div class="carousel-slide" style="background-image: url('imagens/fernandopessoa2.jpg')">
                <div class="carousel-content">
                    <h1 class="carousel-title">Obra Imortal</h1>
                    <p class="carousel-subtitle">Mensagem, Livro do Desassossego,<br>Poemas Completos</p>
                    <p class="carousel-quote">"A un llejandam dava l'gan manna le thras, la lettas gua emberda chyseba gua mam un me."</p>
                </div>
            </div>

            <!-- Slide 4 - Fernando Pessoa Moderno -->
             <div class="carousel-slide" style="background-image: url('imagens/fernandopessoa4.jpg')">
               <div class="carousel-content">
                    <h1 class="carousel-title">Quiz</h1>
                    <p class="carousel-subtitle">Desafia o teu conhecimento literário<br>com quiz sobre Fernando Pessoa </p>
                    <p class="carousel-quote">"Tudo vale a pena quando a alma não é pequena."</p>
                </div>
            </div>
        </div>
    </div>

    <div class="login-section">
        <div class="logo">
            <h1>Quiz</h1>
            <div class="subtitle">Bem-Vindo ao Quiz sobre Fernando Pessoa</div>
        </div>

        <div class="form-container">
            <?php if ($message): ?>
                <div class="message <?= strpos($message, 'criada') !== false ? 'success' : 'error' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="form-toggle">
                <button class="toggle-btn active" data-form="login">Entrar</button>
                <button class="toggle-btn" data-form="register">Registrar</button>
            </div>

            <!-- Login Form -->
            <form method="POST" id="loginForm" class="form-content active">
                <div class="form-group">
                    <label for="loginUsername">Nome</label>
                    <input type="text" id="loginUsername" name="username" class="form-control" placeholder="Introduzir username" required>
                </div>
                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Cria a password" required>
                </div>
                <button type="submit" name="action" value="login" class="btn btn-primary">Entrar</button>
            </form>

            <!-- Register Form -->
            <form method="POST" id="registerForm" class="form-content">
                <div class="form-group">
                    <label for="regUsername">Nome</label>
                    <input type="text" id="regUsername" name="username" class="form-control" placeholder="Introduzir username" required>
                </div>
                <div class="form-group">
                    <label for="regEmail">Email</label>
                    <input type="email" id="regEmail" class="form-control" placeholder="Introduzir email" required>
                </div>
                <div class="form-group">
                    <label for="regPassword">Password</label>
                    <input type="password" id="regPassword" name="password" class="form-control" placeholder="Cria a password" required>
                </div>
                <button type="submit" name="action" value="register" class="btn btn-primary">Criar conta</button>
            </form>

           
        </div>
    </div>

    <script>
        // Carousel functionality
        let currentSlide = 0;
        const slides = document.querySelectorAll('.carousel-slide');
        const totalSlides = slides.length;

        function showSlide(index) {
            slides.forEach(slide => slide.classList.remove('active'));
            slides[index].classList.add('active');
        }

        function nextSlide() {
            currentSlide = (currentSlide + 1) % totalSlides;
            showSlide(currentSlide);
        }

        // Change slide every 5 seconds
        setInterval(nextSlide, 5000);

        // Form toggle functionality
        const toggleBtns = document.querySelectorAll('.toggle-btn');
        const formContents = document.querySelectorAll('.form-content');

        toggleBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const formType = btn.getAttribute('data-form');
                
                // Update active tab
                toggleBtns.forEach(b => b.classList.remove('active'));
                formContents.forEach(f => f.classList.remove('active'));
                
                // Activate current tab and form
                btn.classList.add('active');
                document.getElementById(`${formType}Form`).classList.add('active');
            });
        });

        // Add some interactive effects
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
        });

        // Clear admin form when switching tabs
        toggleBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelector('.admin-section form').reset();
            });
        });
    </script>
</body>
</html>