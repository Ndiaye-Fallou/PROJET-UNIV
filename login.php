<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect('index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton de sécurité invalide. Rechargez la page.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        try {
            [$ok, $message] = attempt_login($email, $password);
            if ($ok) {
                flash($message, 'success');
                redirect('index.php');
            }
            $error = $message;
        } catch (Throwable $e) {
            $error = 'Base de données indisponible. Lancez l’installation : <a href="' . e(url('install.php')) . '">install.php</a>';
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion — <?= e($CONFIG['app']['name']) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%234f46e5'/%3E%3Ctext x='16' y='23' font-family='Arial' font-size='20' font-weight='bold' fill='white' text-anchor='middle'%3EU%3C/text%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-top">
      <div class="brand-mark">U</div>
      <h1><?= e($CONFIG['app']['name']) ?></h1>
      <p><?= e($CONFIG['app']['university']) ?></p>
    </div>
    <div class="login-form">
      <h2 style="margin:0 0 4px;font-size:17px">Connexion à votre espace</h2>
      <p style="margin:0 0 20px;font-size:12.5px;color:var(--muted)">Identifiez-vous pour accéder à la gestion universitaire.</p>

      <?php if ($error): ?><div class="login-error"><?= $error ?></div><?php endif; ?>

      <form method="post" action="<?= e(url('login.php')) ?>">
        <?= csrf_field() ?>
        <div class="form-field">
          <label for="email">Adresse email</label>
          <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="prenom@univ.fr" required autofocus>
        </div>
        <div class="form-field">
          <label for="mot_de_passe">Mot de passe</label>
          <input class="input" type="password" id="mot_de_passe" name="mot_de_passe" placeholder="••••••••" required>
        </div>
        <button class="btn btn-primary" type="submit" style="width:100%;margin-top:6px;padding:11px">Se connecter</button>
      </form>

      <div class="demo-accounts">
        <strong>Comptes de démonstration</strong>
        <table>
          <tr><td>Administrateur</td><td><code>admin@univ.fr</code> / <code>Admin123!</code></td></tr>
          <tr><td>Enseignant</td><td><code>prof@univ.fr</code> / <code>Prof123!</code></td></tr>
          <tr><td>Étudiant</td><td><code>etudiant@univ.fr</code> / <code>Etud123!</code></td></tr>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
