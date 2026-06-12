# Module Financier - Guide d'Utilisation

## 📊 Aperçu

Le module financier offre une suite complète d'outils pour la gestion financière avec :
- Tableaux financiers personnalisables
- Gestion des désignations (comptes, produits, services)
- Statistiques OMPIC automatisées
- Indicateurs de performance (KPI)
- Dashboard financier complet
- Export en PDF/Excel

## 🎯 Accès au Module

Le module se trouve dans le menu Finance avec les sections suivantes :

### 1. **Dashboard Financier** (`dashboard.php`)
Page d'accueil du module avec :
- Statistiques principales (CA, Dépenses, Marge)
- Graphiques d'évolution mensuelle
- Dépenses par catégorie
- Statut des KPI
- Dernières transactions
- Filtrage par mois/année

**Utilisation :**
- Sélectionnez un mois et année pour voir les données
- Les graphiques se mettent à jour automatiquement
- Cliquez sur les liens rapides pour accéder aux autres sections

### 2. **Gestion des Tableaux** (`tableaux.php`)
Créez et gérez vos tableaux financiers personnalisés

**Fonctionnalités :**
- ✓ Créer un nouveau tableau avec colonnes personnalisées
- ✓ Modifier la structure du tableau
- ✓ Saisir des données manuellement
- ✓ Types de colonnes : Texte, Nombre, Devise, Pourcentage, Date

**Étapes :**
1. Cliquez sur "Créer un tableau"
2. Remplissez le nom et la description
3. Ajoutez les colonnes nécessaires
4. Validez pour créer le tableau
5. Saisissez les données dans la section "Saisie de données"

**Exemple :**
```
Bilan Mensuel
├─ Colonne 1: "Désignation" (Texte)
├─ Colonne 2: "Montant" (Devise)
├─ Colonne 3: "Pourcentage" (Pourcentage)
└─ Colonne 4: "Date" (Date)
```

### 3. **Désignations Financières** (`designations.php`)
Gérez les comptes, produits, services et investissements

**Types disponibles :**
- 🏦 **Comptes** : Comptes courants, comptes d'épargne, etc.
- 📦 **Produits** : Produits vendus
- 🔧 **Services** : Services facturés
- 📈 **Investissements** : Investissements réalisés
- 📝 **Autre** : Autres catégories

**Utilisation :**
1. Remplissez le code (unique, ex: ACC001)
2. Donnez un nom explicite
3. Sélectionnez le type
4. Optionnel : liez à une désignation parent
5. Validez pour créer

**Code recommandé :**
```
ACC001 - Compte principal
PRD001 - Produit A
SRV001 - Service de consulting
```

### 4. **Statistiques OMPIC** (`ompic.php`)
Suivez les indicateurs OMPIC par site

**Indicateurs automatiques :**
- Chiffre d'affaires (somme des revenus)
- Dépenses totales
- Marge brute % (CA - Dépenses) / CA

**Utilisation :**
1. **Calcul automatique :**
   - Sélectionnez mois/année/site
   - Cliquez "Calculer"
   - Les indicateurs sont automatiquement calculés à partir des tableaux

2. **Entrée manuelle :**
   - Ajoutez une statistique manuelle pour un site spécifique
   - Indiquez l'indicateur, la valeur et l'unité

**Unités disponibles :**
- EUR (€)
- % (Pourcentage)
- Nombre
- Ratio
- Autre

### 5. **Indicateurs KPI** (`kpi.php`)
Suivez vos objectifs et performances

**Statuts KPI :**
- ✓ **Atteint** : Réalisation >= Objectif
- 📈 **Dépassé** : Réalisation > 100%
- ⏳ **En attente** : 80-99% de réalisation
- ✗ **Non atteint** : < 80% de réalisation

**Utilisation :**
1. Créez un KPI avec nom et description
2. Définissez l'objectif et la formule
3. Entrez la valeur actuelle
4. Le statut se calcule automatiquement

**Exemples de KPI :**
- Chiffre d'affaires mensuel
- ROI (Return on Investment)
- Marge brute %
- Réduction des coûts
- Croissance YoY

**Types de KPI :**
- EUR (€)
- % (Pourcentage)
- Nombre
- Ratio
- Autre

### 6. **Exports** (`export_finance.php`)
Exportez vos données en Excel

**Accès :** Depuis les pages respectives
- Export tableau : Dashboard → Tableaux → Exporter
- Export OMPIC : OMPIC → Exporter
- Export KPI : KPI → Exporter
- Export rapport : Dashboard → Exporter rapport

**Format :** Excel (.xlsx)

## 📈 Workflow Typique

### Mois 1 : Configuration
1. Créer les désignations (comptes, produits, services)
2. Créer les tableaux financiers personnalisés
3. Configurer les KPI mensuels

### Mois 2+ : Utilisation
1. Remplissez les tableaux avec les données mensuelles
2. Lancez le calcul OMPIC automatique
3. Consultez le dashboard
4. Suivez les KPI vs objectifs
5. Exportez les rapports

## 💡 Conseils d'Utilisation

### Colonnes personnalisables
```
Types de données :
- Texte : Descriptions, noms
- Nombre : Quantités, comptes
- Devise : Montants en EUR
- Pourcentage : Taux, marges
- Date : Dates de transaction
```

### Calculs OMPIC
```
Les calculs automatiques cherchent dans les données des tableaux :
- "Revenu" → Chiffre d'affaires
- "Dépense" → Dépenses totales
- Marge = (CA - Dépenses) / CA * 100
```

### Suivi KPI
```
Statut automatique basé sur :
- 100%+ = Atteint/Dépassé
- 80-99% = En attente
- <80% = Non atteint
```

## 🔒 Permissions

Seuls les utilisateurs avec les rôles suivants peuvent accéder au module :
- ✓ **Finance Manager** - Accès complet
- ✓ **Finance** - Accès complet
- ✗ Autres rôles - Accès refusé

## ⚙️ Configuration Requise

- PHP 7.4+
- MySQL/MariaDB
- phpoffice/phpspreadsheet (pour exports)
- Chart.js (inclus via CDN)

## 🆘 Dépannage

### Les exports ne fonctionnent pas
```
Erreur : "Les dépendances ne sont pas installées"
Solution : 
cd "c:\xampp\htdocs\gestion interne"
composer install
```

### Les calculs OMPIC sont vides
```
Vérifiez que :
1. Vous avez créé des tableaux avec données
2. Les données contiennent "Revenu" ou "Dépense"
3. Le mois/année correspond aux données
```

### Les graphiques ne s'affichent pas
```
Vérifiez que :
1. Vous avez des statistiques OMPIC pour le mois
2. JavaScript est activé dans le navigateur
3. Connexion Internet pour Chart.js (CDN)
```

## 📝 Champs Requis

### Tableau
- Nom ✓
- Au moins une colonne ✓

### Désignation
- Code ✓
- Nom ✓
- Type ✓

### OMPIC
- Site ✓
- Indicateur ✓
- Valeur ✓

### KPI
- Nom ✓
- Objectif (recommandé)
- Valeur actuelle (recommandé)

## 🚀 Prochaines Étapes

Après l'installation, vous pouvez :
1. Consulter le dashboard pour voir l'état actuel
2. Créer les désignations pour votre entreprise
3. Créer les tableaux financiers personnalisés
4. Saisir les données mensuelles
5. Suivre les KPI et objectifs
6. Générer des rapports

---

**Dernière mise à jour:** 2026-06-12
**Module:** Financier (Étape 8)
**Version:** 1.0
