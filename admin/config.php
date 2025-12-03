<?php
// config.php

// Fichier où sont stockés les utilisateurs
const USERS_FILE = __DIR__ . '/users.json';

// Admin initial, utilisé uniquement si users.json n'existe pas encore
const INITIAL_ADMIN_USERNAME = 'admin';

// Génère le hash avec : php -r "echo password_hash('TonMotDePasseIci', PASSWORD_DEFAULT) . PHP_EOL;"
const INITIAL_ADMIN_PASSWORD_HASH = 'TO_REPLACE_WITH_HASH';

const SESSION_KEY = 'flatredirect_admin_user';

/**
 * Charge les utilisateurs depuis users.json
 * Retourne un tableau associatif [username => ['password' => hash, 'role' => 'admin'|'user']]
 */
function load_users(): array
{
    if (!file_exists(USERS_FILE)) {
        create_default_admin();
    }

    $json = file_get_contents(USERS_FILE);
    if ($json === false || trim($json) === '') {
        create_default_admin();
        $json = file_get_contents(USERS_FILE);
    }

    $data = json_decode($json, true);
    if (!is_array($data)) {
        create_default_admin();
        $data = json_decode(file_get_contents(USERS_FILE), true);
    }

    return $data;
}

/**
 * Sauvegarde les utilisateurs dans users.json
 */
function save_users(array $users): bool
{
    $json = json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(USERS_FILE, $json . PHP_EOL) !== false;
}

/**
 * Crée un admin par défaut si le fichier n'existe pas
 */
function create_default_admin(): void
{
    if (file_exists(USERS_FILE)) {
        return;
    }

    $users = [
        INITIAL_ADMIN_USERNAME => [
            'password' => INITIAL_ADMIN_PASSWORD_HASH,
            'role'     => 'admin',
        ],
    ];

    save_users($users);
}

/**
 * Retourne le login de l'utilisateur connecté, ou null
 */
function current_user(): ?string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    return $_SESSION[SESSION_KEY] ?? null;
}

/**
 * Indique si quelqu'un est connecté
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Retourne le rôle de l'utilisateur connecté, ou null
 */
function current_user_role(): ?string
{
    $username = current_user();
    if ($username === null) {
        return null;
    }

    $users = load_users();
    return $users[$username]['role'] ?? null;
}

/**
 * Vérifie identifiant + mot de passe
 */
function verify_credentials(string $username, string $password): bool
{
    $users = load_users();

    if (!isset($users[$username])) {
        return false;
    }

    return password_verify($password, $users[$username]['password']);
}

/**
 * Force la connexion, sinon redirige vers /admin/
 */
function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: /admin/');
        exit;
    }
}

/**
 * Vérifie que l'utilisateur courant est admin, sinon 403
 */
function require_admin(): void
{
    require_login();

    if (current_user_role() !== 'admin') {
        http_response_code(403);
        echo "Accès refusé (réservé aux administrateurs).";
        exit;
    }
}
