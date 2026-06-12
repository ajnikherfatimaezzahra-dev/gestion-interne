<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

require_role(['Finance Manager', 'Finance']);
require_once __DIR__ . '/../includes/navbar.php';

$active = 'finance_ompic';
require_once __DIR__ . '/../includes/sidebar.php';

$message = '';
$current_month = date('m');
$current_year = date('Y');

// FILTRE
$filter_month = $_GET['month'] ?? $current_month;
$filter_year = $_GET['year'] ?? $current_year;
$filter_site = $_GET['site'] ?? '';

// AJOUTER/MODIFIER STATISTIQUE OMPIC
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $site_name = trim($_POST['site_name'] ?? '');
        $indicator_name = trim($_POST['indicator_name'] ?? '');
        $value = $_POST['value'] ?? '';
        $unit = trim($_POST['unit'] ?? '');
        $month = $_POST['month'] ?? $current_month;
        $year = $_POST['year'] ?? $current_year;
        $notes = trim($_POST['notes'] ?? '');
        
        if (empty($site_name) || empty($indicator_name) || $value === '') {
            throw new Exception('Site, indicateur et valeur sont requis');
        }
        
        if ($_POST['action'] === 'save_ompic') {
            $stmt = $pdo->prepare('
                INSERT INTO ompic_statistics (site_name, indicator_name, value, unit, month, year, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    value=VALUES(value), 
                    unit=VALUES(unit), 
                    notes=VALUES(notes),
                    calculation_date=NOW()
            ');
            $stmt->execute([$site_name, $indicator_name, $value, $unit, $month, $year, $notes]);
            $message = '✓ Statistique OMPIC enregistrée';
        }
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// SUPPRIMER STATISTIQUE
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        $pdo->prepare('DELETE FROM ompic_statistics WHERE id=?')->execute([$id]);
        $message = '✓ Statistique supprimée';
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// CALCULER AUTOMATIQUEMENT LES STATISTIQUES
if (isset($_POST['action']) && $_POST['action'] === 'auto_calculate') {
    try {
        $month = $_POST['month'] ?? $current_month;
        $year = $_POST['year'] ?? $current_year;
        $site = $_POST['site'] ?? '';
        
        // Récupérer les données des tableaux financiers
        $query = 'SELECT DISTINCT site_name FROM financial_table_data WHERE year=? AND month=?';
        $params = [$year, $month];
        
        if (!empty($site)) {
            $query .= ' AND site_name=?';
            $params[] = $site;
        }
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $sites = $stmt->fetchAll();
        
        $calculated = 0;
        foreach ($sites as $site_row) {
            $site_name = $site_row['site_name'];
            
            // Calcul du chiffre d'affaires (Revenus)
            $revenue_query = '
                SELECT COALESCE(SUM(CAST(JSON_EXTRACT(data_values, \"$.Revenu\") AS DECIMAL)), 0) as total
                FROM financial_table_data 
                WHERE site_name=? AND month=? AND year=? AND data_values LIKE \"%Revenu%\"
            ';
            $stmt = $pdo->prepare($revenue_query);
            $stmt->execute([$site_name, $month, $year]);
            $row = $stmt->fetch();
            $revenue = $row['total'] ?? 0;
            
            if ($revenue > 0) {
                $stmt = $pdo->prepare('
                    INSERT INTO ompic_statistics (site_name, indicator_name, value, unit, month, year)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE value=VALUES(value), calculation_date=NOW()
                ');
                $stmt->execute([$site_name, 'Chiffre d\'affaires', $revenue, 'EUR', $month, $year]);
                $calculated++;
            }
            
            // Calcul des dépenses
            $expenses_query = '
                SELECT COALESCE(SUM(CAST(JSON_EXTRACT(data_values, \"$.Dépense\") AS DECIMAL)), 0) as total
                FROM financial_table_data 
                WHERE site_name=? AND month=? AND year=? AND data_values LIKE \"%Dépense%\"
            ';
            $stmt = $pdo->prepare($expenses_query);
            $stmt->execute([$site_name, $month, $year]);
            $row = $stmt->fetch();
            $expenses = $row['total'] ?? 0;
            
            if ($expenses > 0) {
                $stmt = $pdo->prepare('
                    INSERT INTO ompic_statistics (site_name, indicator_name, value, unit, month, year)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE value=VALUES(value), calculation_date=NOW()
                ');
                $stmt->execute([$site_name, 'Dépenses totales', $expenses, 'EUR', $month, $year]);
                $calculated++;
            }
            
            // Calcul de la marge (Revenus - Dépenses) / Revenus
            if ($revenue > 0) {
                $margin = (($revenue - $expenses) / $revenue) * 100;
                $stmt = $pdo->prepare('
                    INSERT INTO ompic_statistics (site_name, indicator_name, value, unit, month, year)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE value=VALUES(value), calculation_date=NOW()
                ');
                $stmt->execute([$site_name, 'Marge brute %', $margin, '%', $month, $year]);
                $calculated++;
            }
        }
        
        $message = '✓ ' . $calculated . ' indicateurs OMPIC calculés automatiquement';
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// RÉCUPÉRER LES STATISTIQUES OMPIC
$query = 'SELECT * FROM ompic_statistics WHERE month=? AND year=?';
$params = [$filter_month, $filter_year];

if (!empty($filter_site)) {
    $query .= ' AND site_name=?';
    $params[] = $filter_site;
}

$query .= ' ORDER BY site_name, indicator_name';
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$ompic_stats = $stmt->fetchAll();

// Récupérer les sites disponibles
$sites = $pdo->query('SELECT DISTINCT site_name FROM financial_table_data WHERE site_name IS NOT NULL ORDER BY site_name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Statistiques OMPIC</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f7f7f7; padding: 24px; margin-left: 200px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px; }
        h1 { color: #1a6b3f; margin: 0 0 20px 0; }
        h2 { color: #2d5d47; font-size: 1.2em; margin-top: 0; }
        .message { padding: 12px 15px; border-radius: 5px; margin-bottom: 15px; }
        .message.success { background: #e3f2fd; color: #1565c0; }
        .message.error { background: #ffebee; color: #c62828; }
        .btn { display: inline-block; padding: 8px 16px; background: #1a6b3f; color: white; text-decoration: none; border: none; border-radius: 5px; cursor: pointer; margin-right: 5px; font-size: 0.9em; }
        .btn:hover { background: #155636; }
        .btn-danger { background: #d32f2f; }
        .btn-danger:hover { background: #b71c1c; }
        .btn-secondary { background: #757575; }
        .btn-secondary:hover { background: #616161; }
        .btn-small { padding: 6px 12px; font-size: 0.85em; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f5f5f5; font-weight: bold; color: #333; }
        tr:hover { background: #fafafa; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px; font-size: 0.9em; box-sizing: border-box; }
        textarea { resize: vertical; min-height: 60px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 15px; }
        .filters { background: #f5f5f5; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .filter-row { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 15px; align-items: flex-end; }
        .filter-row input, .filter-row select { margin: 0; }
        .stat-card { background: #f9f9f9; border-left: 4px solid #1a6b3f; padding: 15px; border-radius: 5px; margin-bottom: 10px; }
        .stat-card strong { color: #1a6b3f; font-size: 1.2em; }
        .stat-card p { margin: 5px 0; color: #666; }
        .site-section { margin-bottom: 30px; }
        .site-section h3 { color: #1a6b3f; border-bottom: 2px solid #1a6b3f; padding-bottom: 10px; margin-top: 0; }
        .indicator-badge { display: inline-block; padding: 4px 10px; background: #e0e0e0; border-radius: 15px; font-size: 0.85em; margin-right: 5px; }
        .indicator-badge.currency { background: #c8e6c9; }
        .indicator-badge.percentage { background: #bbdefb; }
        .action-buttons { text-align: right; }
        .form-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Statistiques OMPIC</h1>
        
        <?php if ($message): ?>
            <div class="message <?= str_contains($message, '✓') ? 'success' : 'error'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- FILTRES -->
        <div class="card">
            <div class="filters">
                <form method="GET">
                    <div class="filter-row">
                        <div>
                            <label for="month">Mois:</label>
                            <select name="month" id="month" onchange="this.form.submit()">
                                <?php for($m=1; $m<=12; $m++): ?>
                                    <option value="<?= $m; ?>" <?= $m == $filter_month ? 'selected' : ''; ?>>
                                        <?= strftime('%B', mktime(0,0,0,$m,1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label for="year">Année:</label>
                            <select name="year" id="year" onchange="this.form.submit()">
                                <?php for($y=2020; $y<=date('Y')+1; $y++): ?>
                                    <option value="<?= $y; ?>" <?= $y == $filter_year ? 'selected' : ''; ?>><?= $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label for="site">Site:</label>
                            <select name="site" id="site" onchange="this.form.submit()">
                                <option value="">-- Tous --</option>
                                <?php foreach ($sites as $s): ?>
                                    <option value="<?= htmlspecialchars($s['site_name']); ?>" <?= $s['site_name'] === $filter_site ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($s['site_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <a href="?" class="btn btn-secondary">Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- CALCUL AUTOMATIQUE -->
        <div class="card">
            <h2>⚙️ Calcul Automatique</h2>
            <p style="color: #666; margin-bottom: 15px;">Calculez automatiquement les indicateurs OMPIC (Chiffre d'affaires, Dépenses, Marge) à partir des données des tableaux financiers.</p>
            <form method="POST">
                <input type="hidden" name="action" value="auto_calculate">
                <div class="form-row">
                    <div class="form-group">
                        <label for="calc_month">Mois:</label>
                        <select name="month" id="calc_month">
                            <?php for($m=1; $m<=12; $m++): ?>
                                <option value="<?= $m; ?>" <?= $m == $current_month ? 'selected' : ''; ?>>
                                    <?= strftime('%B', mktime(0,0,0,$m,1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="calc_year">Année:</label>
                        <select name="year" id="calc_year">
                            <?php for($y=2020; $y<=date('Y')+1; $y++): ?>
                                <option value="<?= $y; ?>" <?= $y == $current_year ? 'selected' : ''; ?>><?= $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="calc_site">Site (optionnel):</label>
                        <select name="site" id="calc_site">
                            <option value="">-- Tous --</option>
                            <?php foreach ($sites as $s): ?>
                                <option value="<?= htmlspecialchars($s['site_name']); ?>">
                                    <?= htmlspecialchars($s['site_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn">🔄 Calculer</button>
                </div>
            </form>
        </div>

        <!-- AJOUTER STATISTIQUE MANUELLE -->
        <div class="card">
            <h2>➕ Ajouter une Statistique Manuelle</h2>
            <form method="POST">
                <input type="hidden" name="action" value="save_ompic">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="site_name">Site *</label>
                        <input type="text" name="site_name" id="site_name" required placeholder="Ex: Siège, Casablanca">
                    </div>
                    
                    <div class="form-group">
                        <label for="indicator_name">Indicateur *</label>
                        <input type="text" name="indicator_name" id="indicator_name" required placeholder="Ex: Chiffre d'affaires, ROI">
                    </div>
                    
                    <div class="form-group">
                        <label for="value">Valeur *</label>
                        <input type="number" name="value" id="value" required step="0.01" placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label for="unit">Unité</label>
                        <select name="unit" id="unit">
                            <option value="EUR">EUR (€)</option>
                            <option value="%">Pourcentage (%)</option>
                            <option value="">Nombre</option>
                            <option value="Ratio">Ratio</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="month">Mois</label>
                        <select name="month" id="month">
                            <?php for($m=1; $m<=12; $m++): ?>
                                <option value="<?= $m; ?>" <?= $m == $current_month ? 'selected' : ''; ?>>
                                    <?= strftime('%B', mktime(0,0,0,$m,1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Année</label>
                        <select name="year" id="year">
                            <?php for($y=2020; $y<=date('Y')+1; $y++): ?>
                                <option value="<?= $y; ?>" <?= $y == $current_year ? 'selected' : ''; ?>><?= $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea name="notes" id="notes" style="margin-top: 22px;" placeholder="Notes optionnelles"></textarea>
                    </div>
                    
                    <button type="submit" class="btn" style="margin-top: 22px;">✓ Enregistrer</button>
                </div>
            </form>
        </div>

        <!-- AFFICHAGE DES STATISTIQUES -->
        <div class="card">
            <h2>📊 Statistiques OMPIC - <?= sprintf('%02d/%04d', $filter_month, $filter_year); ?></h2>
            
            <?php if (count($ompic_stats) > 0):
                // Grouper par site
                $grouped = [];
                foreach ($ompic_stats as $stat) {
                    if (!isset($grouped[$stat['site_name']])) {
                        $grouped[$stat['site_name']] = [];
                    }
                    $grouped[$stat['site_name']][] = $stat;
                }
            ?>
                <?php foreach ($grouped as $site => $stats): ?>
                    <div class="site-section">
                        <h3><?= htmlspecialchars($site); ?></h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Indicateur</th>
                                    <th>Valeur</th>
                                    <th>Unité</th>
                                    <th>Calculé le</th>
                                    <th>Notes</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats as $stat): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($stat['indicator_name']); ?></strong></td>
                                        <td><?= number_format((float)$stat['value'], 2, ',', ' '); ?></td>
                                        <td><?= htmlspecialchars($stat['unit'] ?? '-'); ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($stat['calculation_date'])); ?></td>
                                        <td style="font-size: 0.9em; color: #666;"><?= htmlspecialchars($stat['notes'] ?? '-'); ?></td>
                                        <td>
                                            <a href="?delete=<?= $stat['id']; ?>&month=<?= $filter_month; ?>&year=<?= $filter_year; ?>" class="btn btn-danger btn-small" onclick="return confirm('Supprimer?')">Supprimer</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #999; text-align: center; padding: 40px;">Aucune statistique OMPIC pour cette période</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
