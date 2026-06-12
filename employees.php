<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

require_role(['RH Manager', 'RH']);
require_once __DIR__ . '/../includes/navbar.php';
$active = 'rh_employees';
require_once __DIR__ . '/../includes/sidebar.php';

$message = '';

// Helper to redirect back to list
function redirect_back() {
    header('Location: employees.php');
    exit;
}

// Handle create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO employees (user_id, first_name, last_name, email, phone, address, city, postal_code, country, date_of_birth, designation_id, hire_date, employment_type, salary, is_active) VALUES (:user_id, :first_name, :last_name, :email, :phone, :address, :city, :postal_code, :country, :date_of_birth, :designation_id, :hire_date, :employment_type, :salary, :is_active)");
        try {
            $stmt->execute([
                ':user_id' => $_POST['user_id'] ?? 1,
                ':first_name' => $_POST['first_name'] ?? '',
                ':last_name' => $_POST['last_name'] ?? '',
                ':email' => $_POST['email'] ?? null,
                ':phone' => $_POST['phone'] ?? null,
                ':address' => $_POST['address'] ?? null,
                ':city' => $_POST['city'] ?? null,
                ':postal_code' => $_POST['postal_code'] ?? null,
                ':country' => $_POST['country'] ?? null,
                ':date_of_birth' => $_POST['date_of_birth'] ?: null,
                ':designation_id' => $_POST['designation_id'] ?: null,
                ':hire_date' => $_POST['hire_date'] ?? date('Y-m-d'),
                ':employment_type' => $_POST['employment_type'] ?? 'CDI',
                ':salary' => $_POST['salary'] ?: null,
                ':is_active' => isset($_POST['is_active']) ? 1 : 0,
            ]);
            $message = 'Employé ajouté.';
        } catch (Exception $e) {
            $message = 'Erreur: ' . $e->getMessage();
        }
        redirect_back();
    }

    if ($action === 'edit' && !empty($_POST['id'])) {
        $stmt = $pdo->prepare("UPDATE employees SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, address = :address, city = :city, postal_code = :postal_code, country = :country, date_of_birth = :date_of_birth, designation_id = :designation_id, hire_date = :hire_date, employment_type = :employment_type, salary = :salary, is_active = :is_active WHERE id = :id");
        try {
            $stmt->execute([
                ':first_name' => $_POST['first_name'] ?? '',
                ':last_name' => $_POST['last_name'] ?? '',
                ':email' => $_POST['email'] ?? null,
                ':phone' => $_POST['phone'] ?? null,
                ':address' => $_POST['address'] ?? null,
                ':city' => $_POST['city'] ?? null,
                ':postal_code' => $_POST['postal_code'] ?? null,
                ':country' => $_POST['country'] ?? null,
                ':date_of_birth' => $_POST['date_of_birth'] ?: null,
                ':designation_id' => $_POST['designation_id'] ?: null,
                ':hire_date' => $_POST['hire_date'] ?? date('Y-m-d'),
                ':employment_type' => $_POST['employment_type'] ?? 'CDI',
                ':salary' => $_POST['salary'] ?: null,
                ':is_active' => isset($_POST['is_active']) ? 1 : 0,
                ':id' => $_POST['id'],
            ]);
            $message = 'Employé mis à jour.';
        } catch (Exception $e) {
            $message = 'Erreur: ' . $e->getMessage();
        }
        redirect_back();
    }
}

// Handle delete via GET
if (isset($_GET['action']) && $_GET['action'] === 'delete' && !empty($_GET['id'])) {
    $stmt = $pdo->prepare("DELETE FROM employees WHERE id = :id");
    try {
        $stmt->execute([':id' => $_GET['id']]);
        $message = 'Employé supprimé.';
    } catch (Exception $e) {
        $message = 'Erreur: ' . $e->getMessage();
    }
    redirect_back();
}

// Fetch designations for form
$designations = [];
try {
    $dstmt = $pdo->query('SELECT id, title FROM designations ORDER BY title');
    $designations = $dstmt->fetchAll();
} catch (Exception $e) {
    // ignore if table missing
}

