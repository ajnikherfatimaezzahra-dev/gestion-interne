<?php
session_start();

// Inclure la configuration de la base de données
require_once '../config/database.php';
require_once '../includes/auth.php';

$error = '';
$success = '';

// Traiter la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validation des données
    if (empty($email) || empty($password)) {
        $error = 'Email et mot de passe sont obligatoires.';
    } else {
        try {
            // Requête pour récupérer l'utilisateur avec son rôle
            $sql = "SELECT u.id, u.username, u.email, u.password, u.is_active, r.id as role_id, r.name as role_name 
                    FROM users u 
                    JOIN roles r ON u.role_id = r.id 
                    WHERE u.email = ? LIMIT 1";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Vérifier si l'utilisateur est actif
                if ($user['is_active']) {
                    $roleId = (int)($user['role_id'] ?? 0);
                    $roleName = match ($roleId) {
                        1 => 'Admin',
                        2 => 'RH Manager',
                        3 => 'Finance Manager',
                        default => trim((string)($user['role_name'] ?? '')),
                    };

                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['username'] = (string)$user['username'];
                    $_SESSION['email'] = (string)$user['email'];
                    $_SESSION['role'] = $roleName;
                    $_SESSION['role_id'] = $roleId;

                    $updateSql = "UPDATE users SET last_login = NOW() WHERE id = ?";
                    $updateStmt = $pdo->prepare($updateSql);
                    $updateStmt->execute([$user['id']]);

                    redirect_by_role($roleName);
                } else {
                    $error = 'Votre compte est désactivé. Veuillez contacter l\'administrateur.';
                }
            } else {
                $error = 'Email ou mot de passe incorrect.';
            }
        } catch (PDOException $e) {
            $error = 'Erreur lors de la connexion à la base de données.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gestion Interne</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #f5e6d3 0%, #e8d4bf 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        /* Décoration bâtiment à droite */
        body::after {
            content: '';
            position: fixed;
            bottom: -50px;
            right: -100px;
            width: 600px;
            height: 600px;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 500"><defs><pattern id="window" x="0" y="0" width="40" height="40" patternUnits="userSpaceOnUse"><rect x="5" y="5" width="30" height="30" fill="none" stroke="%23c4a582" stroke-width="1"/><line x1="20" y1="5" x2="20" y2="35" stroke="%23c4a582" stroke-width="1"/><line x1="5" y1="20" x2="35" y2="20" stroke="%23c4a582" stroke-width="1"/></pattern></defs><path d="M50,100 L350,80 L380,450 Q200,480 50,450 Z" fill="%23d4b8a0" opacity="0.2"/><rect x="80" y="120" width="240" height="280" fill="url(%23window)" opacity="0.15"/><polygon points="200,50 250,80 150,80" fill="%23c4a582" opacity="0.1"/><line x1="60" y1="450" x2="340" y2="450" stroke="%23c4a582" stroke-width="3" opacity="0.1"/></svg>') no-repeat center;
            background-size: contain;
            opacity: 0.4;
            z-index: 0;
            pointer-events: none;
        }

        .login-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            max-width: 1000px;
            gap: 60px;
            position: relative;
            z-index: 1;
        }

        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 420px;
            padding: 60px 45px;
            position: relative;
        }

        .logo-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .logo-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
        }

        .logo-section img {
            max-width: 100px;
            height: auto;
            object-fit: contain;
        }

        .logo-text-group {
            text-align: center;
        }

        .logo-text-ar {
            font-size: 16px;
            color: #1a5e4a;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .logo-text-en {
            font-size: 12px;
            color: #666;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .logo-text-location {
            font-size: 12px;
            color: #1a5e4a;
            font-weight: 600;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 40px;
            border-top: 1px solid #e8e8e8;
            padding-top: 40px;
        }

        .welcome-section h1 {
            font-size: 32px;
            color: #1a3a3a;
            margin-bottom: 10px;
            font-weight: 700;
        }

        .welcome-section p {
            font-size: 14px;
            color: #666;
            font-weight: 400;
        }

        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 10px;
            color: #333;
            font-weight: 500;
            font-size: 13px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 14px 15px 14px 42px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #fafafa;
            color: #333;
        }

        input[type="email"]::placeholder,
        input[type="password"]::placeholder {
            color: #999;
        }

        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #1a5e4a;
            background-color: #fff;
            box-shadow: 0 0 0 3px rgba(26, 94, 74, 0.08);
        }

        .input-icon {
            position: absolute;
            left: 14px;
            color: #999;
            font-size: 18px;
            pointer-events: none;
        }

        .password-toggle {
            position: absolute;
            right: 14px;
            cursor: pointer;
            color: #999;
            font-size: 18px;
            background: none;
            border: none;
            padding: 0;
            transition: color 0.3s;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: #333;
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            font-size: 13px;
            gap: 10px;
        }

        .remember-forgot label {
            margin-bottom: 0;
            display: flex;
            align-items: center;
            color: #666;
            font-weight: 400;
            cursor: pointer;
        }

        .remember-forgot input[type="checkbox"] {
            margin-right: 6px;
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: #1a5e4a;
        }

        .forgot-password {
            color: #1a5e4a;
            text-decoration: none;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 13px;
            white-space: nowrap;
        }

        .forgot-password:hover {
            color: #0d3a2d;
            text-decoration: underline;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #1a5e4a 0%, #0d3a2d 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: 0.5px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(26, 94, 74, 0.25);
        }

        .btn-login:active {
            transform: translateY(0);
            box-shadow: 0 5px 15px rgba(26, 94, 74, 0.15);
        }

        .btn-icon {
            font-size: 18px;
        }

        .alert {
            padding: 14px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-icon {
            font-size: 16px;
            flex-shrink: 0;
        }

        .footer-text {
            text-align: center;
            color: #999;
            font-size: 11px;
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }

        /* Décoration flagué Maroc */
        .flag-decoration {
            position: fixed;
            top: 40px;
            right: 50px;
            font-size: 40px;
            opacity: 0.3;
            z-index: 0;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .login-wrapper {
                gap: 40px;
            }

            body::after {
                opacity: 0.2;
                right: -150px;
            }
        }

        @media (max-width: 768px) {
            .login-wrapper {
                flex-direction: column;
                gap: 20px;
            }

            .login-container {
                padding: 50px 35px;
            }

            body::after {
                display: none;
            }

            .flag-decoration {
                display: none;
            }

            .welcome-section h1 {
                font-size: 28px;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 40px 25px;
            }

            .logo-section img {
                max-width: 80px;
            }

            .logo-text-ar {
                font-size: 14px;
            }

            .welcome-section h1 {
                font-size: 24px;
            }

            .welcome-section p {
                font-size: 13px;
            }

            .remember-forgot {
                flex-direction: column;
                align-items: flex-start;
            }

            .footer-text {
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="flag-decoration">🇲🇦</div>

    <div class="login-wrapper">
        <div class="login-container">
            <div class="logo-header">
                <div class="logo-section">
                    <img src="../assets/images/logo.png" alt="Logo CCIS">
                    <div class="logo-text-group">
                        <div class="logo-text-ar">غرفة التجارة والصناعة والخدمات</div>
                        <div class="logo-text-en">Chambre de Commerce, d'Industrie et de Services</div>
                        <div class="logo-text-location">Casablanca-Settat</div>
                    </div>
                </div>
            </div>

            <div class="welcome-section">
                <h1>Bienvenue</h1>
                <p>Connectez-vous à votre espace</p>
            </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <span class="alert-icon">⚠️</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <span class="alert-icon">✓</span>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <div class="input-wrapper">
                    <span class="input-icon">✉️</span>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="Adresse e-mail"
                        required
                        autocomplete="email"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <div class="input-wrapper">
                    <span class="input-icon">🔒</span>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Mot de passe"
                        required
                        autocomplete="current-password"
                    >
                    <button 
                        type="button" 
                        class="password-toggle" 
                        onclick="togglePasswordVisibility()"
                    >
                        👁️
                    </button>
                </div>
            </div>

            <div class="remember-forgot">
                <label>
                    <input type="checkbox" name="remember_me"> Se souvenir de moi
                </label>
                <a href="#" class="forgot-password">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn-login">
                <span class="btn-icon">→</span>
                Se connecter
            </button>
        </form>

        <div class="footer-text">
            © 2026 CCIS Casablanca-Settat. Tous droits réservés.
        </div>
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggle = event.target;

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggle.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                toggle.textContent = '👁️';
            }
        }

        // Empêcher l'envoi du formulaire avec la touche Entrée sur le bouton toggle
        document.querySelector('.password-toggle').addEventListener('click', function(e) {
            e.preventDefault();
        });
    </script>
</body>
</html>
