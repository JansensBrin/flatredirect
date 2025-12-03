# FlatRedirect

Petit outil PHP très simple pour faire pointer un domaine vers une URL cible via une interface d’admin.

## Prérequis
- PHP 8+ avec l’extension `session`.
- Un serveur web capable de lire `.htaccess` (Apache) ou équivalent pour forcer le HTTPS si besoin.

## Installation
1) Copier le dossier sur votre hébergement.
2) Vérifier les droits d’écriture sur `admin/redirect.txt` et `admin/users.json` (l’interface écrit dedans).
3) Ajuster le HTTPS via `.htaccess` si nécessaire.

## Utilisation
- **Définir la redirection** : allez sur `/admin/`, connectez‑vous, renseignez la nouvelle URL et enregistrez.
- **Fichier manuel** : vous pouvez aussi éditer directement `admin/redirect.txt` et y mettre l’URL cible (une seule ligne).
- **Comptes** : l’admin peut ajouter/supprimer des utilisateurs depuis `/admin/`.

## Comptes par défaut
- Avant le premier lancement, définissez le mot de passe initial de l’admin dans `admin/config.php` (`INITIAL_ADMIN_PASSWORD_HASH`). Sans cette valeur, aucun compte par défaut ne sera créé.
- Pour générer le hash :
  ```bash
  php -r "echo password_hash('monmotdepasse', PASSWORD_DEFAULT), PHP_EOL;"
  ```
  puis mettez-le dans `admin/config.php` (constante `INITIAL_ADMIN_PASSWORD_HASH`), ou créez manuellement `admin/users.json` avec ce hash.

## Structure rapide
- `.htaccess` : redirection HTTPS.
- `index.php` : redirection vers l’URL configurée.
- `admin/` : interface de gestion (PHP + CSS), fichier `redirect.txt`, comptes `users.json`.

## Notes
- La redirection est envoyée en 302 (temporaire). Passez à 301 dans `index.php` si la cible devient définitive.
