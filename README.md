# AgriTwin – Plateforme de suivi agricole

## 1. Présentation du projet

**AgriTwin** est une application web développée avec PHP et MySQL pour aider les agriculteurs à gérer leurs exploitations et suivre leurs activités agricoles.

Le projet utilise :

- **PHP** pour le traitement.
- **MySQL** pour la base de données.
- **HTML, CSS et JavaScript** pour l'interface.
- **MVC, POO et PDO** pour organiser le code.

L'application utilise une seule base de données (`agritwin_db`), une seule authentification et deux rôles : administrateur et agriculteur.

## 2. Les 7 modules

| Module | Fonctionnalité                         | État             |
| ------ | -------------------------------------- | ---------------- |
| 1      | Utilisateurs et exploitations          | Terminé et testé |
| 2      | Gestion des parcelles et interventions | Terminé et testé |
| 3      | Semences et recommandations            | Terminé et testé |
| 4      | Gestion des cultures et plantations    | Terminé et testé |
| 5      | Simulations et résultats agricoles     | Terminé et testé |
| 6      | Conseils agricoles                     | Intégré et testé |
| 7      | Journal de bord                        | Intégré et testé |

Chaque module possède ses modèles, ses contrôleurs et ses vues.

## 3. Installation avec XAMPP

1. Copier le dossier `AgriTwin_Projet` dans `C:\xampp\htdocs\`.
2. Ouvrir XAMPP et démarrer **Apache** et **MySQL**.
3. Ouvrir phpMyAdmin.
4. Importer les fichiers SQL dans cet ordre :

   - `agritwin_db.sql`
   - `module1_motdepasse.sql`
   - `module2_parcelles.sql`
   - `module2_demo.sql`
   - `module2_carte.sql`
   - `module3_semences.sql`
   - `module3_demo.sql`
   - `module4_cultures.sql`
   - `module4_demo.sql`
   - `finalisation_palmier.sql`
   - `module5_simulation.sql`
   - `module5_demo.sql`
   - `module6_conseils.sql`
   - `module6_demo.sql`
   - `module6_notifications.sql`
   - `module7_journal.sql`
   - `module7_demo.sql`

5. Ouvrir le projet dans le navigateur :

   `http://localhost/AgriTwin_Projet/`

La connexion à la base est configurée dans `config.php` :

- Hôte : `localhost`
- Base : `agritwin_db`
- Utilisateur : `root`
- Mot de passe : vide

**Attention :** les scripts SQL de réinstallation suppriment les tables concernées avant de les recréer. Ne les réimportez pas sur une base contenant des données à conserver sans sauvegarde.

## 4. Comptes de démonstration

Mot de passe commun : `AgriTwin2026!`

- Administrateur : `admin@agritwin.tn`
- Agriculteur : `ahmed@email.com`
- Agricultrice : `salma@email.com`

L'administrateur accède au Back Office. Les agriculteurs accèdent au Front Office.

## 5. Organisation du projet

| Dossier / fichier   | Rôle                                        |
| ------------------- | ------------------------------------------- |
| `config.php`        | Connexion à la base de données avec PDO     |
| `session.php`       | Gestion des sessions et des rôles           |
| `Model/`            | Classes représentant les entités            |
| `Controller/`       | CRUD, validations et règles métier          |
| `View/FrontOffice/` | Pages destinées aux agriculteurs            |
| `View/BackOffice/`  | Pages destinées à l'administrateur          |
| `View/layout/`      | En-têtes, pieds de page et éléments communs |
| `View/partials/`    | Formulaires et parties réutilisables        |
| `View/assets/`      | CSS, JavaScript, images et fichiers visuels |
| `database/`         | Scripts SQL                                 |
| `docs/`             | Guides et documentation                     |

## 6. Fonctionnement MVC

Le projet suit le modèle MVC :

- **Model :** représente les données et les entités.
- **View :** affiche les pages et les formulaires.
- **Controller :** reçoit les actions, vérifie les données et communique avec la base.

Le projet utilise également :

- **POO :** organisation du code avec des classes et des objets.
- **PDO :** connexion à MySQL et exécution des requêtes SQL.

## 7. Base de données

La base `agritwin_db` contient les tables des sept modules.

Les modules sont liés entre eux. Par exemple :

- Un utilisateur possède des exploitations.
- Une exploitation contient des parcelles.
- Une parcelle peut avoir des interventions, des plantations, des simulations et des observations.
- Une simulation possède un ou plusieurs résultats.

Les relations entre les tables utilisent des clés étrangères pour préserver la cohérence des données.

## 8. Fonctionnalités principales

- Inscription et connexion.
- Gestion des utilisateurs et des exploitations.
- Gestion des parcelles et interventions.
- Gestion des semences et recommandations.
- Gestion des cultures et plantations.
- Création de simulations agricoles et comparaison des résultats.
- Consultation des conseils agricoles.
- Journal de bord avec observations et actions.
- Notifications et visualisation de parcelles en 3D.

## 9. Sécurité et validation

L'application utilise plusieurs protections :

- Mots de passe sécurisés avec `password_hash()` et `password_verify()`.
- Gestion des accès selon le rôle.
- Requêtes préparées PDO contre les injections SQL.
- Protection CSRF pour les formulaires.
- `htmlspecialchars()` pour sécuriser l'affichage.
- Vérification des données en JavaScript et en PHP.
- Vérification des droits avant les modifications et suppressions.

## 10. Mot de passe oublié

La récupération ne se fait pas par e-mail.

L'utilisateur contacte l'administrateur, qui peut réinitialiser son mot de passe depuis le Back Office. Un mot de passe temporaire est généré et affiché une seule fois. L'utilisateur doit ensuite choisir un nouveau mot de passe avant d'accéder aux pages privées.

## 11. Documentation complémentaire

Le dossier `docs/` contient :

- Les explications des sept modules.
- Les tests réalisés.
- Les consignes de conformité.
- Les problèmes connus.
- Le guide d'accès depuis un téléphone.
- Les crédits des images.

---

**AgriTwin – Une plateforme pour faciliter la gestion et le suivi des activités agricoles.**
