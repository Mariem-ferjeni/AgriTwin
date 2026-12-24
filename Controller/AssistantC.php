<?php
// Contrôleur de Grigori, l'assistant d'AgriTwin.
// Il reçoit une question, détecte la langue (français ou arabe), cherche le thème le plus proche
// dans la base de connaissances (Model/BaseConnaissances.php) et prépare la réponse.
// Pour les questions « combien… ? », il compte en LECTURE SEULE avec les contrôleurs existants :
// un agriculteur ne voit que ses propres données, l'administrateur les totaux de la plateforme, un visiteur rien.
// Il n'écrit jamais dans la base : aucune action n'est faite à la place de l'utilisateur.
require_once __DIR__ . '/../Model/BaseConnaissances.php';

class AssistantC
{
    public const LONGUEUR_MAX = 500;    // une question ne peut pas dépasser 500 caractères

    // Thèmes très généraux : ils passent après un thème précis (« bonjour, comment ajouter une parcelle ? » → parcelle)
    private const GENERIQUES = ['salutation', 'merci', 'presentation', 'conseil'];

    // Point d'entrée : $role vaut 'visiteur', 'agriculteur' ou 'admin' et $idUtilisateur est l'id de la session
    // (les deux viennent de la session, jamais du navigateur)
    public function repondre($question, $role, $idUtilisateur = 0)
    {
        $question = mb_substr(trim((string) $question), 0, self::LONGUEUR_MAX);
        $langue = $this->detecterLangue($question);

        if ($question === '') {
            return $this->formater(BaseConnaissances::THEMES['salutation'], $langue, $role);
        }

        // « Combien d'exploitations ? » : réponse calculée à partir des données de l'utilisateur
        $compte = $this->repondreCombien($question, $langue, $role, (int) $idUtilisateur);
        if ($compte !== null) {
            return $compte;
        }

        $theme = $this->trouverTheme($question);
        if ($theme === null) {
            return $this->formater(BaseConnaissances::INCONNU, $langue, $role);
        }
        return $this->formater(BaseConnaissances::THEMES[$theme], $langue, $role);
    }

    // Arabe si la question contient plus de lettres arabes que de lettres latines
    public function detecterLangue($texte)
    {
        $arabe = preg_match_all('/\p{Arabic}/u', $texte);
        $latin = preg_match_all('/[a-zA-ZÀ-ÿ]/u', $texte);
        return $arabe > $latin ? 'ar' : 'fr';
    }

