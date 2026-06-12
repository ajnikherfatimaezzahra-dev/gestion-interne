<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/header.php';

require_role(['RH Manager', 'RH']);
require_once __DIR__ . '/../includes/navbar.php';

$active = 'rh_dashboard';
require_once __DIR__ . '/../includes/sidebar.php';

$message = '';
$export_folder = __DIR__ . '/../assets/exports/';
if (!is_dir($export_folder)) {
    mkdir($export_folder, 0755, true);
}

// Handle Excel import for employees
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_excel') {
    if (!empty($_FILES['excel_file']['tmp_name'])) {
        try {
            if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
                throw new Exception('Les dépendances ne sont pas installées. Consultez SETUP_DEPENDENCIES.md');
            }
            
            require_once __DIR__ . '/../vendor/autoload.php';
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($_FILES['excel_file']['tmp_name']);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            
            $imported = 0;
            $errors = 0;
            
            // Skip header row
            for ($i = 1; $i < count($rows); $i++) {
                try {
                    $row = $rows[$i];
                    if (empty($row[0])) continue; // Skip empty rows
                    
                    // Validate required fields
                    if (empty($row[0]) || empty($row[1]) || empty($row[2])) {
                        $errors++;
                        continue;
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO employees (first_name, last_name, email, phone, address, city, postal_code, country, date_of_birth, designation_id, hire_date, employment_type, salary, is_active) VALUES (:first_name, :last_name, :email, :phone, :address, :city, :postal_code, :country, :date_of_birth, :designation_id, :hire_date, :employment_type, :salary, :is_active)");
                    $stmt->execute([
                        ':first_name' => trim($row[0] ?? ''),
                        ':last_name' => trim($row[1] ?? ''),
                        ':email' => trim($row[2] ?? ''),
                        ':phone' => trim($row[3] ?? ''),
                        ':address' => trim($row[4] ?? ''),
                        ':city' => trim($row[5] ?? ''),
                        ':postal_code' => trim($row[6] ?? ''),
                        ':country' => trim($row[7] ?? ''),
                        ':date_of_birth' => !empty($row[8]) ? $row[8] : null,
                        ':designation_id' => !empty($row[9]) ? $row[9] : null,
                        ':hire_date' => !empty($row[10]) ? $row[10] : date('Y-m-d'),
                        ':employment_type' => trim($row[11] ?? 'CDI'),
                        ':salary' => !empty($row[12]) ? $row[12] : null,
                        ':is_active' => 1
                    ]);
                    $imported++;
                } catch (Exception $e) {
                    $errors++;
                }
            }
            $message = "✓ $imported employés importés. $errors erreurs.";
        } catch (Exception $e) {
            $message = '✗ Erreur: ' . $e->getMessage();
        }
    }
}

