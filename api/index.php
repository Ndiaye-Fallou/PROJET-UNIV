<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/resources.php';

$user = require_login();
$pdo = require_db();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$resource = preg_replace('/[^a-z_]/', '', (string) ($_GET['r'] ?? ''));
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

$rawBody = file_get_contents('php://input') ?: '';
$body = json_decode($rawBody, true);
if (!is_array($body)) {
    $body = [];
}

// Protection CSRF sur toutes les opérations modifiantes.
if ($method !== 'GET' && !verify_csrf($body['csrf_token'] ?? null)) {
    json_response(['ok' => false, 'error' => 'Jeton de sécurité invalide ou expiré. Rechargez la page.'], 403);
}

if (!can_read($resource, $user)) {
    json_response(['ok' => false, 'error' => 'Accès refusé.'], 403);
}

if ($method === 'GET') {
    handle_get($resource, $id, $user);
}
if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
    if ($resource === 'profil') {
        handle_profile_save($user, $body);
    }
    handle_save($resource, $id, $user, $body, $method === 'POST');
}
if ($method === 'DELETE') {
    handle_delete($resource, $id, $user);
}
json_response(['ok' => false, 'error' => 'Méthode non autorisée.'], 405);

/* ==========================================================================
   Lecture
   ========================================================================== */
