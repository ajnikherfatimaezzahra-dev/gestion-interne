-- Schéma SQL pour la base de données bdd_gestioninterne
-- Création de la base de données
CREATE DATABASE IF NOT EXISTS bdd_gestioninterne CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bdd_gestioninterne;

-- Table des rôles
CREATE TABLE IF NOT EXISTS roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des postes/désignations
CREATE TABLE IF NOT EXISTS designations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    department VARCHAR(100),
    salary_range_min DECIMAL(10, 2),
    salary_range_max DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des employés
CREATE TABLE IF NOT EXISTS employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    date_of_birth DATE,
    designation_id INT,
    hire_date DATE NOT NULL,
    employment_type ENUM('CDI', 'CDD', 'Stagiaire', 'Freelance') DEFAULT 'CDI',
    salary DECIMAL(10, 2),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (designation_id) REFERENCES designations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des demandes de congés
CREATE TABLE IF NOT EXISTS leave_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    leave_type ENUM('Vacances', 'Maladie', 'Congé sans solde', 'Congé maternité', 'Congé paternité', 'Autre') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    number_of_days INT,
    reason TEXT,
    status ENUM('En attente', 'Approuvé', 'Rejeté') DEFAULT 'En attente',
    approver_id INT,
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    FOREIGN KEY (approver_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des salaires
CREATE TABLE IF NOT EXISTS salaries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    base_salary DECIMAL(10, 2) NOT NULL,
    allowances DECIMAL(10, 2) DEFAULT 0,
    deductions DECIMAL(10, 2) DEFAULT 0,
    net_salary DECIMAL(10, 2),
    payment_date DATE NOT NULL,
    payment_method ENUM('Virement bancaire', 'Chèque', 'Espèces') DEFAULT 'Virement bancaire',
    month INT NOT NULL,
    year INT NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    UNIQUE KEY unique_salary (employee_id, month, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des offres d'emploi
CREATE TABLE IF NOT EXISTS job_offers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    designation_id INT,
    department VARCHAR(100),
    location VARCHAR(150),
    salary_min DECIMAL(10, 2),
    salary_max DECIMAL(10, 2),
    employment_type ENUM('CDI', 'CDD', 'Stage', 'Freelance') DEFAULT 'CDI',
    experience_required INT COMMENT 'Années d\'expérience requises',
    education_level VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    posted_date DATE NOT NULL,
    deadline DATE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (designation_id) REFERENCES designations(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des candidats
CREATE TABLE IF NOT EXISTS candidates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    job_offer_id INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    postal_code VARCHAR(20),
    country VARCHAR(100),
    cv_file VARCHAR(255),
    cover_letter TEXT,
    education VARCHAR(255),
    experience INT COMMENT 'Années d\'expérience',
    skills TEXT,
    application_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('En attente', 'Présélectionné', 'Entretien', 'Offre faite', 'Rejeté', 'Embauché') DEFAULT 'En attente',
    interview_date DATETIME,
    interview_notes TEXT,
    rating INT COMMENT 'Note de 1 à 5',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (job_offer_id) REFERENCES job_offers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des tables financières (Transactions financières)
CREATE TABLE IF NOT EXISTS financial_tables (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_type ENUM('Revenu', 'Dépense', 'Investissement', 'Emprunt', 'Remboursement') NOT NULL,
    description TEXT NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    currency VARCHAR(10) DEFAULT 'EUR',
    payment_method ENUM('Virement', 'Chèque', 'Espèces', 'Carte', 'Autre') DEFAULT 'Virement',
    category VARCHAR(100),
    beneficiary VARCHAR(150),
    reference VARCHAR(100),
    invoice_number VARCHAR(100),
    notes TEXT,
    transaction_date DATE NOT NULL,
    recorded_by INT,
    is_verified BOOLEAN DEFAULT FALSE,
    verified_by INT,
    verified_date DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index pour améliorer les performances
CREATE INDEX idx_users_role ON users(role_id);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_employees_user ON employees(user_id);
CREATE INDEX idx_employees_designation ON employees(designation_id);
CREATE INDEX idx_leave_requests_employee ON leave_requests(employee_id);
CREATE INDEX idx_leave_requests_status ON leave_requests(status);
CREATE INDEX idx_leave_requests_dates ON leave_requests(start_date, end_date);
CREATE INDEX idx_salaries_employee ON salaries(employee_id);
CREATE INDEX idx_salaries_month_year ON salaries(year, month);
CREATE INDEX idx_job_offers_active ON job_offers(is_active);
CREATE INDEX idx_candidates_job_offer ON candidates(job_offer_id);
CREATE INDEX idx_candidates_status ON candidates(status);
CREATE INDEX idx_financial_type ON financial_tables(transaction_type);
CREATE INDEX idx_financial_date ON financial_tables(transaction_date);

-- Table des désignations financières
CREATE TABLE IF NOT EXISTS financial_designations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    type ENUM('Compte', 'Produit', 'Service', 'Investissement', 'Autre') NOT NULL,
    description TEXT,
    price_ttc DECIMAL(12, 2) DEFAULT 0,
    ccis_part DECIMAL(10, 2) DEFAULT 0,
    nombre_transactions INT DEFAULT 0,
    parent_id INT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES financial_designations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des modèles de tableaux financiers
CREATE TABLE IF NOT EXISTS financial_table_templates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des colonnes de tableaux (personnalisables)
CREATE TABLE IF NOT EXISTS financial_table_columns (
    id INT PRIMARY KEY AUTO_INCREMENT,
    template_id INT NOT NULL,
    column_name VARCHAR(100) NOT NULL,
    data_type ENUM('text', 'number', 'currency', 'percentage', 'date') DEFAULT 'text',
    is_required BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (template_id) REFERENCES financial_table_templates(id) ON DELETE CASCADE,
    UNIQUE KEY unique_column_per_template (template_id, column_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des données de tableaux financiers
CREATE TABLE IF NOT EXISTS financial_table_data (
    id INT PRIMARY KEY AUTO_INCREMENT,
    template_id INT NOT NULL,
    designation_id INT,
    row_label VARCHAR(255),
    data_values JSON NOT NULL,
    month INT,
    year INT,
    site_name VARCHAR(100),
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (template_id) REFERENCES financial_table_templates(id) ON DELETE CASCADE,
    FOREIGN KEY (designation_id) REFERENCES financial_designations(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des indicateurs KPI
CREATE TABLE IF NOT EXISTS financial_kpis (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    formula TEXT COMMENT 'Formule de calcul',
    unit ENUM('EUR', '%', 'Nombre', 'Ratio', 'Autre') DEFAULT 'EUR',
    target_value DECIMAL(12, 2),
    current_value DECIMAL(12, 2),
    month INT,
    year INT,
    status ENUM('En attente', 'Atteint', 'Dépassé', 'Non atteint') DEFAULT 'En attente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des statistiques OMPIC
CREATE TABLE IF NOT EXISTS ompic_statistics (
    id INT PRIMARY KEY AUTO_INCREMENT,
    site_name VARCHAR(100) NOT NULL,
    indicator_name VARCHAR(150) NOT NULL,
    value DECIMAL(12, 2),
    unit VARCHAR(50),
    month INT,
    year INT,
    calculation_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_ompic (site_name, indicator_name, month, year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index supplémentaires
CREATE INDEX idx_financial_table_templates_active ON financial_table_templates(is_active);
CREATE INDEX idx_financial_table_data_template ON financial_table_data(template_id);
CREATE INDEX idx_financial_table_data_date ON financial_table_data(year, month);
CREATE INDEX idx_financial_designations_active ON financial_designations(is_active);
CREATE INDEX idx_financial_designations_type ON financial_designations(type);
CREATE INDEX idx_financial_kpis_date ON financial_kpis(year, month);
CREATE INDEX idx_ompic_statistics_site ON ompic_statistics(site_name);
CREATE INDEX idx_ompic_statistics_date ON ompic_statistics(year, month);

-- Insertion des rôles par défaut
INSERT INTO roles (name, description) VALUES
('Admin', 'Administrateur système'),
('RH Manager', 'Gestionnaire Ressources Humaines'),
('Finance Manager', 'Gestionnaire Financier'),
('Employé', 'Employé standard'),
('Manager', 'Chef de département')
ON DUPLICATE KEY UPDATE name=name;
