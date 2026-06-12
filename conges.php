<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

require_role(['RH Manager', 'RH']);
require_once __DIR__ . '/../includes/navbar.php';

$active = 'rh_conges';
require_once __DIR__ . '/../includes/sidebar.php';

$message = '';
$annualLeaveDays = 25;
$currentYear = (int)date('Y');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO leave_requests (employee_id, leave_type, start_date, end_date, number_of_days, reason, status) VALUES (:employee_id, :leave_type, :start_date, :end_date, :number_of_days, :reason, :status)");
        try {
            $days = (strtotime($_POST['end_date']) - strtotime($_POST['start_date'])) / 86400 + 1;
            $stmt->execute([
                ':employee_id' => $_POST['employee_id'],
                ':leave_type' => $_POST['leave_type'],
                ':start_date' => $_POST['start_date'],
                ':end_date' => $_POST['end_date'],
                ':number_of_days' => $days,
                ':reason' => $_POST['reason'] ?? null,
                ':status' => 'En attente'
            ]);
            $message = 'Demande de congé créée.';
        } catch (Exception $e) {
            $message = 'Erreur: ' . $e->getMessage();
        }
    }
    
    if ($action === 'approve' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE leave_requests SET status = 'Approuvé' WHERE id = :id");
        try {
            $stmt->execute([':id' => $_POST['id']]);
            $message = 'Congé approuvé.';
        } catch (Exception $e) {
            $message = 'Erreur: ' . $e->getMessage();
        }
    }
    
    if ($action === 'reject' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE leave_requests SET status = 'Rejeté' WHERE id = :id");
        try {
            $stmt->execute([':id' => $_POST['id']]);
            $message = 'Congé rejeté.';
        } catch (Exception $e) {
            $message = 'Erreur: ' . $e->getMessage();
        }
    }
    
    if ($action === 'delete' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare("DELETE FROM leave_requests WHERE id = :id");
        try {
            $stmt->execute([':id' => $_POST['id']]);
            $message = 'Demande supprimée.';
        } catch (Exception $e) {
            $message = 'Erreur: ' . $e->getMessage();
        }
    }
    header('Location: conges.php');
    exit;
}

