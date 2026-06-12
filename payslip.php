<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role(['RH Manager', 'RH']);

$id = (int)($_GET['id'] ?? 0);
$salary = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT s.*, CONCAT(e.first_name, " ", e.last_name) as employee_name, e.email FROM salaries s JOIN employees e ON s.employee_id = e.id WHERE s.id = :id');
    $stmt->execute([':id' => $id]);
    $salary = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$salary) {
    http_response_code(404);
    exit('Fiche de paie introuvable.');
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Fiche de paie</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111827; background: #fff; margin: 0; padding: 24px; }
        .page { max-width: 900px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; }
        h1 { color: #1a6b3f; margin-bottom: 6px; }
        .muted { color: #64748b; font-size: 0.95em; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 18px; }
        .box { border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px; background: #f8fafc; }
        .row { display: flex; justify-content: space-between; border-bottom: 1px solid #e5e7eb; padding: 6px 0; }
        .row:last-child { border-bottom: none; }
        .btn { display: inline-block; padding: 8px 12px; border-radius: 6px; background: #1a6b3f; color: #fff; text-decoration: none; margin-top: 14px; }
        @media print { .btn { display: none; } body { padding: 0; } .page { border: none; } }
    </style>
</head>
<body>
<div class="page">
    <a class="btn" href="javascript:window.print()">Imprimer / Enregistrer en PDF</a>
    <h1>Fiche de paie</h1>
    <p class="muted">Fiche générée à partir du module RH — export PDF via l’option d’impression du navigateur.</p>

    <div class="grid">
        <div class="box">
            <h3>Employé</h3>
            <p><strong><?= htmlspecialchars($salary['employee_name']) ?></strong></p>
            <p class="muted">Email : <?= htmlspecialchars($salary['email']) ?></p>
            <p class="muted">Méthode de paiement : <?= htmlspecialchars($salary['payment_method']) ?></p>
        </div>
        <div class="box">
            <h3>Période</h3>
            <p>Mois : <?= (int)$salary['month'] ?> / <?= (int)$salary['year'] ?></p>
            <p>Date de paiement : <?= htmlspecialchars($salary['payment_date']) ?></p>
            <p class="muted">Note : <?= htmlspecialchars($salary['notes'] ?: 'Aucune') ?></p>
        </div>
    </div>

    <div class="box" style="margin-top:16px;">
        <div class="row"><span>Salaire de base</span><strong><?= number_format((float)$salary['base_salary'], 2) ?> €</strong></div>
        <div class="row"><span>Primes / allocations</span><strong><?= number_format((float)$salary['allowances'], 2) ?> €</strong></div>
        <div class="row"><span>Déductions / retenues</span><strong><?= number_format((float)$salary['deductions'], 2) ?> €</strong></div>
        <div class="row"><span>Net à payer</span><strong><?= number_format((float)$salary['net_salary'], 2) ?> €</strong></div>
    </div>
</div>
</body>
</html>
