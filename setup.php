<?php
// Script pour insérer les utilisateurs de test
require_once 'config/database.php';

try {
    // Essayer de créer la base de données (sans arrêter si elle existe)
    try {
        $schema = file_get_contents('config/schema.sql');
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        echo "✓ Base de données créée avec succès!<br><br>";
    } catch (PDOException $e) {
        echo "✓ Base de données existe déjà (ou erreur mineure ignorée)<br><br>";
    }

    // Insérer les rôles
    $roles = [
        ['name' => 'Admin', 'description' => 'Administrateur système'],
        ['name' => 'RH Manager', 'description' => 'Gestionnaire Ressources Humaines'],
        ['name' => 'Finance Manager', 'description' => 'Gestionnaire Financier'],
        ['name' => 'Employé', 'description' => 'Employé standard'],
        ['name' => 'Manager', 'description' => 'Chef de département']
    ];

    $sql_roles = "INSERT IGNORE INTO roles (name, description) VALUES (?, ?)";
    $stmt_roles = $pdo->prepare($sql_roles);

    foreach ($roles as $role) {
        try {
            $stmt_roles->execute([$role['name'], $role['description']]);
            echo "✓ Rôle créé: <strong>{$role['name']}</strong><br>";
        } catch (PDOException $e) {
            echo "⚠️ Rôle existant: {$role['name']}<br>";
        }
    }

    echo "<br>";

    // Insérer les utilisateurs de test
    $users = [
        [
            'username' => 'admin',
            'email' => 'admin@gestioninterne.com',
            'password' => password_hash('admin123', PASSWORD_BCRYPT),
            'role_id' => 1 // Admin
        ],
        [
            'username' => 'RH',
            'email' => 'rh@gestioninterne.com',
            'password' => password_hash('rh123', PASSWORD_BCRYPT),
            'role_id' => 2 // RH Manager
        ],
        [
            'username' => 'finance',
            'email' => 'finance@gestioninterne.com',
            'password' => password_hash('finance123', PASSWORD_BCRYPT),
            'role_id' => 3 // Finance Manager
        ]
    ];

    $sql = "INSERT INTO users (username, email, password, role_id) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);

    foreach ($users as $user) {
        try {
            $stmt->execute([
                $user['username'],
                $user['email'],
                $user['password'],
                $user['role_id']
            ]);
            echo "✓ Utilisateur créé: <strong>{$user['email']}</strong><br>";
        } catch (PDOException $e) {
            echo "⚠️ Utilisateur existant: {$user['email']}<br>";
        }
    }

    // Insérer des employés de démo liés aux comptes utilisateurs
    $employeeSql = "
        INSERT INTO employees (user_id, first_name, last_name, email, phone, designation_id, hire_date, employment_type, salary, is_active)
        SELECT u.id, 'Admin', 'Demo', 'admin.demo@gestioninterne.com', '0600000001', NULL, '2024-01-15', 'CDI', 4500, TRUE
        FROM users u WHERE u.email = 'admin@gestioninterne.com' AND NOT EXISTS (
            SELECT 1 FROM employees e WHERE e.user_id = u.id
        );

        INSERT INTO employees (user_id, first_name, last_name, email, phone, designation_id, hire_date, employment_type, salary, is_active)
        SELECT u.id, 'Sofia', 'Rahmani', 'sofia.rahmani@gestioninterne.com', '0600000002', NULL, '2023-06-01', 'CDI', 4200, TRUE
        FROM users u WHERE u.email = 'rh@gestioninterne.com' AND NOT EXISTS (
            SELECT 1 FROM employees e WHERE e.user_id = u.id
        );

        INSERT INTO employees (user_id, first_name, last_name, email, phone, designation_id, hire_date, employment_type, salary, is_active)
        SELECT u.id, 'Yassine', 'Bennani', 'yassine.bennani@gestioninterne.com', '0600000003', NULL, '2022-09-10', 'CDI', 3900, TRUE
        FROM users u WHERE u.email = 'finance@gestioninterne.com' AND NOT EXISTS (
            SELECT 1 FROM employees e WHERE e.user_id = u.id
        );
    ";
    $pdo->exec($employeeSql);

    // Insérer des demandes de congé de démo pour visualiser le module
    $leaveSql = "
        INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, number_of_days, reason, status, approver_id)
        SELECT e.id, 'Vacances', '2026-06-15', '2026-06-17', 3, 'Congés annuels', 'En attente', NULL
        FROM employees e WHERE e.email = 'admin.demo@gestioninterne.com' AND NOT EXISTS (
            SELECT 1 FROM leave_requests lr WHERE lr.employee_id = e.id AND lr.start_date = '2026-06-15'
        );

        INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, number_of_days, reason, status, approver_id)
        SELECT e.id, 'Maladie', '2026-06-10', '2026-06-12', 3, 'Récupération', 'Approuvé', 2
        FROM employees e WHERE e.email = 'sofia.rahmani@gestioninterne.com' AND NOT EXISTS (
            SELECT 1 FROM leave_requests lr WHERE lr.employee_id = e.id AND lr.start_date = '2026-06-10'
        );
    ";
    $pdo->exec($leaveSql);

    // Insérer des désignations financières de démo avec les prix
    $designationsSql = "
        INSERT IGNORE INTO financial_designations (code, name, type, description, price_ttc, ccis_part) VALUES
        ('NAM001', 'Demande d\'un nom commercial (Dépôt physique)', 'Service', 'Demande d\'enregistrement d\'un nom commercial', 210.00, 70.00),
        ('NAM002', 'Renseignement sur le registre du commerce', 'Service', 'Consultation du registre commercial', 180.00, 30.00),
        ('NAM003', 'Copie des inscriptions au registre du commerce', 'Service', 'Copie certificative', 300.00, 50.00),
        ('MAR001', 'Marque : Droit de dépôt (1 classe) - Tarif normal', 'Investissement', 'Protection d\'une marque pour 1 classe', 2400.00, 800.00),
        ('MAR002', 'Marque : Droit de dépôt (1 classe) + 1 classe supplémentaire - Tarif normal', 'Investissement', 'Protection d\'une marque pour 2 classes', 2880.00, 960.00),
        ('MAR003', 'Marque : Droit de dépôt (1 classe) + 2 classes supplémentaires - Tarif normal', 'Investissement', 'Protection d\'une marque pour 3 classes', 3360.00, 1120.00),
        ('MAR004', 'Marque : Droit de dépôt (1 classe) - Tarif réduit', 'Investissement', 'Protection d\'une marque - Tarif réduit', 1800.00, 700.00),
        ('DSM001', 'Dessins & modèles industriels : Droit de dépôt (5 modèles) - Tarif réduit', 'Investissement', 'Protection de dessins et modèles', 720.00, 280.00),
        ('NAM010', 'Opérations postérieures sur un nom commercial (Dépôt physique)', 'Service', 'Modifications ou renouvellements', 480.00, 160.00);
    ";
    
    try {
        $pdo->exec($designationsSql);
        echo "<br><h3>✓ Désignations financières de démo insérées</h3>";
        
        $count = $pdo->query("SELECT COUNT(*) FROM financial_designations")->fetchColumn();
        echo "<p>Total des désignations: <strong>$count</strong></p>";
        
        $total_ccis = $pdo->query("SELECT SUM(ccis_part) FROM financial_designations")->fetchColumn();
        echo "<p>Total CCIS HT global: <strong>" . number_format($total_ccis, 2, '.', ' ') . " €</strong></p>";
    } catch (Exception $e) {
        echo "<br><p>⚠️ Les désignations financières existent déjà</p>";
    }

    echo "<br><h3>Utilisateurs de test créés:</h3>";
    echo "<table border='1' cellpadding='10' style='margin-top: 20px; border-collapse: collapse;'>";
    echo "<tr style='background-color: #1a5e4a; color: white;'>";
    echo "<th>Email</th><th>Mot de passe</th><th>Rôle</th>";
    echo "</tr>";
    
    echo "<tr><td>admin@gestioninterne.com</td><td>admin123</td><td>Admin</td></tr>";
    echo "<tr><td>rh@gestioninterne.com</td><td>rh123</td><td>RH Manager</td></tr>";
    echo "<tr><td>finance@gestioninterne.com</td><td>finance123</td><td>Finance Manager</td></tr>";
    
    echo "</table>";
    echo "<br><br><a href='auth/login.php' style='display: inline-block; padding: 10px 20px; background-color: #1a5e4a; color: white; text-decoration: none; border-radius: 5px;'>Aller au Login →</a>";

} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage();
}
?>
