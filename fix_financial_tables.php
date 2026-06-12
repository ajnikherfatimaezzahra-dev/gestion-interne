<?php
require_once 'config/database.php';

echo "🔧 Création des tables financières manquantes...<br><br>";

$sql_commands = [
    // Table financial_designations
    "CREATE TABLE IF NOT EXISTS financial_designations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        code VARCHAR(50) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        type ENUM('Compte', 'Produit', 'Service', 'Investissement', 'Autre') NOT NULL,
        description TEXT,
        price_ttc DECIMAL(12, 2) DEFAULT 0,
        ccis_part DECIMAL(10, 2) DEFAULT 0,
        nombre_transactions INT DEFAULT 0,
        parent_id INT,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (parent_id) REFERENCES financial_designations(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Table financial_table_templates
    "CREATE TABLE IF NOT EXISTS financial_table_templates (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(150) NOT NULL UNIQUE,
        description TEXT,
        category VARCHAR(50),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Table financial_table_columns
    "CREATE TABLE IF NOT EXISTS financial_table_columns (
        id INT PRIMARY KEY AUTO_INCREMENT,
        template_id INT NOT NULL,
        column_name VARCHAR(100) NOT NULL,
        column_type VARCHAR(50),
        is_required BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (template_id) REFERENCES financial_table_templates(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Table financial_table_data
    "CREATE TABLE IF NOT EXISTS financial_table_data (
        id INT PRIMARY KEY AUTO_INCREMENT,
        template_id INT NOT NULL,
        designation_id INT,
        data_value DECIMAL(15, 2),
        month INT,
        year INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (template_id) REFERENCES financial_table_templates(id) ON DELETE CASCADE,
        FOREIGN KEY (designation_id) REFERENCES financial_designations(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Table financial_kpis
    "CREATE TABLE IF NOT EXISTS financial_kpis (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(150) NOT NULL,
        description TEXT,
        target_value DECIMAL(15, 2),
        actual_value DECIMAL(15, 2),
        status ENUM('Atteint', 'En cours', 'Non atteint', 'Dépassé') DEFAULT 'En cours',
        progress_percentage INT DEFAULT 0,
        month INT NOT NULL,
        year INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Table ompic_statistics
    "CREATE TABLE IF NOT EXISTS ompic_statistics (
        id INT PRIMARY KEY AUTO_INCREMENT,
        site_name VARCHAR(100),
        indicator_name VARCHAR(150),
        indicator_value DECIMAL(15, 2),
        month INT,
        year INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // Créer les indices
    "CREATE INDEX IF NOT EXISTS idx_financial_designations_active ON financial_designations(is_active)",
    "CREATE INDEX IF NOT EXISTS idx_financial_designations_code ON financial_designations(code)",
    "CREATE INDEX IF NOT EXISTS idx_financial_table_data_template ON financial_table_data(template_id)",
    "CREATE INDEX IF NOT EXISTS idx_financial_table_data_date ON financial_table_data(year, month)"
];

$created_count = 0;
foreach ($sql_commands as $sql) {
    try {
        $pdo->exec($sql);
        echo "✅ Commande SQL exécutée avec succès<br>";
        $created_count++;
    } catch (Exception $e) {
        echo "⚠️ " . $e->getMessage() . "<br>";
    }
}

echo "<br><h3>$created_count commandes SQL exécutées</h3>";

echo "<br>📊 Insertion des données de test...<br>";

$designations = [
    ['NAM001', 'Demande d\'un nom commercial (Dépôt physique)', 'Service', 'Demande d\'enregistrement d\'un nom commercial', 210.00, 70.00],
    ['NAM002', 'Renseignement sur le registre du commerce', 'Service', 'Consultation du registre commercial', 180.00, 30.00],
    ['NAM003', 'Copie des inscriptions au registre du commerce', 'Service', 'Copie certificative', 300.00, 50.00],

    ['MAR001', 'Marque : Droit de dépôt (1 classe) - Tarif normal', 'Investissement', "Protection d\'une marque pour 1 classe", 2400.00, 800.00],
    ['MAR002', 'Marque : Droit de dépôt (1 classe) + 1 classe supplémentaire - Tarif normal', 'Investissement', "Protection d\'une marque pour 2 classes", 2880.00, 960.00],
    ['MAR003', 'Marque : Droit de dépôt (1 classe) + 2 classes supplémentaires - Tarif normal', 'Investissement', "Protection d\'une marque pour 3 classes", 3360.00, 1120.00],
    ['MAR004', 'Marque : Droit de dépôt (1 classe) - Tarif réduit', 'Investissement', "Protection d\'une marque - Tarif réduit", 1800.00, 700.00],

    ['DSM001', 'Dessins & modèles industriels : Droit de dépôt (5 modèles) - Tarif réduit', 'Investissement', "Protection de dessins et modèles", 720.00, 280.00],

    ['NAM010', 'Opérations postérieures sur un nom commercial (Dépôt physique)', 'Service', 'Modifications ou renouvellements', 480.00, 160.00],
];

$stmt = $pdo->prepare("INSERT IGNORE INTO financial_designations (code, name, type, description, price_ttc, ccis_part, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");

$inserted = 0;
foreach ($designations as $des) {
    try {
        $stmt->execute($des);
        $inserted++;
        echo "✅ Désignation créée: {$des[0]} - {$des[1]}<br>";
    } catch (Exception $e) {
        echo "⚠️ Erreur insertion {$des[0]}: " . $e->getMessage() . "<br>";
    }
}

echo "<br><h3>✅ $inserted désignations insérées</h3>";
echo "<br><p><a href='finance/designations.php' style='display: inline-block; padding: 10px 20px; background-color: #1a6b3f; color: white; text-decoration: none; border-radius: 5px;'>Aller à la gestion des désignations →</a></p>";
?>