// Fetch employees list
$employees = [];
try {
    $stmt = $pdo->query('SELECT e.*, d.title AS designation FROM employees e LEFT JOIN designations d ON e.designation_id = d.id ORDER BY e.id DESC');
    $employees = $stmt->fetchAll();
} catch (Exception $e) {
    $message = 'Erreur lecture employés: ' . $e->getMessage();
}

?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>RH - Employés</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            color-scheme: light;
            --bg: #f4f7fb;
            --panel: #ffffff;
            --border: #e5eaf2;
            --text: #16324f;
            --muted: #5f7186;
            --primary: #0f766e;
            --primary-2: #14b8a6;
            --danger: #dc2626;
            --success: #15803d;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: linear-gradient(180deg, #f4f7fb 0%, #edf2f7 100%);
            color: var(--text);
        }

        .container {
            margin-left: 270px;
            padding: 24px 28px 40px;
        }

        .page-shell { display: flex; flex-direction: column; gap: 18px; }

        .page-header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-top: 14px;
        }

        .mini-stat {
            background: linear-gradient(160deg, #ffffff 0%, #f8fbff 100%);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 14px;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
        }

        .mini-stat .label {
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.14em;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .mini-stat .value {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text);
            margin-top: 4px;
        }

        .mini-stat .hint {
            color: var(--primary);
            font-size: 0.88rem;
            margin-top: 2px;
        }

        .eyebrow {
            text-transform: uppercase;
            letter-spacing: 0.18em;
            font-size: 0.78rem;
            color: var(--primary);
            font-weight: 700;
        }

        h1 { margin: 6px 0 4px; font-size: 1.9rem; }
        .subtitle { color: var(--muted); margin: 0; max-width: 680px; }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            border-radius: 999px;
            background: rgba(15, 118, 110, 0.08);
            color: var(--primary);
            font-weight: 700;
            font-size: 0.95rem;
        }

        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            background: rgba(21, 128, 61, 0.12);
            color: var(--success);
            border: 1px solid rgba(21, 128, 61, 0.18);
            font-weight: 600;
        }

        .card {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 18px;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.08);
            padding: 18px;
        }

        .card h2 {
            margin: 0 0 10px;
            font-size: 1.08rem;
            color: var(--text);
        }

        .grid-2, .grid-3 {
            display: grid;
            gap: 12px;
        }

        .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field label {
            font-size: 0.92rem;
            color: var(--muted);
            font-weight: 600;
        }

        input, select, button {
            font: inherit;
        }

        input, select {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 12px;
            background: #fff;
            color: var(--text);
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--primary-2);
            box-shadow: 0 0 0 4px rgba(20, 184, 166, 0.14);
        }

        .inline-check {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            color: var(--text);
            font-weight: 600;
        }

        .btn-row { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 10px;
            padding: 10px 14px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 700;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }

        .btn:hover { transform: translateY(-1px); }

        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-2)); color: #fff; }
        .btn-secondary { background: #eff6ff; color: #1e3a8a; }
        .btn-danger { background: #fee2e2; color: var(--danger); }

        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 780px;
        }

        th, td {
            padding: 12px 10px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: middle;
        }

        th { color: var(--muted); font-size: 0.88rem; text-transform: uppercase; letter-spacing: 0.08em; }
        tbody tr:hover { background: #f8fbff; }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 8px;
            border-radius: 999px;
            background: rgba(15, 118, 110, 0.08);
            color: var(--primary);
            font-size: 0.88rem;
            font-weight: 700;
        }

        .muted { color: var(--muted); font-size: 0.92rem; }

        @media (max-width: 1100px) {
            .container { margin-left: 0; padding: 16px; }
        }

        @media (max-width: 900px) {
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php // sidebar already included above ?>
<div class="container">
    <div class="page-shell">
        <header class="page-header">
            <div>
                <div class="eyebrow">Module RH</div>
                <h1>Gestion des employés</h1>
                <p class="subtitle">Ajouter, modifier, supprimer et suivre les profils RH avec une vue claire des collaborateurs, de leurs postes et de leur historique.</p>
            </div>
            <div class="pill"><i class="fas fa-id-card"></i> <?= count($employees) ?> employés enregistrés</div>
        </header>

        <div class="hero-grid">
            <article class="mini-stat"><div class="label">Total employés</div><div class="value"><?= count($employees) ?></div><div class="hint">Collabos actifs et archivés</div></article>
            <article class="mini-stat"><div class="label">Actifs</div><div class="value"><?= count(array_filter($employees, fn($e) => (int)$e['is_active'] === 1)) ?></div><div class="hint">Personnel actuellement en poste</div></article>
            <article class="mini-stat"><div class="label">Salaire moyen</div><div class="value"><?= number_format(array_sum(array_column($employees, 'salary')) / max(1, count($employees)), 0, ',', ' ') ?> €</div><div class="hint">Base de paie RH</div></article>
            <article class="mini-stat"><div class="label">Recrutements</div><div class="value"><?= count(array_filter($employees, fn($e) => !empty($e['hire_date']) && strtotime($e['hire_date']) >= strtotime('-30 days'))) ?></div><div class="hint">Derniers 30 jours</div></article>
        </div>

        <?php if ($message): ?><p class="alert"><?= htmlspecialchars($message) ?></p><?php endif; ?>

        <section class="grid-2">
            <article class="card">
                <h2><i class="fas fa-user-tie"></i> Profil employé</h2>
                <p class="muted">Vue rapide du profil principal : nom, poste, téléphone, email et date d’embauche.</p>
                <?php $profile = $employees[0] ?? null; if ($profile): ?>
                    <div class="grid-2" style="margin-top:10px;">
                        <div class="field"><label>Nom</label><strong><?= htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']) ?></strong></div>
                        <div class="field"><label>Poste</label><strong><?= htmlspecialchars($profile['designation'] ?? 'Non défini') ?></strong></div>
                        <div class="field"><label>Email</label><strong><?= htmlspecialchars($profile['email'] ?? '-') ?></strong></div>
                        <div class="field"><label>Téléphone</label><strong><?= htmlspecialchars($profile['phone'] ?? '-') ?></strong></div>
                        <div class="field"><label>Date d’embauche</label><strong><?= htmlspecialchars($profile['hire_date'] ?? '-') ?></strong></div>
                        <div class="field"><label>Salaire</label><strong><?= htmlspecialchars($profile['salary'] ?? '0') ?> €</strong></div>
                    </div>
                <?php else: ?><p class="muted">Aucun profil disponible pour l’instant.</p><?php endif; ?>
            </article>

            <article class="card">
                <h2><i class="fas fa-history"></i> Historique RH</h2>
                <p class="muted">Suivi des promotions, absences, notes et événements clés du collaborateur.</p>
                <ul style="padding-left:18px; color:var(--text); line-height:1.6;">
                    <li>Promotions et changements de poste</li>
                    <li>Demandes de congé et validations RH</li>
                    <li>Notes d’évaluation et actions de suivi</li>
                </ul>
            </article>
        </section>

        <section class="card">
            <h2>Ajouter un employé</h2>
            <p class="muted">Remplissez les champs principaux pour créer un nouvel enregistrement RH.</p>
            <form method="post" action="employees.php">
                <input type="hidden" name="action" value="add">
                <div class="grid-3">
                    <div class="field"><label for="first_name">Prénom</label><input id="first_name" name="first_name" placeholder="Prénom" required></div>
                    <div class="field"><label for="last_name">Nom</label><input id="last_name" name="last_name" placeholder="Nom" required></div>
                    <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" placeholder="Email"></div>
                    <div class="field"><label for="phone">Téléphone</label><input id="phone" name="phone" placeholder="Téléphone"></div>
                    <div class="field"><label for="hire_date">Date d'embauche</label><input id="hire_date" type="date" name="hire_date" value="<?= date('Y-m-d') ?>"></div>
                    <div class="field"><label for="designation_id">Poste</label><select id="designation_id" name="designation_id"><option value="">-- Poste --</option><?php foreach ($designations as $d): ?><option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['title']) ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label for="salary">Salaire</label><input id="salary" name="salary" placeholder="Salaire"></div>
                    <div class="field"><label for="is_active">Statut</label><label class="inline-check"><input id="is_active" type="checkbox" name="is_active" checked> Actif</label></div>
                </div>
                <div class="btn-row"><button class="btn btn-primary" type="submit">Ajouter l'employé</button></div>
            </form>
        </section>

        <section class="card">
            <h2>Liste des employés</h2>
            <p class="muted">Les derniers collaborateurs sont affichés ici avec leurs informations principales.</p>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>#</th><th>Nom</th><th>Email</th><th>Poste</th><th>Embauche</th><th>Salaire</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($employees)): ?>
                        <tr><td colspan="7">Aucun employé trouvé.</td></tr>
                    <?php else: foreach ($employees as $emp): ?>
                        <tr>
                            <td><?= $emp['id'] ?></td>
                            <td><strong><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></strong></td>
                            <td><?= htmlspecialchars($emp['email']) ?></td>
                            <td><?= htmlspecialchars($emp['designation']) ?></td>
                            <td><?= htmlspecialchars($emp['hire_date']) ?></td>
                            <td><?= htmlspecialchars($emp['salary']) ?></td>
                            <td>
                                <div class="btn-row" style="margin-top:0; gap:6px;">
                                    <a class="btn btn-secondary" href="employees.php?action=editform&id=<?= $emp['id'] ?>">Modifier</a>
                                    <a class="btn btn-danger" href="employees.php?action=delete&id=<?= $emp['id'] ?>" onclick="return confirm('Supprimer cet employé ?')">Supprimer</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php if (isset($_GET['action']) && $_GET['action'] === 'edit' || isset($_GET['action']) && $_GET['action'] === 'editform'): 
        $editId = $_GET['id'] ?? null;
        if ($editId) {
            $estmt = $pdo->prepare('SELECT * FROM employees WHERE id = :id');
            $estmt->execute([':id' => $editId]);
            $e = $estmt->fetch();
        }
        if (!empty($e)): ?>
        <section class="card">
            <h2>Modifier l'employé #<?= $e['id'] ?></h2>
            <p class="muted">Mettez à jour les informations de ce collaborateur.</p>
            <form method="post" action="employees.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" value="<?= $e['id'] ?>">
                <div class="grid-3">
                    <div class="field"><label for="edit_first_name">Prénom</label><input id="edit_first_name" name="first_name" value="<?= htmlspecialchars($e['first_name']) ?>" required></div>
                    <div class="field"><label for="edit_last_name">Nom</label><input id="edit_last_name" name="last_name" value="<?= htmlspecialchars($e['last_name']) ?>" required></div>
                    <div class="field"><label for="edit_email">Email</label><input id="edit_email" type="email" name="email" value="<?= htmlspecialchars($e['email']) ?>"></div>
                    <div class="field"><label for="edit_phone">Téléphone</label><input id="edit_phone" name="phone" value="<?= htmlspecialchars($e['phone']) ?>"></div>
                    <div class="field"><label for="edit_hire_date">Date d'embauche</label><input id="edit_hire_date" type="date" name="hire_date" value="<?= htmlspecialchars($e['hire_date']) ?>"></div>
                    <div class="field"><label for="edit_designation_id">Poste</label><select id="edit_designation_id" name="designation_id"><option value="">-- Poste --</option><?php foreach ($designations as $d): ?><option value="<?= $d['id'] ?>" <?= ($d['id']==$e['designation_id'])? 'selected':'' ?>><?= htmlspecialchars($d['title']) ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label for="edit_salary">Salaire</label><input id="edit_salary" name="salary" value="<?= htmlspecialchars($e['salary']) ?>" placeholder="Salaire"></div>
                    <div class="field"><label for="edit_is_active">Statut</label><label class="inline-check"><input id="edit_is_active" type="checkbox" name="is_active" <?= $e['is_active'] ? 'checked' : '' ?>> Actif</label></div>
                </div>
                <div class="btn-row"><button class="btn btn-primary" type="submit">Enregistrer</button></div>
            </form>
        </section>
    <?php endif; endif; ?>

</div>

</body>
</html>
