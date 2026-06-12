# Configuration des dépendances

## Installation via Composer

Pour que les fonctionnalités d'export Excel/PDF fonctionnent, vous devez installer les dépendances PHP.

### Étapes:

1. **Vérifiez que Composer est installé**
   ```bash
   composer --version
   ```
   Si Composer n'est pas installé, téléchargez-le depuis: https://getcomposer.org/

2. **Installez les dépendances du projet**
   ```bash
   cd "c:\xampp\htdocs\gestion interne"
   composer install
   ```

3. **Vérifiez que le dossier `vendor` a été créé**
   ```bash
   ls vendor
   ```

## Dépendances requises

- **phpoffice/phpspreadsheet** (^1.29): Pour la génération de fichiers Excel et PDF

## Fichiers de configuration

- `composer.json`: Définit les dépendances du projet
- `composer.lock`: Verrouille les versions des dépendances (généré automatiquement)

## Troubleshooting

Si vous rencontrez des erreurs:

1. Supprimez le dossier `vendor` et le fichier `composer.lock`
   ```bash
   rmdir vendor /s /q
   del composer.lock
   ```

2. Réinstallez les dépendances
   ```bash
   composer install
   ```

3. Assurez-vous que votre version PHP est >= 7.2
   ```bash
   php --version
   ```

## Utilisation

Une fois installé, les fonctionnalités suivantes seront disponibles:
- ✓ Import d'employés depuis Excel
- ✓ Export d'employés en Excel
- ✓ Export de congés en Excel
- ✓ Export de salaires en Excel
- ✓ Export en PDF
