# AgriTwin — Plateforme de suivi agricole (PHP / MySQL)

Application web en **MVC + POO + PDO** (style du cours, chapitres 5 et 6).
Une seule base `agritwin_db`, une seule authentification, les mêmes utilisateurs et rôles pour tous les modules.

| Module | Fonctionnalité | Entités | État |
|---|---|---|---|
| 1 | Utilisateurs et exploitations | Utilisateur, Exploitation | ✅ terminé et testé |
| 2 | Gestion des parcelles | Exploitation, **Parcelle**, **Intervention** | ✅ terminé et testé |
| 3 | Semences et adaptabilité | Parcelle, **Semence**, **Recommandation_Semence** | ✅ terminé et testé |
| 4 | Gestion des cultures | **Catégorie_Culture**, **Culture**, Parcelle, **Plantation** | ✅ terminé et testé |
| 5 | Simulation et résultats | Parcelle, Culture, **Simulation**, **Résultat_Simulation** | ✅ terminé et testé |
| 6 | Conseils agricoles | Utilisateur, **Conseil_Agricole**, **Catégorie_Conseil** | ✅ corrigé, intégré et testé |
| 7 | Journal de bord | **Observation**, **Action_Agricole** | ✅ corrigé, intégré et testé |

## Installation (XAMPP)
1. Copier le dossier du projet dans `C:\xampp\htdocs\` (ex. `C:\xampp\htdocs\AgriTwin_Projet`).
2. Démarrer **Apache** et **MySQL**.
3. Dans phpMyAdmin > **Importer**, dans cet ordre :
   1. `database/agritwin_db.sql` — crée la base + Module 1 (utilisateur, exploitation)
      puis `database/module1_motdepasse.sql` — colonnes du mot de passe oublié (bonus Module 1)
   2. `database/module2_parcelles.sql` puis `module2_demo.sql` — parcelles et interventions
      puis `database/module2_carte.sql` — position GPS des parcelles (bonus Module 2 : carte)
   3. `database/module3_semences.sql` puis `module3_demo.sql` — semences et recommandations
   4. `database/module4_cultures.sql` puis `module4_demo.sql` — catégories, cultures, plantations
   5. `database/module5_simulation.sql` puis `module5_demo.sql` — simulations et résultats
   6. `database/module6_conseils.sql` puis `module6_demo.sql` — catégories de conseils et conseils
      puis `database/module6_notifications.sql` — notifications (bonus Module 6 : cloche)
   7. `database/module7_journal.sql` puis `module7_demo.sql` — observations et actions agricoles
4. Ouvrir http://localhost/AgriTwin_Projet/

Chaque script peut être réimporté : il supprime d'abord ses propres tables (clés étrangères désactivées pendant les `DROP`).
Connexion à la base : `config.php` (`localhost`, base `agritwin_db`, utilisateur `root`, sans mot de passe).

## Comptes de démonstration
Mot de passe commun : `AgriTwin2026!`
- Administrateur : `admin@agritwin.tn` → arrive dans le Back Office
- Agriculteurs : `ahmed@email.com` (2 exploitations, 4 parcelles), `salma@email.com` (1 exploitation, 2 parcelles)

## Base de données
```
utilisateur 1 ── 0..* exploitation 1 ── 0..* parcelle 1 ── 0..* intervention                     (M1, M2)
                                     parcelle 1 ── 0..* recommandation_semence 0..* ── 1 semence  (M3)
                                     parcelle 1 ── 0..* plantation 0..* ── 1 culture 0..* ── 1 categorie_culture (M4)
                                     parcelle 1 ── 0..* simulation 0..* ── 1 culture             (M5)
                                                       simulation 1 ── 1..* resultat_simulation   (M5)
                                     parcelle 1 ── 0..* observation 1 ── 0..* action_agricole     (M7)
utilisateur 1 ── 0..* conseil_agricole 0..* ── 1 categorie_conseil                                 (M6)
```
Clés étrangères en `ON DELETE CASCADE` (on supprime le parent → les enfants partent aussi),
sauf vers le **catalogue** en `RESTRICT` : `recommandation_semence → semence`, `culture → categorie_culture`,
`plantation → culture`, `simulation → culture`, `conseil_agricole → categorie_conseil` (on ne supprime pas un élément du catalogue encore utilisé).
Les tables du Module 1 ne sont pas modifiées.

## Organisation des fichiers
```
config.php                     connexion PDO unique : config::getConnexion()
session.php                    sessions, rôles, jeton CSRF, messages
Model/                         entités (attributs privés + getters/setters)
    Utilisateur  Exploitation  Parcelle  Intervention  Semence  RecommandationSemence
    CategorieCulture  Culture  Plantation  Simulation  ResultatSimulation
    CategorieConseil  ConseilAgricole  Observation  ActionAgricole
