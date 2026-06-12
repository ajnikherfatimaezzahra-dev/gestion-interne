<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';

require_role(['Admin']);

// Récupérer les rôles disponibles
try {
    $stmt = $pdo->query("SELECT id, name FROM roles ORDER BY name");
    $roles = $stmt->fetchAll();
} catch (PDOException $e) {
    $roles = [];
}

$error = '';
$success = '';
$username = '';
$email = '';
$role_id = '';

// Traiter le formulaire d'ajout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $role_id = $_POST['role_id'] ?? '';

    // Validation
    if (empty($username)) {
        $error = 'Le nom d\'utilisateur est requis';
    } elseif (empty($email)) {
        $error = 'L\'email est requis';
    } elseif (empty($password)) {
        $error = 'Le mot de passe est requis';
    } elseif ($password !== $password_confirm) {
        $error = 'Les mots de passe ne correspondent pas';
    } elseif (empty($role_id)) {
        $error = 'Le rôle est requis';
    } else {
        try {
            // Vérifier que l'utilisateur n'existe pas déjà
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
            $stmt->execute([$username, $email]);
            if ($stmt->rowCount() > 0) {
                $error = 'Cet utilisateur ou email existe déjà';
            } else {
                // Créer l'utilisateur
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare('INSERT INTO users (username, email, password, role_id, is_active, created_at) VALUES (?, ?, ?, ?, 1, NOW())');
                $stmt->execute([$username, $email, $hashed_password, $role_id]);
                
                $_SESSION['success'] = 'Utilisateur créé avec succès!';
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Erreur lors de la création de l\'utilisateur: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter Utilisateur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', sans-serif;
            background: #f5f7fa;
            color: #333;
            min-height: 100vh;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }



        .main {
            width: calc(100% - 250px);
            margin-left: 250px;
            padding: 40px;
        }
        
        /* Adjust for collapsed sidebar */
        body.sidebar-collapsed .main {
            width: calc(100% - 90px);
            margin-left: 90px;
        }

        /* Page Header */
        .page-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e9ecef;
        }

        .page-header-icon {
            font-size: 2.5rem;
            color: #198754;
            width: 60px;
            height: 60px;
            background: rgba(25, 135, 84, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .page-header-content h1 {
            font-size: 2rem;
            font-weight: 700;
            color: #1a1a1a;
            margin: 0;
        }

        .page-header-content p {
            color: #6c757d;
            font-size: 0.95rem;
            margin: 5px 0 0 0;
        }

        /* Alert */
        .alert {
            border-radius: 10px;
            border: none;
            margin-bottom: 30px;
            padding: 15px 20px;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        /* Form Container */
        .form-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            padding: 40px;
            border: 1px solid #e9ecef;
        }

        /* Form Grid */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .form-column {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        /* Form Group */
        .form-group-custom {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group-custom label {
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.95rem;
        }

        .form-group-custom label::after {
            content: ' *';
            color: #dc3545;
        }

        /* Input Styling */
        .form-control-custom {
            height: 50px;
            padding: 12px 18px;
            border: 1.5px solid #dee2e6;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #ffffff;
            position: relative;
        }

        .form-control-custom:hover {
            border-color: #b0b8c1;
            background: #f9fafb;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: #198754;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(25, 135, 84, 0.12);
        }

        /* Input Wrapper */
        .input-group-custom {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            color: #9ca3af;
            font-size: 1.1rem;
            z-index: 10;
            pointer-events: none;
        }

        .input-group-custom input,
        .input-group-custom select {
            padding-left: 45px;
            width: 100%;
        }

        .input-icon-right {
            position: absolute;
            right: 15px;
            cursor: pointer;
            color: #9ca3af;
            font-size: 1.1rem;
            z-index: 20;
            transition: all 0.2s;
        }

        .input-icon-right:hover {
            color: #198754;
        }

        /* Password Strength */
        .password-strength-container {
            margin-top: 10px;
        }

        .password-strength-text {
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 8px;
        }

        .strength-bars {
            display: flex;
            gap: 4px;
            height: 6px;
        }

        .strength-bar {
            flex: 1;
            background: #e9ecef;
            border-radius: 3px;
            transition: all 0.3s;
        }

        .strength-bar.filled {
            background: #198754;
        }

        /* Toggle Switch */
        .toggle-switch {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 28px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #ccc;
            transition: 0.4s;
            border-radius: 28px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 4px;
            bottom: 4px;
            background: white;
            transition: 0.4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background: #198754;
        }

        input:checked + .slider:before {
            transform: translateX(22px);
        }

        .toggle-label {
            font-size: 0.9rem;
            color: #6c757d;
        }

        /* Divider */
        .form-divider {
            grid-column: 1 / -1;
            border: none;
            border-top: 1px solid #e9ecef;
            margin: 10px 0;
        }

        /* Button Group */
        .button-group {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }

        .btn-custom {
            padding: 12px 32px;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel {
            background: transparent;
            color: #666;
            border: 1.5px solid #dee2e6;
        }

        .btn-cancel:hover {
            background: #f9fafb;
            border-color: #b0b8c1;
        }

        .btn-submit {
            background: #198754;
            color: white;
        }

        .btn-submit:hover {
            background: #157347;
            box-shadow: 0 4px 12px rgba(25, 135, 84, 0.3);
        }

        /* Select Styling */
        select.form-control-custom {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%239ca3af' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 18px;
            padding-right: 45px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }

            .form-divider {
                grid-column: 1;
                display: none;
            }

            .button-group {
                grid-column: 1;
            }
        }

        @media (max-width: 768px) {
            .main {
                width: 100%;
                margin-left: 0;
                padding: 20px;
            }

            .form-card {
                padding: 25px;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .page-header-icon {
                width: 50px;
                height: 50px;
                font-size: 2rem;
            }

            .page-header-content h1 {
                font-size: 1.5rem;
            }

            .button-group {
                flex-direction: column-reverse;
            }

            .btn-custom {
                width: 100%;
                justify-content: center;
            }

            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php $active = 'users'; include '../../includes/sidebar.php'; ?>

        <div class="main">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="page-header-content">
                    <h1>Ajouter un utilisateur</h1>
                    <p>Créez un nouveau compte utilisateur dans le système.</p>
                </div>
            </div>

            <!-- Alert -->
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Form Card -->
            <div class="form-card">
                <form method="POST">
                    <div class="form-grid">
                        <!-- Left Column -->
                        <div class="form-column">
                            <!-- Username -->
                            <div class="form-group-custom">
                                <label for="username">Nom d'utilisateur</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-user input-icon"></i>
                                    <input type="text" id="username" name="username" class="form-control-custom" placeholder="" required>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="form-group-custom">
                                <label for="email">Adresse email</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-envelope input-icon"></i>
                                    <input type="email" id="email" name="email" class="form-control-custom" placeholder="john@example.com" required>
                                </div>
                            </div>

                            <!-- Password -->
                            <div class="form-group-custom">
                                <label for="password">Mot de passe</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-lock input-icon"></i>
                                    <input type="password" id="password" name="password" class="form-control-custom" placeholder="" required>
                                    <i class="fas fa-eye input-icon-right" onclick="togglePassword('password')"></i>
                                </div>
                                <div class="password-strength-container">
                                    <p class="password-strength-text">Min. 8 caractères requis</p>
                                    <div class="strength-bars">
                                        <div class="strength-bar filled"></div>
                                        <div class="strength-bar filled"></div>
                                        <div class="strength-bar filled"></div>
                                        <div class="strength-bar"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Role -->
                            <div class="form-group-custom">
                                <label for="role_id">Rôle utilisateur</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-briefcase input-icon"></i>
                                    <select id="role_id" name="role_id" class="form-control-custom" required>
                                        <option value=""> Sélectionner un rôle </option>
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?php echo $role['id']; ?>" <?php echo $role_id == $role['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($role['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="form-column">
                            <!-- Confirm Password -->
                            <div class="form-group-custom">
                                <label for="password_confirm">Confirmer le mot de passe</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-lock input-icon"></i>
                                    <input type="password" id="password_confirm" name="password_confirm" class="form-control-custom" placeholder="" required>
                                    <i class="fas fa-eye input-icon-right" onclick="togglePassword('password_confirm')"></i>
                                </div>
                            </div>

                            <!-- Department (Optional) -->
                            <div class="form-group-custom">
                                <label for="department">Département</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-sitemap input-icon"></i>
                                    <select id="department" name="department" class="form-control-custom">
                                        <option value="">Sélectionner un département </option>
                                        <option value="IT">IT</option>
                                        <option value="RH">Ressources Humaines</option>
                                        <option value="Finance">Finance</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Phone (Optional) -->
                            <div class="form-group-custom">
                                <label for="phone">Téléphone</label>
                                <div class="input-group-custom">
                                    <i class="fas fa-phone input-icon"></i>
                                    <input type="tel" id="phone" name="phone" class="form-control-custom" placeholder="">
                                </div>
                            </div>

                            <!-- Status Toggle -->
                            <div class="form-group-custom">
                                <label>Statut</label>
                                <div class="toggle-switch">
                                    <label class="switch">
                                        <input type="checkbox" id="is_active" name="is_active" checked>
                                        <span class="slider"></span>
                                    </label>
                                    <span class="toggle-label" id="status-label">Actif</span>
                                </div>
                            </div>
                        </div>

                        <!-- Divider -->
                        <hr class="form-divider">

                        <!-- Button Group -->
                        <div class="button-group">
                            <a href="./index.php" class="btn-custom btn-cancel">
                                <i class="fas fa-times"></i> Annuler
                            </a>
                            <button type="submit" class="btn-custom btn-submit">
                                <i class="fas fa-check"></i> Créer l'utilisateur
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = event.target;
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Update status label
        const statusToggle = document.getElementById('is_active');
        const statusLabel = document.getElementById('status-label');
        
        statusToggle.addEventListener('change', function() {
            statusLabel.textContent = this.checked ? 'Actif' : 'Inactif';
        });

        // Password strength indicator
        const passwordInput = document.getElementById('password');
        const strengthBars = document.querySelectorAll('.strength-bar');
        
        passwordInput.addEventListener('input', function() {
            const length = this.value.length;
            let strength = 0;
            
            if (length >= 8) strength = 1;
            if (length >= 12) strength = 2;
            if (length >= 16 && /[A-Z]/.test(this.value) && /[0-9]/.test(this.value)) strength = 3;
            if (length >= 20 && /[A-Z]/.test(this.value) && /[0-9]/.test(this.value) && /[!@#$%^&*]/.test(this.value)) strength = 4;
            
            strengthBars.forEach((bar, index) => {
                if (index < strength) {
                    bar.classList.add('filled');
                } else {
                    bar.classList.remove('filled');
                }
            });
        });
    </script>
</body>
</html>
