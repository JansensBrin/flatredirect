<?php
// index.php

require __DIR__ . '/admin/config.php';

ensure_redirect_file_exists();

$redirectFile = REDIRECT_FILE;

// 302 = redirection temporaire (aucune indexation robots)
// 301 = redirection qui sera indexée par les robots
$responseCode = defined('RESPONSE_CODE') ? RESPONSE_CODE : 302;

if (!file_exists($redirectFile)) {
    http_response_code(500);
    echo "Fichier de configuration manquant.";
    exit;
}

$url = trim(file_get_contents($redirectFile));

if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
    http_response_code(500);
    echo "URL de redirection invalide.";
    exit;
}

header('Location: ' . $url, true, $responseCode);
exit;
