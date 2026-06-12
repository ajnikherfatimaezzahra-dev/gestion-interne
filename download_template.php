<?php
/**
 * Générateur de template Excel pour import d'employés
 */
require_once __DIR__ . '/../config/database.php';

try {
    require_once __DIR__ . '/../vendor/autoload.php';
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Headers
    $sheet->setCellValue('A1', 'Prénom*');
    $sheet->setCellValue('B1', 'Nom*');
    $sheet->setCellValue('C1', 'Email*');
    $sheet->setCellValue('D1', 'Téléphone');
    $sheet->setCellValue('E1', 'Adresse');
    $sheet->setCellValue('F1', 'Ville');
    $sheet->setCellValue('G1', 'Code Postal');
    $sheet->setCellValue('H1', 'Pays');
    $sheet->setCellValue('I1', 'Date de naissance');
    $sheet->setCellValue('J1', 'Désignation ID');
    $sheet->setCellValue('K1', 'Date d\'embauche');
    $sheet->setCellValue('L1', 'Type d\'emploi');
    $sheet->setCellValue('M1', 'Salaire');
    
    // Style headers
    $headerStyle = [
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1a6b3f']],
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']]
    ];
    for ($col = 'A'; $col <= 'M'; $col++) {
        $sheet->getStyle($col . '1')->applyFromArray($headerStyle);
    }
    
    // Example row
    $sheet->setCellValue('A2', 'Jean');
    $sheet->setCellValue('B2', 'Dupont');
    $sheet->setCellValue('C2', 'jean.dupont@email.com');
    $sheet->setCellValue('D2', '+33612345678');
    $sheet->setCellValue('E2', '123 Rue de la Paix');
    $sheet->setCellValue('F2', 'Paris');
    $sheet->setCellValue('G2', '75000');
    $sheet->setCellValue('H2', 'France');
    $sheet->setCellValue('I2', '1985-05-15');
    $sheet->setCellValue('J2', '1');
    $sheet->setCellValue('K2', '2024-01-15');
    $sheet->setCellValue('L2', 'CDI');
    $sheet->setCellValue('M2', '2500');
    
    // Auto-fit columns
    foreach (range('A', 'M') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    // Output
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="template_employes_import.xlsx"');
    
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
    
} catch (Exception $e) {
    die('Erreur: ' . $e->getMessage() . '<br>Assurez-vous que les dépendances sont installées via: composer install');
}
