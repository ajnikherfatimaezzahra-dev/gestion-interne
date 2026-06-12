<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(['Finance Manager', 'Finance']);

// API ENDPOINT: Mettre à jour le nombre de transactions (avant tout affichage HTML)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_transactions') {
    header('Content-Type: application/json');
    
    try {
        $id = (int)($_POST['id'] ?? 0);
        $nombre_transactions = max(0, (int)($_POST['nombre_transactions'] ?? 0));
        
        if ($id <= 0) {
            throw new Exception('ID invalide');
        }
        
        $stmt = $pdo->prepare('UPDATE financial_designations SET nombre_transactions=? WHERE id=?');
        $stmt->execute([$nombre_transactions, $id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Mise à jour réussie',
            'nombre_transactions' => $nombre_transactions
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Erreur: ' . $e->getMessage()
        ]);
    }
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$active = 'finance_designations';
require_once __DIR__ . '/../includes/sidebar.php';

// RÉCUPÉRER LES DÉSIGNATIONS
$designations = [];
$debug_msg = '';
try {
    // D'abord vérifier les colonnes
    $stmt = $pdo->query("DESCRIBE financial_designations");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Vérifier si les colonnes nécessaires existent
    $missing_cols = [];
    if (!in_array('price_ttc', $columns)) $missing_cols[] = 'price_ttc';
    if (!in_array('ccis_part', $columns)) $missing_cols[] = 'ccis_part';
    if (!in_array('nombre_transactions', $columns)) $missing_cols[] = 'nombre_transactions';
    
    if (!empty($missing_cols)) {
        $debug_msg = '⚠️ Colonnes manquantes: ' . implode(', ', $missing_cols);
    }
    
    // Récupérer les désignations actives
    $designations = $pdo->query('SELECT * FROM financial_designations WHERE is_active = 1 ORDER BY type, name')->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $debug_msg = '❌ Erreur: ' . $e->getMessage();
    $designations = [];
}

// Calculer les statistiques
$total_transactions = 0;
$total_ccis_ht = 0;
$total_prix_ttc = 0;

foreach ($designations as $des) {
    $nb_tx = (int)($des['nombre_transactions'] ?? 0);
    $ccis_part = (float)($des['ccis_part'] ?? 0);
    $total_transactions += $nb_tx;
    $total_ccis_ht += $nb_tx * $ccis_part;
    $total_prix_ttc += (float)($des['price_ttc'] ?? 0) * $nb_tx;
}