function handle_get(string $resource, ?int $id, array $user): void
{
    if ($resource === 'stats') {
        json_response(['ok' => true, 'data' => dashboard_stats($user)]);
    }
    if ($resource === 'options') {
        json_response(['ok' => true, 'data' => dropdown_options($user)]);
    }
    if ($resource === 'journal') {
        $stmt = db()->query(
            'SELECT j.*, CONCAT_WS(" ", u.prenom, u.nom) AS utilisateur_nom
             FROM journal_activites j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id
             ORDER BY j.created_at DESC LIMIT 15'
        );
        json_response(['ok' => true, 'data' => $stmt->fetchAll()]);
    }
    if ($resource === 'profil') {
        json_response(['ok' => true, 'data' => profile_data($user)]);
    }

    $specs = resource_specs();
    if (!isset($specs[$resource])) {
        json_response(['ok' => false, 'error' => 'Ressource inconnue.'], 404);
    }
    $spec = $specs[$resource];
    [$scopeSql, $scopeParams] = scope_for($resource, $user);

    $params = [];
    $where = [];
    if ($scopeSql !== '') {
        $where[] = '(' . ltrim($scopeSql, ' AND ') . ')';
        array_push($params, ...$scopeParams);
    }

    if ($id !== null) {
        $where[] = $spec['alias'] . '.id = ?';
        $params[] = $id;
        $sql = "SELECT {$spec['select']} {$spec['from']} WHERE " . implode(' AND ', $where) . ' LIMIT 1';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        if (!$row) {
            json_response(['ok' => false, 'error' => 'Enregistrement introuvable.'], 404);
        }
        json_response(['ok' => true, 'data' => cast_row($resource, $row)]);
    }

    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '' && !empty($spec['search'])) {
        $or = [];
        foreach ($spec['search'] as $col) {
            $or[] = "$col LIKE ?";
            $params[] = '%' . $q . '%';
        }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
    foreach ($spec['filters'] as $col) {
        $key = substr($col, strpos($col, '.') + 1);
        $val = $_GET[$key] ?? '';
        if ($val !== '' && is_scalar($val)) {
            $where[] = "$col = ?";
            $params[] = (string) $val;
        }
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = db()->prepare('SELECT COUNT(*) ' . $spec['from'] . ' ' . $whereSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sortable = [];
    foreach ($spec['sortable'] as $col) {
        $key = str_contains($col, '.') ? substr($col, strpos($col, '.') + 1) : $col;
        $sortable[$key] = $col;
    }
    $sortKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($_GET['sort'] ?? ''));
    $dir = strtoupper((string) ($_GET['dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
    $order = isset($sortable[$sortKey]) ? $sortable[$sortKey] . ' ' . $dir : $spec['default_sort'];

    $perPage = max(5, min(100, (int) ($_GET['per_page'] ?? 10)));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT {$spec['select']} {$spec['from']} $whereSql ORDER BY $order LIMIT $perPage OFFSET $offset";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = array_map(fn($r) => cast_row($resource, $r), $stmt->fetchAll());

    json_response([
        'ok'   => true,
        'data' => $rows,
        'meta' => [
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ],
    ]);
}

/* ==========================================================================
   Création / modification
   ========================================================================== */
function handle_save(string $resource, ?int $id, array $user, array $body, bool $create): void
{
    $specs = resource_specs();
    if (!isset($specs[$resource])) {
        json_response(['ok' => false, 'error' => 'Ressource inconnue.'], 404);
    }
    if (!can_write($resource, $user)) {
        json_response(['ok' => false, 'error' => 'Vous n\'avez pas la permission de modifier cette ressource.'], 403);
    }
    $spec = $specs[$resource];
    $input = is_array($body['data'] ?? null) ? $body['data'] : $body;
    unset($input['csrf_token'], $input['id']);

    if ($resource === 'utilisateurs' && !$create && array_key_exists('mot_de_passe', $input) && $input['mot_de_passe'] === '') {
        unset($input['mot_de_passe']); // Laisser le mot de passe existant inchangé.
    }
    if ($resource === 'utilisateurs' && $create && empty($input['mot_de_passe'])) {
        $input['mot_de_passe'] = bin2hex(random_bytes(5));
    }

    [$clean, $errors] = validate_fields($input, $spec['fields'], $create);

    // Contrôles métier complémentaires
    if ($resource === 'emploi') {
        $debut = $clean['heure_debut'] ?? null;
        $fin = $clean['heure_fin'] ?? null;
        if ($debut && $fin && $debut >= $fin) {
            $errors[] = 'L\'heure de fin doit être postérieure à l\'heure de début.';
        }
        if ($debut && $fin && !$errors && isset($clean['jour'], $clean['salle'])) {
            $sql = 'SELECT id FROM emploi_du_temps WHERE jour = ? AND salle = ?
                    AND heure_debut < ? AND heure_fin > ?' . ($create ? '' : ' AND id <> ?');
            $p = [$clean['jour'], $clean['salle'], $fin, $debut];
            if (!$create) $p[] = $id;
            $stmt = db()->prepare($sql);
            $stmt->execute($p);
            if ($stmt->fetch()) {
                $errors[] = 'Conflit de réservation : cette salle est déjà occupée sur ce créneau.';
            }
        }
    }

    if ($errors === []) {
        foreach ($spec['fields'] as $field => $rule) {
            if (($rule['type'] ?? '') === 'fk' && array_key_exists($field, $clean) && $clean[$field] !== null) {
                $stmt = db()->prepare("SELECT COUNT(*) FROM {$rule['table']} WHERE id = ?");
                $stmt->execute([$clean[$field]]);
                if ((int) $stmt->fetchColumn() === 0) {
                    $errors[] = "La référence « $field » n'existe pas.";
                }
            }
        }
    }

    if ($errors === []) {
        foreach ($spec['unique'] as $cols) {
            $parts = [];
            $p = [];
            foreach ($cols as $col) {
                if (!array_key_exists($col, $clean)) {
                    continue 2;
                }
                $parts[] = "$col = ?";
                $p[] = $clean[$col];
            }
            if (!$parts) continue;
            $sql = "SELECT id FROM {$spec['table']} WHERE " . implode(' AND ', $parts) . ($create ? '' : ' AND id <> ?');
            if (!$create) $p[] = $id;
            $stmt = db()->prepare($sql);
            $stmt->execute($p);
            if ($stmt->fetch()) {
                $errors[] = 'Cette combinaison de valeurs existe déjà (doublon).';
                break;
            }
        }
    }

    // Un enseignant ne peut saisir/modifier que les notes de ses propres cours.
    if ($errors === [] && $resource === 'notes' && $user['role'] === 'enseignant') {
        $insId = (int) ($clean['inscription_id'] ?? 0);
        $check = db()->prepare(
            'SELECT c.enseignant_id FROM inscriptions i JOIN cours c ON c.id = i.cours_id WHERE i.id = ?'
        );
        $check->execute([$insId]);
        $owner = $check->fetchColumn();
        if ((int) $owner !== (int) ($user['enseignant_id'] ?? -1)) {
            $errors[] = 'Vous ne pouvez saisir des notes que pour vos propres cours.';
        }
    }

    if ($errors !== []) {
        json_response(['ok' => false, 'errors' => $errors, 'error' => $errors[0]], 422);
    }

    try {
        if ($create) {
            $cols = array_keys($clean);
            $placeholders = array_fill(0, count($cols), '?');
            $sql = 'INSERT INTO ' . $spec['table'] . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
            $stmt = db()->prepare($sql);
            $stmt->execute(array_values($clean));
            $newId = (int) db()->lastInsertId();
            log_activity('Création', "{$spec['label']} #$newId");
            $stmt = db()->prepare("SELECT {$spec['select']} {$spec['from']} WHERE {$spec['alias']}.id = ?");
            $stmt->execute([$newId]);
            $row = cast_row($resource, $stmt->fetch());
            json_response(['ok' => true, 'message' => "{$spec['label']} créé(e) avec succès.", 'data' => $row], 201);
        }

        if ($id === null || $clean === []) {
            json_response(['ok' => false, 'error' => 'Identifiant ou données manquants.'], 400);
        }
        $sets = [];
        $p = [];
        foreach ($clean as $col => $val) {
            $sets[] = "$col = ?";
            $p[] = $val;
        }
        $p[] = $id;
        $stmt = db()->prepare('UPDATE ' . $spec['table'] . ' SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $stmt->execute($p);
        log_activity('Modification', "{$spec['label']} #$id");
        $stmt = db()->prepare("SELECT {$spec['select']} {$spec['from']} WHERE {$spec['alias']}.id = ?");
        $stmt->execute([$id]);
        $row = cast_row($resource, $stmt->fetch());
        json_response(['ok' => true, 'message' => "{$spec['label']} mis(e) à jour.", 'data' => $row]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_response(['ok' => false, 'error' => 'Valeur dupliquée ou contrainte de clé étrangère violée.'], 409);
        }
        json_response(['ok' => false, 'error' => 'Erreur de base de données : ' . $e->getMessage()], 500);
    }
}

function handle_profile_save(array $user, array $body): void
{
    $input = is_array($body['data'] ?? null) ? $body['data'] : $body;
    $errors = [];
    $nom = trim((string) ($input['nom'] ?? ''));
    $prenom = trim((string) ($input['prenom'] ?? ''));
    $email = mb_strtolower(trim((string) ($input['email'] ?? '')));

    if ($nom === '' || $prenom === '') {
        $errors[] = 'Le nom et le prénom sont obligatoires.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Adresse email invalide.';
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $user['id']]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Cette adresse email est déjà utilisée.';
        }
    }

    $newPass = trim((string) ($input['nouveau_mot_de_passe'] ?? ''));
    $hash = null;
    if ($newPass !== '') {
        if (mb_strlen($newPass) < 6) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        }
        $stmt = db()->prepare('SELECT mot_de_passe FROM utilisateurs WHERE id = ?');
        $stmt->execute([$user['id']]);
        $currentHash = (string) $stmt->fetchColumn();
        if (!password_verify((string) ($input['mot_de_passe_actuel'] ?? ''), $currentHash)) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        }
        $hash = password_hash($newPass, PASSWORD_BCRYPT);
    }

    if ($errors) {
        json_response(['ok' => false, 'error' => $errors[0], 'errors' => $errors], 422);
    }

    if ($hash !== null) {
        $stmt = db()->prepare('UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, mot_de_passe = ? WHERE id = ?');
        $stmt->execute([$nom, $prenom, $email, $hash, $user['id']]);
    } else {
        $stmt = db()->prepare('UPDATE utilisateurs SET nom = ?, prenom = ?, email = ? WHERE id = ?');
        $stmt->execute([$nom, $prenom, $email, $user['id']]);
    }

    // Synchronise l'adresse email avec la fiche liée (étudiant ou enseignant).
    if (!empty($user['etudiant_id'])) {
        $stmt = db()->prepare('UPDATE etudiants SET email = ? WHERE id = ?');
        $stmt->execute([$email, $user['etudiant_id']]);
    }
    if (!empty($user['enseignant_id'])) {
        $stmt = db()->prepare('UPDATE enseignants SET email = ? WHERE id = ?');
        $stmt->execute([$email, $user['enseignant_id']]);
    }

    log_activity('Profil', 'Mise à jour du profil');
    json_response(['ok' => true, 'message' => 'Profil mis à jour avec succès.']);
}

/* ==========================================================================
   Suppression
   ========================================================================== */
function handle_delete(string $resource, ?int $id, array $user): void
{
    $specs = resource_specs();
    if (!isset($specs[$resource]) || $id === null) {
        json_response(['ok' => false, 'error' => 'Requête invalide.'], 400);
    }
    if (!can_write($resource, $user)) {
        json_response(['ok' => false, 'error' => 'Suppression non autorisée.'], 403);
    }
    if ($resource === 'utilisateurs' && $id === (int) $user['id']) {
        json_response(['ok' => false, 'error' => 'Vous ne pouvez pas supprimer votre propre compte.'], 422);
    }
    $spec = $specs[$resource];

    if ($resource === 'notes' && $user['role'] === 'enseignant') {
        $check = db()->prepare(
            'SELECT c.enseignant_id FROM notes n JOIN inscriptions i ON i.id = n.inscription_id
             JOIN cours c ON c.id = i.cours_id WHERE n.id = ?'
        );
        $check->execute([$id]);
        if ((int) $check->fetchColumn() !== (int) ($user['enseignant_id'] ?? -1)) {
            json_response(['ok' => false, 'error' => 'Vous ne pouvez supprimer que les notes de vos cours.'], 403);
        }
    }

    $stmt = db()->prepare('DELETE FROM ' . $spec['table'] . ' WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() === 0) {
        json_response(['ok' => false, 'error' => 'Enregistrement introuvable.'], 404);
    }
    log_activity('Suppression', "{$spec['label']} #$id");
    json_response(['ok' => true, 'message' => "{$spec['label']} supprimé(e)."]);
}

/* ==========================================================================
   Données auxiliaires
   ========================================================================== */
function cast_row(string $resource, array|false $row): array
{
    if (!$row) return [];
    $ints = [
        'etudiants'    => ['id', 'departement_id'],
        'enseignants'  => ['id', 'departement_id', 'nb_cours'],
        'cours'        => ['id', 'credits', 'volume_horaire', 'departement_id', 'enseignant_id', 'nb_inscrits'],
        'inscriptions' => ['id', 'etudiant_id', 'cours_id'],
        'notes'        => ['id', 'inscription_id', 'etudiant_id', 'cours_id', 'coefficient'],
        'emploi'       => ['id', 'cours_id', 'enseignant_id'],
        'departements' => ['id', 'nb_etudiants', 'nb_enseignants', 'nb_cours'],
        'utilisateurs' => ['id', 'etudiant_id', 'enseignant_id', 'actif'],
    ];
    $floats = [
        'etudiants'    => ['moyenne'],
        'inscriptions' => ['moyenne'],
        'notes'        => ['valeur'],
    ];
    foreach ($ints[$resource] ?? [] as $k) {
        if (array_key_exists($k, $row)) $row[$k] = $row[$k] !== null ? (int) $row[$k] : null;
    }
    foreach ($floats[$resource] ?? [] as $k) {
        if (array_key_exists($k, $row)) $row[$k] = $row[$k] !== null ? (float) $row[$k] : null;
    }
    return $row;
}

function dropdown_options(array $user): array
{
    $out = [];
    $out['departements'] = db()->query('SELECT id, code, nom FROM departements ORDER BY code')->fetchAll();
    $out['enseignants'] = db()->query('SELECT id, matricule, CONCAT_WS(" ", prenom, nom) AS nom FROM enseignants ORDER BY nom')->fetchAll();
    $out['semestres'] = ['S1', 'S2', 'S3', 'S4', 'S5', 'S6'];
    $out['jours'] = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];

    $etuSql = 'SELECT id, matricule, CONCAT_WS(" ", prenom, nom) AS nom FROM etudiants';
    if ($user['role'] === 'etudiant') {
        $stmt = db()->prepare($etuSql . ' WHERE id = ?');
        $stmt->execute([$user['etudiant_id'] ?? 0]);
        $out['etudiants'] = $stmt->fetchAll();
    } else {
        $out['etudiants'] = db()->query($etuSql . " WHERE statut = 'actif' ORDER BY nom LIMIT 500")->fetchAll();
    }
    $out['cours'] = db()->query('SELECT id, code, libelle, semestre FROM cours ORDER BY code')->fetchAll();

    $insSql = 'SELECT i.id, i.semestre, CONCAT_WS(" ", e.prenom, e.nom) AS etudiant_nom, c.code AS cours_code, c.libelle AS cours_libelle
               FROM inscriptions i JOIN etudiants e ON e.id = i.etudiant_id JOIN cours c ON c.id = i.cours_id';
    if ($user['role'] === 'etudiant') {
        $stmt = db()->prepare($insSql . ' WHERE i.etudiant_id = ? ORDER BY i.id DESC');
        $stmt->execute([$user['etudiant_id'] ?? 0]);
        $out['inscriptions'] = $stmt->fetchAll();
    } elseif ($user['role'] === 'enseignant') {
        $stmt = db()->prepare($insSql . ' WHERE c.enseignant_id = ? ORDER BY i.id DESC');
        $stmt->execute([$user['enseignant_id'] ?? 0]);
        $out['inscriptions'] = $stmt->fetchAll();
    } else {
        $out['inscriptions'] = db()->query($insSql . ' ORDER BY i.id DESC LIMIT 500')->fetchAll();
    }
    return $out;
}

