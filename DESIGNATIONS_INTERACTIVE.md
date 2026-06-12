# Gestion des Désignations - Mise à jour Interactive

## 📋 Modifications appliquées

### Comportement de la table

**Colonnes read-only (lecture seule):**
- ✅ **Désignation**: Code et nom (non modifiables)
- ✅ **Prix TTC (€)**: Prix fixe (non modifiable)
- ✅ **Part CCIS HT (€)**: Montant CCIS fixe (non modifiable)

**Colonnes éditables:**
- ✅ **Nombre de transactions réalisées**: Champ saisissable avec éditition en temps réel
- Fond vert clair pour identifier le champ éditable
- Validation: minumum 0

### Calculs automatiques

**Total CCIS HT (par ligne):**
```
Total CCIS HT = Nombre de transactions réalisées × Part CCIS HT
```
- Calcul instantané lors de la modification
- Fond orange clair pour visualiser les totaux
- Mise à jour live (sans rafraîchissement page)

**Total Global (dernière ligne):**
```
Total Global = Σ(Total CCIS HT pour chaque désignation)
```
- Somme automatique de tous les totaux CCIS HT
- Mise à jour en temps réel
- Ligne avec bordures fortes pour le mettre en évidence

### Fonctionnalités

1. **Édition directe en ligne**
   - Double-clic ou clic sur le champ gris-vert
   - La valeur est sauvegardée automatiquement onchange
   - Indicateur "✓ Enregistré" confirmant la sauvegarde

2. **Sauvegarde AJAX**
   - POST en arrière-plan
   - Pas de rechargement de page
   - Indicateur visuel de succès/erreur
   - Message d'erreur en cas de problème réseau

3. **Persistance des données**
   - Stockage en base de données via column `nombre_transactions`
   - Récupération automatique au chargement
   - Tous les calculs basés sur cette valeur

4. **Responsive**
   - La table s'adapte à la largeur de l'écran
   - Nombres alignés à droite pour meilleure lisibilité
   - Espaces lisibles entre les colonnes

## 🗄️ Structure de base de données

### Nouvelle colonne ajoutée

```sql
ALTER TABLE financial_designations 
ADD COLUMN nombre_transactions INT DEFAULT 0;
```

- **Type**: INT
- **Valeur par défaut**: 0
- **Accepte NULL**: Non (force à 0)
- **Position**: Après `ccis_part`

### Migration

Fichier: `config/migrations/add_designation_prices.sql`
- Ajoute automatiquement la colonne si elle n'existe pas
- Idempotente (peut être exécutée plusieurs fois)

## 🎨 Design et UX

### Couleurs et styles

| Élément | Couleur | Raison |
|---------|---------|--------|
| En-tête | Vert foncé (#1a6b3f) | Cohérence avec theme |
| Champ éditable | Vert clair (#e8f5e9) | Indication "modifiable" |
| Bordure input | Vert (#4caf50) | Focus visuel |
| Totaux | Orange clair (#fff3e0) | Mise en évidence résultats |
| Total Global | Gris (#f5f5f5) | Distinction finale |

### Indicateurs

- ✓ Enregistré: Message de confirmation (vert)
- ✗ Erreur: Message d'erreur (rouge)
- Fade in/out après 1.5s en cas de succès

## 🚀 Installation

### 1. Mise à jour du schéma

Exécutez le setup.php ou la migration:
```sql
mysql -u user -p bdd_gestioninterne < config/migrations/add_designation_prices.sql
```

### 2. Vérification

Vérifiez que la colonne existe:
```sql
DESCRIBE financial_designations;
```

Vous devriez voir la colonne `nombre_transactions`.

## 💻 Accès

1. Connectez-vous avec un compte **Finance Manager** ou **Finance**
2. Allez à **Gestion des Désignations** dans la sidebar
3. Le tableau interactif s'affiche automatiquement

## 📝 Exemple d'utilisation

```
1. Page s'affiche avec les désignations et nombre de transactions existants
2. Cliquez sur le champ de nombre (fond vert)
3. Entrez un nouveau nombre (ex: 5)
4. Appuyez sur Enter ou quittez le champ
5. Message "✓ Enregistré" confirme la sauvegarde
6. Le Total CCIS HT se recalcule instantanément
7. Le Total Global se met à jour
```

## 🔒 Permissions

- Seuls les rôles **Finance Manager** et **Finance** peuvent accéder
- Modification du nombre de transactions uniquement
- Les prices et CCIS sont protégés (read-only)

## ⚙️ Détails techniques

### Variables JavaScript

```javascript
// Récupère toutes les lignes du tableau
const rows = document.querySelectorAll('#designations-table tr:not(.total-row)');

// Pour chaque ligne:
- nombreTransactions: valeur du input
- ccisPart: montant CCIS (text content)
- totalCcis = nombreTransactions * ccisPart

// Total global = somme de tous les totalCcis
```

### API Endpoint

**POST** `finance/designations.php`

```json
{
  "action": "update_transactions",
  "id": 1,
  "nombre_transactions": 5
}
```

**Response (success):**
```json
{
  "success": true,
  "message": "Mise à jour réussie",
  "nombre_transactions": 5
}
```

**Response (error):**
```json
{
  "success": false,
  "message": "ID invalide"
}
```

## 📊 Avantages

✅ Calcul automatique sans rechargement  
✅ Interface intuitive et claire  
✅ Données persistées en base  
✅ Feedback visuel instantané  
✅ Pas d'erreur de calcul manuel  
✅ Accessible à tous les rôles Finance  
✅ Design cohérent avec le système  

## 🔄 Compatibilité

- PHP 7.4+
- MySQL 5.7+
- Navigateurs modernes avec JavaScript
- Responsive sur mobile (limité)

## 📞 Support

Pour toute question:
- Consultez DESIGNATIONS_UPDATE.md
- Vérifiez les permissions utilisateur
- Assurez-vous que la migration SQL a été exécutée
- Vérifiez la console JavaScript pour les erreurs
