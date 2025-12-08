<?php
// config.php

// Charge config.dist.php puis surcharge avec config.local.php (ignoré par git).
$configDefaults = [
    'redirect_file'        => __DIR__ . '/redirect.txt',
    'users_file'           => __DIR__ . '/users.json',
    'initial_redirect_url' => '',
    'response_code'        => 302,
    'initial_admin'        => [
        'username'      => 'admin',
        'password_hash' => '',
    ],
    'session_key'          => 'flatredirect_admin_user',
];

$config = $configDefaults;

$distPath = __DIR__ . '/config.dist.php';
if (file_exists($distPath)) {
    $distConfig = require $distPath;
    if (is_array($distConfig)) {
        $config = array_replace_recursive($config, $distConfig);
    }
}

$localPath = __DIR__ . '/config.local.php';
if (file_exists($localPath)) {
    $localConfig = require $localPath;
    if (is_array($localConfig)) {
        $config = array_replace_recursive($config, $localConfig);
    }
}

define('REDIRECT_FILE', $config['redirect_file']);
define('USERS_FILE', $config['users_file']);
define('INITIAL_REDIRECT_URL', $config['initial_redirect_url']);
define('INITIAL_ADMIN_USERNAME', $config['initial_admin']['username']);
define('INITIAL_ADMIN_PASSWORD_HASH', $config['initial_admin']['password_hash']);
define('SESSION_KEY', $config['session_key']);
define('RESPONSE_CODE', $config['response_code']);

/**
 * Crée redirect.txt avec l'URL initiale si manquant.
 */
function ensure_redirect_file_exists(): void
{
    if (file_exists(REDIRECT_FILE) || INITIAL_REDIRECT_URL === '') {
        return;
    }

    file_put_contents(REDIRECT_FILE, INITIAL_REDIRECT_URL . PHP_EOL);
}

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
    if (file_exists(USERS_FILE) || INITIAL_ADMIN_USERNAME === '' || INITIAL_ADMIN_PASSWORD_HASH === '') {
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