Controller/                    CRUD + validation PHP + règles métier
    UtilisateurC  ExploitationC  ParcelleC  InterventionC  SemenceC  RecommandationSemenceC
    CategorieCultureC  CultureC  PlantationC  SimulationC (+ moteur de calcul)  ResultatSimulationC
    CategorieConseilC  ConseilAgricoleC  ObservationC (+ photo)  ActionAgricoleC
View/layout/                   haut et bas de page communs (menu Front, barre latérale Back, icônes, images)
View/partials/                 formulaires partagés Front/Back
View/FrontOffice/              espace agriculteur
View/BackOffice/               espace administrateur
View/assets/                   style.css, validation.js, logo, images/ (photos réelles + cultures/), uploads/ (photos du journal)
database/                      scripts SQL (une migration + une démo par module)
docs/                          fiches de soutenance par module, GitHub Project, commandes Git
```

## Pages
| Module | Front Office (agriculteur) | Back Office (admin) |
|---|---|---|
| 1 | `connexion`, `inscription`, `profil`, `mesExploitations`, `formExploitation`, `supprimerExploitation` | `listeUtilisateurs`, `ajouterUtilisateur`, `modifierUtilisateur`, `supprimerUtilisateur`, `listeExploitations`, `formExploitation`, `supprimerExploitation` |
| 2 | `mesParcelles`, `parcelle` (fiche + interventions), `formParcelle`, `supprimerParcelle`, `formIntervention`, `supprimerIntervention` | `listeParcelles`, `formParcelle`, `supprimerParcelle`, `listeInterventions`, `formIntervention`, `supprimerIntervention` |
| 3 | `recommandations` (classement par parcelle), `ajouterRecommandation`, `formRecommandation`, `supprimerRecommandation`, `semences` | `listeSemences`, `formSemence`, `supprimerSemence`, `listeRecommandations`, `formRecommandation`, `supprimerRecommandation` |
| 4 | `catalogue`, `mesPlantations`, `formPlantation`, `supprimerPlantation` | `listeCategoriesCulture`, `formCategorieCulture`, `supprimerCategorieCulture`, `listeCultures`, `formCulture`, `supprimerCulture`, `listePlantations`, `formPlantation`, `supprimerPlantation` |
| 5 | `mesSimulations`, `simulation` (détail + historique), `formSimulation`, `supprimerSimulation`, `formResultat`, `supprimerResultat`, `comparer` | `listeSimulations`, `formSimulation`, `supprimerSimulation`, `listeResultats`, `formResultat`, `supprimerResultat` |
| 6 | `conseils` (bibliothèque + « pour vos cultures »), `conseil`, `mesConseils`, `formConseil`, `supprimerConseil` | `listeCategoriesConseil`, `formCategorieConseil`, `supprimerCategorieConseil`, `listeConseils`, `formConseil`, `supprimerConseil`, `statutConseil` |
| 7 | `journal` (historique), `observation`, `formObservation`, `supprimerObservation`, `formAction`, `supprimerAction`, `statutAction` | `listeObservations`, `formObservation`, `supprimerObservation`, `listeActions`, `formAction`, `supprimerAction` |

## Règles métier
| # | Règle | Où |
|---|---|---|
| R1 | Lien « mot de passe oublié » valable 30 min, à usage unique (empreinte sha256 en base) | `UtilisateurC::creerJeton`, `getUtilisateurParJeton` |
| U1 | L'inscription crée toujours un agriculteur ; un admin ne peut ni se supprimer ni perdre son rôle | `inscription.php`, `supprimerUtilisateur.php`, `modifierUtilisateur.php` |
| E1 | Un agriculteur ne voit et ne modifie que **ses** exploitations ; le propriétaire choisi par l'admin doit être un agriculteur | `ExploitationC` |
| P1 | Un agriculteur ne voit et ne modifie que les parcelles de **ses** exploitations | `ParcelleC::getParcelle / validerParcelle` |
| P2 | Σ superficies des parcelles ≤ superficie de l'exploitation | `ParcelleC::validerParcelle`, `ExploitationC::validerExploitation` |
| P3 | Superficie > 0 ; type de sol ∈ {argileux, sableux, limoneux, calcaire, humifère} | `ParcelleC::validerParcelle` |
| P4 | Nom de parcelle unique dans une exploitation | `ParcelleC::validerParcelle` + `UNIQUE` |
| P5 | Position GPS facultative : latitude et longitude ensemble, en Tunisie | `ParcelleC::validerParcelle` + `validerParcelle()` JS |
| I1 | Intervention seulement sur **ses** parcelles | `InterventionC::validerIntervention` |
| I2 | Type et statut pris dans une liste | `InterventionC::validerIntervention` |
| I3 | « réalisée » → date ≤ aujourd'hui ; « planifiée » → date entre aujourd'hui et +2 ans | `InterventionC::validerIntervention` |
| I4 | Coût de 0 à 100 000 DT | `InterventionC::validerIntervention` |
| I5 | Pas deux fois le même type le même jour sur une parcelle | `InterventionC::validerIntervention` + `UNIQUE` |
| SE1 | (nom, variété) de semence unique | `SemenceC::validerSemence` + `UNIQUE` |
| SE2 | Type pris dans une liste, au moins un sol adapté, résistance de 1 à 5 | `SemenceC::validerSemence` |
| SE3 | Semence encore recommandée → suppression refusée | `SemenceC::supprimerSemence` + `RESTRICT` |
| RS1 | Recommandation seulement pour **ses** parcelles | `RecommandationSemenceC::validerRecommandation` |
| RS2 | Une semence n'est recommandée qu'une fois par parcelle | `validerRecommandation` + `UNIQUE` |
| RS3 | Niveau d'adaptabilité calculé par le serveur (sol + résistance), recalculé si la semence change | `calculerNiveau`, `recalculerSemence` |
| RS4 | Impossible d'accepter une semence peu adaptée (< 50/100) | `validerRecommandation` |
| CA1 | Nom de catégorie de culture unique | `CategorieCultureC::validerCategorie` + `UNIQUE` |
| CA2 | Catégorie non vide → suppression refusée | `CategorieCultureC::supprimerCategorie` + `RESTRICT` |
| CU1 | (nom, variété) de culture unique | `CultureC::validerCulture` + `UNIQUE` |
| CU2 | Type et saison pris dans une liste, cycle de 1 à 3650 jours | `CultureC::validerCulture` |
| CU3 | Culture plantée ou simulée → suppression refusée | `CultureC::supprimerCulture` + `RESTRICT` |
| PL1 | Plantation seulement sur **ses** parcelles | `PlantationC::validerPlantation` |
| PL2 | Σ surfaces plantées ≤ superficie de la parcelle | `PlantationC::validerPlantation`, `ParcelleC::validerParcelle` |
| PL3 | Date de plantation pas dans le futur ; récolte = date + cycle (`DATE_ADD`) | `PlantationC` |
| SI1 | Simulation seulement sur **ses** parcelles | `SimulationC::getSimulation / validerSimulation` |
| SI2 | Surface simulée > 0 et ≤ superficie de la parcelle | `SimulationC::validerSimulation` |
| SI3 | Pluie 0-2000 mm, température −5..50 °C, irrigation 0-1500 mm, engrais 0-400 kg/ha, prix −50..+100 % | `SimulationC::validerSimulation` |
| SI4 | Nom de simulation unique sur une parcelle | `SimulationC::validerSimulation` + `UNIQUE` |
| SI5 | La culture doit exister | `SimulationC::validerSimulation` |
| R1 | Chaque enregistrement crée un résultat **calculé par le serveur** | `ResultatSimulationC::calculerEtAjouter` |
| R2 | Une simulation garde toujours au moins un résultat | `ResultatSimulationC::supprimerResultat` |
| R3 | Un seul résultat retenu par simulation | `ResultatSimulationC::modifierResultat` |
| R4 | Commentaire ≤ 255 caractères | `ResultatSimulationC::validerCommentaire` |
| R5 | Comparaison de 2 à 4 de **ses** résultats | `ResultatSimulationC::resultatsAComparer` |
| CC1 | Nom de catégorie de conseils unique (3 à 60 caractères) | `CategorieConseilC::validerCategorie` + `UNIQUE` |
| CC2 | Catégorie de conseils non vide → suppression refusée | `CategorieConseilC::supprimerCategorie` + `RESTRICT` |
| CO1 | Titre de conseil unique (5 à 150), contenu de 20 à 3000 caractères | `ConseilAgricoleC::validerConseil` + `UNIQUE` |
| CO2 | Catégorie existante ; type de culture, saison et statut pris dans des listes | `ConseilAgricoleC::validerConseil` |
| CO3 | Un conseil d'agriculteur est toujours « en attente » ; seul l'admin publie | `FrontOffice/formConseil.php` |
| CO4 | Un agriculteur ne modifie et ne supprime que **ses** conseils | `formConseil.php`, `supprimerConseil.php` |
| CO5 | Date de publication fixée par le serveur au moment de la publication | `ConseilAgricoleC::ajouterConseil / changerStatut` |
| CO6 | Seuls les conseils publiés sont visibles par tous | `conseils.php`, `conseil.php` |
| OB1 | Observation seulement sur **ses** parcelles | `ObservationC::validerObservation` |
| OB2 | Date d'observation pas dans le futur, ni après sa première action | `ObservationC::validerObservation` |
| OB3 | Titre 3-150, description 10-2000, type et gravité pris dans des listes | `ObservationC::validerObservation` |
| OB4 | Photo JPG/PNG/WEBP de 2 Mo au plus, type vérifié dans le contenu, nom aléatoire | `ObservationC::enregistrerPhoto` |
| OB5 | État calculé : à traiter / en traitement / résolue | `ObservationC::etat` |
| AC1 | Action seulement sur **ses** observations | `ActionAgricoleC::validerAction` |
| AC2 | Action pas antérieure à l'observation (et au plus +1 an) | `ActionAgricoleC::validerAction` |
| AC3 | Action « terminée » pas dans le futur ; une action planifiée dépassée est « en retard » | `ActionAgricoleC::validerAction / enRetard` |

Détails, requêtes et scénarios de démonstration : `docs/EXPLICATION_MODULE1.md` à `docs/EXPLICATION_MODULE7.md`.

## Design
Thème **clair et naturel** (`View/assets/style.css`) avec de **vraies photos** :
- fond crème avec de légers halos sauge et doré, cartes blanches, panneaux en verre clair (`backdrop-filter`) pour le menu et la barre latérale ;
- chaque bandeau de page a une photo agricole qui se fond à droite (`View/assets/images/champ.jpg`, `tracteur.jpg`, `mains.jpg`, `arrosage.jpg`) ;
- **chaque culture a sa photo réelle** (`View/assets/images/cultures/` : blé dur, olivier, oranger, tomate…). La fonction `imageCulture($nom)` (`View/layout/images.php`) transforme le nom en fichier (« Blé dur » → `ble-dur.jpg`) et prend `defaut.jpg` s'il n'existe pas ;
- **exploitations et parcelles** affichent la photo de leur **culture principale** (la plantation la plus grande, calculée par `PlantationC::culturesPrincipales()` avec des JOIN) : une oliveraie montre des oliviers, une parcelle de blé montre du blé ;
- tuiles colorées (vert, terre cuite, sable), boutons en pilule, et sur **téléphone** le menu du Front Office devient une barre d'icônes en bas de l'écran.

Pour ajouter la photo d'une nouvelle culture : déposer `nom-de-la-culture.jpg` (minuscules, sans accents, tirets) dans `View/assets/images/cultures/`.
Sources et licences des photos : [`docs/CREDITS_IMAGES.md`](docs/CREDITS_IMAGES.md).

## Sécurité
- Mots de passe : `password_hash()` / `password_verify()`.
- Sessions : `session_regenerate_id()` à la connexion ; `exigerConnexion()`, `exigerAgriculteur()`, `exigerAdmin()`.
- **CSRF** : chaque formulaire POST contient `champCsrf()` ; chaque traitement appelle `verifierCsrf()` (sinon erreur 403).
- Requêtes préparées PDO partout (`prepare` / `execute`) → pas d'injection SQL.
- `htmlspecialchars()` à l'affichage → pas de XSS.
- Le propriétaire est pris dans la **session**, jamais dans le formulaire (Front Office).
- Suppressions uniquement en POST, avec confirmation.

## Validation
Chaque formulaire est validé deux fois avec les mêmes règles :
- **JavaScript** (`View/assets/validation.js`) : `validerUtilisateur`, `validerConnexion`, `validerExploitation`, `validerParcelle`, `validerIntervention`, `validerSemence`, `validerRecommandation`, `validerCategorieCulture`, `validerCulture`, `validerPlantation`, `validerSimulation`, `validerResultat`, `validerComparaison`, `validerCategorieConseil`, `validerConseil`, `validerObservation`, `validerAction` — appelées par `onsubmit`, message sous le champ, champ en rouge.
- **PHP** (contrôleurs) : `validerXxx()` revérifie tout côté serveur, même si le JavaScript est désactivé.
