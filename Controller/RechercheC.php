<?php
// Contrôleur de la recherche globale : un mot est cherché dans toutes les rubriques du site.
// Il n'écrit aucune requête SQL : il réutilise les méthodes liste…() des autres contrôleurs,
// donc les mêmes règles d'accès (l'agriculteur ne lit que SES données grâce à son id).
require_once __DIR__ . '/ExploitationC.php';
require_once __DIR__ . '/ParcelleC.php';
require_once __DIR__ . '/InterventionC.php';
require_once __DIR__ . '/PlantationC.php';
require_once __DIR__ . '/SimulationC.php';
require_once __DIR__ . '/ObservationC.php';
require_once __DIR__ . '/ActionAgricoleC.php';
require_once __DIR__ . '/RecommandationSemenceC.php';
require_once __DIR__ . '/ConseilAgricoleC.php';
require_once __DIR__ . '/CultureC.php';
require_once __DIR__ . '/SemenceC.php';
require_once __DIR__ . '/UtilisateurC.php';

class RechercheC
{
    const LONGUEUR_MIN = 2;      // en dessous, presque tout correspondrait
    const PAR_GROUPE = 5;        // résultats affichés par rubrique avant « Voir tout »

    // Texte tapé par l'utilisateur (?recherche=…), nettoyé : toujours du texte valide de 100 caractères au maximum
    public static function saisie()
    {
        $texte = $_GET['recherche'] ?? '';
        return is_string($texte) ? mb_substr(trim(mb_scrub($texte)), 0, 100) : '';
    }

    // Garde les lignes d'une liste dont les $champs contiennent tous les mots tapés (Plantations, Simulations, Journal)
    public static function filtrer($lignes, $champs, $texte)
    {
        $mots = self::mots($texte);
        return array_values(array_filter($lignes,
            fn($l) => self::contient(implode(' ', array_map(fn($champ) => $l[$champ], $champs)), $mots)));
    }

    // Texte tapé -> liste de mots (5 au maximum)
    public static function mots($texte)
    {
        return array_slice(array_unique(preg_split('/\s+/u', trim($texte), -1, PREG_SPLIT_NO_EMPTY)), 0, 5);
    }