$moyenne_transaction = $total_transactions > 0 ? $total_ccis_ht / $total_transactions : 0;
$nb_designations = count($designations);
$taux_realisation = $total_prix_ttc > 0 ? min(100, ($total_ccis_ht / $total_prix_ttc) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Désignations Financières</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; margin-left: 200px; }
        .main-content { padding: 30px; }
        
        /* Header */
        .header { margin-bottom: 30px; }
        .breadcrumb { display: flex; align-items: center; gap: 10px; font-size: 0.95em; color: #666; margin-bottom: 15px; }
        .breadcrumb a { color: #1a6b3f; text-decoration: none; }
        .breadcrumb a:hover { text-decoration: underline; }
        .breadcrumb .separator { color: #999; }
        .page-title { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; }
        .page-title h1 { color: #1a6b3f; font-size: 2em; }
        .page-title .subtitle { color: #999; font-size: 0.9em; }

        /* KPI Cards */
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .kpi-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: flex; align-items: center; gap: 20px; }
        .kpi-icon { font-size: 2.5em; width: 70px; height: 70px; display: flex; align-items: center; justify-content: center; border-radius: 12px; }
        .kpi-icon.green { background: #e8f5e9; color: #2e7d32; }
        .kpi-icon.orange { background: #fff3e0; color: #f57c00; }
        .kpi-icon.blue { background: #e3f2fd; color: #1976d2; }
        .kpi-icon.pink { background: #fce4ec; color: #c2185b; }
        .kpi-content h3 { color: #666; font-size: 0.95em; font-weight: 500; margin-bottom: 8px; }
        .kpi-value { font-size: 2em; font-weight: bold; color: #1a6b3f; }
        .kpi-unit { font-size: 0.8em; color: #999; margin-top: 3px; }

        /* Table Container */
        .table-card { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; }
        .table-header { background: #1a6b3f; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
        .table-header h2 { font-size: 1.3em; }

        /* Table */
        table { width: 100%; border-collapse: collapse; }
        thead tr { background: #1a6b3f; color: white; }
        thead th { padding: 15px; text-align: left; font-weight: 600; font-size: 0.95em; }
        tbody td { padding: 15px; border-bottom: 1px solid #f0f0f0; }
        tbody tr:hover { background: #f9f9f9; }
        
        .readonly { color: #333; font-weight: 500; }
        .designation-name { color: #1a6b3f; font-weight: 600; }
        .designation-code { color: #999; font-size: 0.9em; }

        /* Editable Cell */
        .editable-cell { background: #e8f5e9; }
        .editable-cell input {
            width: 100%;
            padding: 8px;
            border: 2px solid #4caf50;
            border-radius: 4px;
            font-size: 0.95em;
            font-weight: bold;
            background: white;
        }
        .editable-cell input:focus {
            outline: none;
            border-color: #2e7d32;
            background: #fffacd;
        }

        /* Numbers */
        .number-cell { text-align: right; font-weight: 600; }
        .total-ccis, .line-total-ccis { color: #2e7d32; }
        .price-ttc, .price-ttc-value { color: #666; }
        .ccis-part, .ccis-part-value { color: #f57c00; }

        /* Total Row */
        .total-row { background: #f0f0f0; font-weight: bold; }
        .total-row td { border-top: 2px solid #1a6b3f; border-bottom: 2px solid #1a6b3f; padding: 20px 15px; }

        /* Save Indicator */
        .save-indicator {
            display: inline-block;
            margin-left: 8px;
            font-size: 0.8em;
            padding: 3px 8px;
            border-radius: 3px;
            background: #e8f5e9;
            color: #2e7d32;
            opacity: 0;
            transition: opacity 0.3s;
        }
        .save-indicator.show { opacity: 1; }
        .save-indicator.error { background: #ffebee; color: #c62828; }

        /* Actions */
        .table-footer { padding: 20px; background: #f9f9f9; border-top: 1px solid #f0f0f0; display: flex; gap: 10px; justify-content: flex-end; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 0.95em; font-weight: 500; text-decoration: none; transition: all 0.3s; }
        .btn-primary { background: #1a6b3f; color: white; }
        .btn-primary:hover { background: #155636; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .btn-secondary { background: white; color: #1a6b3f; border: 2px solid #1a6b3f; }
        .btn-secondary:hover { background: #f9f9f9; }
        .btn-success { background: #4caf50; color: white; }
        .btn-success:hover { background: #45a049; }
        .btn-danger { background: #d32f2f; color: white; }
        .btn-danger:hover { background: #b71c1c; }

        /* Responsive */
        @media (max-width: 768px) {
            body { margin-left: 0; }
            .main-content { padding: 15px; }
            .kpi-grid { grid-template-columns: 1fr; }
            table { font-size: 0.9em; }
            thead th, tbody td { padding: 10px; }
        }
    </style>
</head>
<body>
    <div class="main-content">
       
        <div class="page-title">
            <div>
                <h1>Gestion des Désignations</h1>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon green">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="kpi-content">
                    <h3>Total Transactions</h3>
                    <div class="kpi-value" id="kpi-transactions"><?= $total_transactions; ?></div>
                    <div class="kpi-unit">transactions réalisées</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon orange">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="kpi-content">
                    <h3>Total CCIS HT</h3>
                    <div class="kpi-value" id="kpi-total-ccis"><?= number_format($total_ccis_ht, 2, '.', ' '); ?></div>
                    <div class="kpi-unit">MAD</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon blue">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="kpi-content">
                    <h3>Moyenne / Transaction</h3>
                    <div class="kpi-value" id="kpi-moyenne"><?= number_format($moyenne_transaction, 2, '.', ' '); ?></div>
                    <div class="kpi-unit">MAD</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon pink">
                    <i class="fas fa-percent"></i>
                </div>
                <div class="kpi-content">
                    <h3>Taux de réalisation</h3>
                    <div class="kpi-value" id="kpi-taux"><?= number_format(min($taux_realisation, 100), 0); ?>%</div>
                    <div class="kpi-unit">vs objectifs</div>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="table-card">
            <div class="table-header">
                <h2><i class="fas fa-table"></i> Tableau de gestion des désignations</h2>
            </div>

            <?php if (count($designations) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Désignation</th>
                            <th style="text-align: right;">Prix de la prestation TTC (MAD)</th>
                            <th style="text-align: center;">Nombre de transactions réalisées</th>
                            <th style="text-align: right;">Part CCIS HT (MAD)</th>
                            <th style="text-align: right;">Total CCIS HT (MAD)</th>
                        </tr>
                    </thead>
                    <tbody id="designations-table">
                        <?php foreach ($designations as $des):
                            $nb_tx = (int)($des['nombre_transactions'] ?? 0);
                            $ccis_part = (float)($des['ccis_part'] ?? 0);
                            $line_total = $nb_tx * $ccis_part;
                        ?>
                            <tr data-id="<?= (int)$des['id']; ?>" data-ccis-part="<?= $ccis_part; ?>">
                                <td>
                                    <div class="designation-name"><?= htmlspecialchars($des['name']); ?></div>
                                    <div class="designation-code"><?= htmlspecialchars($des['code']); ?></div>
                                </td>
                                <td class="readonly number-cell">
                                    <span class="price-ttc-value"><?= number_format((float)$des['price_ttc'], 2, '.', ' '); ?></span>
                                </td>
                                <td class="editable-cell" style="text-align: center;">
                                    <input type="number" 
                                           class="nombre-transactions" 
                                           value="<?= $nb_tx; ?>" 
                                           min="0" 
                                           data-designation-id="<?= (int)$des['id']; ?>"
                                           onchange="updateTransactions(this)"
                                           oninput="calculateTotal()">
                                    <span class="save-indicator" data-designation-id="<?= (int)$des['id']; ?>">✓</span>
                                </td>
                                <td class="readonly number-cell">
                                    <span class="ccis-part-value"><?= number_format($ccis_part, 2, '.', ' '); ?></span>
                                </td>
                                <td class="number-cell">
                                    <span class="line-total-ccis"><?= number_format($line_total, 2, '.', ' '); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="total-row">
                            <td colspan="2">Total Global</td>
                            <td style="text-align: center;">
                                <span id="total-transactions"><?= $total_transactions; ?></span>
                            </td>
                            <td style="text-align: right;">-</td>
                            <td style="text-align: right;">
                                <span id="total-ccis-ht"><?= number_format($total_ccis_ht, 2, '.', ' '); ?></span> MAD
                            </td>
                        </tr>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="padding: 60px 20px; text-align: center; color: #999;">
                    <i class="fas fa-inbox" style="font-size: 3em; margin-bottom: 15px; opacity: 0.3;"></i>
                    <p style="font-size: 1.1em;">Aucune désignation trouvée</p>
                    <?php if ($debug_msg): ?>
                        <p style="color: #d32f2f; margin-top: 20px; font-weight: bold;"><?= $debug_msg; ?></p>
                    <?php endif; ?>
                    <p>Veuillez exécuter <a href="../setup.php" style="color: #1a6b3f; font-weight: bold;">setup.php</a> d'abord.</p>
                </div>
            <?php endif; ?>

            <div class="table-footer">
                <button class="btn btn-secondary" onclick="exportExcel()">
                    <i class="fas fa-file-excel"></i> Exporter Excel
                </button>
                <button class="btn btn-danger" onclick="exportPDF()">
                    <i class="fas fa-file-pdf"></i> Exporter PDF
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function formatMad(value) {
            const num = Number(value) || 0;
            const parts = num.toFixed(2).split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
            return parts.join('.');
        }

        function calculateTotal() {
            const rows = document.querySelectorAll('#designations-table tr:not(.total-row)');
            if (rows.length === 0) return;

            let grandTotal = 0;
            let totalTransactions = 0;
            let totalPrixTtc = 0;

            rows.forEach(row => {
                const input = row.querySelector('.nombre-transactions');
                if (!input) return;

                const nombreTransactions = parseInt(input.value, 10) || 0;
                const ccisPart = parseFloat(row.dataset.ccisPart) || 0;
                const prixTtcText = row.querySelector('.price-ttc-value')?.textContent || '0';
                const prixTtc = parseFloat(prixTtcText.replace(/\s/g, '').replace(',', '.')) || 0;
                const totalCcis = nombreTransactions * ccisPart;

                const totalCcisElement = row.querySelector('.line-total-ccis');
                if (totalCcisElement) {
                    totalCcisElement.textContent = formatMad(totalCcis);
                }

                grandTotal += totalCcis;
                totalTransactions += nombreTransactions;
                totalPrixTtc += prixTtc * nombreTransactions;
            });

            const totalTransEl = document.getElementById('total-transactions');
            const totalCcisEl = document.getElementById('total-ccis-ht');
            if (totalTransEl) totalTransEl.textContent = totalTransactions;
            if (totalCcisEl) totalCcisEl.textContent = formatMad(grandTotal);

            const moyenne = totalTransactions > 0 ? grandTotal / totalTransactions : 0;
            const taux = totalPrixTtc > 0 ? Math.min(100, (grandTotal / totalPrixTtc) * 100) : 0;

            document.getElementById('kpi-transactions').textContent = totalTransactions;
            document.getElementById('kpi-total-ccis').textContent = formatMad(grandTotal);
            document.getElementById('kpi-moyenne').textContent = formatMad(moyenne);
            document.getElementById('kpi-taux').textContent = Math.round(taux) + '%';
        }

        function updateTransactions(input) {
            const designationId = input.getAttribute('data-designation-id');
            const nombreTransactions = parseInt(input.value, 10) || 0;
            const saveIndicator = document.querySelector(`.save-indicator[data-designation-id="${designationId}"]`);

            if (saveIndicator) {
                saveIndicator.classList.remove('error');
                saveIndicator.classList.add('show');
            }

            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=update_transactions&id=${designationId}&nombre_transactions=${nombreTransactions}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    setTimeout(() => {
                        if (saveIndicator) saveIndicator.classList.remove('show');
                    }, 1500);
                } else {
                    if (saveIndicator) {
                        saveIndicator.classList.add('error');
                        saveIndicator.textContent = '✗';
                    }
                }
                calculateTotal();
            })
            .catch(error => {
                if (saveIndicator) {
                    saveIndicator.classList.add('error');
                    saveIndicator.textContent = '✗';
                }
                console.error('Erreur:', error);
            });
        }

        function exportExcel() {
            const table = document.querySelector('table');
            let csv = 'Désignation,Prix TTC,Transactions,CCIS Part,Total CCIS\n';
            
            document.querySelectorAll('#designations-table tr:not(.total-row)').forEach(row => {
                const cells = row.querySelectorAll('td');
                const name = cells[0].textContent.trim().replace(/\n/g, ' ');
                const price = cells[1].textContent.trim();
                const transactions = cells[2].querySelector('input').value;
                const ccis = cells[3].textContent.trim();
                const total = cells[4].textContent.trim();
                csv += `"${name}",${price},${transactions},${ccis},${total}\n`;
            });

            const link = document.createElement('a');
            link.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
            link.download = 'designations_' + new Date().toISOString().split('T')[0] + '.csv';
            link.click();
        }

        function exportPDF() {
            const element = document.querySelector('.table-card');
            const opt = {
                margin: 10,
                filename: 'designations_' + new Date().toISOString().split('T')[0] + '.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { orientation: 'landscape', unit: 'mm', format: 'a4' }
            };
            html2pdf().set(opt).from(element).save();
        }

        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
        });
    </script>
</body>
</html>
