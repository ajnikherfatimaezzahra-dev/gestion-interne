<?php
require_once __DIR__ . '/../../config/database.php';

$migrations = [
    "ALTER TABLE financial_table_templates ADD COLUMN created_by INT NULL AFTER description",
    "ALTER TABLE financial_table_columns ADD COLUMN data_type ENUM('text', 'number', 'currency', 'percentage', 'date') DEFAULT 'text' AFTER column_name",
    "ALTER TABLE financial_table_columns ADD COLUMN sort_order INT DEFAULT 0 AFTER is_required",
    "UPDATE financial_table_columns SET data_type = CASE WHEN column_type IN ('number', 'currency', 'percentage', 'date') THEN column_type ELSE 'text' END WHERE data_type IS NULL OR data_type = ''",
    "ALTER TABLE financial_table_data ADD COLUMN row_label VARCHAR(255) NULL AFTER designation_id",
    "ALTER TABLE financial_table_data ADD COLUMN data_values JSON NULL AFTER row_label",
    "ALTER TABLE financial_table_data ADD COLUMN site_name VARCHAR(100) NULL AFTER year",
    "ALTER TABLE financial_table_data ADD COLUMN created_by INT NULL AFTER site_name",
];

foreach ($migrations as $sql) {
    try {
        $pdo->exec($sql);
        echo "OK: $sql\n";
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), 'Duplicate column')) {
            echo "SKIP (exists): $sql\n";
        } else {
            echo "WARN: {$e->getMessage()}\n";
        }
    }
}

try {
    $pdo->exec("ALTER TABLE financial_table_data ADD UNIQUE KEY unique_table_row (template_id, row_label, month, year)");
    echo "OK: unique key added\n";
} catch (PDOException $e) {
    echo "SKIP unique key: {$e->getMessage()}\n";
}

echo "Migration terminée.\n";
