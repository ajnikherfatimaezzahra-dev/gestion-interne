# 📊 Module Financier - Guide de Configuration

## ✅ Checklist d'Installation

### Étape 1 : Base de Données
- [x] Tables créées dans `config/schema.sql` :
  - `financial_designations`
  - `financial_table_templates`
  - `financial_table_columns`
  - `financial_table_data`
  - `financial_kpis`
  - `ompic_statistics`

**Action :** Exécutez le schéma SQL
```sql
mysql -u root -p bdd_gestioninterne < config/schema.sql
```

### Étape 2 : Fichiers PHP
- [x] `finance/dashboard.php` - Dashboard complet avec graphiques
- [x] `finance/tableaux.php` - Gestion des tableaux personnalisables
- [x] `finance/designations.php` - Gestion des désignations
- [x] `finance/ompic.php` - Statistiques OMPIC
- [x] `finance/kpi.php` - Indicateurs de performance
- [x] `finance/export_finance.php` - Export PDF/Excel
- [x] `finance/README.md` - Guide d'utilisation

### Étape 3 : Dépendances PHP
```bash
cd "c:\xampp\htdocs\gestion interne"
composer install
```

**Packages installés :**
- `phpoffice/phpspreadsheet` - Export Excel/PDF

### Étape 4 : Vérification des Permissions
- [x] Rôles existants : `Finance Manager`, `Finance`
- [x] Autorisations appliquées dans tous les fichiers

## 📋 Structure du Module

```
finance/
├── dashboard.php          # Dashboard principal
├── tableaux.php           # CRUD des tableaux
├── designations.php       # Gestion des désignations
├── ompic.php             # Statistiques OMPIC
├── kpi.php               # Indicateurs KPI
├── export_finance.php    # Exports PDF/Excel
└── README.md             # Guide d'utilisation
```

## 🗄️ Structure de la Base de Données

### financial_designations
```sql
id, code (unique), name, type, description, parent_id, is_active, created_at, updated_at
Types: Compte, Produit, Service, Investissement, Autre
```

### financial_table_templates
```sql
id, name, description, is_active, created_by, created_at, updated_at
```

### financial_table_columns
```sql
id, template_id, column_name, data_type, is_required, sort_order, created_at
Types: text, number, currency, percentage, date
```

### financial_table_data
```sql
id, template_id, designation_id, row_label, data_values (JSON), month, year, site_name, created_by, created_at, updated_at
```

### financial_kpis
```sql
id, name, description, formula, unit, target_value, current_value, month, year, status, created_at, updated_at
Statuts: En attente, Atteint, Dépassé, Non atteint
```

### ompic_statistics
```sql
id, site_name, indicator_name, value, unit, month, year, calculation_date, notes, created_at, updated_at
```

## 🔧 Configuration Initiale

### 1. Créer les Désignations de Base
Connectez-vous avec un utilisateur `Finance Manager` et rendez-vous sur :
`/finance/designations.php`

**Suggérées :**
- ACC001 - Compte courant
- ACC002 - Compte d'épargne
- PRD001 - Produits vente
- SRV001 - Prestations services
- INV001 - Investissements

### 2. Créer les Tableaux Financiers
Rendez-vous sur : `/finance/tableaux.php`

**Exemples :**
1. **Bilan Mensuel**
   - Désignation (Texte)
   - Chiffre d'affaires (Devise)
   - Dépenses (Devise)
   - Marge (Pourcentage)

2. **Recettes par Produit**
   - Produit (Texte)
   - Janvier (Devise)
   - Février (Devise)
   - Mars (Devise)

3. **Budget vs Réel**
   - Catégorie (Texte)
   - Budget (Devise)
   - Réalisé (Devise)
   - Variance (Devise)

### 3. Configurer les KPI
Rendez-vous sur : `/finance/kpi.php`

**KPI Recommandés :**
1. Chiffre d'affaires mensuel
   - Unité: EUR
   - Objectif: [votre objectif]
   
2. Réduction des coûts %
   - Unité: %
   - Objectif: [%]
   
3. ROI
   - Unité: %
   - Objectif: [%]
   
4. Croissance YoY
   - Unité: %
   - Objectif: [%]

## 📊 Utilisation Quotidienne

### Matin
1. Consultez le dashboard : `/finance/dashboard.php`
2. Vérifiez les KPI du mois

### Durant la Journée
3. Saisissez les données dans les tableaux : `/finance/tableaux.php`
4. Vérifiez les transactions : `/finance/dashboard.php` → Transactions récentes

### Fin de Mois
5. Lancez le calcul OMPIC : `/finance/ompic.php` → Calculer
6. Actualisez les KPI : `/finance/kpi.php`
7. Exportez le rapport : `/finance/export_finance.php?type=rapport`

## 📈 Cas d'Utilisation

### Cas 1 : Suivi du Chiffre d'Affaires
```
1. Créer tableau "CA Mensuel"
2. Colonnes: Date, Produit (Texte), Montant (Devise)
3. Saisir les ventes journalières
4. Le calcul OMPIC somme automatiquement
5. Le KPI suit l'objectif
```

### Cas 2 : Analyse des Dépenses
```
1. Créer tableau "Dépenses par Catégorie"
2. Colonnes: Catégorie, Montant, Pourcentage
3. Saisir les dépenses
4. Consulter le graphique "Dépenses par Catégorie"
5. Identifier les domaines à optimiser
```

### Cas 3 : Suivi Multi-Site
```
1. Saisir données par site dans les tableaux
2. Utiliser le champ "Site" dans OMPIC
3. Filtrer par site dans : `/finance/ompic.php`
4. Comparer les performances par site
```

## 🔐 Sécurité

- [x] Authentification requise
- [x] Rôles contrôlés (Finance Manager, Finance)
- [x] Validation des entrées
- [x] Échappement des caractères spéciaux
- [x] Transactions sécurisées

## 🚨 Erreurs Courantes

### Erreur 1 : "Dépendances non installées"
```
Cause: PhpSpreadsheet non installé
Solution: 
cd c:\xampp\htdocs\gestion interne
composer install
```

### Erreur 2 : "Tableau non trouvé"
```
Cause: Template_id incorrect
Solution: Vérifiez que le tableau existe dans /finance/tableaux.php
```

### Erreur 3 : "Accès refusé"
```
Cause: Utilisateur sans rôle Finance Manager/Finance
Solution: Vérifiez le rôle de l'utilisateur dans la table users
```

## 📞 Support

Pour toute question :
1. Consultez le README.md du module
2. Vérifiez les logs de la base de données
3. Validez les permissions utilisateur

## 🎓 Ressources

- [Chart.js Documentation](https://www.chartjs.org/)
- [PhpSpreadsheet Documentation](https://phpspreadsheet.readthedocs.io/)
- [MySQL Documentation](https://dev.mysql.com/doc/)

---

**Module:** Financier  
**Version:** 1.0  
**Date:** 2026-06-12  
**Statut:** ✅ Complet et fonctionnel