// Handle PDF/Excel exports
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    
    try {
        if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
            throw new Exception('Les dépendances ne sont pas installées. Consultez SETUP_DEPENDENCIES.md');
        }
        
        require_once __DIR__ . '/../vendor/autoload.php';
        
        if ($export_type === 'employees_excel' || $export_type === 'employees_pdf') {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            $sheet->setCellValue('A1', 'Prénom');
            $sheet->setCellValue('B1', 'Nom');
            $sheet->setCellValue('C1', 'Email');
            $sheet->setCellValue('D1', 'Téléphone');
            $sheet->setCellValue('E1', 'Adresse');
            $sheet->setCellValue('F1', 'Ville');
            $sheet->setCellValue('G1', 'Date d\'embauche');
            $sheet->setCellValue('H1', 'Type d\'emploi');
            $sheet->setCellValue('I1', 'Salaire');
            
            $stmt = $pdo->query('SELECT * FROM employees WHERE is_active = 1 ORDER BY last_name');
            $employees = $stmt->fetchAll();
            
            $row = 2;
            foreach ($employees as $emp) {
                $sheet->setCellValue('A' . $row, $emp['first_name']);
                $sheet->setCellValue('B' . $row, $emp['last_name']);
                $sheet->setCellValue('C' . $row, $emp['email']);
                $sheet->setCellValue('D' . $row, $emp['phone']);
                $sheet->setCellValue('E' . $row, $emp['address']);
                $sheet->setCellValue('F' . $row, $emp['city']);
                $sheet->setCellValue('G' . $row, $emp['hire_date']);
                $sheet->setCellValue('H' . $row, $emp['employment_type']);
                $sheet->setCellValue('I' . $row, $emp['salary']);
                $row++;
            }
            
            if ($export_type === 'employees_excel') {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="employes_' . date('Y-m-d') . '.xlsx"');
                $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                $writer->save('php://output');
            } else {
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="employes_' . date('Y-m-d') . '.pdf"');
                $writer = new \PhpOffice\PhpSpreadsheet\Writer\Pdf\Tcpdf($spreadsheet);
                $writer->save('php://output');
            }
            exit;
        }
        
        if ($export_type === 'absences_excel' || $export_type === 'absences_pdf') {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            $sheet->setCellValue('A1', 'Employé');
            $sheet->setCellValue('B1', 'Type de congé');
            $sheet->setCellValue('C1', 'Du');
            $sheet->setCellValue('D1', 'Au');
            $sheet->setCellValue('E1', 'Nombre de jours');
            $sheet->setCellValue('F1', 'Statut');
            
            $stmt = $pdo->query('SELECT lr.*, CONCAT(e.first_name, " ", e.last_name) as employee_name FROM leave_requests lr JOIN employees e ON lr.employee_id = e.id ORDER BY lr.start_date DESC');
            $leaves = $stmt->fetchAll();
            
            $row = 2;
            foreach ($leaves as $leave) {
                $sheet->setCellValue('A' . $row, $leave['employee_name']);
                $sheet->setCellValue('B' . $row, $leave['leave_type']);
                $sheet->setCellValue('C' . $row, $leave['start_date']);
                $sheet->setCellValue('D' . $row, $leave['end_date']);
                $sheet->setCellValue('E' . $row, $leave['number_of_days']);
                $sheet->setCellValue('F' . $row, $leave['status']);
                $row++;
            }
            
            if ($export_type === 'absences_excel') {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="absences_' . date('Y-m-d') . '.xlsx"');
                $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                $writer->save('php://output');
            } else {
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="absences_' . date('Y-m-d') . '.pdf"');
                $writer = new \PhpOffice\PhpSpreadsheet\Writer\Pdf\Tcpdf($spreadsheet);
                $writer->save('php://output');
            }
            exit;
        }
        
        if ($export_type === 'salaries_excel' || $export_type === 'salaries_pdf') {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            $sheet->setCellValue('A1', 'Employé');
            $sheet->setCellValue('B1', 'Salaire de base');
            $sheet->setCellValue('C1', 'Primes');
            $sheet->setCellValue('D1', 'Déductions');
            $sheet->setCellValue('E1', 'Salaire net');
            $sheet->setCellValue('F1', 'Date de paiement');
            $sheet->setCellValue('G1', 'Méthode de paiement');
            
            $stmt = $pdo->query('SELECT s.*, CONCAT(e.first_name, " ", e.last_name) as employee_name FROM salaries s JOIN employees e ON s.employee_id = e.id ORDER BY s.payment_date DESC');
            $salaries = $stmt->fetchAll();
            
            $row = 2;
            foreach ($salaries as $salary) {
                $sheet->setCellValue('A' . $row, $salary['employee_name']);
                $sheet->setCellValue('B' . $row, $salary['base_salary']);
                $sheet->setCellValue('C' . $row, $salary['allowances']);
                $sheet->setCellValue('D' . $row, $salary['deductions']);
                $sheet->setCellValue('E' . $row, $salary['net_salary']);
                $sheet->setCellValue('F' . $row, $salary['payment_date']);
                $sheet->setCellValue('G' . $row, $salary['payment_method']);
                $row++;
            }
            
            if ($export_type === 'salaries_excel') {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="salaires_' . date('Y-m-d') . '.xlsx"');
                $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                $writer->save('php://output');
            } else {
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="salaires_' . date('Y-m-d') . '.pdf"');
                $writer = new \PhpOffice\PhpSpreadsheet\Writer\Pdf\Tcpdf($spreadsheet);
                $writer->save('php://output');
            }
            exit;
        }
    } catch (Exception $e) {
        $message = '✗ Erreur d\'export: ' . $e->getMessage();
    }
}

