# UnivManager — Application de gestion universitaire

Application web complète en **PHP 8**, **MySQL / MariaDB**, **Tailwind CSS + CSS**, et **JavaScript (vanilla)** pour la gestion d'un établissement d'enseignement supérieur.

## Fonctionnalités

| Module | Description | Accès |
| --- | --- | --- |
| Tableau de bord | Indicateurs clés, répartition par département, distribution des notes, séances du jour, activité récente | Tous (données filtrées selon le rôle) |
| Étudiants | CRUD complet, recherche, filtres (statut, année, département), moyenne calculée | Admin (lecture : admin, enseignant) |
| Enseignants | CRUD, spécialité, grade, affectations, nombre de cours | Admin (lecture : tous) |
| Cours & Modules | Catalogue, crédits ECTS, volume horaire, semestre, titulaire, inscrits | Tous (écriture : admin) |
| Inscriptions | Inscription d'un étudiant à un module, unicité par semestre, moyenne | Tous (écriture : admin) |
| Notes & Moyennes | Devoirs, examens, TP, projets, quiz avec coefficient | Lecture : tous · Écriture : admin & enseignant (ses cours uniquement) |
| Emploi du temps | Planification par jour/créneau/salle avec détection de conflits de salle | Tous (écriture : admin) |
| Départements | Structures académiques et effectifs | Admin |
| Utilisateurs | Comptes, rôles, rattachement étudiant/enseignant, activation | Admin |
| Journal d'activité | Traçabilité des créations, modifications, suppressions, connexions | Admin |
| Profil | Modification des coordonnées et du mot de passe | Tous |

## Sécurité

- Requêtes préparées exclusivement (PDO), colonnes de tri et champs autorisés sur liste blanche
- Protection **CSRF** sur les formulaires et toutes les requêtes d'écriture de l'API
- Échappement HTML systématique (`htmlspecialchars`) côté affichage
- Mots de passe hachés avec `password_hash()` (bcrypt) et limitation des tentatives de connexion
- Contrôle d'accès par rôle côté serveur (pages **et** API), avec filtrage des données des étudiants connectés
- Cookies de session `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS ; régénération de l'ID à la connexion
- Répertoires sensibles protégés par `.htaccess` (`config/`, `includes/`, `database/`, `pages/`)

## Installation

### 1. Avec XAMPP (Windows)

1. Copier ce dossier dans `C:\xampp\htdocs\univmanager` (ou À la racine `htdocs`).
2. Démarrer **Apache** et **MySQL** depuis le panneau de contrôle XAMPP.
3. Ouvrir `http://localhost/univmanager/install.php`.
4. Laisser les paramètres par défaut (`127.0.0.1`, `root`, mot de passe vide), cocher « Données de démonstration », puis cliquer sur **Installer**.
5. Se connecter sur `http://localhost/univmanager/login.php`.

### 2. En ligne de commande (PHP + MySQL)

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p univ_manager < database/seed.sql
php -S localhost:8000
```

Puis ouvrir `http://localhost:8000/login.php`.

### 3. Configuration manuelle

Modifier `config/config.php` ou définir les variables d'environnement `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`. Si l'application est installée dans un sous-dossier, renseigner `'base_url' => '/univmanager'` dans `config/config.php`.

## Comptes de démonstration

| Rôle | Email | Mot de passe |
| --- | --- | --- |
| Administrateur | `admin@univ.fr` | `Admin123!` |
| Enseignant | `prof@univ.fr` | `Prof123!` |
| Étudiant | `etudiant@univ.fr` | `Etud123!` |

> Pensez à changer ces mots de passe avant une mise en production.

## Structure du projet

```text
├── index.php              # Routeur principal (pages + contrôle d'accès)
├── login.php / logout.php # Authentification
├── install.php            # Assistant d'installation web
├── api/index.php          # API JSON REST (GET/POST/PUT/DELETE)
├── config/config.php      # Configuration PDO et paramètres applicatifs
├── includes/              # bootstrap, db, auth, helpers, resources, layout
├── database/              # schema.sql et seed.sql
├── pages/                 # Vues PHP de chaque module
└── assets/                # css/app.css et js/app.js
```

