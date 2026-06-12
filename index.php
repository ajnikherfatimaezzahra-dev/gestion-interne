<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';

require_role(['Admin']);

// Récupérer tous les utilisateurs
try {
    $stmt = $pdo->query('
        SELECT u.*, r.name as role_name 
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.id 
        ORDER BY u.created_at DESC
    ');
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Erreur lors de la récupération des utilisateurs: ' . $e->getMessage();
    $users = [];
}

// Message de succès
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Utilisateurs</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            margin-bottom: 10px;
            font-weight: 700;
        }

        .intro-text {
            color: #999;
            font-size: 0.95em;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .btn {
            padding: 10px 20px;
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
            background: #000;
            color: white;
            padding: 10px 24px;
        }

        .btn-primary:hover {
            background: #333;
        }

        .alert {
            padding: 16px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 5px solid;
            animation: slideDown 0.4s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left-color: #4caf50;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #f44336;
        }

        .controls-container {
            background: white;
            padding: 20px;
            border-radius: 6px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            border: 1px solid #e0e0e0;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 40px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95em;
            transition: all 0.3s;
        }

        .search-box input:focus {
            outline: none;
            border-color: #1976d2;
            box-shadow: 0 0 8px rgba(25, 118, 210, 0.2);
        }

        .search-box::before {
            content: '';
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
        }
        
        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            pointer-events: none;
        }

        .table-container {
            background: white;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border: 1px solid #e0e0e0;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f5f5f5;
            border-bottom: 1px solid #e0e0e0;
        }

        th {
            padding: 16px 20px;
            text-align: left;
            font-weight: 600;
            color: #666;
            font-size: 0.85em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 16px 20px;
            border-bottom: 1px solid #f0f0f0;
            color: #666;
        }

        tbody tr {
            transition: all 0.3s ease;
            background: white;
        }

        tbody tr:hover {
            background: #fafafa;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1a6b3f, #0d4620);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1em;
            flex-shrink: 0;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            color: #333;
            font-size: 0.95em;
        }

        .user-email {
            font-size: 0.85em;
            color: #999;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 16px;
            font-size: 0.85em;
            font-weight: 600;
            transition: all 0.3s;
            border: 1px solid;
        }

        .badge-active {
            background: #d4edda;
            color: #155724;
            border-color: #b1dfbb;
        }

        .badge-inactive {
            background: #f8d7da;
            color: #721c24;
            border-color: #f1b0b7;
        }

        .badge-admin {
            background: #e3f2fd;
            color: #1565c0;
            border-color: #90caf9;
        }

        .badge-rh {
            background: #f3e5f5;
            color: #6a1b9a;
            border-color: #ce93d8;
        }

        .badge-finance {
            background: #fff3e0;
            color: #e65100;
            border-color: #ffcc80;
        }

        .actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
        }

        .action-icon {
            font-size: 1.2em;
            color: #666;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .action-icon:hover {
            transform: scale(1.2);
            color: #333;
        }

        .action-icon.delete {
            color: #999;
        }

        .action-icon.delete:hover {
            color: #c62828;
        }

        .empty-state {
            text-align: center;
            padding: 100px 20px;
            color: #999;
        }

        .empty-state-icon {
            font-size: 5em;
            margin-bottom: 20px;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        .empty-state p {
            font-size: 1.2em;
            margin: 10px 0;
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

            .controls-container {
                flex-direction: column;
            }

            .search-box {
                min-width: 100%;
            }

            table {
                font-size: 0.9em;
            }

            th, td {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="layout">
        <?php $active = 'users'; include '../../includes/sidebar.php'; ?>

        <!-- Main Content -->
        <div class="main">
            <!-- Header Section -->
            <div style="margin-bottom: 40px;">
                <h1>Users</h1>
                <p class="intro-text">This list contains users with service level access. Users with company level access can also manage this site.</p>
                <a href="create.php" class="btn btn-primary">Invite users</a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- Search Box -->
            <div class="controls-container">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Search by name">
                </div>
            </div>

            <?php if (count($users) > 0): ?>
                <div class="table-container">
                    <table id="usersTable">
                        <thead>
                            <tr>
                                <th style="width: 5%;">
                                    <input type="checkbox" style="cursor: pointer;">
                                </th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>2FA</th>
                                <th>Role</th>
                                <th style="text-align: center; width: 10%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <?php 
                                $role = htmlspecialchars($user['role_name'] ?? 'N/A');
                                $status = $user['is_active'] ? 'active' : 'inactive';
                                $role_filter = str_contains($role, 'Administrateur') ? 'admin' : (str_contains($role, 'RH') ? 'rh' : (str_contains($role, 'Finance') ? 'finance' : 'other'));
                                ?>
                                <tr class="user-row" data-search="<?php echo strtolower($user['username'] . ' ' . $user['email']); ?>" data-status="<?php echo $status; ?>" data-role="<?php echo $role_filter; ?>">
                                    <td style="text-align: center;">
                                        <input type="checkbox" style="cursor: pointer;">
                                    </td>
                                    <td>
                                        <div class="user-info">
                                            <div class="user-avatar"><?php echo strtoupper(substr($user['username'], 0, 1)); ?></div>
                                            <div class="user-details">
                                                <div class="user-name"><?php echo htmlspecialchars($user['username']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $user['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                            <?php echo $user['is_active'] ? 'App' : 'Off'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        $role_class = str_contains($role, 'Administrateur') ? 'badge-admin' : (str_contains($role, 'RH') ? 'badge-rh' : (str_contains($role, 'Finance') ? 'badge-finance' : ''));
                                        ?>
                                        <span class="badge <?php echo $role_class; ?>"><?php echo $role; ?></span>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <a href="edit.php?id=<?php echo $user['id']; ?>" class="action-icon">✏️</a>
                                            <a href="delete.php?id=<?php echo $user['id']; ?>" class="action-icon delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur?');">🗑️</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <p>Aucun utilisateur trouvé</p>
                    <a href="create.php" class="btn btn-primary" style="margin-top: 20px;">Créer le premier utilisateur</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Éléments du DOM
        const searchInput = document.getElementById('searchInput');
        const userRows = document.querySelectorAll('.user-row');

        // Fonction de filtrage et recherche
        function filterUsers() {
            const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
            
            userRows.forEach(row => {
                const searchData = row.getAttribute('data-search');
                
                // Vérifier la recherche
                const matchesSearch = !searchTerm || searchData.includes(searchTerm);
                
                // Afficher ou masquer la ligne
                row.style.display = matchesSearch ? '' : 'none';
            });
        }

        // Événement de recherche en temps réel
        if (searchInput) {
            searchInput.addEventListener('keyup', filterUsers);
        }

        // Animation d'apparition des lignes
        userRows.forEach((row, index) => {
            row.style.animation = `fadeIn 0.5s ease ${index * 0.05}s forwards`;
            row.style.opacity = '0';
        });
    </script>
</body>
</html>
