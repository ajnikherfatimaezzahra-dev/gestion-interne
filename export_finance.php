<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(['Finance Manager', 'Finance']);

$export_type = $_GET['type'] ?? 'tableau';
$template_id = $_GET['template'] ?? null;
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

// Vérifier si PhpSpreadsheet est installé
if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
    die('✗ Les dépendances ne sont pas installées. Consultez SETUP_DEPENDENCIES.md');
}

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Csv;

if ($export_type === 'tableau' && $template_id) {
    // Export d'un tableau financier
    $stmt = $pdo->prepare('SELECT * FROM financial_table_templates WHERE id=?');
    $stmt->execute([$template_id]);
    $template = $stmt->fetch();
    
    $stmt = $pdo->prepare('SELECT * FROM financial_table_columns WHERE template_id=? ORDER BY sort_order');
    $stmt->execute([$template_id]);
    $columns = $stmt->fetchAll();
    
    $stmt = $pdo->prepare('SELECT * FROM financial_table_data WHERE template_id=? ORDER BY created_at DESC');
    $stmt->execute([$template_id]);
    $data = $stmt->fetchAll();
    
    if (!$template) {
        die('✗ Tableau non trouvé');
    }
    
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Tableau');
    
    // En-tête
    $sheet->setCellValue('A1', $template['name']);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $sheet->mergeCells('A1:F1');
    
    // Colonnes
    $col_index = 1;
    $sheet->setCellValue('A2', 'Désignation');
    $sheet->getStyle('A2')->getFont()->setBold(true)->setFill(
        new \PhpOffice\PhpSpreadsheet\Style\Fill()
    );
    
    foreach ($columns as $col) {
        $col_index++;
        $sheet->setCellValue(chr(64 + $col_index) . '2', $col['column_name']);
        $sheet->getStyle(chr(64 + $col_index) . '2')->getFont()->setBold(true);
    }
    
    // Données
    $row = 3;
    foreach ($data as $d) {
        $sheet->setCellValue('A' . $row, $d['row_label']);
        $values = json_decode($d['data_values'], true);
        
        $col_index = 1;
        foreach ($columns as $col) {
            $col_index++;
            $value = $values[$col['column_name']] ?? '';
            $sheet->setCellValue(chr(64 + $col_index) . $row, $value);
        }
        $row++;
    }
    
    // Auto-fit columns
    for ($i = 1; $i <= $col_index; $i++) {
        $sheet->getColumnDimension(chr(64 + $i))->setAutoSize(true);
    }
    
    $filename = 'tableau_' . date('Y-m-d_His') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;

} elseif ($export_type === 'ompic') {
    // Export des statistiques OMPIC
    $stmt = $pdo->prepare('
        SELECT * FROM ompic_statistics 
        WHERE month=? AND year=?
        ORDER BY site_name, indicator_name
    ');
    $stmt->execute([$month, $year]);
    $ompic_data = $stmt->fetchAll();
    
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('OMPIC');
    
    // En-tête
    $sheet->setCellValue('A1', 'Statistiques OMPIC - ' . sprintf('%02d/%04d', $month, $year));
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $sheet->mergeCells('A1:E1');
    
    // Colonnes
    $headers = ['Site', 'Indicateur', 'Valeur', 'Unité', 'Date de calcul'];
    foreach (range(0, 4) as $i) {
        $sheet->setCellValue(chr(65 + $i) . '2', $headers[$i]);
        $sheet->getStyle(chr(65 + $i) . '2')->getFont()->setBold(true);
    }
    
    // Données
    $row = 3;
    foreach ($ompic_data as $stat) {
        $sheet->setCellValue('A' . $row, $stat['site_name']);
        $sheet->setCellValue('B' . $row, $stat['indicator_name']);
        $sheet->setCellValue('C' . $row, $stat['value']);
        $sheet->setCellValue('D' . $row, $stat['unit']);
        $sheet->setCellValue('E' . $row, date('d/m/Y H:i', strtotime($stat['calculation_date'])));
        $row++;
    }
    
    // Auto-fit
    foreach (range('A', 'E') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    $filename = 'ompic_' . date('Y-m-d_His') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;

} elseif ($export_type === 'kpi') {
    // Export des KPI
    $stmt = $pdo->prepare('
        SELECT * FROM financial_kpis 
        WHERE month=? AND year=?
        ORDER BY status, name
    ');
    $stmt->execute([$month, $year]);
    $kpi_data = $stmt->fetchAll();
    
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('KPI');
    
    // En-tête
    $sheet->setCellValue('A1', 'Indicateurs de Performance (KPI) - ' . sprintf('%02d/%04d', $month, $year));
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
    $sheet->mergeCells('A1:F1');
    
    // Colonnes
    $headers = ['Nom', 'Objectif', 'Valeur actuelle', 'Unité', 'Statut', '%'];
    foreach (range(0, 5) as $i) {
        $sheet->setCellValue(chr(65 + $i) . '2', $headers[$i]);
        $sheet->getStyle(chr(65 + $i) . '2')->getFont()->setBold(true);
    }
    
    // Données
    $row = 3;
    foreach ($kpi_data as $kpi) {
        $percentage = $kpi['target_value'] > 0 ? ($kpi['current_value'] / $kpi['target_value'] * 100) : 0;
        
        $sheet->setCellValue('A' . $row, $kpi['name']);
        $sheet->setCellValue('B' . $row, $kpi['target_value']);
        $sheet->setCellValue('C' . $row, $kpi['current_value']);
        $sheet->setCellValue('D' . $row, $kpi['unit']);
        $sheet->setCellValue('E' . $row, $kpi['status']);
        $sheet->setCellValue('F' . $row, number_format($percentage, 2) . '%');
        $row++;
    }
    
    // Auto-fit
    foreach (range('A', 'F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    $filename = 'kpi_' . date('Y-m-d_His') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;

} elseif ($export_type === 'rapport') {
    // Export du rapport financier complet
    $spreadsheet = new Spreadsheet();
    
    // Sheet 1: Résumé
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Résumé');
    
    $stmt = $pdo->prepare('
        SELECT COALESCE(SUM(value), 0) as total
        FROM ompic_statistics 
        WHERE indicator_name LIKE "%Chiffre%affaires%" AND month=? AND year=?
    ');
    $stmt->execute([$month, $year]);
    $row = $stmt->fetch();
    $revenue = $row['total'] ?? 0;
    
    $stmt = $pdo->prepare('
        SELECT COALESCE(SUM(value), 0) as total
        FROM ompic_statistics 
        WHERE indicator_name LIKE "%Dépenses%" AND month=? AND year=?
    ');
    $stmt->execute([$month, $year]);
    $row = $stmt->fetch();
    $expenses = $row['total'] ?? 0;
    
    $margin = $revenue > 0 ? (($revenue - $expenses) / $revenue) * 100 : 0;
    
    $sheet->setCellValue('A1', 'RAPPORT FINANCIER');
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->setCellValue('A2', 'Période: ' . sprintf('%02d/%04d', $month, $year));
    
    $sheet->setCellValue('A4', 'Indicateurs Clés');
    $sheet->getStyle('A4')->getFont()->setBold(true)->setSize(12);
    
    $sheet->setCellValue('A5', 'Chiffre d\'affaires:');
    $sheet->setCellValue('B5', number_format($revenue, 2));
    
    $sheet->setCellValue('A6', 'Dépenses:');
    $sheet->setCellValue('B6', number_format($expenses, 2));
    
    $sheet->setCellValue('A7', 'Marge brute:');
    $sheet->setCellValue('B7', number_format($margin, 2) . '%');
    
    // Bénéfice net
    $net_profit = $revenue - $expenses;
    $sheet->setCellValue('A8', 'Bénéfice net:');
    $sheet->setCellValue('B8', number_format($net_profit, 2));
    
    foreach (range('A', 'B') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Sheet 2: Transactions
    $sheet2 = $spreadsheet->createSheet();
    $sheet2->setTitle('Transactions');
    
    $stmt = $pdo->prepare('
        SELECT * FROM financial_tables 
        WHERE MONTH(transaction_date)=? AND YEAR(transaction_date)=?
        ORDER BY transaction_date DESC
    ');
    $stmt->execute([$month, $year]);
    $transactions = $stmt->fetchAll();
    
    $headers = ['Date', 'Type', 'Description', 'Catégorie', 'Montant', 'Vérifié'];
    foreach (range(0, 5) as $i) {
        $sheet2->setCellValue(chr(65 + $i) . '1', $headers[$i]);
        $sheet2->getStyle(chr(65 + $i) . '1')->getFont()->setBold(true);
    }
    
    $row = 2;
    foreach ($transactions as $trans) {
        $sheet2->setCellValue('A' . $row, date('d/m/Y', strtotime($trans['transaction_date'])));
        $sheet2->setCellValue('B' . $row, $trans['transaction_type']);
        $sheet2->setCellValue('C' . $row, $trans['description']);
        $sheet2->setCellValue('D' . $row, $trans['category']);
        $sheet2->setCellValue('E' . $row, number_format($trans['amount'], 2));
        $sheet2->setCellValue('F' . $row, $trans['is_verified'] ? 'Oui' : 'Non');
        $row++;
    }
    
    foreach (range('A', 'F') as $col) {
        $sheet2->getColumnDimension($col)->setAutoSize(true);
    }
    
    $filename = 'rapport_finance_' . date('Y-m-d_His') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

die('Type d\'export non reconnu');
