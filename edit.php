<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';

require_role(['Admin']);

// Récupérer l'ID de l'utilisateur
$id = $_GET['id'] ?? '';
if (empty($id)) {
    header('Location: index.php');
    exit;
}

// Récupérer les rôles disponibles
try {
    $stmt = $pdo->query('SELECT id, name FROM roles ORDER BY name');
    $roles = $stmt->fetchAll();
} catch (PDOException $e) {
    $roles = [];
}

// Récupérer l'utilisateur
try {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = $user['username'];
$email = $user['email'];
$role_id = $user['role_id'];
$is_active = $user['is_active'];

// Traiter le formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $role_id = $_POST['role_id'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validation
    if (empty($username)) {
        $error = 'Le nom d\'utilisateur est requis';
    } elseif (empty($email)) {
        $error = 'L\'email est requis';
    } elseif (empty($role_id)) {
        $error = 'Le rôle est requis';
    } else {
        try {
            // Vérifier que l'email n'existe pas ailleurs
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $stmt->execute([$email, $id]);
            if ($stmt->rowCount() > 0) {
                $error = 'Cet email existe déjà';
            } else {
                // Mettre à jour l'utilisateur
                $stmt = $pdo->prepare('UPDATE users SET username = ?, email = ?, role_id = ?, is_active = ? WHERE id = ?');
                $stmt->execute([$username, $email, $role_id, $is_active, $id]);
                
                $_SESSION['success'] = 'Utilisateur mis à jour avec succès!';
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Erreur lors de la mise à jour de l\'utilisateur: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Éditer Utilisateur</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
            background: #ffffff;
            color: #333;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: #1a6b3f;
            color: white;
            padding: 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar h2 {
            font-size: 1.1em;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .sidebar ul {
            list-style: none;
        }

        .sidebar li {
            margin-bottom: 15px;
        }

        .sidebar a {
            color: #e0e0e0;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 15px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .emoji {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 6px;
            margin-right: 8px;
            font-size: 1.1em;
            color: white;
        }

        .sidebar a:hover {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(5px);
        }

        .sidebar a.active {
            background: #00a854;
            color: white;
        }

        .main {
            margin-left: 250px;
            flex: 1;
            padding: 40px 50px;
            background: #ffffff;
        }

        h1 {
            font-size: 2.5em;
            color: #333;
            margin-bottom: 30px;
            font-weight: 700;
        }

        .intro-text {
            color: #999;
            font-size: 0.95em;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            max-width: 600px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95em;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #1a6b3f;
            box-shadow: 0 0 8px rgba(26, 107, 63, 0.2);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 5px solid;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #f44336;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 0.95em;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #1a6b3f;
            color: white;
        }

        .btn-primary:hover {
            background: #0d4620;
        }

        .btn-secondary {
            background: #e3f2fd;
            color: #1976d2;
            border: 1px solid #bbdefb;
            margin-left: 10px;
        }

        .btn-secondary:hover {
            background: #bbdefb;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        @media (max-width: 768px) {
            .main {
                margin-left: 0;
                padding: 15px;
            }

            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .sidebar ul {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
            }

            h1 {
                font-size: 1.8em;
            }

            .form-container {
                max-width: 100%;
            }

            .button-group {
                flex-direction: column;
            }

            .btn-secondary {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php $active = 'users'; include '../../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main">
            <h1>✏️ Éditer l'utilisateur</h1>
            <p class="intro-text">Modifiez les informations de l'utilisateur ci-dessous.</p>

            <?php if ($error): ?>
                <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="form-container">
                <form method="POST">
                    <div class="form-group">
                        <label for="username">Nom d'utilisateur</label>
                        <input type="text" id="username" name="username" required value="<?php echo htmlspecialchars($username); ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">
                    </div>

                    <div class="form-group">
                        <label for="role_id">Rôle</label>
                        <select id="role_id" name="role_id" required>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>" <?php echo $role_id == $role['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="is_active" name="is_active" <?php echo $is_active ? 'checked' : ''; ?>>
                        <label for="is_active" style="margin-bottom: 0;">Utilisateur actif</label>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">Mettre à jour</button>
                        <a href="./index.php" class="btn btn-secondary">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