// Stats pour le module RH
try {
    $totalEmpl = $pdo->query('SELECT COUNT(*) FROM employees WHERE is_active = 1')->fetchColumn();
    $totalConges = $pdo->query('SELECT COUNT(*) FROM leave_requests')->fetchColumn();
    $totalSalaires = $pdo->query('SELECT COUNT(*) FROM salaries')->fetchColumn();
    $totalOffres = $pdo->query('SELECT COUNT(*) FROM job_offers WHERE is_active = 1')->fetchColumn();
    $totalCandidats = $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
    
    // Absences aujourd'hui
    $absencesAujourdhui = $pdo->query('SELECT COUNT(*) FROM leave_requests WHERE start_date <= CURDATE() AND end_date >= CURDATE() AND status = "Approuvé"')->fetchColumn();
    
    // Nouveaux recrutements du mois
    $nouveauxRecrutements = $pdo->query('SELECT COUNT(*) FROM candidates WHERE status = "Embauché" AND MONTH(application_date) = MONTH(NOW()) AND YEAR(application_date) = YEAR(NOW())')->fetchColumn();
    
    // Stats par département
    $statsDept = $pdo->query('SELECT d.title, COUNT(e.id) as count FROM designations d LEFT JOIN employees e ON d.id = e.designation_id GROUP BY d.id, d.title')->fetchAll();
    
    // Statuts des congés
    $statsConges = $pdo->query('SELECT status, COUNT(*) as count FROM leave_requests GROUP BY status')->fetchAll();
    
    // Statuts des candidats
    $statsCandidats = $pdo->query('SELECT status, COUNT(*) as count FROM candidates GROUP BY status')->fetchAll();
    
} catch (Exception $e) {
    $totalEmpl = $totalConges = $totalSalaires = $totalOffres = $totalCandidats = $absencesAujourdhui = $nouveauxRecrutements = 0;
    $statsDept = $statsConges = $statsCandidats = [];
}
?>
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>RH - Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f5f7fa; height: 100%; }
        .container { margin-left: 270px; padding: 30px; background: #f5f7fa; min-height: 100vh; }
        .header { margin-bottom: 30px; }
        .header h1 { font-size: 2em; color: #1a6b3f; margin-bottom: 5px; }
        .header p { color: #666; font-size: 1em; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid; }
        .alert.success { background: #d4edda; color: #155724; border-color: #28a745; }
        .alert.error { background: #f8d7da; color: #721c24; border-color: #dc3545; }
        
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-top: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); border-left: 4px solid #1a6b3f; }
        .stat-card h3 { font-size: 0.85em; color: #666; text-transform: uppercase; margin-bottom: 10px; letter-spacing: 0.5px; font-weight: 600; }
        .stat-card .number { font-size: 2.5em; font-weight: bold; color: #1a6b3f; }
        .stat-card.warning { border-left-color: #ffc107; }
        .stat-card.warning .number { color: #ffc107; }
        .stat-card.success { border-left-color: #28a745; }
        .stat-card.success .number { color: #28a745; }
        
        .section-title { font-size: 1.3em; color: #1a6b3f; margin-top: 30px; margin-bottom: 15px; font-weight: 600; border-bottom: 2px solid #1a6b3f; padding-bottom: 10px; }
        .cards-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .card h3 { color: #1a6b3f; margin-bottom: 15px; }
        .chart-container { position: relative; height: 300px; }
        
        .export-section { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .export-section h3 { color: #1a6b3f; margin-bottom: 15px; }
        .export-buttons { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; }
        .export-btn { display: flex; align-items: center; gap: 8px; padding: 10px 15px; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; cursor: pointer; text-decoration: none; color: #1a6b3f; font-weight: 500; transition: all 0.2s; }
        .export-btn:hover { background: #1a6b3f; color: white; border-color: #1a6b3f; }
        
        .import-form { background: #f8f9fa; padding: 15px; border-radius: 4px; border: 1px dashed #dee2e6; }
        .import-form label { display: block; margin-bottom: 10px; font-weight: 500; color: #333; }
        .import-form input { padding: 10px; border: 1px solid #dee2e6; border-radius: 4px; }
        .import-form button { padding: 10px 20px; background: #1a6b3f; color: white; border: none; border-radius: 4px; cursor: pointer; margin-top: 10px; }
        
        .modules { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 30px; }
        .module-card { background: white; padding: 20px; border-radius: 8px; text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.05); transition: all 0.2s ease; border: 1px solid #eee; }
        .module-card:hover { transform: translateY(-6px); box-shadow: 0 6px 16px rgba(0,0,0,0.1); }
        .module-card i { font-size: 2.5em; color: #1a6b3f; margin-bottom: 15px; display: block; }
        .module-card h3 { margin-bottom: 10px; color: #1a6b3f; font-size: 1.1em; font-weight: 600; }
        .module-card p { color: #666; font-size: 0.9em; margin-bottom: 15px; }
        .module-card a { display: inline-block; padding: 8px 16px; background: #1a6b3f; color: white; text-decoration: none; border-radius: 4px; transition: all 0.2s; font-weight: 500; }
        .module-card a:hover { background: #0d4620; }
        
        @media (max-width: 768px) {
            .container { margin-left: 0; padding: 15px; }
            .cards-grid { grid-template-columns: 1fr; }
            .modules { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1><i class="fas fa-chart-line"></i> Tableau de bord RH</h1>
        <p style="color: #666; margin-top: 5px;">Vue d'ensemble du module de gestion des ressources humaines</p>
    </div>

    <?php if ($message): ?>
        <div class="alert <?= strpos($message, '✓') === 0 ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- Main Statistics -->
    <div class="stats">
        <div class="stat-card">
            <h3>👥 Employés actifs</h3>
            <div class="number"><?= $totalEmpl ?></div>
        </div>
        <div class="stat-card warning">
            <h3>📅 Absences aujourd'hui</h3>
            <div class="number"><?= $absencesAujourdhui ?></div>
        </div>
        <div class="stat-card success">
            <h3>✓ Nouveaux embauchés (mois)</h3>
            <div class="number"><?= $nouveauxRecrutements ?></div>
        </div>
        <div class="stat-card">
            <h3>📋 Demandes de congé</h3>
            <div class="number"><?= $totalConges ?></div>
        </div>
        <div class="stat-card">
            <h3>💰 Salaires gérés</h3>
            <div class="number"><?= $totalSalaires ?></div>
        </div>
        <div class="stat-card">
            <h3>👔 Candidats</h3>
            <div class="number"><?= $totalCandidats ?></div>
        </div>
    </div>

    <!-- Charts Section -->
    <h2 class="section-title">📊 Statistiques et Graphiques</h2>
    <div class="cards-grid">
        <div class="card">
            <h3>Statut des Demandes de Congé</h3>
            <div class="chart-container">
                <canvas id="congesChart"></canvas>
            </div>
        </div>
        <div class="card">
            <h3>Statut des Candidats</h3>
            <div class="chart-container">
                <canvas id="candidatsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Imports Section -->
    <h2 class="section-title">📥 Importer des employés en masse</h2>
    <div class="export-section">
        <p style="margin-bottom: 15px; color: #666;">Téléchargez d'abord le template pour voir le format requis:</p>
        <a href="download_template.php" class="export-btn" style="display: inline-flex; margin-bottom: 15px;">
            <i class="fas fa-download"></i> Télécharger le template
        </a>
        <form method="post" enctype="multipart/form-data" class="import-form">
            <input type="hidden" name="action" value="import_excel">
            <label for="excel_file">Télécharger un fichier Excel (.xlsx)</label>
            <input type="file" id="excel_file" name="excel_file" accept=".xlsx" required>
            <div style="font-size: 0.85em; color: #666; margin-top: 10px;">
                Format attendu: Prénom | Nom | Email | Téléphone | Adresse | Ville | CP | Pays | Date de naissance | Désignation ID | Date d'embauche | Type d'emploi | Salaire
            </div>
            <button type="submit">📤 Importer</button>
        </form>
    </div>

    <!-- Exports Section -->
    <h2 class="section-title">📤 Exporter les données</h2>
    <div class="export-section">
        <h3>Employés</h3>
        <div class="export-buttons">
            <a href="dashboard.php?export=employees_excel" class="export-btn">
                <i class="fas fa-file-excel"></i> Excel
            </a>
            <a href="dashboard.php?export=employees_pdf" class="export-btn">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
        </div>
    </div>

    <div class="export-section">
        <h3>Absences & Congés</h3>
        <div class="export-buttons">
            <a href="dashboard.php?export=absences_excel" class="export-btn">
                <i class="fas fa-file-excel"></i> Excel
            </a>
            <a href="dashboard.php?export=absences_pdf" class="export-btn">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
        </div>
    </div>

    <div class="export-section">
        <h3>Salaires</h3>
        <div class="export-buttons">
            <a href="dashboard.php?export=salaries_excel" class="export-btn">
                <i class="fas fa-file-excel"></i> Excel
            </a>
            <a href="dashboard.php?export=salaries_pdf" class="export-btn">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
        </div>
    </div>

    <!-- Quick Access Modules -->
    <h2 class="section-title">⚡ Accès rapide</h2>
    <div class="modules">
        <div class="module-card">
            <i class="fas fa-id-card"></i>
            <h3>Employés</h3>
            <p>Gérer la liste des employés</p>
            <a href="employees.php">Accéder</a>
        </div>
        <div class="module-card">
            <i class="fas fa-calendar"></i>
            <h3>Absences & Congés</h3>
            <p>Gestion des demandes et validation</p>
            <a href="conges.php">Accéder</a>
        </div>
        <div class="module-card">
            <i class="fas fa-money-bill"></i>
            <h3>Salaires</h3>
            <p>Gestion et suivi des salaires</p>
            <a href="salaires.php">Accéder</a>
        </div>
        <div class="module-card">
            <i class="fas fa-briefcase"></i>
            <h3>Recrutement</h3>
            <p>Gestion des candidatures</p>
            <a href="recrutement.php">Accéder</a>
        </div>
    </div>
</div>

<script>
// Congés Status Chart
const congesCtx = document.getElementById('congesChart').getContext('2d');
new Chart(congesCtx, {
    type: 'pie',
    data: {
        labels: [
            <?php foreach ($statsConges as $s) echo '"' . $s['status'] . '",'; ?>
        ],
        datasets: [{
            data: [
                <?php foreach ($statsConges as $s) echo $s['count'] . ','; ?>
            ],
            backgroundColor: ['#ffc107', '#28a745', '#dc3545'],
            borderColor: '#fff',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Candidats Status Chart
const candidatsCtx = document.getElementById('candidatsChart').getContext('2d');
new Chart(candidatsCtx, {
    type: 'doughnut',
    data: {
        labels: [
            <?php foreach ($statsCandidats as $s) echo '"' . $s['status'] . '",'; ?>
        ],
        datasets: [{
            data: [
                <?php foreach ($statsCandidats as $s) echo $s['count'] . ','; ?>
            ],
            backgroundColor: [
                '#ffc107', '#17a2b8', '#007bff', '#28a745', '#dc3545', '#20c997'
            ],
            borderColor: '#fff',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
