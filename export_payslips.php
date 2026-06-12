<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/SimplePDF.php';
require_role(['RH Manager', 'RH']);

$salaries = [];
try {
    $stmt = $pdo->query('SELECT s.*, CONCAT(e.first_name, " ", e.last_name) as employee_name FROM salaries s JOIN employees e ON s.employee_id = e.id ORDER BY s.payment_date DESC');
    $salaries = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $salaries = [];
}

// Generate PDF
$pdf = new SimplePDF();
$pdf->addTitle('Historique des paiements de salaires');
$pdf->addText('Genere le ' . date('d/m/Y'));
$pdf->addText('');

// Prepare headers and rows
$headers = ['#', 'Employe', 'Salaire', 'Primes', 'Deductions', 'Net', 'Date', 'Methode'];
$rows = [];
foreach ($salaries as $row) {
    $rows[] = [
        $row['id'],
        substr($row['employee_name'], 0, 12),
        number_format((float)$row['base_salary'], 0),
        number_format((float)$row['allowances'], 0),
        number_format((float)$row['deductions'], 0),
        number_format((float)$row['net_salary'], 0),
        $row['payment_date'],
        substr($row['payment_method'], 0, 10)
    ];
}

if (!empty($rows)) {
    $pdf->addTable($headers, $rows);
}

// Output PDF
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="salaires_export_' . date('Y-m-d') . '.pdf"');
echo $pdf->output();
exit;