    // Expression régulière d'un mot, sans tenir compte des accents ni des majuscules : « ble » trouve « Blé ».
    // (?<![\p{L}\p{N}]) : pas de lettre ni de chiffre juste avant, donc « ble » ne trouve pas « faible »,
    // mais « olivier » trouve bien « oliviers ».
    private static function motif($mot)
    {
        $lettres = ['a' => '[aàâä]', 'c' => '[cç]', 'e' => '[eéèêë]', 'i' => '[iîï]', 'o' => '[oôö]', 'u' => '[uùûü]'];
        $sansAccent = strtr(mb_strtolower($mot), ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e',
            'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u']);
        return '(?<![\p{L}\p{N}])' . strtr(preg_quote($sansAccent, '/'), $lettres);     // preg_quote : les caractères spéciaux restent du texte
    }

    // Vrai si TOUS les mots sont dans le texte
    private static function contient($texte, $mots)
    {
        foreach ($mots as $mot) {
            if (!preg_match('/' . self::motif($mot) . '/iu', $texte)) {
                return false;
            }
        }
        return true;
    }

    // Texte protégé (htmlspecialchars) avec les mots trouvés entourés de <mark>
    public static function surligner($texte, $mots)
    {
        $motif = '/(' . implode('|', array_map([self::class, 'motif'], $mots)) . ')/iu';
        $html = '';
        // preg_split découpe le texte : morceaux pairs = texte normal, morceaux impairs = mots trouvés
        foreach (preg_split($motif, $texte, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $morceau) {
            $html .= $i % 2 ? '<mark>' . htmlspecialchars($morceau) . '</mark>' : htmlspecialchars($morceau);
        }
        return $html;
    }

    // Passage d'un long texte autour du premier mot trouvé ('' si aucun mot n'y est)
    private static function extrait($texte, $mots)
    {
        foreach ($mots as $mot) {
            $morceaux = preg_split('/' . self::motif($mot) . '/iu', $texte, 2);
            if (count($morceaux) === 2) {
                $debut = max(0, mb_strlen($morceaux[0]) - 40);
                return ($debut > 0 ? '…' : '') . mb_strimwidth(mb_substr($texte, $debut), 0, 130, '…');
            }
        }
        return '';
    }

    // Recherche globale. $idUtilisateur = null pour l'administrateur (tout le site), sinon seulement les données de l'agriculteur.
    // Renvoie les rubriques qui ont des résultats : cle => ['nom', 'icone', 'resultats' => [titre, detail, extrait, lien]]
    public function rechercher($texte, $idUtilisateur = null)
    {
        $mots = self::mots($texte);
        $groupes = [];
        foreach ($this->rubriques($idUtilisateur) as $cle => [$nom, $icone, $lignes, $presenter]) {
            $resultats = [];
            foreach ($lignes as $ligne) {
                // $presenter transforme une ligne de la base en [titre, détail, long texte, lien]
                [$titre, $detail, $long, $lien] = $presenter($ligne);
                if ($idUtilisateur === null && isset($ligne['proprietaire_nom'])) {
                    $detail .= ' · ' . $ligne['proprietaire_prenom'] . ' ' . $ligne['proprietaire_nom'];
                }
                if (self::contient($titre . ' ' . $detail . ' ' . $long, $mots)) {
                    $resultats[] = ['titre' => $titre, 'detail' => $detail, 'extrait' => self::extrait((string) $long, $mots), 'lien' => $lien];
                }
            }
            if (!empty($resultats)) {
                $groupes[$cle] = ['nom' => $nom, 'icone' => $icone, 'resultats' => $resultats];
            }
        }
        return $groupes;
    }

    // Les rubriques : [nom, icône, lignes de la base, fonction qui donne titre, détail, long texte et lien]
    private function rubriques($uid)
    {
        $admin = $uid === null;
        $date = fn($d) => date('d/m/Y', strtotime($d));
        // Règle CO6 : l'agriculteur voit les conseils publiés et les siens
        $conseils = array_filter((new ConseilAgricoleC())->listeConseils(),
            fn($c) => $admin || $c['statut'] === 'publié' || $c['id_utilisateur'] == $uid);

        $rubriques = [
            'exploitations' => ['Exploitations', 'exploitation', (new ExploitationC())->listeExploitations($uid), fn($l) => [
                $l['nom'], $l['localisation'], $l['description'],
                $admin ? 'formExploitation.php?id=' . $l['id_exploitation']
                       : 'mesExploitations.php?recherche=' . urlencode($l['nom']) . '#mes-exploitations']],
            'parcelles' => ['Parcelles', 'parcelle', (new ParcelleC())->listeParcelles($uid), fn($l) => [
                $l['nom'], $l['exploitation_nom'] . ' · sol ' . $l['type_sol'], $l['localisation'],
                ($admin ? 'formParcelle.php?id=' : 'parcelle.php?id=') . $l['id_parcelle']]],
            'plantations' => ['Plantations', 'culture', (new PlantationC())->listePlantations($uid), fn($l) => [
                $l['culture_nom'] . ' ' . $l['variete'], $l['parcelle_nom'] . ' · ' . $l['nom_categorie'] . ' · plantée le ' . $date($l['date_plantation']), '',
                $admin ? 'formPlantation.php?id=' . $l['id_plantation'] : 'parcelle.php?id=' . $l['id_parcelle']]],
            'interventions' => ['Interventions', 'intervention', (new InterventionC())->listeInterventions(0, $uid), fn($l) => [
                ucfirst($l['type_intervention']), $l['parcelle_nom'] . ' · ' . $date($l['date_intervention']) . ' · ' . $l['statut'], $l['description'],
                $admin ? 'formIntervention.php?id=' . $l['id_intervention'] : 'parcelle.php?id=' . $l['id_parcelle']]],
            'simulations' => ['Simulations', 'simulation', (new SimulationC())->listeSimulations($uid), fn($l) => [
                $l['nom'], $l['culture_nom'] . ' ' . $l['variete'] . ' · ' . $l['parcelle_nom'], '',
                ($admin ? 'formSimulation.php?id=' : 'simulation.php?id=') . $l['id_simulation']]],
            'observations' => ['Observations', 'observation', (new ObservationC())->listeObservations($uid), fn($l) => [
                $l['titre'], $l['parcelle_nom'] . ' · ' . $l['type_observation'] . ' · ' . $date($l['date_observation']), $l['description'],
                ($admin ? 'formObservation.php?id=' : 'observation.php?id=') . $l['id_observation']]],
            'actions' => ['Actions', 'action', (new ActionAgricoleC())->listeActions($uid), fn($l) => [
                $l['nom_action'], $l['observation_titre'] . ' · ' . $l['parcelle_nom'] . ' · ' . $l['statut'], $l['description'],
                $admin ? 'formAction.php?id=' . $l['id_action'] : 'observation.php?id=' . $l['id_observation']]],
            'recommandations' => ['Semences recommandées', 'etoile', (new RecommandationSemenceC())->listeRecommandations($uid), fn($l) => [
                $l['semence_nom'] . ' ' . $l['variete'], $l['parcelle_nom'] . ' · ' . $l['statut'], $l['commentaire'],
                $admin ? 'formRecommandation.php?id=' . $l['id_recommandation'] : 'recommandations.php?parcelle=' . $l['id_parcelle']]],
            'conseils' => ['Conseils', 'conseil', $conseils, fn($l) => [
                $l['titre'], $l['categorie_nom'] . ' · ' . $l['type_culture'] . ' · ' . $l['saison'] . ($l['statut'] !== 'publié' ? ' · ' . $l['statut'] : ''), $l['contenu'],
                ($admin ? 'formConseil.php?id=' : 'conseil.php?id=') . $l['id_conseil']]],
            'cultures' => ['Catalogue des cultures', 'culture', (new CultureC())->listeCultures(), fn($l) => [
                $l['nom'] . ' ' . $l['variete'], $l['nom_categorie'] . ' · ' . $l['saison'], $l['description'],
                $admin ? 'formCulture.php?id=' . $l['id_culture'] : 'catalogue.php?recherche=' . urlencode($l['nom'])]],
            'semences' => ['Catalogue des semences', 'semence', (new SemenceC())->listeSemences(), fn($l) => [
                $l['nom'] . ' ' . $l['variete'], $l['type_culture'] . ' · sols : ' . $l['sols_adaptes'], $l['description'],
                $admin ? 'formSemence.php?id=' . $l['id_semence'] : 'semences.php?recherche=' . urlencode($l['nom'])]],
        ];
        if ($admin) {       // les comptes : administrateur seulement, jamais le mot de passe
            $rubriques['utilisateurs'] = ['Utilisateurs', 'utilisateurs', (new UtilisateurC())->listeUtilisateurs(), fn($l) => [
                $l['prenom'] . ' ' . $l['nom'], $l['email'] . ' · ' . $l['role'], '', 'modifierUtilisateur.php?id=' . $l['id_utilisateur']]];
        }
        return $rubriques;
    }
}
?>
