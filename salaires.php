<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Handle export BEFORE any output
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    require_role(['RH Manager', 'RH']);
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="salaires_export_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Employé', 'Salaire de base', 'Primes', 'Déductions', 'Net', 'Date', 'Méthode', 'Notes']);
    try {
        $stmt = $pdo->query('SELECT s.*, CONCAT(e.first_name, " ", e.last_name) as employee_name FROM salaries s JOIN employees e ON s.employee_id = e.id ORDER BY s.payment_date DESC');
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($out, [
                $row['id'],
                $row['employee_name'],
                number_format((float)$row['base_salary'], 2, '.', ''),
                number_format((float)$row['allowances'], 2, '.', ''),
                number_format((float)$row['deductions'], 2, '.', ''),
                number_format((float)$row['net_salary'], 2, '.', ''),
                $row['payment_date'],
                $row['payment_method'],
                $row['notes'] ?? ''
            ]);
        }
    } catch (Exception $e) {
        // ignore
    }
    fclose($out);
    exit;
}

// Now include the layout files
require_once __DIR__ . '/../includes/header.php';
require_role(['RH Manager', 'RH']);
require_once __DIR__ . '/../includes/navbar.php';

$active = 'rh_salaires';
require_once __DIR__ . '/../includes/sidebar.php';

$message = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO salaries (employee_id, base_salary, allowances, deductions, net_salary, payment_date, payment_method, month, year, notes) VALUES (:employee_id, :base_salary, :allowances, :deductions, :net_salary, :payment_date, :payment_method, :month, :year, :notes)");
        try {
            $net = ($_POST['base_salary'] + $_POST['allowances']) - $_POST['deductions'];
            $stmt->execute([
                ':employee_id' => $_POST['employee_id'],
                ':base_salary' => $_POST['base_salary'],
                ':allowances' => $_POST['allowances'] ?? 0,
                ':deductions' => $_POST['deductions'] ?? 0,
                ':net_salary' => $net,
                ':payment_date' => $_POST['payment_date'],
                ':payment_method' => $_POST['payment_method'],
                ':month' => date('n', strtotime($_POST['payment_date'])),
                ':year' => date('Y', strtotime($_POST['payment_date'])),
                ':notes' => $_POST['notes'] ?? null
            ]);
            $message = 'Salaire enregistré.';
        } catch (Exception $e) {
            $message = 'Erreur: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare("DELETE FROM salaries WHERE id = :id");
        try {
            $stmt->execute([':id' => $_POST['id']]);
            $message = 'Salaire supprimé.';
        } catch (Exception $e) {
            $message = 'Erreur: ' . $e->getMessage();
        }
    }
    header('Location: salaires.php');
    exit;
}

