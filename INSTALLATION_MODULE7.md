# Installer le Module 7 dans AgriTwin_Projet

Ce ZIP contient seulement les fichiers du Module 7 et les fichiers communs modifiés, chacun à son chemin dans le projet.
**Installez d'abord les Modules 1 à 6** : ce ZIP contient des versions plus récentes des fichiers communs.

## 1. Copier les fichiers
Copiez **le contenu** du dossier `AgriTwin_Module7` dans `C:\xampp\htdocs\AgriTwin_Projet\`, puis acceptez de **remplacer** les fichiers existants.

| Fichier | État |
|---|---|
| `View/FrontOffice/journalPdf.php` | **nouveau** : rapport A4 du journal de bord, à enregistrer en PDF |
| `View/FrontOffice/journal.php` | modifié : bouton « Exporter en PDF » (garde les filtres choisis) |
| `View/layout/icones.php` | modifié (fichier commun) : icône `pdf` |
| `View/assets/style.css` | modifié (fichier commun) : mise en page du rapport et règles d'impression (`@media print`) |
| `docs/EXPLICATION_MODULE7.md` | modifié : fiche de validation |
| tous les autres fichiers | Module 7 inchangé, fourni pour que le module soit complet |

`style.css` et `icones.php` contiennent le code de tous les modules (Modules 1 à 6 compris) : vous pouvez les remplacer sans rien perdre.

## 2. Mettre à jour la base
**Aucun nouveau script SQL** : le rapport lit les observations et les actions déjà enregistrées.
Si les tables du Module 7 n'existent pas encore, importez dans phpMyAdmin `database/module7_journal.sql` puis `database/module7_demo.sql`.
Attention : `module7_journal.sql` recrée les tables `observation` et `action_agricole`. Ne le réimportez pas si vous voulez garder votre journal.

## 3. Vérifier que tout fonctionne
1. Connectez-vous avec `ahmed@email.com` / `AgriTwin2026!` et ouvrez **Journal**.
2. Choisissez la gravité « Moyenne », cliquez sur **Filtrer**, puis sur **Exporter en PDF** : le rapport s'ouvre dans un nouvel onglet avec les 2 observations filtrées et leurs actions.
3. Cliquez sur **Enregistrer en PDF**, choisissez la destination « Enregistrer au format PDF », puis **Enregistrer** : les boutons n'apparaissent pas dans le fichier.

Si le bouton n'apparaît pas, ou si le rapport n'a pas de mise en page, rechargez la page avec **Ctrl + F5**.