    // Met le texte sous une forme comparable : minuscules, sans accents ni ponctuation,
    // et en arabe sans voyelles courtes, avec les différentes formes du alif réunies.
    public function normaliser($texte)
    {
        $texte = mb_strtolower($texte, 'UTF-8');
        $texte = strtr($texte, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي',
        ]);
        $texte = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $texte);    // voyelles courtes et tatweel
        $texte = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $texte);                  // ponctuation → espace
        return ' ' . trim($texte) . ' ';
    }

    // Cherche le thème dont les mots-clés correspondent le mieux à la question.
    // Chaque mot-clé trouvé rapporte des points : 1 pour un mot, 1,5 pour une expression de plusieurs mots,
    // 0,5 pour un mot « faible » (noté avec ~, par exemple « terre~ » qui peut parler de parcelle ou d'engrais).
    // Les thèmes très généraux comptent moitié moins. À égalité, le mot cité en premier dans la question gagne.
    private function trouverTheme($question)
    {
        $texte = $this->normaliser($question);
        $mots = $this->decouperMots($texte);
        $meilleur = null;
        $meilleurScore = 0;
        $meilleurePosition = PHP_INT_MAX;

        foreach (BaseConnaissances::THEMES as $nom => $theme) {
            $score = 0;
            $position = PHP_INT_MAX;
            foreach ($theme['mots'] as $motCle) {
                $faible = str_ends_with($motCle, '~');
                $motCle = trim($this->normaliser(rtrim($motCle, '~')));
                $p = $this->chercherMot($texte, $mots, $motCle);
                if ($p !== null) {
                    $score += $faible ? 0.5 : (str_contains($motCle, ' ') ? 1.5 : 1);
                    $position = min($position, $p);
                }
            }
            if (in_array($nom, self::GENERIQUES, true)) {
                $score /= 2;
            }
            if ($score > $meilleurScore || ($score > 0 && $score == $meilleurScore && $position < $meilleurePosition)) {
                $meilleur = $nom;
                $meilleurScore = $score;
                $meilleurePosition = $position;
            }
        }
        return $meilleur;
    }

    // Liste des mots de la question avec leur position : [[mot, position], ...]
    private function decouperMots($texte)
    {
        preg_match_all('/[\p{L}\p{N}]+/u', $texte, $m, PREG_OFFSET_CAPTURE);
        return $m[0];
    }

    // Renvoie la position du mot-clé dans la question, ou null s'il n'y est pas. Trois façons de le trouver :
    // 1. il commence un mot de la question (« culture » trouve « cultures », mais « ble » ne trouve pas « faible ») ;
    //    en arabe, les préfixes collés sont acceptés : و، ف puis ال، لل، ب، ل، ك ou ceux d'un verbe (ن، ي، ت، ا) ;
    // 2. faute de frappe : un mot de 5 lettres ou plus qui diffère d'une lettre (deux à partir de 8 lettres)
    //    et qui commence par la même lettre (« simulasion » → « simulation », « parcele » → « parcelle »).
    private function chercherMot($texte, $mots, $motCle)
    {
        if ($motCle === '') {
            return null;
        }
        $arabe = preg_match('/\p{Arabic}/u', $motCle);
        // les préfixes de verbe ne sont pas essayés sur les mots-clés de 2 lettres (« اريد » ne doit pas trouver « ري »)
        $verbe = mb_strlen($motCle) >= 3 ? 'نيتا' : '';
        $prefixe = $arabe ? '(?:[وف])?(?:بال|كال|لل|ال|[بلك' . $verbe . '])?' : '';
        // en français, l'élision écrite sans apostrophe est acceptée devant une voyelle : « dexploitation », « jarrose »
        if (!$arabe && preg_match('/^[aeiouyh]/', $motCle)) {
            $prefixe = '(?:[dljnmst]|qu)?';
        }
        if (preg_match('/(?<![\p{L}\p{N}])' . $prefixe . preg_quote($motCle, '/') . '/u', $texte, $m, PREG_OFFSET_CAPTURE)) {
            return $m[0][1];
        }
        // Fautes de frappe (lettres latines seulement, mots-clés d'un seul mot)
        $longueur = strlen($motCle);
        if ($arabe || $longueur < 5 || str_contains($motCle, ' ')) {
            return null;
        }
        $tolerance = $longueur >= 8 ? 2 : 1;
        foreach ($mots as [$mot, $position]) {
            if (strlen($mot) >= 5 && $mot[0] === $motCle[0] && levenshtein($mot, $motCle) <= $tolerance) {
                return $position;
            }
        }
        return null;
    }

    // Questions « combien / nombre / كم / عدد » sur les données du site.
    // Renvoie null si la question ne demande pas un nombre (la recherche de thème prend alors le relais).
    private function repondreCombien($question, $langue, $role, $idUtilisateur)
    {
        $texte = $this->normaliser($question);
        $mots = $this->decouperMots($texte);
        $positionNombre = null;
        foreach (['combien', 'nombre', 'total', 'كم', 'عدد'] as $m) {
            $p = $this->chercherMot($texte, $mots, trim($this->normaliser($m)));
            if ($p !== null && ($positionNombre === null || $p < $positionNombre)) {
                $positionNombre = $p;
            }
        }
        if ($positionNombre === null) {
            return null;
        }

        // Quelles données ? La donnée doit suivre « combien » avec seulement des petits mots entre les deux
        // (« combien d'exploitations », « combien il y a de parcelles ») : « combien d'eau pour ma culture »
        // n'est pas un comptage, c'est une question d'irrigation.
        $demandees = [];
        foreach (BaseConnaissances::DONNEES as $cle => $donnee) {
            if ($cle === 'utilisateur' && $role !== 'admin') {
                continue;                       // seul l'administrateur peut compter les utilisateurs
            }
            foreach ($donnee['mots'] as $m) {
                $p = $this->chercherMot($texte, $mots, trim($this->normaliser($m)));
                if ($p !== null && $p > $positionNombre && $this->seulementPetitsMots($mots, $positionNombre, $p)) {
                    $demandees[] = $cle;
                    break;
                }
            }
        }
        if (empty($demandees)) {
            return null;                        // pas un comptage : la recherche de thème prend le relais
        }

        // Visiteur (ou session sans identifiant) : aucune donnée
        if ($role === 'visiteur' || $idUtilisateur <= 0) {
            return [
                'reponse' => $langue === 'ar'
                    ? "هذه المعلومة خاصة بحسابك: سجّل الدخول لأعرف عدد مستغلّاتك وقطعك وزراعاتك."
                    : "Cette information dépend de votre compte : connectez-vous pour que je puisse compter vos exploitations, parcelles et cultures.",
                'langue' => $langue,
                'liens' => [['texte' => 'Se connecter', 'url' => 'FrontOffice/connexion.php'], ['texte' => 'Créer un compte', 'url' => 'FrontOffice/inscription.php']],
                'suggestions' => [BaseConnaissances::SUGGESTIONS['debuter'][$langue]],
                'source' => 'local',
            ];
        }


        // Agriculteur : uniquement SES données (id de la session). Administrateur : toute la plateforme (null).
        $filtre = $role === 'admin' ? null : $idUtilisateur;
        $lignes = [];
        $liens = [];
        foreach ($demandees as $cle) {
            $donnee = BaseConnaissances::DONNEES[$cle];
            $n = $this->compter($cle, $filtre);
            $nom = $n > 1 ? $donnee['pluriel'][$langue] : $donnee['singulier'][$langue];
            $lignes[] = $langue === 'ar' ? "• $nom: $n" : "• $n $nom";
            $lien = $donnee['liens'][$role] ?? null;
            if ($lien && count($demandees) <= 2) {
                $liens[] = ['texte' => $lien[0], 'url' => $lien[1]];
            }
        }
        $intro = $role === 'admin'
            ? ($langue === 'ar' ? "على كامل المنصة (كل الفلاحين):" : "Sur toute la plateforme (tous les agriculteurs) :")
            : ($langue === 'ar' ? "في حسابك:" : "Dans votre compte :");

        return [
            'reponse' => $intro . "\n" . implode("\n", $lignes),
            'langue' => $langue,
            'liens' => $liens,
            'suggestions' => [BaseConnaissances::SUGGESTIONS['simulation'][$langue], BaseConnaissances::SUGGESTIONS['conseil'][$langue]],
            'source' => 'donnees',
        ];
    }

    // Vrai si, entre les deux positions, il n'y a que des petits mots (de, il, y, a, mes, عندي…)
    private function seulementPetitsMots($mots, $debut, $fin)
    {
        $petits = ['d', 'de', 'des', 'du', 'l', 'la', 'le', 'les', 'il', 'y', 'a', 'ya', 'j', 'ai', 'je', 'mes', 'ma', 'mon', 'en', 'au',
                   'sur', 'dans', 'total', 'nombre', 'vous', 'tu', 'avez', 'as', 'est', 'sont', 'ont', 'combien', 'exactement',
                   'عدد', 'من', 'لدي', 'لدى', 'عندي', 'عندنا', 'في', 'هو', 'هي', 'يوجد', 'توجد', 'كم'];
        foreach ($mots as [$mot, $position]) {
            if ($position > $debut && $position < $fin && !in_array($mot, $petits, true)) {
                return false;
            }
        }
        return true;
    }

    // Compte les éléments avec les méthodes de liste existantes (lecture seule).
    // $idUtilisateur = id de l'agriculteur, ou null pour l'administrateur (toute la plateforme).
    private function compter($cle, $idUtilisateur)
    {
        switch ($cle) {
            case 'exploitation':
                require_once __DIR__ . '/ExploitationC.php';
                return count((new ExploitationC())->listeExploitations($idUtilisateur));
            case 'parcelle':
                require_once __DIR__ . '/ParcelleC.php';
                return count((new ParcelleC())->listeParcelles($idUtilisateur));
            case 'plantation':
                require_once __DIR__ . '/PlantationC.php';
                return count((new PlantationC())->listePlantations($idUtilisateur));
            case 'simulation':
                require_once __DIR__ . '/SimulationC.php';
                return count((new SimulationC())->listeSimulations($idUtilisateur));
            case 'observation':
                require_once __DIR__ . '/ObservationC.php';
                return count((new ObservationC())->listeObservations($idUtilisateur));
            case 'action':
                require_once __DIR__ . '/ActionAgricoleC.php';
                return count((new ActionAgricoleC())->listeActions($idUtilisateur));
            case 'utilisateur':
                require_once __DIR__ . '/UtilisateurC.php';
                return count((new UtilisateurC())->listeUtilisateurs());
        }
        return 0;
    }

    // Prépare la réponse envoyée au navigateur : texte dans la bonne langue, liens permis pour ce rôle, suggestions
    private function formater($theme, $langue, $role)
    {
        $texte = $theme[$langue];
        $liens = $theme['liens'][$role] ?? [];

        // Action réservée aux agriculteurs connectés
        if (!empty($theme['compte']) && $role === 'visiteur') {
            $texte .= $langue === 'ar'
                ? "\n\nلذلك يجب أولا إنشاء حساب فلاح وتسجيل الدخول."
                : "\n\nPour cela, créez d'abord un compte agriculteur, puis connectez-vous.";
            $liens = [['Créer un compte', 'FrontOffice/inscription.php'], ['Se connecter', 'FrontOffice/connexion.php']];
        } elseif (!empty($theme['compte']) && $role === 'admin') {
            $texte .= $langue === 'ar'
                ? "\n\nبصفتك مشرفا، يقوم الفلاحون بهذه العمليات، ويمكنك الاطلاع عليها في فضاء الإدارة."
                : "\n\nEn tant qu'administrateur, ce sont les agriculteurs qui font ces actions ; vous pouvez les consulter dans l'administration.";
        }

        $suggestions = [];
        foreach ($theme['suggestions'] ?? [] as $cle) {
            $suggestions[] = BaseConnaissances::SUGGESTIONS[$cle][$langue];
        }

        return [
            'reponse' => $texte,
            'langue' => $langue,
            'liens' => array_map(fn($l) => ['texte' => $l[0], 'url' => $l[1]], $liens),
            'suggestions' => $suggestions,
            'source' => 'local',
        ];
    }
}
?>