// Fetch employees
$employees = [];
try {
    $estmt = $pdo->query('SELECT id, CONCAT(first_name, " ", last_name) as name FROM employees ORDER BY first_name');
    $employees = $estmt->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Fetch salaries
$salaries = [];
try {
    $stmt = $pdo->query('SELECT s.*, CONCAT(e.first_name, " ", e.last_name) as employee_name FROM salaries s JOIN employees e ON s.employee_id = e.id ORDER BY s.payment_date DESC');
    $salaries = $stmt->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Stats
try {
    $totalSalaires = $pdo->query('SELECT SUM(net_salary) FROM salaries')->fetchColumn() ?? 0;
    $totalPrimes = $pdo->query('SELECT SUM(allowances) FROM salaries')->fetchColumn() ?? 0;
    $totalDeductions = $pdo->query('SELECT SUM(deductions) FROM salaries')->fetchColumn() ?? 0;
    $lastPayment = $pdo->query('SELECT MAX(payment_date) FROM salaries')->fetchColumn();
} catch (Exception $e) {
    $totalSalaires = $totalPrimes = $totalDeductions = 0;
    $lastPayment = null;
}

$paymentHistory = [];
try {
    $stmt = $pdo->query('SELECT e.id, CONCAT(e.first_name, " ", e.last_name) as employee_name, COUNT(s.id) as payments_count, COALESCE(SUM(s.net_salary), 0) as total_paid, MAX(s.payment_date) as last_payment FROM employees e LEFT JOIN salaries s ON s.employee_id = e.id GROUP BY e.id ORDER BY total_paid DESC');
    $paymentHistory = $stmt->fetchAll();
} catch (Exception $e) {
    $paymentHistory = [];
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>RH - Salaires</title>
    <style>
        .container { margin-left: 270px; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #f5f5f5; font-weight: bold; }
        form { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
        input, select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { padding: 8px 16px; background: #1a6b3f; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0d4620; }
        .stat { background: #f0f0f0; padding: 15px; border-radius: 4px; margin-bottom: 15px; font-size: 1.1em; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 18px; }
        .summary-card { background: linear-gradient(135deg, #1a6b3f 0%, #0d4620 100%); color: #fff; border-radius: 10px; padding: 14px; box-shadow: 0 6px 18px rgba(0,0,0,0.08); }
        .summary-card h3 { font-size: 0.92em; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.9; margin-bottom: 6px; }
        .summary-card .value { font-size: 1.6em; font-weight: 700; }
        .muted { color: #64748b; font-size: 0.95em; }
        .chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 8px; border-radius: 999px; background: #eff6ff; color: #1d4ed8; font-size: 0.85em; }
        .btn-row { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
        .btn-export { display: inline-flex; align-items: center; justify-content: center; padding: 10px 14px; border-radius: 6px; text-decoration: none; font-weight: 600; color: #fff; background: #1a6b3f; }
        .btn-export:hover { background: #0d4620; }
        .btn-export.pdf { background: #2563eb; }
        .btn-export.pdf:hover { background: #1d4ed8; }
        .preview-box { background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 10px; margin-top: 8px; }
        @media (max-width: 768px) {
            .container { margin-left: 0; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Gestion des salaires</h1>
    <p class="muted">Calcul automatique du salaire, primes/déductions configurables, export Excel et fiche de paie par employé.</p>
    <?php if ($message): ?><p style="color: green; margin: 10px 0;"><?= htmlspecialchars($message) ?></p><?php endif; ?>

    <div class="summary-grid">
        <div class="summary-card"><h3>Total salaires nets</h3><div class="value"><?= number_format($totalSalaires, 2) ?> €</div></div>
        <div class="summary-card"><h3>Primes total</h3><div class="value"><?= number_format($totalPrimes, 2) ?> €</div></div>
        <div class="summary-card"><h3>Déductions total</h3><div class="value"><?= number_format($totalDeductions, 2) ?> €</div></div>
        <div class="summary-card"><h3>Dernier paiement</h3><div class="value"><?= htmlspecialchars($lastPayment ?: 'Aucun') ?></div></div>
    </div>

    <div class="card">
        <h2>Calcul automatique du salaire</h2>
        <p class="muted">Les primes et déductions sont saisies directement ici. Le net est recalculé en temps réel.</p>
        <form method="post" id="salaryForm">
            <input type="hidden" name="action" value="add">
            <select name="employee_id" required>
                <option value="">-- Sélectionner employé --</option>
                <?php foreach ($employees as $e): ?>
                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="base_salary" id="base_salary" placeholder="Salaire de base" step="0.01" required>
            <input type="number" name="allowances" id="allowances" placeholder="Primes / allocations" step="0.01" value="0">
            <input type="number" name="deductions" id="deductions" placeholder="Déductions / retenues" step="0.01" value="0">
            <input type="date" name="payment_date" required>
            <select name="payment_method">
                <option value="Virement bancaire">Virement bancaire</option>
                <option value="Chèque">Chèque</option>
                <option value="Espèces">Espèces</option>
            </select>
            <input type="text" name="notes" placeholder="Notes / primes configurables">
            <button type="submit">Enregistrer</button>
        </form>
        <div class="preview-box">
            <strong>Prévisualisation du net :</strong> <span id="netPreview">0.00 €</span>
            <div class="muted">Formule : base + primes – déductions</div>
        </div>
    </div>

    <div class="card">
        <h2>Historique des paiements par employé</h2>
        <table>
            <thead>
                <tr><th>Employé</th><th>Paiements</th><th>Total payé</th><th>Dernier paiement</th></tr>
            </thead>
            <tbody>
            <?php foreach ($paymentHistory as $history): ?>
                <tr>
                    <td><?= htmlspecialchars($history['employee_name']) ?></td>
                    <td><?= (int)$history['payments_count'] ?></td>
                    <td><?= number_format((float)$history['total_paid'], 2) ?> €</td>
                    <td><?= htmlspecialchars($history['last_payment'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Liste des salaires</h2>
        <div class="btn-row">
            <a href="salaires.php?export=csv" class="btn-export">Exporter en Excel</a>
            <a href="export_payslips.php" class="btn-export pdf">Exporter en PDF</a>
        </div>
        <table>
            <thead>
                <tr><th>#</th><th>Employé</th><th>Salaire base</th><th>Allocations</th><th>Retenues</th><th>Net</th><th>Date</th><th>Méthode</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($salaries as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['employee_name']) ?></td>
                    <td><?= number_format($s['base_salary'], 2) ?></td>
                    <td><?= number_format($s['allowances'], 2) ?></td>
                    <td><?= number_format($s['deductions'], 2) ?></td>
                    <td><strong><?= number_format($s['net_salary'], 2) ?></strong></td>
                    <td><?= htmlspecialchars($s['payment_date']) ?></td>
                    <td><?= htmlspecialchars($s['payment_method']) ?></td>
                    <td>
                        <a class="chip" href="payslip.php?id=<?= (int)$s['id'] ?>" target="_blank">Fiche de paie</a>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <button type="submit" style="background: #dc3545;" onclick="return confirm('Supprimer ?')">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
    <script>
        function calculateNet() {
            const base = parseFloat(document.getElementById('base_salary').value) || 0;
            const allowances = parseFloat(document.getElementById('allowances').value) || 0;
            const deductions = parseFloat(document.getElementById('deductions').value) || 0;
            const net = base + allowances - deductions;
            document.getElementById('netPreview').textContent = net.toFixed(2) + ' €';
        }
        ['base_salary', 'allowances', 'deductions'].forEach(function(id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', calculateNet);
            }
        });
        calculateNet();
    </script>
</body>
</html>
