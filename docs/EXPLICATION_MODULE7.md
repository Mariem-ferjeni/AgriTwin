# Module 7 — Journal de bord (Observation, Action_Agricole)
Fiche de préparation à la validation.

## 1. Les entités et leurs relations
```
parcelle (Module 2) 1 ──── 0..* observation 1 ──── 0..* action_agricole
```
| Table | Colonnes principales | Clé étrangère |
|---|---|---|
| `observation` | id_observation, titre, type_observation, gravite, description, date_observation, photo, id_parcelle | `id_parcelle` → parcelle (**CASCADE**) |
| `action_agricole` | id_action, nom_action, description, date_action, statut (planifiée / en cours / terminée), id_observation | `id_observation` → observation (**CASCADE**) |

- L'**agriculteur** tient le journal de ses parcelles. Il note ce qu'il **observe** (maladie, sécheresse, ravageurs, croissance, sol, irrigation…), avec une **gravité** et une **photo** facultative.
- Pour chaque observation, il enregistre les **actions** décidées (traitement, arrosage, analyse…). L'**état** de l'observation est calculé : à traiter, en traitement ou résolue.
- L'**administrateur** voit et gère toutes les observations et toutes les actions.
- **CASCADE** : une observation n'a pas de sens sans sa parcelle, ni une action sans son observation.

**La jointure à montrer** (`ObservationC::SELECT_COMPLET`) : chaque observation avec sa parcelle, son exploitation, l'agriculteur et le nombre d'actions.
```sql
SELECT o.*, p.nom AS parcelle_nom, e.nom AS exploitation_nom, e.id_utilisateur, u.nom, u.prenom,
       (SELECT COUNT(*) FROM action_agricole a WHERE a.id_observation = o.id_observation) AS nb_actions,
       (SELECT COUNT(*) FROM action_agricole a WHERE a.id_observation = o.id_observation AND a.statut = 'terminée') AS nb_terminees
FROM observation o
JOIN parcelle p     ON p.id_parcelle = o.id_parcelle
JOIN exploitation e ON e.id_exploitation = p.id_exploitation
JOIN utilisateur u  ON u.id_utilisateur = e.id_utilisateur
WHERE e.id_utilisateur = :uid
```
Les deux sous-requêtes donnent l'**état** : aucune action → « à traiter » ; toutes terminées → « résolue » ; sinon « en traitement ».

## 2. CRUD réalisé
| | Front Office (agriculteur) | Back Office (admin) |
|---|---|---|
| Observation | `journal.php` (historique par mois, filtres), `observation.php` (détail), `formObservation.php`, `supprimerObservation.php`, `journalPdf.php` (bonus) | `listeObservations.php` (filtres, « x/y terminée(s) »), `formObservation.php`, `supprimerObservation.php` |
| Action agricole | `formAction.php`, `supprimerAction.php`, `statutAction.php` (bouton « Terminée ») | `listeActions.php`, `formAction.php`, `supprimerAction.php` |

Formulaires partagés Front/Back : `View/partials/form_observation.php` (`enctype="multipart/form-data"` pour la photo) et `form_action.php`.
La fiche d'une parcelle (Module 2) a un bouton **Journal de bord** qui ouvre `journal.php?parcelle=…`.

## 3. Où sont le MVC, la POO et PDO ?
- **Model** (`Model/Observation.php`, `Model/ActionAgricole.php`) : attributs `private`, constructeur, getters et setters (**POO**).
- **Controller** (`Controller/ObservationC.php`, `Controller/ActionAgricoleC.php`) : CRUD, validation, photo, état calculé.
- **View** : les pages de `View/FrontOffice` et `View/BackOffice`.
- **PDO** : `config::getConnexion()`, puis des requêtes **préparées** (`prepare()` + `execute([...])`).

