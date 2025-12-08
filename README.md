# FlatRedirect

Petit outil PHP pour faire pointer un domaine vers une URL cible, avec une mini interface d’admin.

## Prérequis
- PHP 8+ avec l’extension `session`.
- Serveur web qui respecte `.htaccess` (ou équivalent) pour forcer le HTTPS si besoin.

## Installation / config
1) Copier le dossier sur l’hébergement.
2) Dupliquer `admin/config.dist.php` en `admin/config.local.php` (ce dernier est ignoré par git) et renseigner au minimum :
   - `initial_redirect_url` : URL cible initiale.
   - `initial_admin.username` et `initial_admin.password_hash` : compte admin créé si `users.json` est absent.
     - Générer le hash : `php -r "echo password_hash('monmotdepasse', PASSWORD_DEFAULT), PHP_EOL;"`
   - (optionnel) `response_code` : `302` par défaut, `301` si vous voulez une redirection permanente.
3) Vérifier les droits d’écriture sur `admin/redirect.txt` et `admin/users.json` (l’interface admin écrit dedans).
4) Au premier lancement, si `redirect.txt` est absent, il sera créé avec `initial_redirect_url`. Si `users.json` est absent et que le hash est défini, le compte admin sera créé.

## Utilisation
- Interface : aller sur `/admin/`, se connecter, saisir la nouvelle URL et enregistrer. Les utilisateurs admin peuvent gérer les comptes.
- Manuel : éditer directement `admin/redirect.txt` pour changer l’URL (une seule ligne).

## Structure
- `.htaccess` : force le HTTPS.
- `index.php` : redirige vers l’URL configurée (code HTTP configurable).
- `admin/` : interface PHP + CSS, fichiers runtime `redirect.txt` et `users.json` (ignorés par git), exemples `*.example`, config `config.dist.php` / `config.local.php`.

## Notes
- Si `initial_admin.password_hash` est vide, aucun compte par défaut ne sera créé : créez `users.json` manuellement ou définissez le hash dans `config.local.php`.
- La redirection est envoyée en 302 par défaut. Passez à 301 via `response_code` si la cible est définitive.
