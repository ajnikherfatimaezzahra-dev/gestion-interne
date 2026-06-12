-- Migration: aligner les tables financières avec schema.sql
-- Date: 2026-06-12

-- financial_table_templates
ALTER TABLE financial_table_templates
    ADD COLUMN IF NOT EXISTS created_by INT NULL AFTER description;

-- financial_table_columns
ALTER TABLE financial_table_columns
    ADD COLUMN IF NOT EXISTS data_type ENUM('text', 'number', 'currency', 'percentage', 'date') DEFAULT 'text' AFTER column_name;

ALTER TABLE financial_table_columns
    ADD COLUMN IF NOT EXISTS sort_order INT DEFAULT 0 AFTER is_required;

UPDATE financial_table_columns
SET data_type = CASE
    WHEN column_type IN ('number', 'currency', 'percentage', 'date') THEN column_type
    ELSE 'text'
END
WHERE data_type IS NULL OR data_type = 'text';

-- financial_table_data
ALTER TABLE financial_table_data
    ADD COLUMN IF NOT EXISTS row_label VARCHAR(255) NULL AFTER designation_id;

ALTER TABLE financial_table_data
    ADD COLUMN IF NOT EXISTS data_values JSON NULL AFTER row_label;

ALTER TABLE financial_table_data
    ADD COLUMN IF NOT EXISTS site_name VARCHAR(100) NULL AFTER year;

ALTER TABLE financial_table_data
    ADD COLUMN IF NOT EXISTS created_by INT NULL AFTER site_name;