## 4. Validations (JavaScript + PHP)
| Champ | Règle |
|---|---|
| Parcelle | obligatoire, doit appartenir à l'agriculteur |
| Titre / description | 3 à 150 / 10 à 2000 caractères |
| Type, gravité, statut | pris dans une liste (`ObservationC::TYPES`, `GRAVITES`, `ActionAgricoleC::STATUTS`) |
| Date d'observation | réelle, pas dans le futur, pas après la première action |
| Photo | facultative : JPG, PNG ou WEBP, 2 Mo au plus |
| Nom de l'action | obligatoire |
| Date de l'action | pas avant l'observation, au plus 1 an après ; pas dans le futur si « terminée » |

Vérifié en JavaScript (`validerObservation`, `validerAction` dans `validation.js`), puis revérifié en PHP dans les contrôleurs.
Chaque formulaire a un jeton CSRF (`champCsrf()` / `verifierCsrf()`).

## 5. Règles de gestion
| # | Règle | Où |
|---|---|---|
| OB1 | Une observation ne se fait que sur **ses** parcelles | `ObservationC::validerObservation` |
| OB2 | Date réelle, pas dans le futur, et pas plus tardive que la première action déjà enregistrée | `validerObservation`, `premiereDateAction` |
| OB3 | Titre de 3 à 150 caractères, description de 10 à 2000 ; type et gravité pris dans des listes | `validerObservation` |
| OB4 | Photo vérifiée dans le **contenu** du fichier (`finfo`), 2 Mo au plus, nom aléatoire ; effacée du disque si on la remplace ou si on supprime l'observation. Le dossier `uploads` refuse d'exécuter du PHP (`.htaccess`) | `enregistrerPhoto`, `traiterPhoto`, `supprimerObservation` |
| OB5 | État calculé : à traiter / en traitement / résolue | `ObservationC::etat` |
| AC1 | Une action ne concerne qu'une de **ses** observations | `ActionAgricoleC::validerAction` |
| AC2 | La date de l'action n'est pas antérieure à celle de l'observation (on agit après avoir observé), et au plus 1 an plus tard | `validerAction` |
| AC3 | Une action « terminée » ne peut pas être dans le futur ; une action planifiée dépassée s'affiche « en retard » | `validerAction`, `enRetard` |

## 6. Bonus : export PDF du journal
Dans **Journal**, le bouton **Exporter en PDF** ouvre un **rapport A4** du journal de bord. Le bouton **Enregistrer en PDF** ouvre la fenêtre d'impression du navigateur ; on choisit la destination « Enregistrer au format PDF ».

**Ce que contient le rapport** :
- en-tête : logo, nom de l'agriculteur, date de l'export et filtres choisis ;
- résumé : nombre d'observations à traiter, en traitement et résolues ;
- pour chaque observation : titre, état, date, parcelle et exploitation, type, gravité, description, **photo** si elle existe, et le **tableau de ses actions** (date, action, description, statut ou « en retard ») ;
- pied de page « document généré le … ».

**Les mêmes filtres que le journal** : si l'agriculteur a filtré par parcelle, type ou gravité, le bouton transmet ces filtres (`http_build_query($_GET)`) et le PDF ne contient que ces observations.