function dashboard_stats(array $user): array
{
    $role = $user['role'];
    $stats = [];

    if ($role === 'etudiant') {
        $eid = (int) ($user['etudiant_id'] ?? 0);
        $stmt = db()->prepare(
            "SELECT COUNT(*) AS total_cours,
                    COALESCE(ROUND(SUM(n.valeur * n.coefficient) / NULLIF(SUM(n.coefficient), 0), 2), 0) AS moyenne,
                    COUNT(n.id) AS nb_notes,
                    SUM(CASE WHEN (n.valeur * n.coefficient) >= 10 * n.coefficient THEN 1 ELSE 0 END) AS nb_validees
             FROM inscriptions i LEFT JOIN notes n ON n.inscription_id = i.id
             WHERE i.etudiant_id = ? AND i.statut <> 'abandonnée'"
        );
        $stmt->execute([$eid]);
        $r = $stmt->fetch();
        $stmt = db()->prepare('SELECT id, matricule, nom, prenom, annee, statut FROM etudiants WHERE id = ?');
        $stmt->execute([$eid]);
        $stats['kpis'] = [
            'Cours suivis'   => (int) $r['total_cours'],
            'Moyenne'        => (float) $r['moyenne'] . '/20',
            'Évaluations'    => (int) $r['nb_notes'],
            'Épreuves ≥ 10'  => (int) $r['nb_validees'],
        ];
        $stmt = db()->prepare(
            'SELECT n.id, n.type, n.valeur, n.coefficient, n.created_at, c.code, c.libelle
             FROM notes n JOIN inscriptions i ON i.id = n.inscription_id JOIN cours c ON c.id = i.cours_id
             WHERE i.etudiant_id = ? ORDER BY n.created_at DESC, n.id DESC LIMIT 6'
        );
        $stmt->execute([$eid]);
        $stats['recent_notes'] = $stmt->fetchAll();
        $stmt = db()->prepare(
            "SELECT edt.jour, edt.heure_debut, edt.heure_fin, edt.salle, c.code, c.libelle
             FROM emploi_du_temps edt JOIN cours c ON c.id = edt.cours_id
             JOIN inscriptions i ON i.cours_id = c.id AND i.semestre = edt.semestre
             WHERE i.etudiant_id = ? ORDER BY FIELD(edt.jour,'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), edt.heure_debut LIMIT 8"
        );
        $stmt->execute([$eid]);
        $stats['schedule'] = $stmt->fetchAll();
        return $stats;
    }

    $stats['kpis'] = [
        'Étudiants actifs'   => (int) db()->query("SELECT COUNT(*) FROM etudiants WHERE statut = 'actif'")->fetchColumn(),
        'Enseignants'        => (int) db()->query("SELECT COUNT(*) FROM enseignants WHERE statut = 'actif'")->fetchColumn(),
        'Cours proposés'     => (int) db()->query("SELECT COUNT(*) FROM cours WHERE statut = 'actif'")->fetchColumn(),
        'Inscriptions'       => (int) db()->query("SELECT COUNT(*) FROM inscriptions WHERE statut <> 'abandonnée'")->fetchColumn(),
    ];
    $avg = db()->query('SELECT ROUND(AVG(valeur), 2) FROM notes')->fetchColumn();
    $stats['moyenne_generale'] = $avg !== null ? (float) $avg : 0.0;
    $stats['reussite'] = (float) db()->query('SELECT ROUND(100 * SUM(valeur >= 10) / NULLIF(COUNT(*), 0), 1) FROM notes')->fetchColumn();

    $stats['par_departement'] = db()->query(
        'SELECT d.code, d.nom,
                (SELECT COUNT(*) FROM etudiants e WHERE e.departement_id = d.id) AS etudiants,
                (SELECT ROUND(AVG(n.valeur), 2) FROM notes n
                 JOIN inscriptions i ON i.id = n.inscription_id
                 JOIN etudiants e ON e.id = i.etudiant_id
                 WHERE e.departement_id = d.id) AS moyenne
         FROM departements d ORDER BY d.code'
    )->fetchAll();

    $stats['distribution'] = db()->query(
        'SELECT
           SUM(valeur < 10) AS "0-9",
           SUM(valeur >= 10 AND valeur < 12) AS "10-11",
           SUM(valeur >= 12 AND valeur < 14) AS "12-13",
           SUM(valeur >= 14 AND valeur < 16) AS "14-15",
           SUM(valeur >= 16) AS "16-20"
         FROM notes'
    )->fetch();

    $stats['par_semestre'] = db()->query(
        'SELECT semestre, COUNT(*) AS total FROM inscriptions GROUP BY semestre ORDER BY semestre'
    )->fetchAll();

    $today = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'][((int) date('N')) - 1];
    $stmt = db()->prepare(
        "SELECT edt.jour, edt.heure_debut, edt.heure_fin, edt.salle, c.code, c.libelle,
                CONCAT_WS(' ', en.prenom, en.nom) AS enseignant_nom
         FROM emploi_du_temps edt JOIN cours c ON c.id = edt.cours_id
         LEFT JOIN enseignants en ON en.id = edt.enseignant_id
         WHERE edt.jour = ? ORDER BY edt.heure_debut LIMIT 8"
    );
    $stmt->execute([$today]);
    $stats['seances_du_jour'] = $stmt->fetchAll();
    $stats['jour'] = $today;

    $stmt = db()->query(
        'SELECT j.action, j.details, j.created_at, CONCAT_WS(" ", u.prenom, u.nom) AS utilisateur_nom
         FROM journal_activites j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id
         ORDER BY j.created_at DESC LIMIT 6'
    );
    $stats['activites'] = $stmt->fetchAll();

    if ($role === 'enseignant') {
        $eid = (int) ($user['enseignant_id'] ?? 0);
        $stmt = db()->prepare('SELECT COUNT(DISTINCT i.etudiant_id) FROM inscriptions i JOIN cours c ON c.id = i.cours_id WHERE c.enseignant_id = ?');
        $stmt->execute([$eid]);
        $stats['enseignant'] = [
            'mes_cours'    => (int) db()->query("SELECT COUNT(*) FROM cours WHERE enseignant_id = $eid")->fetchColumn(),
            'mes_etudiants'=> (int) $stmt->fetchColumn(),
        ];
    }
    return $stats;
}

function profile_data(array $user): array
{
    $data = [
        'id' => (int) $user['id'],
        'nom' => $user['nom'],
        'prenom' => $user['prenom'],
        'email' => $user['email'],
        'role' => $user['role'],
        'dernier_login' => $user['dernier_login'],
    ];
    if ($user['etudiant_id']) {
        $stmt = db()->prepare('SELECT matricule, annee, statut, email, telephone FROM etudiants WHERE id = ?');
        $stmt->execute([$user['etudiant_id']]);
        $data['etudiant'] = $stmt->fetch();
    }
    if ($user['enseignant_id']) {
        $stmt = db()->prepare('SELECT matricule, grade, specialite, email, telephone FROM enseignants WHERE id = ?');
        $stmt->execute([$user['enseignant_id']]);
        $data['enseignant'] = $stmt->fetch();
    }
    return $data;
}
