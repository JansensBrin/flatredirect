<?php
// admin/index.php

require __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ensure_redirect_file_exists();

$redirectFile = REDIRECT_FILE;
$message = null;
$error = null;

$host         = $_SERVER['HTTP_HOST'] ?? 'Host';
$currentUser  = current_user();
$currentRole  = current_user_role();
$isLoggedIn   = is_logged_in();


// Tentative de login
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Identifiant et mot de passe sont obligatoires.";
    } elseif (verify_credentials($username, $password)) {
        $_SESSION[SESSION_KEY] = $username;
        header('Location: /admin/');
        exit;
    } else {
        $error = "Identifiant ou mot de passe incorrect.";
    }
}


// Déconnexion
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: /admin/');
    exit;
}

// Mise à jour de l'URL
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    require_login();

    $newUrl = trim($_POST['redirect_url'] ?? '');

    if (empty($newUrl)) {
        $error = "L'URL ne peut pas être vide.";
    } elseif (!filter_var($newUrl, FILTER_VALIDATE_URL)) {
        $error = "L'URL n'est pas valide.";
    } else {
        if (file_put_contents($redirectFile, $newUrl . PHP_EOL) === false) {
            $error = "Impossible d'écrire dans le fichier de configuration.";
        } else {
            $message = "URL de redirection mise à jour avec succès.";
        }
    }
}

// Ajout d'un utilisateur (admin uniquement)
if (isset($_POST['action']) && $_POST['action'] === 'add_user') {
    require_admin();

    $newUsername = trim($_POST['new_username'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $newPassword2 = $_POST['new_password_confirm'] ?? '';
    $newRole = $_POST['new_role'] ?? 'user';

    if ($newUsername === '' || $newPassword === '' || $newPassword2 === '') {
        $error = "Tous les champs utilisateur sont obligatoires.";
    } elseif ($newPassword !== $newPassword2) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (!in_array($newRole, ['admin', 'user'], true)) {
        $error = "Rôle invalide.";
    } else {
        $users = load_users();

        if (isset($users[$newUsername])) {
            $error = "Un utilisateur avec cet identifiant existe déjà.";
        } else {
            $users[$newUsername] = [
                'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                'role'     => $newRole,
            ];

            if (save_users($users)) {
                $message = "Utilisateur « {$newUsername} » créé avec succès.";
            } else {
                $error = "Impossible de sauvegarder les utilisateurs.";
            }
        }
    }
}

// Suppression d'un utilisateur (admin uniquement)
if (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
    require_admin();

    $deleteUsername = $_POST['delete_username'] ?? '';

    $users = load_users();

    if (!isset($users[$deleteUsername])) {
        $error = "Utilisateur introuvable.";
    } elseif ($deleteUsername === $currentUser) {
        $error = "Vous ne pouvez pas supprimer votre propre compte.";
    } else {
        unset($users[$deleteUsername]);

        if (empty($users)) {
            $error = "Impossible de supprimer le dernier utilisateur restant.";
        } elseif (save_users($users)) {
            $message = "Utilisateur « {$deleteUsername} » supprimé.";
        } else {
            $error = "Impossible de sauvegarder les utilisateurs.";
        }
    }
}

// Lecture de l'URL actuelle
$currentUrl = '(non configurée)';

if (file_exists($redirectFile)) {
    $currentUrl = trim(file_get_contents($redirectFile));
}

// Utilisateurs pour affichage si admin
$usersForDisplay = [];
if ($isLoggedIn && $currentRole === 'admin') {
    $usersForDisplay = load_users();
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion de la redirection – <?= htmlspecialchars($host, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/admin/styles.css"> 
</head>
<body>

<div class="card">
    <h1 class="page-title">
    	<span class="page-title-main">Redirection</span>
    	<span class="page-title-host"><?= htmlspecialchars($host, ENT_QUOTES, 'UTF-8') ?></span>
	</h1>
	<p class="page-subtitle">
	    Modifier l’URL vers laquelle ce domaine redirige.
	</p>

    <?php if ($message): ?>
        <div class="message success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (!$isLoggedIn): ?>

        <form method="post">
		    <div class="field">
		        <label for="username">Identifiant</label>
		        <input type="text" name="username" id="username" required autocomplete="username">
		    </div>
		    <div class="field">
		        <label for="password">Mot de passe</label>
		        <input type="password" name="password" id="password" required autocomplete="current-password">
		    </div>
		    <button class="btn-primary" type="submit" name="action" value="login">Se connecter</button>
		</form>


    <?php else: ?>

        <div class="top-bar">
		    <div>
		        <strong>Connecté</strong>
		        <?php if ($currentUser): ?>
		            <span style="font-size:0.9rem; color:#555;">
		                (<?= htmlspecialchars($currentUser, ENT_QUOTES, 'UTF-8') ?> – rôle : <?= htmlspecialchars($currentRole ?? 'user', ENT_QUOTES, 'UTF-8') ?>)
		            </span>
		        <?php endif; ?>
		    </div>
		    <div><a class="logout" href="?logout=1">Se déconnecter</a></div>
		</div>

        <p><strong>URL actuelle :</strong><br>
            <code><?= htmlspecialchars($currentUrl, ENT_QUOTES, 'UTF-8') ?></code>
        </p>

        <form method="post">
            <div class="field">
                <label for="redirect_url">Nouvelle URL de redirection</label>
                <input type="text" name="redirect_url" id="redirect_url"
                       value="<?= htmlspecialchars($currentUrl, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <button class="btn-primary" type="submit" name="action" value="update">Enregistrer</button>
        </form>

		<?php if ($currentRole === 'admin'): ?>
		    <hr style="margin:25px 0;">

		    <h2>Gestion des comptes</h2>

		    <h3>Utilisateurs existants</h3>
		    <ul>
		        <?php foreach ($usersForDisplay as $username => $data): ?>
		            <li>
		                <strong><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></strong>
		                (rôle : <?= htmlspecialchars($data['role'], ENT_QUOTES, 'UTF-8') ?>)
		                <?php if ($username !== $currentUser): ?>
		                    <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer cet utilisateur ?');">
		                        <input type="hidden" name="delete_username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
		                        <button class="btn-secondary" type="submit" name="action" value="delete_user">Supprimer</button>
		                    </form>
		                <?php else: ?>
		                    <em>(vous)</em>
		                <?php endif; ?>
		            </li>
		        <?php endforeach; ?>
		    </ul>

		    <h3>Ajouter un utilisateur</h3>
		    <form method="post">
		        <div class="field">
		            <label for="new_username">Identifiant</label>
		            <input type="text" name="new_username" id="new_username" required>
		        </div>
		        <div class="field">
		            <label for="new_password">Mot de passe</label>
		            <input type="password" name="new_password" id="new_password" required>
		        </div>
		        <div class="field">
		            <label for="new_password_confirm">Confirmation du mot de passe</label>
		            <input type="password" name="new_password_confirm" id="new_password_confirm" required>
		        </div>
		        <div class="field">
		            <label for="new_role">Rôle</label>
		            <select name="new_role" id="new_role">
		                <option value="user">Utilisateur</option>
		                <option value="admin">Administrateur</option>
		            </select>
		        </div>
		        <button class="btn-primary" type="submit" name="action" value="add_user">Créer l’utilisateur</button>
		    </form>
		<?php endif; ?>
    <?php endif; ?>

</div>

</body>
</html>
