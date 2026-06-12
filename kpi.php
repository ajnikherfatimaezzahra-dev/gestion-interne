<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

require_role(['Finance Manager', 'Finance']);
require_once __DIR__ . '/../includes/navbar.php';

$active = 'finance_kpi';
require_once __DIR__ . '/../includes/sidebar.php';

$message = '';
$current_month = date('m');
$current_year = date('Y');

// CRÉER/MODIFIER KPI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $formula = trim($_POST['formula'] ?? '');
        $unit = $_POST['unit'] ?? 'EUR';
        $target_value = !empty($_POST['target_value']) ? $_POST['target_value'] : null;
        $current_value = !empty($_POST['current_value']) ? $_POST['current_value'] : null;
        $month = $_POST['month'] ?? $current_month;
        $year = $_POST['year'] ?? $current_year;
        
        if (empty($name)) {
            throw new Exception('Le nom du KPI est requis');
        }
        
        if ($_POST['action'] === 'create_kpi') {
            // Déterminer le statut
            $status = 'En attente';
            if ($current_value !== null && $target_value !== null) {
                if ($current_value >= $target_value) {
                    $status = 'Atteint';
                } elseif ($current_value > $target_value * 0.8) {
                    $status = 'En attente';
                } else {
                    $status = 'Non atteint';
                }
            }
            
            $stmt = $pdo->prepare('
                INSERT INTO financial_kpis (name, description, formula, unit, target_value, current_value, month, year, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([$name, $description, $formula, $unit, $target_value, $current_value, $month, $year, $status]);
            $message = '✓ KPI créé avec succès';
        } elseif ($_POST['action'] === 'update_kpi') {
            $id = $_POST['id'] ?? null;
            if (empty($id)) throw new Exception('KPI ID manquant');
            
            // Déterminer le statut
            $status = 'En attente';
            if ($current_value !== null && $target_value !== null) {
                if ($current_value >= $target_value) {
                    $status = 'Atteint';
                } elseif ($current_value > $target_value * 0.9) {
                    $status = 'Dépassé';
                } else {
                    $status = 'Non atteint';
                }
            }
            
            $stmt = $pdo->prepare('
                UPDATE financial_kpis 
                SET name=?, description=?, formula=?, unit=?, target_value=?, current_value=?, month=?, year=?, status=?
                WHERE id=?
            ');
            $stmt->execute([$name, $description, $formula, $unit, $target_value, $current_value, $month, $year, $status, $id]);
            $message = '✓ KPI modifié avec succès';
        }
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// SUPPRIMER KPI
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        $pdo->prepare('DELETE FROM financial_kpis WHERE id=?')->execute([$id]);
        $message = '✓ KPI supprimé';
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// RÉCUPÉRER LES KPIs
$filter_month = $_GET['month'] ?? $current_month;
$filter_year = $_GET['year'] ?? $current_year;

$query = 'SELECT * FROM financial_kpis WHERE month=? AND year=? ORDER BY status, name';
$stmt = $pdo->prepare($query);
$stmt->execute([$filter_month, $filter_year]);
$kpis = $stmt->fetchAll();

// KPI à éditer
$edit_id = $_GET['edit'] ?? null;
$edit_kpi = null;
if ($edit_id) {
    $stmt = $pdo->prepare('SELECT * FROM financial_kpis WHERE id=?');
    $stmt->execute([$edit_id]);
    $edit_kpi = $stmt->fetch();
}

// Statistiques
$total_kpis = count($kpis);
$achieved = count(array_filter($kpis, fn($k) => $k['status'] === 'Atteint' || $k['status'] === 'Dépassé'));
$not_achieved = count(array_filter($kpis, fn($k) => $k['status'] === 'Non atteint'));
$pending = count(array_filter($kpis, fn($k) => $k['status'] === 'En attente'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Indicateurs de Performance (KPI)</title>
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
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .kpi-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-box { background: #f9f9f9; border-left: 4px solid #1a6b3f; padding: 15px; border-radius: 5px; text-align: center; }
        .stat-box h3 { margin: 0 0 10px 0; color: #1a6b3f; font-size: 2em; }
        .stat-box p { margin: 0; color: #666; font-size: 0.9em; }
        .kpi-card { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        .kpi-card h3 { margin: 0 0 10px 0; color: #1a6b3f; }
        .kpi-card p { margin: 5px 0; color: #666; }
        .progress-bar { width: 100%; height: 20px; background: #e0e0e0; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-fill { height: 100%; background: #1a6b3f; display: flex; align-items: center; justify-content: center; color: white; font-size: 0.8em; }
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 15px; font-size: 0.85em; font-weight: bold; }
        .status-achieved { background: #c8e6c9; color: #2e7d32; }
        .status-exceeded { background: #bbdefb; color: #1565c0; }
        .status-pending { background: #ffe0b2; color: #e65100; }
        .status-not_achieved { background: #ffccbc; color: #bf360c; }
        .form-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .filters { background: #f5f5f5; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .filter-row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; align-items: flex-end; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📈 Indicateurs de Performance (KPI)</h1>
        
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
                            <a href="?" class="btn btn-secondary">Réinitialiser</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- STATISTIQUES -->
        <?php if ($total_kpis > 0): ?>
            <div class="kpi-stats">
                <div class="stat-box" style="border-left-color: #2e7d32;">
                    <h3><?= $achieved; ?></h3>
                    <p>KPI Atteints</p>
                </div>
                <div class="stat-box" style="border-left-color: #1565c0;">
                    <h3><?= $pending; ?></h3>
                    <p>KPI En attente</p>
                </div>
                <div class="stat-box" style="border-left-color: #bf360c;">
                    <h3><?= $not_achieved; ?></h3>
                    <p>KPI Non atteints</p>
                </div>
                <div class="stat-box">
                    <h3><?= $total_kpis; ?></h3>
                    <p>Total</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- CRÉER/MODIFIER KPI -->
        <div class="card">
            <h2><?= $edit_kpi ? '✏️ Modifier KPI' : '➕ Créer un KPI'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="<?= $edit_kpi ? 'update_kpi' : 'create_kpi'; ?>">
                <?php if ($edit_kpi): ?>
                    <input type="hidden" name="id" value="<?= $edit_kpi['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Nom du KPI *</label>
                        <input type="text" name="name" id="name" required placeholder="Ex: Chiffre d'affaires, ROI, Marge brute" value="<?= htmlspecialchars($edit_kpi['name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="unit">Unité</label>
                        <select name="unit" id="unit">
                            <option value="EUR" <?= ($edit_kpi['unit'] ?? '') === 'EUR' ? 'selected' : ''; ?>>EUR (€)</option>
                            <option value="%" <?= ($edit_kpi['unit'] ?? '') === '%' ? 'selected' : ''; ?>>Pourcentage (%)</option>
                            <option value="Nombre" <?= ($edit_kpi['unit'] ?? '') === 'Nombre' ? 'selected' : ''; ?>>Nombre</option>
                            <option value="Ratio" <?= ($edit_kpi['unit'] ?? '') === 'Ratio' ? 'selected' : ''; ?>>Ratio</option>
                            <option value="Autre" <?= ($edit_kpi['unit'] ?? '') === 'Autre' ? 'selected' : ''; ?>>Autre</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea name="description" id="description" placeholder="Description du KPI"><?= htmlspecialchars($edit_kpi['description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="formula">Formule de calcul</label>
                    <textarea name="formula" id="formula" placeholder="Ex: (Revenu - Dépenses) / Revenu * 100"><?= htmlspecialchars($edit_kpi['formula'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="target_value">Valeur objectif</label>
                        <input type="number" name="target_value" id="target_value" step="0.01" placeholder="0.00" value="<?= htmlspecialchars($edit_kpi['target_value'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="current_value">Valeur actuelle</label>
                        <input type="number" name="current_value" id="current_value" step="0.01" placeholder="0.00" value="<?= htmlspecialchars($edit_kpi['current_value'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="month">Mois</label>
                        <select name="month" id="month">
                            <?php for($m=1; $m<=12; $m++): ?>
                                <option value="<?= $m; ?>" <?= ($edit_kpi['month'] ?? $current_month) == $m ? 'selected' : ''; ?>>
                                    <?= strftime('%B', mktime(0,0,0,$m,1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Année</label>
                        <select name="year" id="year">
                            <?php for($y=2020; $y<=date('Y')+1; $y++): ?>
                                <option value="<?= $y; ?>" <?= ($edit_kpi['year'] ?? $current_year) == $y ? 'selected' : ''; ?>><?= $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn">✓ <?= $edit_kpi ? 'Modifier' : 'Créer'; ?> KPI</button>
                <?php if ($edit_kpi): ?>
                    <a href="?" class="btn btn-secondary">Annuler</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- AFFICHAGE DES KPIs -->
        <div class="card">
            <h2>📊 KPI - <?= sprintf('%02d/%04d', $filter_month, $filter_year); ?></h2>
            
            <?php if (count($kpis) > 0): ?>
                <?php foreach ($kpis as $kpi): ?>
                    <div class="kpi-card">
                        <div style="display: flex; justify-content: space-between; align-items: start;">
                            <div style="flex: 1;">
                                <h3><?= htmlspecialchars($kpi['name']); ?></h3>
                                <p><strong>Objectif:</strong> <?= number_format((float)($kpi['target_value'] ?? 0), 2, ',', ' '); ?> <?= htmlspecialchars($kpi['unit']); ?></p>
                                <p><strong>Valeur actuelle:</strong> <?= number_format((float)($kpi['current_value'] ?? 0), 2, ',', ' '); ?> <?= htmlspecialchars($kpi['unit']); ?></p>
                                
                                <?php if ($kpi['target_value'] !== null && $kpi['target_value'] > 0): ?>
                                    <?php 
                                        $percentage = min(100, ($kpi['current_value'] ?? 0) / $kpi['target_value'] * 100);
                                        $fill_color = match(true) {
                                            $percentage >= 100 => '#4caf50',
                                            $percentage >= 80 => '#ff9800',
                                            default => '#f44336'
                                        };
                                    ?>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?= $percentage; ?>%; background-color: <?= $fill_color; ?>;">
                                            <?= number_format($percentage, 1); ?>%
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($kpi['description'])): ?>
                                    <p style="font-size: 0.9em; color: #999; margin-top: 10px;"><?= htmlspecialchars($kpi['description']); ?></p>
                                <?php endif; ?>
                            </div>
                            
                            <div style="text-align: right;">
                                <span class="status-badge status-<?= strtolower(str_replace(' ', '_', $kpi['status'])); ?>">
                                    <?= htmlspecialchars($kpi['status']); ?>
                                </span>
                                <div style="margin-top: 10px;">
                                    <a href="?edit=<?= $kpi['id']; ?>" class="btn btn-small">✏️ Modifier</a>
                                    <a href="?delete=<?= $kpi['id']; ?>" class="btn btn-danger btn-small" onclick="return confirm('Supprimer?')">🗑️ Supprimer</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #999; text-align: center; padding: 40px;">Aucun KPI pour cette période</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
