<?php
declare(strict_types=1);

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('UNIVSESSION');
    session_start();
}

function current_user(): ?array
{
    if (empty($_SESSION['user']['id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        try {
            $stmt = db()->prepare(
                'SELECT id, nom, prenom, email, role, etudiant_id, enseignant_id, actif, dernier_login
                 FROM utilisateurs WHERE id = ? LIMIT 1'
            );
            $stmt->execute([$_SESSION['user']['id']]);
            $found = $stmt->fetch();
            $user = ($found && (int) $found['actif'] === 1) ? $found : null;
            if ($user === null) {
                unset($_SESSION['user']);
            }
        } catch (Throwable) {
            return null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (is_api_request()) {
            json_response(['ok' => false, 'error' => 'Authentification requise.'], 401);
        }
        redirect('login.php');
    }
    return $user;
}

function require_role(array $roles, ?string $error = null): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        if (is_api_request()) {
            json_response(['ok' => false, 'error' => $error ?? 'Accès refusé pour votre rôle.'], 403);
        }
        http_response_code(403);
        echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Accès refusé</title>'
            . '<body style="font-family:system-ui;padding:3rem;text-align:center">'
            . '<h1>403 — Accès refusé</h1><p>Vous n\'avez pas les droits pour consulter cette page.</p>'
            . '<a href="' . e(url('index.php')) . '">Retour au tableau de bord</a></body></html>';
        exit;
    }
    return $user;
}

/** Tente une connexion avec limitation simple des tentatives. */
function attempt_login(string $email, string $password): array
{
    if (empty($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = ['count' => 0, 'since' => time()];
    }
    if (time() - $_SESSION['login_attempts']['since'] > 900) {
        $_SESSION['login_attempts'] = ['count' => 0, 'since' => time()];
    }
    if ($_SESSION['login_attempts']['count'] >= 6) {
        return [false, 'Trop de tentatives. Réessayez dans quelques minutes.'];
    }

    $stmt = db()->prepare('SELECT * FROM utilisateurs WHERE email = ? LIMIT 1');
    $stmt->execute([mb_strtolower(trim($email))]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['mot_de_passe']) || (int) $user['actif'] !== 1) {
        $_SESSION['login_attempts']['count']++;
        return [false, 'Email ou mot de passe incorrect.'];
    }

    $_SESSION['login_attempts'] = ['count' => 0, 'since' => time()];
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int) $user['id']];

    $update = db()->prepare('UPDATE utilisateurs SET dernier_login = NOW() WHERE id = ?');
    $update->execute([$user['id']]);
    log_activity('Connexion', 'Connexion à l\'application');

    return [true, 'Bienvenue ' . $user['prenom'] . ' !'];
}

function logout_user(): void
{
    log_activity('Déconnexion', 'Déconnexion de l\'application');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
