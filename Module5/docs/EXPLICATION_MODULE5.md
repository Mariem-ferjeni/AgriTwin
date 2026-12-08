# Module 5 — Simulation et résultats (Simulation, Résultat_Simulation)
Fiche de préparation à la validation.

## 1. Les entités et leurs relations
```
parcelle (M2) 1 ── 0..* simulation 0..* ── 1 culture (M4)        simulation 1 ── 1..* resultat_simulation
```
| Table | Colonnes principales | Clé étrangère |
|---|---|---|
| `simulation` | id_simulation, nom, date_creation, superficie, pluie_mm, temperature, irrigation_mm, engrais_kg_ha, variation_prix, id_parcelle, id_culture — `UNIQUE(id_parcelle, nom)` | `id_parcelle` → parcelle (`CASCADE`), `id_culture` → culture (`RESTRICT`) |
| `resultat_simulation` | id_resultat, date_calcul, parametres (résumé figé), rendement, production, eau_m3, cout, revenu, marge, risque, commentaire, retenu, id_simulation | `id_simulation` → simulation (`CASCADE`) |

- L'**agriculteur** crée une simulation : une culture sur une de ses parcelles, avec des paramètres (surface, pluie, température, irrigation, engrais, prix).
- À chaque enregistrement, le serveur **calcule un nouveau résultat** (rendement, production, eau, coût, revenu, marge, risque). Chaque calcul est gardé : c'est l'historique.
- L'agriculteur peut annoter un résultat, en **retenir** un et **comparer** 2 à 4 résultats. L'**admin** gère toutes les simulations et tous les résultats.
- `parametres` est gardé dans chaque résultat : si l'on change la simulation, les anciens résultats gardent les valeurs qui ont servi au calcul.

**La jointure à montrer** (`SimulationC::SELECT_COMPLET`) : chaque simulation avec son **dernier** résultat.
```sql
SELECT s.*, p.nom AS parcelle_nom, c.nom AS culture_nom, k.nom_categorie, r.rendement, r.marge, r.risque
FROM simulation s
JOIN parcelle p          ON p.id_parcelle = s.id_parcelle
JOIN exploitation e      ON e.id_exploitation = p.id_exploitation
JOIN utilisateur u       ON u.id_utilisateur = e.id_utilisateur
JOIN culture c           ON c.id_culture = s.id_culture
JOIN categorie_culture k ON k.id_categorie = c.id_categorie
LEFT JOIN resultat_simulation r ON r.id_resultat =
     (SELECT MAX(id_resultat) FROM resultat_simulation WHERE id_simulation = s.id_simulation)
```

## 2. CRUD réalisé
| | Front Office (agriculteur) | Back Office (admin) |
|---|---|---|
| Simulation | `mesSimulations.php`, `simulation.php` (détail + 3D), `formSimulation.php`, `supprimerSimulation.php` | `listeSimulations.php` (filtre culture), `formSimulation.php`, `supprimerSimulation.php` |
| Résultat | créé par le calcul ; `formResultat.php` (annoter, retenir), `supprimerResultat.php`, `comparer.php` | `listeResultats.php` (statistiques, filtre risque), `formResultat.php`, `supprimerResultat.php` |

Formulaires partagés Front/Back : `View/partials/form_simulation.php` (avec des boutons de saison : année sèche, normale, pluvieuse, canicule) et `form_resultat.php`.

## 3. Où sont le MVC, la POO et PDO ?
- **Model** (`Model/Simulation.php`, `Model/ResultatSimulation.php`) : attributs `private`, constructeur, getters et setters (**POO**).
- **Controller** (`Controller/SimulationC.php`, `Controller/ResultatSimulationC.php`) : CRUD, validation et moteur de calcul.
- **View** : les pages de `View/FrontOffice` et `View/BackOffice`.
- **PDO** : `config::getConnexion()`, puis des requêtes **préparées** (`prepare()` + `execute([...])`).

