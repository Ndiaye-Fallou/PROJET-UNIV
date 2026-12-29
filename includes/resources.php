<?php
declare(strict_types=1);

/**
 * Métadonnées des ressources : requêtes SQL, champs autorisés, règles de validation.
 * Partagées par l'API (liste / détail / création / modification / suppression).
 */
function resource_specs(): array
{
    return [
        'etudiants' => [
            'table'   => 'etudiants',
            'alias'   => 'e',
            'label'   => 'Étudiant',
            'select'  => "e.*, d.code AS departement_code, d.nom AS departement_nom,
                (SELECT ROUND(SUM(n.valeur * n.coefficient) / NULLIF(SUM(n.coefficient), 0), 2)
                 FROM inscriptions i JOIN notes n ON n.inscription_id = i.id
                 WHERE i.etudiant_id = e.id) AS moyenne",
            'from'    => 'FROM etudiants e LEFT JOIN departements d ON d.id = e.departement_id',
            'search'  => ['e.matricule', 'e.nom', 'e.prenom', 'e.email', 'e.telephone', 'd.nom'],
            'filters' => ['e.statut', 'e.annee', 'e.departement_id'],
            'sortable'=> ['e.id', 'e.nom', 'e.prenom', 'e.matricule', 'e.annee', 'e.statut', 'moyenne', 'e.created_at'],
            'default_sort' => 'e.id DESC',
            'unique'  => [['matricule'], ['email']],
            'fields'  => [
                'matricule'      => ['type' => 'string', 'required' => true, 'max' => 30],
                'nom'            => ['type' => 'string', 'required' => true, 'max' => 80],
                'prenom'         => ['type' => 'string', 'required' => true, 'max' => 80],
                'email'          => ['type' => 'email',  'required' => true, 'max' => 150],
                'telephone'      => ['type' => 'string', 'max' => 30, 'null' => true],
                'date_naissance' => ['type' => 'date',   'null' => true],
                'sexe'           => ['type' => 'enum',   'values' => ['M', 'F'], 'null' => true],
                'departement_id' => ['type' => 'fk',     'table' => 'departements', 'null' => true],
                'annee'          => ['type' => 'enum',   'values' => ['L1', 'L2', 'L3', 'M1', 'M2'], 'default' => 'L1'],
                'statut'         => ['type' => 'enum',   'values' => ['actif', 'inactif', 'diplômé', 'suspendu'], 'default' => 'actif'],
            ],
        ],
        'enseignants' => [
            'table'   => 'enseignants',
            'alias'   => 'en',
            'label'   => 'Enseignant',
            'select'  => "en.*, d.nom AS departement_nom,
                (SELECT COUNT(*) FROM cours c WHERE c.enseignant_id = en.id) AS nb_cours",
            'from'    => 'FROM enseignants en LEFT JOIN departements d ON d.id = en.departement_id',
            'search'  => ['en.matricule', 'en.nom', 'en.prenom', 'en.email', 'en.specialite', 'd.nom'],
            'filters' => ['en.statut', 'en.grade', 'en.departement_id'],
            'sortable'=> ['en.id', 'en.nom', 'en.prenom', 'en.matricule', 'en.grade', 'en.statut', 'nb_cours'],
            'default_sort' => 'en.id DESC',
            'unique'  => [['matricule'], ['email']],
            'fields'  => [
                'matricule'      => ['type' => 'string', 'required' => true, 'max' => 30],
                'nom'            => ['type' => 'string', 'required' => true, 'max' => 80],
                'prenom'         => ['type' => 'string', 'required' => true, 'max' => 80],
                'email'          => ['type' => 'email',  'required' => true, 'max' => 150],
                'telephone'      => ['type' => 'string', 'max' => 30, 'null' => true],
                'specialite'     => ['type' => 'string', 'max' => 120, 'null' => true],
                'grade'          => ['type' => 'enum', 'values' => ['Assistant', 'Maître de conférences', 'Professeur', 'Chercheur', 'Vacataire'], 'default' => 'Maître de conférences'],
                'departement_id' => ['type' => 'fk', 'table' => 'departements', 'null' => true],
                'statut'         => ['type' => 'enum', 'values' => ['actif', 'inactif', 'congé'], 'default' => 'actif'],
            ],
        ],
        'cours' => [
            'table'   => 'cours',
            'alias'   => 'c',
            'label'   => 'Cours',
            'select'  => "c.*, d.nom AS departement_nom, d.code AS departement_code,
                CONCAT_WS(' ', en.prenom, en.nom) AS enseignant_nom,
                (SELECT COUNT(*) FROM inscriptions i WHERE i.cours_id = c.id) AS nb_inscrits",
            'from'    => 'FROM cours c LEFT JOIN departements d ON d.id = c.departement_id LEFT JOIN enseignants en ON en.id = c.enseignant_id',
            'search'  => ['c.code', 'c.libelle', 'd.nom', 'en.nom'],
            'filters' => ['c.semestre', 'c.departement_id', 'c.enseignant_id', 'c.statut'],
            'sortable'=> ['c.id', 'c.code', 'c.libelle', 'c.semestre', 'c.credits', 'nb_inscrits', 'c.statut'],
            'default_sort' => 'c.id DESC',
            'unique'  => [['code']],
            'fields'  => [
                'code'           => ['type' => 'string', 'required' => true, 'max' => 30],
                'libelle'        => ['type' => 'string', 'required' => true, 'max' => 160],
                'credits'        => ['type' => 'int', 'min' => 1, 'max' => 12, 'default' => 3],
                'volume_horaire' => ['type' => 'int', 'min' => 1, 'max' => 300, 'default' => 30],
                'semestre'       => ['type' => 'enum', 'values' => ['S1', 'S2', 'S3', 'S4', 'S5', 'S6'], 'default' => 'S1'],
                'departement_id' => ['type' => 'fk', 'table' => 'departements', 'null' => true],
                'enseignant_id'  => ['type' => 'fk', 'table' => 'enseignants', 'null' => true],
                'description'    => ['type' => 'string', 'max' => 1000, 'null' => true],
                'statut'         => ['type' => 'enum', 'values' => ['actif', 'archivé'], 'default' => 'actif'],
            ],
        ],
        'inscriptions' => [
            'table'   => 'inscriptions',
            'alias'   => 'i',
            'label'   => 'Inscription',
            'select'  => "i.*, CONCAT_WS(' ', e.prenom, e.nom) AS etudiant_nom, e.matricule AS etudiant_matricule,
                c.code AS cours_code, c.libelle AS cours_libelle,
                (SELECT ROUND(SUM(n.valeur * n.coefficient) / NULLIF(SUM(n.coefficient), 0), 2)
                 FROM notes n WHERE n.inscription_id = i.id) AS moyenne",
            'from'    => 'FROM inscriptions i JOIN etudiants e ON e.id = i.etudiant_id JOIN cours c ON c.id = i.cours_id',
            'search'  => ['e.nom', 'e.prenom', 'e.matricule', 'c.code', 'c.libelle'],
            'filters' => ['i.semestre', 'i.statut', 'i.etudiant_id', 'i.cours_id'],
            'sortable'=> ['i.id', 'i.date_inscription', 'i.semestre', 'i.statut', 'moyenne', 'etudiant_nom', 'cours_code'],
            'default_sort' => 'i.id DESC',
            'unique'  => [['etudiant_id', 'cours_id', 'semestre']],
            'fields'  => [
                'etudiant_id'      => ['type' => 'fk', 'table' => 'etudiants', 'required' => true],
                'cours_id'         => ['type' => 'fk', 'table' => 'cours', 'required' => true],
                'semestre'         => ['type' => 'enum', 'values' => ['S1', 'S2', 'S3', 'S4', 'S5', 'S6'], 'required' => true],
                'statut'           => ['type' => 'enum', 'values' => ['en cours', 'validée', 'abandonnée'], 'default' => 'en cours'],
                'date_inscription' => ['type' => 'date', 'default' => 'CURRENT_DATE'],
            ],
        ],
        'notes' => [
            'table'   => 'notes',
            'alias'   => 'n',
            'label'   => 'Note',
            'select'  => "n.*, i.etudiant_id, i.cours_id, i.semestre,
                CONCAT_WS(' ', e.prenom, e.nom) AS etudiant_nom, e.matricule AS etudiant_matricule,
                c.code AS cours_code, c.libelle AS cours_libelle",
            'from'    => 'FROM notes n JOIN inscriptions i ON i.id = n.inscription_id JOIN etudiants e ON e.id = i.etudiant_id JOIN cours c ON c.id = i.cours_id',
            'search'  => ['e.nom', 'e.prenom', 'e.matricule', 'c.code', 'c.libelle', 'n.type'],
            'filters' => ['n.type', 'i.semestre', 'i.etudiant_id', 'i.cours_id'],
            'sortable'=> ['n.id', 'n.valeur', 'n.type', 'n.created_at', 'etudiant_nom', 'cours_code'],
            'default_sort' => 'n.id DESC',
            'unique'  => [],
            'fields'  => [
                'inscription_id' => ['type' => 'fk', 'table' => 'inscriptions', 'required' => true],
                'type'           => ['type' => 'enum', 'values' => ['Devoir', 'Examen', 'Projet', 'TP', 'Quiz'], 'default' => 'Devoir'],
                'valeur'         => ['type' => 'decimal', 'min' => 0, 'max' => 20, 'required' => true],
                'coefficient'    => ['type' => 'int', 'min' => 1, 'max' => 10, 'default' => 1],
                'commentaire'    => ['type' => 'string', 'max' => 255, 'null' => true],
            ],
        ],
        'emploi' => [
            'table'   => 'emploi_du_temps',
            'alias'   => 'edt',
            'label'   => 'Séance',
            'select'  => "edt.*, c.code AS cours_code, c.libelle AS cours_libelle,
                CONCAT_WS(' ', en.prenom, en.nom) AS enseignant_nom",
            'from'    => 'FROM emploi_du_temps edt JOIN cours c ON c.id = edt.cours_id LEFT JOIN enseignants en ON en.id = edt.enseignant_id',
            'search'  => ['c.code', 'c.libelle', 'edt.salle', 'en.nom'],
            'filters' => ['edt.jour', 'edt.semestre'],
            'sortable'=> ['edt.id', 'edt.jour', 'edt.heure_debut', 'edt.salle', 'edt.semestre'],
            'default_sort' => "FIELD(edt.jour, 'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'), edt.heure_debut",
            'unique'  => [],
            'fields'  => [
                'cours_id'       => ['type' => 'fk', 'table' => 'cours', 'required' => true],
                'enseignant_id'  => ['type' => 'fk', 'table' => 'enseignants', 'null' => true],
                'salle'          => ['type' => 'string', 'required' => true, 'max' => 60],
                'jour'           => ['type' => 'enum', 'values' => ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'], 'required' => true],
                'heure_debut'    => ['type' => 'time', 'required' => true],
                'heure_fin'      => ['type' => 'time', 'required' => true],
                'semestre'       => ['type' => 'enum', 'values' => ['S1', 'S2', 'S3', 'S4', 'S5', 'S6'], 'default' => 'S1'],
            ],
        ],
        'departements' => [
            'table'   => 'departements',
            'alias'   => 'd',
            'label'   => 'Département',
            'select'  => "d.*,
                (SELECT COUNT(*) FROM etudiants e WHERE e.departement_id = d.id) AS nb_etudiants,
                (SELECT COUNT(*) FROM enseignants en WHERE en.departement_id = d.id) AS nb_enseignants,
                (SELECT COUNT(*) FROM cours c WHERE c.departement_id = d.id) AS nb_cours",
            'from'    => 'FROM departements d',
            'search'  => ['d.code', 'd.nom', 'd.description'],
            'filters' => [],
            'sortable'=> ['d.id', 'd.code', 'd.nom', 'nb_etudiants'],
            'default_sort' => 'd.code ASC',
            'unique'  => [['code']],
            'fields'  => [
                'code'        => ['type' => 'string', 'required' => true, 'max' => 20],
                'nom'         => ['type' => 'string', 'required' => true, 'max' => 120],
                'description' => ['type' => 'string', 'max' => 1000, 'null' => true],
            ],
        ],
        'utilisateurs' => [
            'table'   => 'utilisateurs',
            'alias'   => 'u',
            'label'   => 'Utilisateur',
            'select'  => "u.id, u.nom, u.prenom, u.email, u.role, u.etudiant_id, u.enseignant_id, u.actif, u.dernier_login, u.created_at,
                CONCAT_WS(' ', e.prenom, e.nom) AS etudiant_nom,
                CONCAT_WS(' ', en.prenom, en.nom) AS enseignant_nom",
            'from'    => 'FROM utilisateurs u LEFT JOIN etudiants e ON e.id = u.etudiant_id LEFT JOIN enseignants en ON en.id = u.enseignant_id',
            'search'  => ['u.nom', 'u.prenom', 'u.email'],
            'filters' => ['u.role', 'u.actif'],
            'sortable'=> ['u.id', 'u.nom', 'u.email', 'u.role', 'u.dernier_login', 'u.created_at'],
            'default_sort' => 'u.id DESC',
            'unique'  => [['email']],
            'fields'  => [
                'nom'           => ['type' => 'string', 'required' => true, 'max' => 80],
                'prenom'        => ['type' => 'string', 'required' => true, 'max' => 80],
                'email'         => ['type' => 'email',  'required' => true, 'max' => 150],
                'mot_de_passe'  => ['type' => 'password', 'required_on_create' => true, 'null' => true],
                'role'          => ['type' => 'enum', 'values' => ['admin', 'enseignant', 'etudiant'], 'default' => 'etudiant'],
                'etudiant_id'   => ['type' => 'fk', 'table' => 'etudiants', 'null' => true],
                'enseignant_id' => ['type' => 'fk', 'table' => 'enseignants', 'null' => true],
                'actif'         => ['type' => 'bool', 'default' => 1],
            ],
        ],
    ];
}

/** Droits d'écriture par ressource. */
function can_write(string $resource, array $user): bool
{
    if ($resource === 'profil') {
        return true;
    }
    if ($resource === 'notes') {
        return in_array($user['role'], ['admin', 'enseignant'], true);
    }
    return $user['role'] === 'admin';
}

/** Droits de lecture par ressource. */
function can_read(string $resource, array $user): bool
{
    if (in_array($resource, ['utilisateurs', 'journal'], true)) {
        return $user['role'] === 'admin';
    }
    return true;
}

/** Restriction SQL appliquée aux étudiants connectés. */
function scope_for(string $resource, array $user): array
{
    if ($user['role'] !== 'etudiant') {
        return ['', []];
    }
    $id = (int) ($user['etudiant_id'] ?? 0);
    return match ($resource) {
        'etudiants'    => [' AND e.id = ?', [$id]],
        'inscriptions' => [' AND i.etudiant_id = ?', [$id]],
        'notes'        => [' AND i.etudiant_id = ?', [$id]],
        'emploi'       => [' AND (edt.semestre IN (SELECT DISTINCT i.semestre FROM inscriptions i WHERE i.etudiant_id = ?))', [$id]],
        default        => ['', []],
    };
}

/** Valide et normalise les données selon la définition des champs. */
function validate_fields(array $input, array $fields, bool $create): array
{
    $clean = [];
    $errors = [];

    foreach ($fields as $name => $rule) {
        if (!array_key_exists($name, $input)) {
            if ($create && !empty($rule['default']) && $rule['default'] !== 'CURRENT_DATE') {
                $clean[$name] = $rule['default'];
            } elseif ($create && ($rule['default'] ?? '') === 'CURRENT_DATE') {
                $clean[$name] = date('Y-m-d');
            } elseif ($create && !empty($rule['required'])) {
                $errors[] = "Le champ « $name » est obligatoire.";
            }
            continue;
        }

        $value = $input[$name];
        if (is_array($value)) {
            $errors[] = "Valeur invalide pour « $name ».";
            continue;
        }
        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === '' || $value === null) {
            if (!empty($rule['required']) || ($create && !empty($rule['required_on_create']))) {
                $errors[] = "Le champ « $name » est obligatoire.";
                continue;
            }
            if (!empty($rule['null'])) {
                $clean[$name] = null;
                continue;
            }
            if (isset($rule['default'])) {
                $clean[$name] = $rule['default'] === 'CURRENT_DATE' ? date('Y-m-d') : $rule['default'];
                continue;
            }
            $errors[] = "Le champ « $name » ne peut pas être vide.";
            continue;
        }

        switch ($rule['type'] ?? 'string') {
            case 'string':
                $value = (string) $value;
                if (isset($rule['max']) && mb_strlen($value) > $rule['max']) {
                    $errors[] = "« $name » dépasse {$rule['max']} caractères.";
                }
                $clean[$name] = $value;
                break;

            case 'email':
                $value = mb_strtolower((string) $value);
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Adresse email invalide pour « $name ».";
                } else {
                    $clean[$name] = $value;
                }
                break;

            case 'int':
                if (!filter_var($value, FILTER_VALIDATE_INT)) {
                    $errors[] = "« $name » doit être un entier.";
                } else {
                    $v = (int) $value;
                    if (isset($rule['min']) && $v < $rule['min']) $errors[] = "« $name » est trop petit.";
                    if (isset($rule['max']) && $v > $rule['max']) $errors[] = "« $name » est trop grand.";
                    $clean[$name] = $v;
                }
                break;

            case 'decimal':
                if (!is_numeric($value)) {
                    $errors[] = "« $name » doit être un nombre.";
                } else {
                    $v = (float) $value;
                    if (isset($rule['min']) && $v < $rule['min']) $errors[] = "« $name » doit être ≥ {$rule['min']}.";
                    if (isset($rule['max']) && $v > $rule['max']) $errors[] = "« $name » doit être ≤ {$rule['max']}.";
                    $clean[$name] = round($v, 2);
                }
                break;

            case 'enum':
                if (!in_array($value, $rule['values'] ?? [], true)) {
                    $errors[] = "Valeur non autorisée pour « $name ».";
                } else {
                    $clean[$name] = $value;
                }
                break;

            case 'date':
                $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);
                if (!$d || $d->format('Y-m-d') !== $value) {
                    $errors[] = "Date invalide pour « $name » (AAAA-MM-JJ).";
                } else {
                    $clean[$name] = $value;
                }
                break;

            case 'time':
                $d = DateTimeImmutable::createFromFormat('!H:i', (string) $value);
                if (!$d || $d->format('H:i') !== $value) {
                    $errors[] = "Heure invalide pour « $name » (HH:MM).";
                } else {
                    $clean[$name] = $value . ':00';
                }
                break;

            case 'bool':
                $clean[$name] = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
                break;

            case 'password':
                if (mb_strlen((string) $value) < 6) {
                    $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
                } else {
                    $clean[$name] = password_hash((string) $value, PASSWORD_BCRYPT);
                }
                break;

            case 'fk':
                if (!filter_var($value, FILTER_VALIDATE_INT) || (int) $value < 1) {
                    $errors[] = "Référence invalide pour « $name ».";
                } else {
                    $clean[$name] = (int) $value;
                }
                break;
        }
    }

    return [$clean, $errors];
}
