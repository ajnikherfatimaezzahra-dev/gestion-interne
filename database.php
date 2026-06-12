<?php
// Configuration de la connexion à la base de données

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bdd_gestioninterne');

try {
    // Créer une connexion PDO
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        )
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données: ' . $e->getMessage());
}

// Tables disponibles dans la base de données
define('TABLES', [
    'roles' => 'roles',
    'users' => 'users',
    'employees' => 'employees',
    'leave_requests' => 'leave_requests',
    'salaries' => 'salaries',
    'job_offers' => 'job_offers',
    'candidates' => 'candidates',
    'financial_tables' => 'financial_tables',
    'designations' => 'designations'
]);
?>
