# Gestion des Désignations Financières - Mise à jour

## 📋 Nouvelle Structure

Le module de gestion des désignations financières a été enrichi avec un système de tarification complet:

### Colonnes ajoutées à la table `financial_designations`:
- **price_ttc** (DECIMAL 12,2): Prix TTC de la prestation
- **ccis_part** (DECIMAL 10,2): Part CCIS HT fixe

## 🚀 Installation

### 1. Mise à jour de la base de données

Si votre base de données existe déjà, exécutez la migration:

```bash
# Via phpMyAdmin:
# 1. Allez à la base de données "bdd_gestioninterne"
# 2. Ouvrez l'onglet SQL
# 3. Copiez-collez le contenu du fichier: config/migrations/add_designation_prices.sql
# 4. Exécutez

# Ou en ligne de commande MySQL:
mysql -u user -p bdd_gestioninterne < config/migrations/add_designation_prices.sql
```

### 2. Accéder au module

1. Connectez-vous avec un compte Finance Manager ou Finance
2. Allez dans **Gestion des Désignations** (nouvelle entrée dans la sidebar)
3. Créez ou modifiez des désignations avec les prix

## 📊 Tableau de Gestion

Le tableau affiche:
- **Désignation**: Code et nom
- **Prix TTC (€)**: Prix de la prestation fixe
- **Nombre de transactions**: Comptage automatique
- **Part CCIS HT (€)**: Part CCIS fixe
- **Total CCIS HT (€)**: Total calculé
- **Actions**: Éditer / Supprimer

### Calculs:
```
Total CCIS HT = Part CCIS HT (€) × Nombre de transactions réalisées
Total Global = Somme de tous les Total CCIS HT
```

## 📝 Exemple de données

Voici un exemple basé sur votre tableau fourni:

| Désignation | Code | Prix TTC | Part CCIS HT | Nombre transactions |
|---|---|---|---|---|
| Demande d'un nom commercial | NAM001 | 210.00 | 70.00 | 6 |
| Renseignement sur le registre | REG001 | 180.00 | 30.00 | 11 |
| Marque : Droit de dépôt (1 classe) | MAR001 | 2880.00 | 960.00 | 1 |

## 🔧 Utilisation

### Créer une désignation avec prix:
1. Remplissez le formulaire avec:
   - Code (ex: ACC001)
   - Nom (ex: Demande d'un nom commercial)
   - Type (Compte, Produit, Service, Investissement, Autre)
   - Prix TTC
   - Part CCIS HT
2. Cliquez sur "✓ Créer"

### Modifier une désignation:
1. Cliquez sur l'icône ✏️ dans le tableau
2. Modifiez les champs
3. Cliquez sur "✓ Modifier"

### Voir le Total Global:
Le total global CCIS HT est automatiquement calculé en bas du tableau.

## 🔗 Intégration avec les Tableaux

Les désignations avec prix peuvent être utilisées dans:
- **Tableaux Financiers**: Saisie des transactions
- **OMPIC Statistiques**: Calcul des indicateurs
- **Exports Excel**: Génération de rapports

## 💾 Base de données

### Table: financial_designations
```sql
id INT PRIMARY KEY AUTO_INCREMENT
code VARCHAR(50) NOT NULL UNIQUE
name VARCHAR(150) NOT NULL
type ENUM('Compte', 'Produit', 'Service', 'Investissement', 'Autre')
description TEXT
price_ttc DECIMAL(12, 2) DEFAULT 0          -- NOUVEAU
ccis_part DECIMAL(10, 2) DEFAULT 0          -- NOUVEAU
parent_id INT (hierarchy support)
is_active BOOLEAN DEFAULT TRUE
created_at TIMESTAMP
updated_at TIMESTAMP
```

## 📌 Notes

- Les prix sont **fixes** par désignation
- Les transactions réalisées sont **comptabilisées automatiquement**
- Les montants sont en **euros (€)**
- Les prix peuvent être modifiés à tout moment
- La suppression d'une désignation est bloquée si elle a des transactions

## 🎯 Sidebar Navigation

Nouvelle structure du menu Finance:
```
💰 Finance
├── 📊 Finance Dashboard
├── 📋 Tableaux Financiers
├── 🏷️ Gestion des Désignations  ⬅️ NOUVEAU
├── 📊 Statistiques OMPIC
└── 🎯 KPIs
```

## 📞 Support

Pour toute question ou problème:
- Consultez la documentation CONFIGURATION.md
- Vérifiez les permissions utilisateur (Finance Manager/Finance)
- Assurez-vous que la migration SQL a été exécutée