// Fetch employees for form
$employees = [];
try {
    $estmt = $pdo->query('SELECT id, CONCAT(first_name, " ", last_name) as name FROM employees ORDER BY first_name');
    $employees = $estmt->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Fetch leave requests
$leaves = [];
try {
    $stmt = $pdo->query('SELECT lr.*, CONCAT(e.first_name, " ", e.last_name) as employee_name FROM leave_requests lr JOIN employees e ON lr.employee_id = e.id ORDER BY lr.start_date DESC');
    $leaves = $stmt->fetchAll();
} catch (Exception $e) {
    // ignore
}

// Compute leave balances per employee for the current year
$leaveBalances = [];
try {
    $stmt = $pdo->query('SELECT e.id, CONCAT(e.first_name, " ", e.last_name) as employee_name, COALESCE(SUM(CASE WHEN lr.status = "Approuvé" AND YEAR(lr.start_date) = ' . $currentYear . ' THEN lr.number_of_days ELSE 0 END), 0) as approved_days FROM employees e LEFT JOIN leave_requests lr ON lr.employee_id = e.id GROUP BY e.id ORDER BY e.first_name');
    $rawBalances = $stmt->fetchAll();
    foreach ($rawBalances as $row) {
        $remainingDays = max(0, $annualLeaveDays - (int)$row['approved_days']);
        $leaveBalances[] = [
            'id' => (int)$row['id'],
            'employee_name' => $row['employee_name'],
            'approved_days' => (int)$row['approved_days'],
            'remaining_days' => $remainingDays,
        ];
    }
} catch (Exception $e) {
    $leaveBalances = [];
}

$pendingRequests = count(array_filter($leaves, fn($item) => $item['status'] === 'En attente'));
$approvedDaysTotal = array_sum(array_column($leaveBalances, 'approved_days'));
$remainingDaysTotal = array_sum(array_column($leaveBalances, 'remaining_days'));

// Calendar preview for the current month
$calendarLeaveMap = [];
$calendarMonth = new DateTime('first day of this month');
$calendarMonthLabel = $calendarMonth->format('F Y');
$calendarDaysInMonth = (int)$calendarMonth->format('t');
$calendarStartWeekday = (int)$calendarMonth->format('w');

foreach ($leaves as $item) {
    if ($item['status'] !== 'Approuvé') {
        continue;
    }
    $start = new DateTime($item['start_date']);
    $end = new DateTime($item['end_date']);
    $period = new DatePeriod($start, new DateInterval('P1D'), $end->modify('+1 day'));
    foreach ($period as $date) {
        if ($date->format('Y-m') === $calendarMonth->format('Y-m')) {
            $key = $date->format('Y-m-d');
            $calendarLeaveMap[$key][] = ['employee' => $item['employee_name'], 'type' => $item['leave_type']];
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>RH - Congés</title>
    <style>
        .container { margin-left: 270px; padding: 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #f5f5f5; font-weight: bold; }
        form { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
        input, select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { padding: 8px 16px; background: #1a6b3f; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .summary-card { background: linear-gradient(135deg, #1a6b3f 0%, #0d4620 100%); color: #fff; border-radius: 10px; padding: 16px; box-shadow: 0 6px 18px rgba(0,0,0,0.08); }
        .summary-card h3 { font-size: 0.92em; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.9; margin-bottom: 8px; }
        .summary-card .value { font-size: 1.8em; font-weight: 700; }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 8px; }
        .calendar-cell { min-height: 72px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 6px; background: #fff; }
        .calendar-cell.day-label { background: #f8fafc; font-size: 0.92em; color: #475569; min-height: auto; text-align: center; }
        .calendar-cell.absent { background: #ecfdf5; border-color: #a7f3d0; }
        .calendar-cell .date-number { font-weight: 700; color: #0f172a; }
        .calendar-cell .tag { display: inline-block; font-size: 0.72em; background: #dcfce7; color: #166534; border-radius: 999px; padding: 2px 6px; margin-top: 4px; }
        .subtle { color: #64748b; font-size: 0.95em; }
        .pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 8px; border-radius: 999px; background: #eff6ff; color: #1d4ed8; font-size: 0.85em; }
        button:hover { background: #0d4620; }
        .badge { display: inline-block; padding: 4px 8px; border-radius: 3px; font-size: 0.85em; }
        .badge.en-attente { background: #fff3cd; color: #856404; }
        .badge.approuve { background: #d4edda; color: #155724; }
        .badge.rejet { background: #f8d7da; color: #721c24; }
        @media (max-width: 768px) {
            .container { margin-left: 0; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Gestion des absences & congés</h1>
    <p class="subtle">Demande, validation, suivi des absences et calcul automatique des jours restants par employé.</p>
    <?php if ($message): ?><p style="color: green; margin: 10px 0;"><?= htmlspecialchars($message) ?></p><?php endif; ?>

    <div class="summary-grid">
        <div class="summary-card"><h3>Demandes en attente</h3><div class="value"><?= $pendingRequests ?></div></div>
        <div class="summary-card"><h3>Jours approuvés (année)</h3><div class="value"><?= $approvedDaysTotal ?></div></div>
        <div class="summary-card"><h3>Jours restants cumulés</h3><div class="value"><?= $remainingDaysTotal ?></div></div>
        <div class="summary-card"><h3>Règle de base</h3><div class="value">25 jours/an</div></div>
    </div>

    <div class="card">
        <h2>Nouvelle demande de congé</h2>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <select name="employee_id" required>
                <option value="">-- Sélectionner employé --</option>
                <?php foreach ($employees as $e): ?>
                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="leave_type" required>
                <option value="">-- Type de congé --</option>
                <option value="Vacances">Vacances</option>
                <option value="Maladie">Maladie</option>
                <option value="Congé sans solde">Congé sans solde</option>
                <option value="Congé maternité">Congé maternité</option>
                <option value="Congé paternité">Congé paternité</option>
                <option value="Autre">Autre</option>
            </select>
            <input type="date" name="start_date" required placeholder="Début">
            <input type="date" name="end_date" required placeholder="Fin">
            <input type="text" name="reason" placeholder="Raison">
            <button type="submit">Créer</button>
        </form>
    </div>

    <div class="card">
        <h2>Calendrier visuel des absences</h2>
        <p class="subtle">Aperçu des jours d'absence approuvés pour <?= htmlspecialchars($calendarMonthLabel) ?>.</p>
        <div class="calendar-grid" style="margin-top: 12px;">
            <div class="calendar-cell day-label">Lun</div>
            <div class="calendar-cell day-label">Mar</div>
            <div class="calendar-cell day-label">Mer</div>
            <div class="calendar-cell day-label">Jeu</div>
            <div class="calendar-cell day-label">Ven</div>
            <div class="calendar-cell day-label">Sam</div>
            <div class="calendar-cell day-label">Dim</div>
            <?php
            for ($i = 0; $i < $calendarStartWeekday; $i++) {
                echo '<div class="calendar-cell"></div>';
            }
            for ($day = 1; $day <= $calendarDaysInMonth; $day++) {
                $date = $calendarMonth->format('Y-m') . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                $isAbsent = isset($calendarLeaveMap[$date]);
                $classes = 'calendar-cell' . ($isAbsent ? ' absent' : '');
                echo '<div class="' . $classes . '">';
                echo '<div class="date-number">' . $day . '</div>';
                if ($isAbsent) {
                    foreach (array_slice($calendarLeaveMap[$date], 0, 2) as $entry) {
                        echo '<div class="tag">' . htmlspecialchars(substr($entry['employee'], 0, 1)) . ' · ' . htmlspecialchars($entry['type']) . '</div>';
                    }
                }
                echo '</div>';
            }
            ?>
        </div>
    </div>

    <div class="card">
        <h2>Jours restants par employé</h2>
        <table>
            <thead>
                <tr><th>Employé</th><th>Jours approuvés</th><th>Jours restants</th><th>État</th></tr>
            </thead>
            <tbody>
            <?php foreach ($leaveBalances as $balance): ?>
                <tr>
                    <td><?= htmlspecialchars($balance['employee_name']) ?></td>
                    <td><?= $balance['approved_days'] ?></td>
                    <td><?= $balance['remaining_days'] ?></td>
                    <td>
                        <?php if ($balance['remaining_days'] >= 10): ?>
                            <span class="pill">OK</span>
                        <?php elseif ($balance['remaining_days'] > 0): ?>
                            <span class="pill">À surveiller</span>
                        <?php else: ?>
                            <span class="pill">Solde épuisé</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Demandes de congé</h2>
        <table>
            <thead>
                <tr><th>#</th><th>Employé</th><th>Type</th><th>Du</th><th>Au</th><th>Jours</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($leaves as $lr): ?>
                <tr>
                    <td><?= $lr['id'] ?></td>
                    <td><?= htmlspecialchars($lr['employee_name']) ?></td>
                    <td><?= htmlspecialchars($lr['leave_type']) ?></td>
                    <td><?= htmlspecialchars($lr['start_date']) ?></td>
                    <td><?= htmlspecialchars($lr['end_date']) ?></td>
                    <td><?= $lr['number_of_days'] ?></td>
                    <td><span class="badge badge-<?= strtolower(str_replace(' ', '-', $lr['status'])) ?>"><?= htmlspecialchars($lr['status']) ?></span></td>
                    <td>
                        <?php if ($lr['status'] === 'En attente'): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="id" value="<?= $lr['id'] ?>">
                                <button type="submit" style="background: #28a745;">Approuver</button>
                            </form>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="id" value="<?= $lr['id'] ?>">
                                <button type="submit" style="background: #dc3545;">Rejeter</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $lr['id'] ?>">
                            <button type="submit" style="background: #6c757d;" onclick="return confirm('Supprimer ?')">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
