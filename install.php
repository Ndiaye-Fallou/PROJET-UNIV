<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

global $CONFIG;
$dbCfg = $CONFIG['db'];
$message = '';
$error = '';
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton de sécurité invalide.';
    } else {
        $dbCfg = [
            'host'    => trim((string) ($_POST['host'] ?? '127.0.0.1')),
            'port'    => (int) ($_POST['port'] ?? 3306),
            'name'    => preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($_POST['name'] ?? 'univ_manager')),
            'user'    => trim((string) ($_POST['user'] ?? 'root')),
            'pass'    => (string) ($_POST['pass'] ?? ''),
            'charset' => 'utf8mb4',
        ];

        if ($dbCfg['name'] === '') {
            $error = 'Le nom de la base de données est invalide.';
        } else {
            try {
                $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $dbCfg['host'], $dbCfg['port']);
                $pdo = new PDO($dsn, $dbCfg['user'], $dbCfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbCfg['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `{$dbCfg['name']}`");

                $runSql = function (string $file) use ($pdo): void {
                    $sql = file_get_contents(__DIR__ . '/database/' . $file);
                    if ($sql === false) throw new RuntimeException('Fichier introuvable : ' . $file);
                    // Le schéma et le jeu de données utilisent ';' uniquement comme séparateur d'instructions.
                    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [] as $statement) {
                        $statement = trim($statement);
                        if ($statement === '' || str_starts_with($statement, '--')) continue;
                        $pdo->exec($statement);
                    }
                };

                $runSql('schema.sql');
                if (!empty($_POST['seed'])) {
                    $runSql('seed.sql');
                }

                // Mise à jour de config/config.php avec les paramètres saisis.
                $CONFIG['db'] = $dbCfg;
                $configCode = "<?php\n"
                    . "declare(strict_types=1);\n\n"
                    . "/** Configuration générée par install.php */\n"
                    . "return " . var_export($CONFIG, true) . ";\n";
                @file_put_contents(__DIR__ . '/config/config.php', $configCode);

                $message = !empty($_POST['seed'])
                    ? 'Base installée avec le schéma et les données de démonstration.'
                    : 'Schéma de la base installé avec succès.';
                $done = true;
                log_activity('Installation', 'Initialisation de la base de données');
            } catch (Throwable $e) {
                $error = 'Erreur : ' . $e->getMessage();
            }
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Installation — <?= e($CONFIG['app']['name']) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%234f46e5'/%3E%3Ctext x='16' y='23' font-family='Arial' font-size='20' font-weight='bold' fill='white' text-anchor='middle'%3EU%3C/text%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body class="login-page">
  <div class="login-card install-card">
    <div class="login-top">
      <div class="brand-mark">U</div>
      <h1>Installation de <?= e($CONFIG['app']['name']) ?></h1>
      <p>Configuration de la base MySQL / MariaDB</p>
    </div>
    <div class="login-form">
      <?php if ($error): ?><div class="login-error"><?= e($error) ?></div><?php endif; ?>
      <?php if ($done): ?>
        <div style="padding:14px 16px;border-radius:10px;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;margin-bottom:18px">
          <strong>Installation terminée !</strong><br><?= e($message) ?>
        </div>
        <a class="btn btn-primary" style="width:100%" href="<?= e(url('login.php')) ?>">Accéder à la connexion</a>
      <?php else: ?>
        <p style="margin:0 0 18px;color:var(--muted);font-size:13px">
          Renseignez les identifiants MySQL puis lancez la création des tables.
          La base <code><?= e($dbCfg['name']) ?></code> sera créée si elle n'existe pas.
        </p>
        <form method="post" action="<?= e(url('install.php')) ?>">
          <?= csrf_field() ?>
          <div class="form-grid">
            <div class="form-field"><label>Hôte</label><input class="input" name="host" value="<?= e($dbCfg['host']) ?>" required></div>
            <div class="form-field"><label>Port</label><input class="input" type="number" name="port" value="<?= e((string) $dbCfg['port']) ?>" required></div>
            <div class="form-field"><label>Nom de la base</label><input class="input" name="name" value="<?= e($dbCfg['name']) ?>" required></div>
            <div class="form-field"><label>Utilisateur</label><input class="input" name="user" value="<?= e($dbCfg['user']) ?>" required></div>
            <div class="form-field full"><label>Mot de passe MySQL</label><input class="input" type="password" name="pass" value="<?= e($dbCfg['pass']) ?>" placeholder="Laisser vide pour XAMPP par défaut"></div>
            <div class="form-field full">
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                <input type="checkbox" name="seed" value="1" checked> Charger les données de démonstration (recommandé)
              </label>
            </div>
          </div>
          <button class="btn btn-primary" type="submit" style="width:100%;margin-top:18px;padding:11px">Installer la base de données</button>
        </form>
        <p style="margin:16px 0 0;font-size:12px;color:var(--muted);text-align:center">
          Comptes créés si données de démo : <code>admin@univ.fr</code> / <code>Admin123!</code>
        </p>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
