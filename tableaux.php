<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

require_role(['Finance Manager', 'Finance']);
require_once __DIR__ . '/../includes/navbar.php';

$active = 'finance_tableaux';
require_once __DIR__ . '/../includes/sidebar.php';

$message = '';
$action = $_GET['action'] ?? null;
$template_id = $_GET['id'] ?? null;

// CRÉER NOUVEAU TABLEAU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_template') {
    try {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name)) throw new Exception('Le nom du tableau est requis');
        
        $stmt = $pdo->prepare('INSERT INTO financial_table_templates (name, description, created_by) VALUES (?, ?, ?)');
        $stmt->execute([$name, $description, $_SESSION['user_id']]);
        $template_id = $pdo->lastInsertId();
        
        // Ajouter les colonnes
        $columns = $_POST['columns'] ?? [];
        foreach ($columns as $i => $col) {
            if (!empty($col['name'])) {
                $stmt = $pdo->prepare('INSERT INTO financial_table_columns (template_id, column_name, data_type, is_required, sort_order) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$template_id, $col['name'], $col['type'] ?? 'text', isset($col['required']) ? 1 : 0, $i]);
            }
        }
        
        $message = '✓ Tableau créé avec succès';
        $action = 'view';
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// MODIFIER TABLEAU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_template') {
    try {
        $template_id = $_POST['template_id'] ?? null;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($template_id) || empty($name)) throw new Exception('Données incomplètes');
        
        $stmt = $pdo->prepare('UPDATE financial_table_templates SET name=?, description=? WHERE id=?');
        $stmt->execute([$name, $description, $template_id]);
        
        // Supprimer les anciennes colonnes
        $pdo->prepare('DELETE FROM financial_table_columns WHERE template_id=?')->execute([$template_id]);
        
        // Ajouter les nouvelles colonnes
        $columns = $_POST['columns'] ?? [];
        foreach ($columns as $i => $col) {
            if (!empty($col['name'])) {
                $stmt = $pdo->prepare('INSERT INTO financial_table_columns (template_id, column_name, data_type, is_required, sort_order) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$template_id, $col['name'], $col['type'] ?? 'text', isset($col['required']) ? 1 : 0, $i]);
            }
        }
        
        $message = '✓ Tableau modifié avec succès';
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// SUPPRIMER TABLEAU
if (isset($_GET['delete'])) {
    try {
        $id = $_GET['delete'];
        $pdo->prepare('DELETE FROM financial_table_data WHERE template_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM financial_table_columns WHERE template_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM financial_table_templates WHERE id=?')->execute([$id]);
        $message = '✓ Tableau supprimé';
        $action = null;
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// AJOUTER/MODIFIER LIGNE DE DONNÉES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_data') {
    try {
        $template_id = (int)($_POST['template_id'] ?? 0);
        $row_label = trim($_POST['row_label'] ?? '');
        $month = (int)($_POST['month'] ?? date('m'));
        $year = (int)($_POST['year'] ?? date('Y'));
        $site_name = trim($_POST['site_name'] ?? '');
        
        if ($template_id <= 0 || empty($row_label)) throw new Exception('Données incomplètes');
        
        $stmt = $pdo->prepare('SELECT column_name FROM financial_table_columns WHERE template_id=? ORDER BY sort_order, id');
        $stmt->execute([$template_id]);
        $column_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $data_values = [];
        foreach ($column_rows as $col) {
            $col_name = $col['column_name'];
            $field_key = 'data_' . str_replace(' ', '_', $col_name);
            $data_values[$col_name] = $_POST[$field_key] ?? '';
        }
        
        $stmt = $pdo->prepare('INSERT INTO financial_table_data (template_id, row_label, data_values, month, year, site_name, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)
                             ON DUPLICATE KEY UPDATE data_values=VALUES(data_values), site_name=VALUES(site_name), updated_at=CURRENT_TIMESTAMP');
        $stmt->execute([$template_id, $row_label, json_encode($data_values, JSON_UNESCAPED_UNICODE), $month, $year, $site_name, $_SESSION['user_id']]);
        
        $message = '✓ Données enregistrées';
        $action = 'view';
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// SUPPRIMER LIGNE DE DONNÉES
if (isset($_GET['delete_row'])) {
    try {
        $id = $_GET['delete_row'];
        $pdo->prepare('DELETE FROM financial_table_data WHERE id=?')->execute([$id]);
        $message = '✓ Ligne supprimée';
    } catch (Exception $e) {
        $message = '✗ Erreur: ' . $e->getMessage();
    }
}

// RÉCUPÉRER LES DONNÉES
$templates = $pdo->query('SELECT * FROM financial_table_templates WHERE is_active=1 ORDER BY name')->fetchAll();
$current_template = null;
$columns = [];
$rows = [];

if ($action === 'view' && $template_id) {
    $stmt = $pdo->prepare('SELECT * FROM financial_table_templates WHERE id=?');
    $stmt->execute([$template_id]);
    $current_template = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare('SELECT * FROM financial_table_columns WHERE template_id=? ORDER BY sort_order, id');
    $stmt->execute([$template_id]);
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare('SELECT * FROM financial_table_data WHERE template_id=? ORDER BY year DESC, month DESC, row_label ASC');
    $stmt->execute([$template_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function table_column_type(array $col): string
{
    return $col['data_type'] ?? $col['column_type'] ?? 'text';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Tableaux Financiers</title>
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
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f5f5f5; font-weight: bold; }
        tr:hover { background: #fafafa; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px; font-size: 0.9em; box-sizing: border-box; }
        textarea { resize: vertical; min-height: 60px; }
        .template-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
        .template-card { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; border-radius: 8px; cursor: pointer; transition: all 0.3s; }
        .template-card:hover { border-color: #1a6b3f; box-shadow: 0 2px 8px rgba(26,107,63,0.2); }
        .template-card h3 { margin: 0 0 10px 0; color: #1a6b3f; }
        .template-card p { margin: 5px 0; color: #666; font-size: 0.9em; }
        .columns-section { background: #f5f5f5; padding: 15px; border-radius: 8px; margin: 15px 0; }
        .column-row { display: flex; gap: 10px; margin-bottom: 10px; align-items: flex-end; }
        .column-row input { flex: 1; }
        .column-row select { flex: 1; }
        .column-row .checkbox { width: auto; margin-top: 22px; }
        .btn-small { padding: 6px 12px; font-size: 0.85em; }
        .action-buttons { margin-top: 15px; }
        .data-entry-form { background: #f0f7f4; padding: 20px; border-radius: 8px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Gestion des Tableaux Financiers</h1>
        
        <?php if ($message): ?>
            <div class="message <?= str_contains($message, '✓') ? 'success' : 'error'; ?>">
                <?= htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!$action || $action === 'create'): ?>
            <!-- CRÉER NOUVEAU TABLEAU -->
            <div class="card">
                <h2>➕ Créer un nouveau tableau</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="create_template">
                    
                    <div class="form-group">
                        <label for="name">Nom du tableau *</label>
                        <input type="text" name="name" id="name" required placeholder="Ex: Bilan Mensuel">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" placeholder="Description optionnelle du tableau"></textarea>
                    </div>
                    
                    <div class="columns-section">
                        <h3>Colonnes du tableau</h3>
                        <div id="columns-container">
                            <div class="column-row">
                                <input type="text" name="columns[0][name]" placeholder="Nom de la colonne" required>
                                <select name="columns[0][type]">
                                    <option value="text">Texte</option>
                                    <option value="number">Nombre</option>
                                    <option value="currency">Devise</option>
                                    <option value="percentage">Pourcentage</option>
                                    <option value="date">Date</option>
                                </select>
                                <label class="checkbox">
                                    <input type="checkbox" name="columns[0][required]"> Requis
                                </label>
                                <button type="button" class="btn btn-danger btn-small" onclick="removeColumn(this)">Retirer</button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-secondary btn-small" onclick="addColumn()">+ Ajouter colonne</button>
                    </div>
                    
                    <div class="action-buttons">
                        <button type="submit" class="btn">✓ Créer tableau</button>
                        <a href="?action=list" class="btn btn-secondary">Annuler</a>
                    </div>
                </form>
            </div>

        <?php elseif ($action === 'view' && $current_template): ?>
            <!-- VOIR ET MODIFIER TABLEAU -->
            <div class="card">
                <h2>📋 <?= htmlspecialchars($current_template['name']); ?></h2>
                <p><?= htmlspecialchars($current_template['description'] ?? ''); ?></p>
                
                <div class="action-buttons">
                    <button class="btn" onclick="editTemplate()">✏️ Modifier tableau</button>
                    <a href="?delete=<?= $current_template['id']; ?>" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr?')">🗑️ Supprimer</a>
                    <a href="?action=list" class="btn btn-secondary">← Retour</a>
                </div>
            </div>

            <!-- SAISIE DE DONNÉES -->
            <div class="card data-entry-form">
                <h2>✏️ Saisie de données</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="save_data">
                    <input type="hidden" name="template_id" value="<?= $current_template['id']; ?>">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="row_label">Désignation *</label>
                            <input type="text" name="row_label" id="row_label" required placeholder="Ex: Ventes produits A">
                        </div>
                        
                        <div class="form-group">
                            <label for="month">Mois</label>
                            <select name="month" id="month">
                                <?php for($m=1; $m<=12; $m++): ?>
                                    <option value="<?= $m; ?>" <?= $m == date('m') ? 'selected' : ''; ?>>
                                        <?= strftime('%B', mktime(0,0,0,$m,1)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="year">Année</label>
                            <select name="year" id="year">
                                <?php for($y=2020; $y<=date('Y')+1; $y++): ?>
                                    <option value="<?= $y; ?>" <?= $y == date('Y') ? 'selected' : ''; ?>><?= $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_name">Site</label>
                        <input type="text" name="site_name" id="site_name" placeholder="Ex: Siège, Casablanca, Marrakech">
                    </div>
                    
                    <div style="border-top: 1px solid #ddd; padding-top: 15px; margin-top: 15px;">
                        <?php foreach ($columns as $col): ?>
                            <div class="form-group">
                                <label><?= htmlspecialchars($col['column_name']); ?> <?= $col['is_required'] ? '*' : ''; ?></label>
                                <?php
                                $input_name = 'data_' . str_replace(' ', '_', $col['column_name']);
                                $col_type = table_column_type($col);
                                $input_type = match($col_type) {
                                    'number', 'currency', 'percentage' => 'number',
                                    'date' => 'date',
                                    default => 'text'
                                };
                                $step = in_array($col_type, ['number', 'currency', 'percentage'], true) ? 'any' : '1';
                                ?>
                                <input type="<?= $input_type; ?>" name="<?= $input_name; ?>" <?= $col['is_required'] ? 'required' : ''; ?> step="<?= $step; ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button type="submit" class="btn">💾 Enregistrer données</button>
                </form>
            </div>

            <!-- AFFICHAGE DES DONNÉES -->
            <div class="card">
                <h2>📊 Données du tableau</h2>
                <?php if (count($rows) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Désignation</th>
                                <?php foreach ($columns as $col): ?>
                                    <th><?= htmlspecialchars($col['column_name']); ?></th>
                                <?php endforeach; ?>
                                <th>Mois/Année</th>
                                <th>Site</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row):
                                $values = json_decode($row['data_values'] ?? '{}', true);
                                if (!is_array($values)) {
                                    $values = [];
                                }
                                if (empty($values) && isset($row['data_value'])) {
                                    $values = ['Valeur' => $row['data_value']];
                                }
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['row_label'] ?? '-'); ?></td>
                                    <?php foreach ($columns as $col): ?>
                                        <td><?= htmlspecialchars($values[$col['column_name']] ?? '-'); ?></td>
                                    <?php endforeach; ?>
                                    <td><?= $row['month'] ? sprintf('%02d/%04d', $row['month'], $row['year']) : 'N/A'; ?></td>
                                    <td><?= htmlspecialchars($row['site_name'] ?? '-'); ?></td>
                                    <td>
                                        <a href="?delete_row=<?= $row['id']; ?>&action=view&id=<?= $template_id; ?>" class="btn btn-danger btn-small" onclick="return confirm('Supprimer?')">Supprimer</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #999;">Aucune donnée pour ce tableau</p>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <!-- LISTE DES TABLEAUX -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>📋 Mes tableaux financiers</h2>
                    <a href="?action=create" class="btn">➕ Créer un tableau</a>
                </div>
                
                <?php if (count($templates) > 0): ?>
                    <div class="template-list">
                        <?php foreach ($templates as $tpl): ?>
                            <div class="template-card" onclick="location.href='?action=view&id=<?= $tpl['id']; ?>'">
                                <h3><?= htmlspecialchars($tpl['name']); ?></h3>
                                <p><?= htmlspecialchars($tpl['description'] ?? 'Sans description'); ?></p>
                                <p style="font-size: 0.8em; color: #999;">Créé le <?= date('d/m/Y', strtotime($tpl['created_at'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #999; text-align: center; padding: 40px;">Aucun tableau créé. Commencez par en créer un!</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function addColumn() {
            const container = document.getElementById('columns-container');
            const index = container.children.length;
            const html = `
                <div class="column-row">
                    <input type="text" name="columns[${index}][name]" placeholder="Nom de la colonne">
                    <select name="columns[${index}][type]">
                        <option value="text">Texte</option>
                        <option value="number">Nombre</option>
                        <option value="currency">Devise</option>
                        <option value="percentage">Pourcentage</option>
                        <option value="date">Date</option>
                    </select>
                    <label class="checkbox">
                        <input type="checkbox" name="columns[${index}][required]"> Requis
                    </label>
                    <button type="button" class="btn btn-danger btn-small" onclick="removeColumn(this)">Retirer</button>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
        }

        function removeColumn(btn) {
            btn.parentElement.remove();
        }

        function editTemplate() {
            alert('Modification directe : consultez le formulaire de création pour restructurer le tableau');
        }
    </script>
</body>
</html>
