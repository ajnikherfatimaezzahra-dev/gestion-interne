-- Migration: Ajouter les colonnes de prix aux désignations financières
-- Date: 2026-06-12
-- Description: Ajoute les colonnes price_ttc, ccis_part et nombre_transactions à la table financial_designations

ALTER TABLE financial_designations 
ADD COLUMN IF NOT EXISTS price_ttc DECIMAL(12, 2) DEFAULT 0 AFTER description;

ALTER TABLE financial_designations 
ADD COLUMN IF NOT EXISTS ccis_part DECIMAL(10, 2) DEFAULT 0 AFTER price_ttc;

ALTER TABLE financial_designations 
ADD COLUMN IF NOT EXISTS nombre_transactions INT DEFAULT 0 AFTER ccis_part;

-- Vérification
SELECT 'Migration completed successfully' as status;
SELECT COUNT(*) as total_designations FROM financial_designations;