## Déploiement

### Prérequis serveur

- PHP 8.1+ avec `pdo_mysql`, `mbstring`, `session`, `json`
- MySQL 5.7+ / MariaDB 10.3+
- Apache (avec `mod_rewrite` et `mod_headers`) ou Nginx, et un certificat **HTTPS** (Let's Encrypt)
- Un utilisateur MySQL dédié ayant les droits uniquement sur la base `univ_manager`

### Option A — Hébergement mutualisé (cPanel / OVH / Hostinger…) ou XAMPP

1. Récupérer le code : `git clone https://github.com/Ndiaye-Fallou/PROJET-UNIV.git` ou télécharger le ZIP depuis GitHub, puis déposer les fichiers dans `public_html/` (ou `htdocs/` sous XAMPP). Le domaine pointe directement sur ce dossier : `https://votre-domaine/login.php`.
2. Dans phpMyAdmin / cPanel, créer la base `univ_manager` (interclassement `utf8mb4_unicode_ci`) et un utilisateur avec mot de passe fort.
3. Ouvrir `https://votre-domaine/install.php`, renseigner les paramètres de la base, **décocher « Données de démonstration »** pour une mise en production, puis cliquer sur **Installer**.
   - Alternative sans installateur web : importer `database/schema.sql` dans la base puis renseigner `config/config.php` (ou les variables d'environnement `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. **Supprimer `install.php` du serveur** après l'installation (l'installateur permet de réinitialiser la base).
5. Activer HTTPS : le cookie de session est automatiquement marqué `Secure` lorsque la requête arrive en HTTPS.
6. Se connecter avec `admin@univ.fr` / `Admin123!` puis **changer immédiatement le mot de passe** (page Profil) et supprimer ou renommer les autres comptes de démonstration dans **Utilisateurs**.

### Option B — VPS Linux (Ubuntu + Apache + MariaDB)

```bash
sudo apt update
sudo apt install -y apache2 php8.3 php8.3-mysql php8.3-mbstring mariadb-server git
sudo mysql_secure_installation

sudo mkdir -p /var/www/univmanager
sudo git clone https://github.com/Ndiaye-Fallou/PROJET-UNIV.git /var/www/univmanager
sudo chown -R www-data:www-data /var/www/univmanager
```

Créer la base et importer le schéma :

```bash
sudo mysql -e "CREATE DATABASE univ_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'univ'@'localhost' IDENTIFIED BY 'MotDePasseFort'; GRANT ALL PRIVILEGES ON univ_manager.* TO 'univ'@'localhost'; FLUSH PRIVILEGES;"
mysql -u univ -p univ_manager < /var/www/univmanager/database/schema.sql
```

Renseigner les identifiants dans `/var/www/univmanager/config/config.php` (ou via `SetEnv DB_USER ...` dans le VirtualHost), puis supprimer `install.php`. Configurer Apache :

```apache
<VirtualHost *:80>
    ServerName univ.exemple.fr
    DocumentRoot /var/www/univmanager
    <Directory /var/www/univmanager>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

```bash
sudo a2enmod rewrite headers
sudo a2ensite univmanager.conf
sudo systemctl reload apache2
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d univ.exemple.fr
```

### Checklist avant mise en ligne

- [ ] `install.php` supprimé ou bloqué, `database/seed.sql` retiré si inutile
- [ ] Mots de passe de démonstration changés / comptes de test supprimés
- [ ] HTTPS activé et `debug => false` dans `config/config.php`
- [ ] Si installé dans un sous-dossier, renseigner `'base_url' => '/sous-dossier'`
- [ ] Sauvegardes planifiées : `mysqldump -u univ -p univ_manager > sauvegarde.sql` + copie des fichiers

## Prérequis

PHP 8.1+ (extensions `pdo_mysql`, `mbstring`, `session`, `json`) et MySQL 5.7+ / MariaDB 10.3+.
Tailwind CSS est chargé via CDN ; une feuille `assets/css/app.css` autonome garantit l'affichage même hors ligne.
