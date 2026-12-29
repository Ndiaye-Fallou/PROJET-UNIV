<?php
declare(strict_types=1);

$currentUser = require_login();
require_db();
$pageKey = $page_key ?? 'dashboard';
$pageTitle = $page_title ?? 'Tableau de bord';
$pageSubtitle = $page_subtitle ?? '';
$csrfToken = csrf_token();
$flashes = get_flashes();

$navGroups = [
    'Principal' => [
        ['dashboard',    'Tableau de bord', 'grid',       ['admin', 'enseignant', 'etudiant']],
        ['etudiants',    'Étudiants',       'users',      ['admin', 'enseignant']],
        ['enseignants',  'Enseignants',     'user-check', ['admin']],
        ['cours',        'Cours & Modules', 'book',       ['admin', 'enseignant', 'etudiant']],
        ['inscriptions', 'Inscriptions',    'clipboard',  ['admin', 'enseignant', 'etudiant']],
    ],
    'Suivi académique' => [
        ['notes',        'Notes & Moyennes','chart',      ['admin', 'enseignant', 'etudiant']],
        ['emploi',       'Emploi du temps', 'calendar',   ['admin', 'enseignant', 'etudiant']],
        ['departements', 'Départements',    'building',   ['admin']],
    ],
    'Administration' => [
        ['utilisateurs', 'Utilisateurs',    'shield',     ['admin']],
        ['journal',      'Journal d\'activité', 'history',['admin']],
    ],
];

$icons = [
    'grid'       => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    'users'      => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'user-check' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>',
    'book'       => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
    'clipboard'  => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 14h6M9 10h6"/>',
    'chart'      => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
    'calendar'   => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'building'   => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M8 10h.01M16 10h.01M12 10h.01M8 14h.01M16 14h.01M12 14h.01"/>',
    'shield'     => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    'history'    => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
    'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>',
];
$iconSvg = fn(string $key, string $class = 'icon') =>
    '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ($icons[$key] ?? '') . '</svg>';

$roleLabels = ['admin' => 'Administrateur', 'enseignant' => 'Enseignant', 'etudiant' => 'Étudiant'];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <title><?= e($pageTitle) ?> — <?= e($CONFIG['app']['name']) ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%234f46e5'/%3E%3Ctext x='16' y='23' font-family='Arial' font-size='20' font-weight='bold' fill='white' text-anchor='middle'%3EU%3C/text%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<div class="app-shell">
  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="brand-mark">U</div>
      <div>
        <div class="brand-name"><?= e($CONFIG['app']['name']) ?></div>
        <div class="brand-sub">Gestion universitaire</div>
      </div>
      <button class="sidebar-close" id="sidebarClose" aria-label="Fermer le menu">&times;</button>
    </div>

    <nav class="sidebar-nav">
      <?php foreach ($navGroups as $group => $items):
        $visible = array_filter($items, fn($i) => in_array($currentUser['role'], $i[3], true));
        if (!$visible) continue; ?>
        <div class="nav-group-label"><?= e($group) ?></div>
        <?php foreach ($visible as [$key, $label, $icon]): ?>
          <a href="<?= e(url('index.php?page=' . $key)) ?>"
             class="nav-link <?= $pageKey === $key ? 'active' : '' ?>">
            <?= $iconSvg($icon) ?>
            <span><?= e($label) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
      <a href="<?= e(url('index.php?page=profil')) ?>" class="sidebar-user">
        <span class="avatar avatar-<?= e(avatar_color($currentUser['prenom'] . $currentUser['nom'])) ?>">
          <?= e(initials($currentUser['prenom'], $currentUser['nom'])) ?>
        </span>
        <span class="sidebar-user-info">
          <strong><?= e($currentUser['prenom'] . ' ' . $currentUser['nom']) ?></strong>
          <small><?= e($roleLabels[$currentUser['role']] ?? $currentUser['role']) ?></small>
        </span>
      </a>
      <a href="<?= e(url('logout.php')) ?>" class="sidebar-logout" title="Se déconnecter">
        <?= $iconSvg('user') ?><span>Déconnexion</span>
      </a>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <!-- Contenu principal -->
  <div class="main-wrap">
    <header class="topbar">
      <div class="topbar-left">
        <button class="icon-btn mobile-menu" id="mobileMenu" aria-label="Ouvrir le menu">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>
        <div>
          <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
          <?php if ($pageSubtitle): ?><p class="topbar-subtitle"><?= e($pageSubtitle) ?></p><?php endif; ?>
        </div>
      </div>
      <div class="topbar-right">
        <span class="year-pill">Année <?= e(current_school_year()) ?></span>
        <span class="topbar-date"><?= e(format_french_date()) ?></span>
        <a href="<?= e(url('index.php?page=profil')) ?>" class="avatar avatar-<?= e(avatar_color($currentUser['prenom'] . $currentUser['nom'])) ?> avatar-btn" title="Mon profil">
          <?= e(initials($currentUser['prenom'], $currentUser['nom'])) ?>
        </a>
      </div>
    </header>

    <main class="content">
      <div id="flashStack" class="flash-stack">
        <?php foreach ($flashes as $f): ?>
          <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
      </div>