## 4. Validations (JavaScript + PHP)
| Champ | Règle |
|---|---|
| Nom | obligatoire, unique sur la parcelle |
| Parcelle, culture | obligatoires ; la parcelle doit appartenir à l'agriculteur |
| Surface | > 0 et pas plus grande que la parcelle |
| Pluie / température / irrigation | 0 à 2000 mm / −5 à 50 °C / 0 à 1500 mm |
| Engrais / variation du prix | 0 à 400 kg/ha / −50 à +100 % |
| Commentaire d'un résultat | 255 caractères au maximum |
| Comparaison | 2 à 4 résultats cochés |

Vérifié en JavaScript (`validation.js`), puis revérifié en PHP dans les contrôleurs.

## 5. Règles de gestion et moteur de calcul
| # | Règle |
|---|---|
| SI1 | Un agriculteur ne simule que sur **ses** parcelles et ne voit que **ses** simulations |
| SI2 | Surface > 0 et ≤ superficie de la parcelle |
| SI3 | Paramètres dans les bornes du tableau ci-dessus |
| SI4 | Nom unique sur une parcelle (PHP + `UNIQUE`) |
| SI5 | La culture doit exister ; une culture simulée ne peut pas être supprimée (`RESTRICT`) |
| R1 | Le résultat est **toujours calculé par le serveur** ; chaque enregistrement ajoute un résultat |
| R2 | Une simulation garde toujours **au moins un** résultat |
| R3 | Un seul résultat **retenu** par simulation |
| R4 | Commentaire de 255 caractères au plus |
| R5 | Comparaison de 2 à 4 résultats, **seulement les siens** |

**Le calcul** (`SimulationC::calculerValeurs`, fonction statique sans accès à la base) :
- valeurs de référence par catégorie (ex. maraîchage : 35 t/ha, besoin 550 mm, 450 DT/t) ;
- facteur eau = min(1, (pluie + irrigation) / besoin), 0,9 en cas d'excès d'eau ;
- facteur température = 1 − 0,025 × |T − 20 °C| (minimum 0,5) ; facteur engrais = de 0,85 à 1,10 ;
- rendement = rendement de référence × les 3 facteurs ; revenu, coût et marge en découlent ;
- risque selon facteur eau × facteur température : < 0,6 élevé, < 0,8 moyen, sinon faible.

## 6. Bonus : scène 3D interactive selon la culture (Three.js)
La parcelle simulée est dessinée en **vraie 3D** : on tourne autour à la souris (ou au doigt) et on zoome avec la molette. Le **modèle change automatiquement selon la culture** de la simulation ; l'utilisateur ne choisit rien.

**Où la voir** :
- sur le **détail d'une simulation** (bouton « Résultats et 3D ») : la scène du dernier résultat ;
- sur la page **Comparer** : 2 à 4 scènes côte à côte (par exemple irrigué contre non irrigué).

**Comment le système trouve le modèle** :
1. La simulation est liée à une culture par `simulation.id_culture` → `culture.nom` (JOIN déjà présent).
2. `SimulationC::modele3D($nomCulture)` cherche un mot du nom dans la constante `MODELES_3D` : « tomate » → tomate, « olivier » → olivier, « palmier » ou « dattier » → palmier, « grenad » → grenadier, « citron » → citronnier, « oranger », « pommier », « vigne » ou « raisin », « blé » / « orge » → céréale.
3. Sinon : le modèle **générique** (un plant), qui sert de remplacement pour toute nouvelle culture. « Pomme de terre » ne contient pas « pommier » : elle reçoit bien le modèle générique.

**Ce que montre la scène** (tout vient du résultat enregistré, relu par `SimulationC::lireParametres`) :
| Élément | Donnée utilisée |
|---|---|
| Modèle des plantes (tomates rouges et vertes, oliviers et olives, palmiers et dattes, grenades, citrons, oranges, pommes, vigne et raisin, épis, plant générique) | culture |
| Nombre de rangées (3 à 7) | superficie |
| Taille des plantes et nombre de fruits | rendement / rendement de référence |
| Couleur du sol (sable → brun foncé) | (pluie + irrigation) / besoin en eau |
| Réseau d'irrigation : citerne, tuyaux de goutte-à-goutte, gouttes animées, flaques | irrigation |

Le curseur « Irrigation (aperçu) » change le dessin **en direct** : à 0 mm, le réseau disparaît et le sol sèche ; plus on irrigue, plus le sol fonce et plus il y a de gouttes et de flaques. C'est un aperçu : pour recalculer le rendement, on modifie la simulation.