**Le code** :
- `View/FrontOffice/journalPdf.php` : réutilise `ObservationC::listeObservations` et `ActionAgricoleC::listeActions` (les mêmes requêtes que le journal, filtrées par l'agriculteur de la session). Il n'y a **aucune nouvelle requête SQL** ni de nouvelle table.
- `View/assets/style.css` : la section « Module 7 » met en page la feuille. `@media print` cache les boutons, fixe le format A4 (`@page`) et empêche qu'une observation soit coupée entre deux pages (`break-inside: avoid`).
- `View/FrontOffice/journal.php` : le bouton ; `View/layout/icones.php` : l'icône `pdf`.

**Pourquoi le navigateur plutôt qu'une bibliothèque PHP (FPDF, TCPDF) ?** Le PDF est fabriqué par le moteur d'impression du navigateur. On n'ajoute aucun fichier externe au projet, les accents et les photos fonctionnent directement, et le rapport utilise le même HTML et le même CSS que le reste du site.

## 7. Démonstration devant le professeur (5 minutes)
1. Se connecter avec `ahmed@email.com` / `AgriTwin2026!` et ouvrir **Journal** : l'historique est classé par mois, avec l'état de chaque observation et ses actions.
2. Cliquer sur « Nouvelle observation » et envoyer le formulaire vide → **erreurs JS**. Mettre une date future → refusé (OB2).
3. Ajouter une observation avec une **photo** : elle s'affiche dans le détail.
4. Ajouter une action datée avant l'observation → refusé (AC2). L'ajouter à la date du jour, puis cliquer sur **Terminée** : l'observation devient « résolue ».
5. Filtrer le journal par gravité « moyenne », puis cliquer sur **Exporter en PDF** → **Enregistrer en PDF** : le fichier ne contient que les observations filtrées, avec leurs actions et la photo.
6. Se connecter avec `admin@agritwin.tn` / `AgriTwin2026!` et ouvrir **Observations** : on voit tous les agriculteurs (JOIN), les filtres par gravité et la colonne « x/y terminée(s) ».

## 8. Questions probables du professeur
- **Pourquoi CASCADE et pas RESTRICT vers la parcelle ?** Avec RESTRICT, on ne pourrait plus supprimer une parcelle qui a un journal (le Module 2 serait bloqué). Un journal sans parcelle n'a pas de sens.
- **Pourquoi l'état n'est-il pas une colonne ?** Il se déduit des actions. Une colonne pourrait ne plus correspondre aux actions ; le calcul est toujours juste.
- **Comment la photo est-elle sécurisée ?** Le type est lu dans le contenu (`finfo`), pas dans le nom ; le fichier reçoit un nom aléatoire ; `.htaccess` interdit d'exécuter du PHP dans `uploads`.
- **Le PDF est-il généré par le serveur ?** Non : le serveur produit une page HTML au format A4, et le navigateur la convertit en PDF avec `window.print()`. C'est le même principe que « Imprimer » puis « Enregistrer au format PDF ».
- **Un agriculteur peut-il exporter le journal d'un autre ?** Non : `journalPdf.php` appelle `exigerAgriculteur()` et filtre par `$_SESSION['id']`. Même avec l'identifiant d'une parcelle d'un autre dans l'URL, le rapport est vide.
- **À quoi sert `@media print` ?** Ces règles CSS ne s'appliquent qu'à l'impression : les boutons disparaissent, la feuille prend toute la page A4 et une observation n'est jamais coupée en deux.
- **Pourquoi `htmlspecialchars` dans le rapport ?** Les textes viennent des utilisateurs : une balise `<script>` dans un titre doit s'afficher comme du texte, pas s'exécuter.

## 9. Tests réalisés (XAMPP, PHP 8.1, MariaDB)
| Test | Résultat |
|---|---|
| `php -l`, import SQL, toutes les pages en 200 sans avertissement | ✅ |
| OB1 (parcelle de Salma), OB2 (date future, date après la 1ʳᵉ action) | ✅ refusés |
| OB4 : script PHP renommé `.jpg` → refusé, aucun fichier écrit ; vraie image PNG → enregistrée et affichée | ✅ |
| Un fichier `.php` déposé dans `uploads` ne s'exécute pas (403) | ✅ |
| AC1 (observation de Salma), AC2 (avant l'observation), AC3 (« terminée » dans le futur, y compris via le bouton « Terminée ») | ✅ refusés |
| Supprimer une observation → ses actions et sa photo sont effacées ; supprimer une parcelle → son journal est effacé | ✅ cascade |
| Bonus : PDF réel produit par Edge (2 pages A4 pour Ahmed) : boutons absents, accents corrects, aucune observation coupée | ✅ |
| Bonus : filtres parcelle et gravité repris dans le PDF ; photo affichée dans le rapport | ✅ |
| Bonus : Salma ne voit que ses 2 observations ; parcelle de Salma demandée par Ahmed → rapport vide ; non connecté ou admin → redirection ; `<script>` dans un filtre affiché comme du texte | ✅ |
| Affichage ordinateur et téléphone | ✅ |
