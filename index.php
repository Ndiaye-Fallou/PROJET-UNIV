<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/resources.php';

$user = require_login();
require_db();

$TITLES = [
    'dashboard'    => ['Tableau de bord', 'Vue d’ensemble de l’établissement'],
    'etudiants'    => ['Étudiants', 'Gestion des dossiers étudiants'],
    'enseignants'  => ['Enseignants', 'Corps enseignant et affectations'],
    'cours'        => ['Cours & Modules', 'Catalogue des unités d’enseignement'],
    'inscriptions' => ['Inscriptions', 'Inscriptions aux modules par semestre'],
    'notes'        => ['Notes & Moyennes', 'Évaluations et suivi des résultats'],
    'emploi'       => ['Emploi du temps', 'Planification des séances et salles'],
    'departements' => ['Départements', 'Structures académiques'],
    'utilisateurs' => ['Utilisateurs', 'Comptes et droits d’accès'],
    'journal'      => ['Journal d’activité', 'Historique des opérations'],
    'profil'       => ['Mon profil', 'Mes informations personnelles'],
];
$ROLES = [
    'dashboard'    => ['admin', 'enseignant', 'etudiant'],
    'etudiants'    => ['admin', 'enseignant'],
    'enseignants'  => ['admin'],
    'cours'        => ['admin', 'enseignant', 'etudiant'],
    'inscriptions' => ['admin', 'enseignant', 'etudiant'],
    'notes'        => ['admin', 'enseignant', 'etudiant'],
    'emploi'       => ['admin', 'enseignant', 'etudiant'],
    'departements' => ['admin'],
    'utilisateurs' => ['admin'],
    'journal'      => ['admin'],
    'profil'       => ['admin', 'enseignant', 'etudiant'],
];

$page = (string) ($_GET['page'] ?? 'dashboard');
if (!array_key_exists($page, $TITLES)) {
    $page = 'dashboard';
}
require_role($ROLES[$page]);

$page_key = $page;
$page_title = $TITLES[$page][0];
$page_subtitle = $TITLES[$page][1];

require_once __DIR__ . '/includes/layout_top.php';
require_once __DIR__ . '/pages/' . $page . '.php';
require_once __DIR__ . '/includes/layout_bottom.php';