**Le code** :
- `View/partials/parcelle_3d.php` prépare les données en PHP et les met dans `data-scene` (JSON) ; il charge Three.js depuis Internet (`importmap`).
- `View/assets/scene3d.js` construit la scène :
  - des **briques** (`boule`, `tige`) ;
  - **un modèle par culture**, tous des formes simples de Three.js (sphères, cylindres, cônes), sans fichier de modèle à télécharger ;
  - le **terrain** et les rangées, puis l'**irrigation** ;
  - la **lumière** : ciel + soleil avec ombres ;
  - la **caméra** avec `OrbitControls` (rotation, zoom, rotation automatique jusqu'au premier clic).
- Sans Internet, un message remplace la scène ; sans WebGL, un autre message. Le reste de la page fonctionne.

## 7. Démonstration devant le professeur (5 minutes)
1. Se connecter avec `ahmed@email.com` / `AgriTwin2026!` et ouvrir **Simulations** : chaque carte montre le dernier résultat.
2. « Nouvelle simulation », cliquer sur « Année sèche » : la pluie, la température et le prix se remplissent. Mettre 9 ha sur la Parcelle Nord (4 ha) → erreur (SI2). Corriger et enregistrer.
3. Ouvrir « Oliveraie saison normale » avec **Résultats et 3D** : des oliviers avec leurs olives. Tourner autour avec la souris, zoomer avec la molette. Déplacer le curseur d'irrigation de 0 à 800 mm.
4. « Changer les paramètres et recalculer » avec « Année pluvieuse » : un 2ᵉ résultat s'ajoute à l'historique.
5. Dans « Mes simulations », cocher « Pomme de terre irriguée » et « Pomme de terre en sec », puis **Comparer** : les 2 scènes côte à côte (grands plants sur sol humide contre petits plants sur sol sec). Essayer de supprimer le dernier résultat restant → refusé (R2).
6. Montrer le modèle automatique : en admin, ajouter au catalogue la culture « Palmier dattier » (catégorie Arbres fruitiers), puis, avec Ahmed, créer une simulation avec cette culture : la scène affiche des palmiers et leurs dattes.
7. Se connecter avec `admin@agritwin.tn` / `AgriTwin2026!` et ouvrir **Résultats** : statistiques et filtre par risque.

## 8. Questions probables du professeur
- **Pourquoi deux tables au lieu de mettre les résultats dans `simulation` ?** Une simulation a plusieurs résultats dans le temps (1..*). On garde l'historique pour comparer les scénarios.
- **Pourquoi ne pas faire confiance aux chiffres du formulaire ?** L'utilisateur pourrait les modifier dans le HTML. Le formulaire n'envoie que les paramètres ; le calcul se fait en PHP.
- **Comment est choisi le « dernier » résultat ?** `MAX(id_resultat)` : l'identifiant auto-incrémenté le plus grand est le plus récent.
- **Comment la scène sait-elle quelle culture dessiner ?** La simulation contient `id_culture`. Le JOIN donne le nom de la culture, et `modele3D()` en déduit le modèle. Rien n'est choisi par l'utilisateur.
- **Que se passe-t-il pour une culture sans modèle (luzerne, piment) ?** `modele3D()` renvoie « generique » : la scène affiche un plant simple. Côté JavaScript, un modèle inconnu utilise aussi le générique.
- **Pourquoi pas de fichiers de modèles 3D (.glb) ?** Les plantes sont construites avec des formes de base de Three.js. Il n'y a rien à télécharger ni de licence à vérifier, et chaque modèle tient en quelques lignes.
- **Comment les données PHP arrivent-elles dans le JavaScript ?** `json_encode` dans l'attribut `data-scene`, puis `JSON.parse(div.dataset.scene)` dans `scene3d.js`.
- **Que fait `OrbitControls` ?** C'est un module de Three.js qui fait tourner la caméra autour d'un point quand on glisse la souris, et qui zoome avec la molette.
- **Le curseur d'irrigation recalcule-t-il le rendement ?** Non : il ne change que le dessin. Le rendement est toujours calculé par le serveur (règle R1).
