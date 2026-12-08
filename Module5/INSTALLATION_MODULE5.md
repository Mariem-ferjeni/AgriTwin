# Installer le Module 5 dans AgriTwin_Projet

Ce ZIP contient seulement les fichiers du Module 5 et les fichiers communs modifiés, chacun à son chemin dans le projet.
**Installez d'abord les Modules 1 à 4** : ce ZIP contient des versions plus récentes des fichiers communs.

## 1. Copier les fichiers
Copiez **le contenu** du dossier `AgriTwin_Module5` dans `C:\xampp\htdocs\AgriTwin_Projet\`, puis acceptez de **remplacer** les fichiers existants.

| Fichier | État |
|---|---|
| `View/assets/scene3d.js` | **nouveau** : scène 3D Three.js (modèles des cultures, terrain, irrigation, caméra) |
| `View/partials/parcelle_3d.php` | **nouveau** : prépare les données de la scène et charge Three.js |
| `Controller/SimulationC.php` | modifié : `modele3D()` (modèle selon la culture), `lireParametres()` |
| `Controller/ResultatSimulationC.php` | modifié : la requête donne aussi la catégorie de la culture |
| `View/FrontOffice/simulation.php`, `comparer.php` | modifiés : affichent la scène 3D (une seule, ou les résultats comparés côte à côte) |
| `View/FrontOffice/mesSimulations.php` | modifié : bouton « Résultats et 3D » |
| `View/assets/style.css` | modifié (fichier commun) : cadre des scènes 3D |
| `docs/EXPLICATION_MODULE5.md` | modifié : fiche de validation |
| tous les autres fichiers | Module 5 inchangé, fourni pour que le module soit complet |

`style.css` contient le style de tous les modules (Modules 1 à 4 compris) : vous pouvez le remplacer sans rien perdre.

## 2. Mettre à jour la base
**Aucun nouveau script SQL** : la scène utilise les cultures et les résultats déjà enregistrés.
Si les tables du Module 5 n'existent pas encore, importez dans phpMyAdmin `database/module5_simulation.sql` puis `database/module5_demo.sql`.
Attention : `module5_simulation.sql` recrée les tables `simulation` et `resultat_simulation`. Ne le réimportez pas si vous voulez garder vos simulations.

## 3. Vérifier que tout fonctionne
La scène a besoin d'**Internet** : Three.js est chargé depuis unpkg.com.
1. Connectez-vous avec `ahmed@email.com` / `AgriTwin2026!` et ouvrez **Simulations**. Sous « Oliveraie saison normale », cliquez sur **Résultats et 3D** : des rangées d'oliviers avec leurs olives, et le goutte-à-goutte.
2. Glissez la souris sur la scène pour tourner autour, et utilisez la molette pour zoomer.
3. Déplacez le curseur « Irrigation (aperçu) » à 0 : le réseau d'irrigation disparaît et le sol devient clair. Mettez-le à 800 : le sol fonce et des flaques apparaissent.
4. Revenez à « Mes simulations », cochez « Comparer » sur « Pomme de terre irriguée » et « Pomme de terre en sec », puis cliquez sur **Comparer** : les 2 scènes sont côte à côte.
5. Pour voir un autre modèle : en admin, ajoutez au catalogue la culture « Palmier dattier » (Arbres fruitiers), puis créez avec Ahmed une simulation avec cette culture : la scène affiche des palmiers et leurs dattes.

Si la scène n'apparaît pas, rechargez la page avec **Ctrl + F5** : le navigateur garde parfois l'ancienne version des fichiers.
