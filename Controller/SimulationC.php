
<?php
// ============================================================
// CONTROLEUR DES SIMULATIONS
// ============================================================
// Ce contrôleur gère les paramètres des simulations agricoles.
// Il réalise les opérations CRUD :
// - Create : ajouter une simulation.
// - Read   : afficher une ou plusieurs simulations.
// - Update : modifier une simulation.
// - Delete : supprimer une simulation.
//
// Il contient également le moteur de calcul agricole,
// les validations et les règles métier.
//
// Les résultats calculés sont gérés séparément par
// ResultatSimulationC.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Simulation.php';

class SimulationC
{
    // ========================================================
    // 1. CONSTANTES ET VALEURS DE REFERENCE
    // ========================================================

    // Valeurs de référence utilisées par le moteur de simulation.
    // Chaque catégorie possède :
    // - rendement : rendement moyen en tonnes par hectare.
    // - eau       : besoin en eau de la saison en millimètres.
    // - prix      : prix de vente en DT par tonne.
    // - cout      : coût de production en DT par hectare.
    //
    // Ces valeurs sont des estimations de référence
    // utilisées pour effectuer les simulations.
    const REFERENCES = [
        'Céréales'         => ['rendement' => 3.0,  'eau' => 450, 'prix' => 950,  'cout' => 1600],
        'Arbres fruitiers' => ['rendement' => 6.0,  'eau' => 650, 'prix' => 1400, 'cout' => 3500],
        'Maraîchage'       => ['rendement' => 35.0, 'eau' => 550, 'prix' => 450,  'cout' => 9000],
        'Fourrages'        => ['rendement' => 12.0, 'eau' => 800, 'prix' => 280,  'cout' => 1500],
    ];

    // Valeurs utilisées lorsqu'une catégorie de culture
    // ne figure pas dans le tableau REFERENCES.
    // Cela permet de traiter une nouvelle catégorie
    // ajoutée ultérieurement par l'administrateur.
    const REFERENCE_DEFAUT = ['rendement' => 5.0, 'eau' => 500, 'prix' => 800, 'cout' => 2500];

    // BONUS 3D :
    // Association entre un mot présent dans le nom de la culture
    // et le modèle 3D correspondant.
    // Exemple : si le nom contient "olivier", on utilise
    // le modèle 3D "olivier".
    // Si aucun mot ne correspond, le modèle sera générique.
    const MODELES_3D = [
        'tomate' => 'tomate', 'olivier' => 'olivier', 'palmier' => 'palmier', 'dattier' => 'palmier',
        'grenad' => 'grenadier', 'citron' => 'citronnier', 'oranger' => 'oranger', 'pommier' => 'pommier',
        'vigne' => 'vigne', 'raisin' => 'vigne', 'blé' => 'cereale', 'orge' => 'cereale', 'avoine' => 'cereale',
        'pomme de terre' => 'pomme_de_terre', 'piment' => 'piment', 'poivron' => 'piment', 'luzerne' => 'luzerne',
    ];

    // BONUS 3D :
    // Villes et gouvernorats reconnus pour chaque paysage (en minuscules et sans accents).
    // Les paysages sont dessinés dans View/assets/scene3d.js (constante PAYSAGES).
    const PAYSAGES_3D = [
        'oasis'     => ['tozeur', 'nefta', 'degache', 'kebili', 'douz', 'gabes', 'medenine', 'djerba', 'jerba', 'zarzis', 'tataouine'],
        'oliveraie' => ['sfax', 'mahdia', 'el jem', 'sousse', 'monastir', 'msaken', 'moknine', 'enfidha'],
        'steppe'    => ['kairouan', 'sidi bouzid', 'kasserine', 'sbeitla', 'gafsa'],
        'nord'      => ['beja', 'jendouba', 'tabarka', 'ain draham', 'bizerte', 'mateur', 'menzel bourguiba', 'siliana', 'kef', 'zaghouan', 'testour'],
        'cap_bon'   => ['cap bon', 'nabeul', 'hammamet', 'kelibia', 'grombalia', 'korba', 'soliman', 'menzel temime',
                        'ariana', 'sidi thabet', 'manouba', 'ben arous', 'mornag', 'tunis'],
    ];

    // Prix de l'engrais : 2,5 DT par kilogramme.
    const PRIX_ENGRAIS = 2.5;

    // Prix de l'eau : 0,2 DT par mètre cube.
    // Conversion utilisée : 1 mm d'eau sur 1 hectare = 10 m³.
    const PRIX_EAU = 0.2;

    // ========================================================
    // 2. REQUETE SQL COMMUNE POUR RECUPERER LES SIMULATIONS
    // ========================================================

    // SELECT_COMPLET permet de récupérer une simulation
    // avec les informations provenant de plusieurs tables.
    //
    // Les JOIN relient :
    // 1. simulation et parcelle.
    // 2. parcelle et exploitation.
    // 3. exploitation et utilisateur (propriétaire).
    // 4. simulation et culture.
    // 5. culture et catégorie de culture.
    //
    // Le LEFT JOIN récupère le dernier résultat de chaque simulation.
    // La sous-requête MAX(r3.id_resultat) identifie son identifiant.
    //
    // La sous-requête COUNT(*) calcule le nombre de résultats
    // associés à chaque simulation.
    const SELECT_COMPLET = 'SELECT s.*, p.nom AS parcelle_nom, p.superficie AS parcelle_superficie,
                e.nom AS exploitation_nom, e.id_utilisateur,
                u.nom AS proprietaire_nom, u.prenom AS proprietaire_prenom,
                c.nom AS culture_nom, c.variete, k.nom_categorie,
                r.id_resultat, r.rendement, r.production, r.eau_m3, r.cout, r.revenu, r.marge, r.risque, r.date_calcul,
                (SELECT COUNT(*) FROM resultat_simulation r2 WHERE r2.id_simulation = s.id_simulation) AS nb_resultats
            FROM simulation s
            JOIN parcelle p            ON p.id_parcelle = s.id_parcelle
            JOIN exploitation e        ON e.id_exploitation = p.id_exploitation
            JOIN utilisateur u         ON u.id_utilisateur = e.id_utilisateur
            JOIN culture c             ON c.id_culture = s.id_culture
            JOIN categorie_culture k   ON k.id_categorie = c.id_categorie
            LEFT JOIN resultat_simulation r ON r.id_resultat =
                (SELECT MAX(r3.id_resultat) FROM resultat_simulation r3 WHERE r3.id_simulation = s.id_simulation)';

    // ========================================================
    // 3. READ : AFFICHER LA LISTE DES SIMULATIONS
    // ========================================================

    // $idUtilisateur :
    // - null : toutes les simulations (cas de l'administrateur).
    // - identifiant : uniquement les simulations de cet agriculteur.
    //
    // $idParcelle : permet de filtrer par parcelle.
    // $idCulture : permet de filtrer par culture.
    //
    // Les valeurs 0 signifient qu'aucun filtre n'est appliqué.
    public function listeSimulations($idUtilisateur = null, $idParcelle = 0, $idCulture = 0)
    {
        // Récupération de la connexion à la base de données.
        $db = config::getConnexion();

        // Utilisation de la requête SQL commune.
        // WHERE 1 = 1 permet d'ajouter facilement plusieurs conditions AND.
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';

        // Tableau qui contient les paramètres de la requête préparée.
        $params = [];

        // Si un utilisateur est précisé,
        // on filtre les simulations selon son identifiant.
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }

        // Filtrage selon la parcelle sélectionnée.
        if ($idParcelle > 0) {
            $sql .= ' AND s.id_parcelle = :pid';
            $params['pid'] = $idParcelle;
        }

        // Filtrage selon la culture sélectionnée.
        if ($idCulture > 0) {
            $sql .= ' AND s.id_culture = :cid';
            $params['cid'] = $idCulture;
        }

        // Tri des simulations de la plus récente à la plus ancienne.
        $sql .= ' ORDER BY s.date_creation DESC, s.id_simulation DESC';

        try {
            // Préparation de la requête SQL.
            $req = $db->prepare($sql);

            // Exécution avec les paramètres des filtres.
            $req->execute($params);

            // Récupération de toutes les simulations trouvées.
            return $req->fetchAll();
        } catch (Exception $e) {
            // Affichage de l'erreur en cas de problème SQL.
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ========================================================
    // 4. READ : RECUPERER UNE SEULE SIMULATION
    // ========================================================

    // $id : identifiant de la simulation recherchée.
    // $idUtilisateur : permet de vérifier que la simulation
    // appartient bien à l'agriculteur connecté.
    public function getSimulation($id, $idUtilisateur = null)
    {
        // Connexion à la base de données.
        $db = config::getConnexion();

        // Recherche d'une simulation précise.
        $sql = self::SELECT_COMPLET . ' WHERE s.id_simulation = :id';

        // Paramètre correspondant à l'identifiant de la simulation.
        $params = ['id' => $id];

        // Si un utilisateur est fourni,
        // on ajoute une condition pour vérifier le propriétaire.
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }

        // Préparation et exécution de la requête.
        $req = $db->prepare($sql);
        $req->execute($params);

        // Retourne la simulation trouvée.
        // fetch() retourne false si aucune simulation ne correspond.
        return $req->fetch();
    }

    // ========================================================
    // 5. CREATE : AJOUTER UNE SIMULATION
    // ========================================================

    // Reçoit un objet Simulation et l'enregistre dans la base.
    // Retourne l'identifiant généré automatiquement par MySQL.
    public function ajouterSimulation($simulation)
    {
        // Connexion à la base de données.
        $db = config::getConnexion();

        try {
            // Requête INSERT pour ajouter une nouvelle simulation.
            // Les valeurs sont transmises avec des paramètres nommés.
            $req = $db->prepare('INSERT INTO simulation (nom, superficie, pluie_mm, temperature, irrigation_mm, engrais_kg_ha,
                                     variation_prix, id_parcelle, id_culture)
                                 VALUES (:nom, :sup, :pluie, :temp, :irr, :eng, :prix, :pid, :cid)');

            // On utilise la méthode valeurs() pour récupérer
            // les informations de l'objet Simulation.
            $req->execute($this->valeurs($simulation));

            // Récupération de l'identifiant du nouvel enregistrement.
            return $db->lastInsertId();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ========================================================
    // 6. UPDATE : MODIFIER UNE SIMULATION
    // ========================================================

    // Reçoit l'objet contenant les nouvelles informations
    // ainsi que l'identifiant de la simulation à modifier.
    public function modifierSimulation($simulation, $id)
    {
        // Connexion à la base de données.
        $db = config::getConnexion();

        try {
            // Requête UPDATE pour modifier les paramètres enregistrés.
            // WHERE id_simulation = :id cible uniquement la simulation demandée.
            $req = $db->prepare('UPDATE simulation SET nom = :nom, superficie = :sup, pluie_mm = :pluie, temperature = :temp,
                                     irrigation_mm = :irr, engrais_kg_ha = :eng, variation_prix = :prix,
                                     id_parcelle = :pid, id_culture = :cid
                                 WHERE id_simulation = :id');

            // On récupère les valeurs de l'objet avec valeurs().
            // On ajoute ensuite l'identifiant de la simulation.
            $req->execute($this->valeurs($simulation) + ['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ========================================================
    // 7. PREPARER LES VALEURS DE L'OBJET POUR SQL
    // ========================================================

    // Méthode privée utilisée par ajouterSimulation()
    // et modifierSimulation().
    //
    // Elle transforme les propriétés de l'objet Simulation
    // en tableau associatif compatible avec les paramètres SQL.
    // private signifie que cette méthode est utilisable
    // uniquement à l'intérieur de cette classe.
    private function valeurs($simulation)
    {
        return [
            'nom'   => $simulation->getNom(),
            'sup'   => $simulation->getSuperficie(),
            'pluie' => $simulation->getPluieMm(),
            'temp'  => $simulation->getTemperature(),
            'irr'   => $simulation->getIrrigationMm(),
            'eng'   => $simulation->getEngraisKgHa(),
            'prix'  => $simulation->getVariationPrix(),
            'pid'   => $simulation->getIdParcelle(),
            'cid'   => $simulation->getIdCulture()
        ];
    }

    // ========================================================
    // 8. DELETE : SUPPRIMER UNE SIMULATION
    // ========================================================

    // Supprime une simulation à partir de son identifiant.
    // Les résultats associés sont supprimés automatiquement
    // grâce à la suppression en cascade configurée dans MySQL.
    public function supprimerSimulation($id)
    {
        // Connexion à la base de données.
        $db = config::getConnexion();

        try {
            // Requête DELETE ciblant la simulation choisie.
            $req = $db->prepare('DELETE FROM simulation WHERE id_simulation = :id');

            // Exécution de la suppression.
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ========================================================
    // 9. MOTEUR DE SIMULATION AGRICOLE
    // ========================================================

    /* ---------------------------------------------------------------
       Moteur de simulation
       --------------------------------------------------------------- */

    // Cette méthode effectue les calculs sans accéder à la base de données.
    // Elle reçoit directement les paramètres agricoles.
    //
    // Les étapes du calcul :
    // 1. Calcul de l'eau disponible et du facteur eau.
    // 2. Calcul du facteur température.
    // 3. Calcul du facteur engrais.
    // 4. Calcul du rendement et de la production.
    // 5. Calcul du revenu.
    // 6. Calcul du coût et de la marge.
    // 7. Détermination du niveau de risque.
    //
    // static signifie qu'on peut appeler cette méthode
    // avec SimulationC::calculerValeurs(), sans créer un objet.
    public static function calculerValeurs($categorie, $superficie, $irrigation, $engrais, $pluie, $temperature, $variationPrix)
    {
        // Récupération des références correspondant à la catégorie.
        // Si la catégorie n'existe pas, on utilise REFERENCE_DEFAUT.
        $ref = self::REFERENCES[$categorie] ?? self::REFERENCE_DEFAUT;

        // -----------------------------
        // ETAPE 1 : FACTEUR EAU
        // -----------------------------

        // L'eau disponible est la somme de la pluie et de l'irrigation.
        $eauDisponible = $pluie + $irrigation;

        // Comparaison de l'eau disponible avec le besoin de référence.
        // min(1, ...) limite le facteur eau à 1 au maximum.
        $facteurEau = min(1, $eauDisponible / $ref['eau']);

        // Si l'eau disponible dépasse 1,5 fois le besoin,
        // on considère un excès d'eau et le facteur devient 0,9.
        if ($eauDisponible > 1.5 * $ref['eau']) {
            $facteurEau = 0.9;
        }

        // -----------------------------
        // ETAPE 2 : FACTEUR TEMPERATURE
        // -----------------------------

        // La température de référence est 20 °C.
        // Chaque degré d'écart diminue le facteur de 2,5 %.
        // max(0.5, ...) garantit un facteur minimum de 0,5.
        $facteurTemperature = max(0.5, 1 - abs($temperature - 20) * 0.025);

        // -----------------------------
        // ETAPE 3 : FACTEUR ENGRAIS
        // -----------------------------

        // Le facteur commence à 0,85 sans engrais.
        // Il augmente progressivement jusqu'à 1,10
        // pour une quantité de 200 kg/ha ou plus.
        $facteurEngrais = 0.85 + min($engrais, 200) / 200 * 0.25;

        // -----------------------------
        // ETAPE 4 : RENDEMENT ET PRODUCTION
        // -----------------------------

        // Le rendement final dépend du rendement de référence
        // et des trois facteurs : eau, température et engrais.
        $rendement = $ref['rendement'] * $facteurEau * $facteurTemperature * $facteurEngrais;

        // La production totale est le rendement multiplié
        // par la superficie cultivée.
        $production = $rendement * $superficie;

        // -----------------------------
        // ETAPE 5 : REVENU
        // -----------------------------

        // Le revenu dépend de la production, du prix de référence
        // et de la variation du prix exprimée en pourcentage.
        $revenu = $production * $ref['prix'] * (1 + $variationPrix / 100);

        // -----------------------------
        // ETAPE 6 : COUTS
        // -----------------------------

        // Conversion de l'eau d'irrigation en mètres cubes.
        // 1 mm sur 1 hectare correspond à 10 m³.
        $eauM3 = $irrigation * 10 * $superficie;

        // Calcul du coût total :
        // coût de production + coût de l'engrais + coût de l'eau.
        $cout = $superficie * ($ref['cout'] + $engrais * self::PRIX_ENGRAIS) + $eauM3 * self::PRIX_EAU;

        // -----------------------------
        // ETAPE 7 : DETERMINER LE RISQUE
        // -----------------------------

        // Le niveau de risque dépend du facteur eau
        // multiplié par le facteur température.
        $conditions = $facteurEau * $facteurTemperature;

        // Si les conditions sont inférieures à 0,6 : risque élevé.
        if ($conditions < 0.6) {
            $risque = 'élevé';

        // Si elles sont comprises entre 0,6 et 0,8 : risque moyen.
        } elseif ($conditions < 0.8) {
            $risque = 'moyen';

        // Sinon : risque faible.
        } else {
            $risque = 'faible';
        }

        // Retour de toutes les valeurs calculées sous forme de tableau.
        // round() arrondit les valeurs pour faciliter leur affichage.
        return [
            'facteur_eau'         => round($facteurEau, 2),
            'facteur_temperature' => round($facteurTemperature, 2),
            'facteur_engrais'     => round($facteurEngrais, 2),
            'eau_disponible'      => $eauDisponible,
            'besoin_eau'          => $ref['eau'],
            'reference'           => $ref,
            'rendement'  => round($rendement, 2),
            'production' => round($production, 2),
            'eau_m3'     => (int) round($eauM3),
            'cout'       => round($cout, 2),
            'revenu'     => round($revenu, 2),
            'marge'      => round($revenu - $cout, 2),
            'risque'     => $risque
        ];
    }

    // ========================================================
    // 10. CALCULER LES VALEURS D'UNE SIMULATION ENREGISTREE
    // ========================================================

    // Cette méthode reçoit une simulation récupérée depuis la base.
    // Elle extrait les paramètres et les transmet à calculerValeurs().
    //
    // $s contient notamment la catégorie, la superficie,
    // l'irrigation, l'engrais, la pluie, la température
    // et la variation du prix.
    public static function calculerSimulation($s)
    {
        return self::calculerValeurs($s['nom_categorie'], (float) $s['superficie'], (int) $s['irrigation_mm'],
            (int) $s['engrais_kg_ha'], (int) $s['pluie_mm'], (float) $s['temperature'], (int) $s['variation_prix']);
    }

    // ========================================================
    // 11. BONUS 3D : CHOISIR LE MODELE DE LA CULTURE
    // ========================================================

    // Reçoit le nom d'une culture et cherche un mot correspondant
    // dans la constante MODELES_3D.
    // Exemple : "Olivier" correspond au modèle "olivier".
    // Si aucun mot n'est trouvé, retourne "generique".
    public static function modele3D($nomCulture)
    {
        // Conversion du nom en minuscules pour faciliter la comparaison.
        $nom = mb_strtolower($nomCulture);

        // Parcours de toutes les associations mot / modèle 3D.
        foreach (self::MODELES_3D as $mot => $modele) {

            // str_contains vérifie si le nom de la culture contient le mot.
            if (str_contains($nom, $mot)) {

                // Retourne le modèle correspondant dès qu'une correspondance est trouvée.
                return $modele;
            }
        }

        // Aucun mot reconnu : utilisation du modèle générique.
        return 'generique';
    }

    // Reçoit un ou plusieurs lieux (exploitation, puis parcelle) et retourne le nom du paysage 3D.
    // Le premier lieu reconnu est utilisé.
    // Si aucun lieu n'est reconnu, retourne "neutre" : la simulation reste toujours affichée.
    public static function paysage3D(...$lieux)
    {
        foreach ($lieux as $lieu) {

            // Minuscules et sans accents : "Béja", "béja" et "BEJA" deviennent "beja".
            $lieu = strtr(mb_strtolower((string) $lieu), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ï' => 'i', 'î' => 'i', 'â' => 'a', 'à' => 'a', '-' => ' ']);

            foreach (self::PAYSAGES_3D as $paysage => $villes) {
                foreach ($villes as $ville) {

                    // \b signifie "limite de mot" : "tunis" est reconnu, mais pas à l'intérieur de "tunisie".
                    if (preg_match('/\b' . $ville . '\b/', $lieu)) {
                        return $paysage;
                    }
                }
            }
        }

        return 'neutre';
    }

    // ========================================================
    // 12. BONUS 3D : RELIRE LES PARAMETRES D'UN RESUME
    // ========================================================

    // Cette méthode récupère certaines informations depuis un texte
    // qui contient le résumé enregistré avec un résultat.
    //
    // Elle extrait :
    // - la superficie en hectares ;
    // - la pluie en millimètres ;
    // - l'irrigation en millimètres.
    public static function lireParametres($texte)
    {
        // Expressions régulières pour rechercher les valeurs dans le texte.
        // preg_match place les éléments trouvés dans les tableaux correspondants.
        preg_match('/([\d ]+,\d+) ha/', $texte, $ha);
        preg_match('/pluie (\d+) mm/', $texte, $pluie);
        preg_match('/irrigation (\d+) mm/', $texte, $irrigation);

        // Retourne les valeurs extraites.
        // Si une valeur est absente, une valeur par défaut est utilisée.
        return [
            'superficie' => isset($ha[1]) ? (float) str_replace([' ', ','], ['', '.'], $ha[1]) : 1.0,
            'pluie'      => (int) ($pluie[1] ?? 0),
            'irrigation' => (int) ($irrigation[1] ?? 0),
        ];
    }

    // ========================================================
    // 13. CREER UN RESUME LISIBLE DES PARAMETRES
    // ========================================================

    // Transforme les paramètres d'une simulation en texte lisible.
    // Ce résumé est enregistré avec le résultat pour conserver
    // une trace des paramètres utilisés au moment du calcul.
    public static function resumeParametres($s)
    {
        // number_format permet de contrôler le nombre de décimales
        // et le format d'affichage des nombres.
        return number_format($s['superficie'], 2, ',', ' ') . ' ha · pluie ' . $s['pluie_mm'] . ' mm · '
            . number_format($s['temperature'], 1, ',', ' ') . ' °C · irrigation ' . $s['irrigation_mm'] . ' mm · engrais '
            . $s['engrais_kg_ha'] . ' kg/ha · prix ' . ($s['variation_prix'] > 0 ? '+' : '') . $s['variation_prix'] . ' %';
    }

    // ========================================================
    // 14. VALIDATION DES DONNEES ET REGLES METIER
    // ========================================================

    // Vérifie que les informations de la simulation sont correctes.
    //
    // $simulation : objet contenant les données à vérifier.
    // $idSimulation :
    // - 0 lors d'un ajout.
    // - identifiant de la simulation lors d'une modification.
    //
    // $idUtilisateur :
    // - identifiant de l'agriculteur connecté.
    // - null dans le cas de l'administrateur.
    //
    // Retourne un tableau contenant les erreurs.
    // Si aucune erreur n'existe, le tableau est vide.
    public function validerSimulation($simulation, $idSimulation = 0, $idUtilisateur = null)
    {
        // Initialisation du tableau des erreurs.
        $erreurs = [];

        // Connexion à la base de données pour vérifier
        // l'existence de la culture et de la parcelle.
        $db = config::getConnexion();

        // Récupération du nom et de la superficie depuis l'objet.
        $nom = $simulation->getNom();
        $sup = $simulation->getSuperficie();

        // -----------------------------
        // VERIFICATION DU NOM
        // -----------------------------

        // Le nom doit contenir entre 3 et 80 caractères.
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 80) {
            $erreurs['nom'] = 'Le nom doit contenir entre 3 et 80 caractères.';
        }

        // -----------------------------
        // REGLE SI3 : PARAMETRES REALISTES
        // -----------------------------

        // Vérification de la quantité de pluie.
        // Elle doit être un entier compris entre 0 et 2000 mm.
        $pluie = $simulation->getPluieMm();
        if (!ctype_digit((string) $pluie) || $pluie > 2000) {
            $erreurs['pluie_mm'] = 'La pluie doit être un nombre entier entre 0 et 2000 mm.';
        }

        // Vérification de la température moyenne.
        // Elle doit être comprise entre -5 et 50 °C.
        $temp = $simulation->getTemperature();
        if (!is_numeric($temp) || $temp < -5 || $temp > 50) {
            $erreurs['temperature'] = 'La température moyenne doit être comprise entre -5 et 50 °C.';
        }

        // Vérification de la quantité d'irrigation.
        // Elle doit être un entier compris entre 0 et 1500 mm.
        $irr = $simulation->getIrrigationMm();
        if (!ctype_digit((string) $irr) || $irr > 1500) {
            $erreurs['irrigation_mm'] = "L'irrigation doit être un nombre entier entre 0 et 1500 mm.";
        }

        // Vérification de la quantité d'engrais.
        // Elle doit être un entier compris entre 0 et 400 kg/ha.
        $eng = $simulation->getEngraisKgHa();
        if (!ctype_digit((string) $eng) || $eng > 400) {
            $erreurs['engrais_kg_ha'] = "L'engrais doit être un nombre entier entre 0 et 400 kg/ha.";
        }

        // Vérification de la variation du prix.
        // Elle doit être un entier compris entre -50 % et +100 %.
        $prix = $simulation->getVariationPrix();
        if (filter_var($prix, FILTER_VALIDATE_INT) === false || $prix < -50 || $prix > 100) {
            $erreurs['variation_prix'] = 'La variation de prix doit être un entier entre -50 et +100 %.';
        }

        // La superficie doit être un nombre strictement positif.
        $sup = $simulation->getSuperficie();
        if (!is_numeric($sup) || $sup <= 0) {
            $erreurs['superficie'] = 'La surface doit être un nombre positif (en hectares).';
        }

        // -----------------------------
        // REGLE SI5 : VERIFIER LA CULTURE
        // -----------------------------

        // On vérifie que l'identifiant de la culture existe
        // réellement dans la table culture du Module 4.
        $req = $db->prepare('SELECT COUNT(*) FROM culture WHERE id_culture = :id');
        $req->execute(['id' => $simulation->getIdCulture()]);

        // Si aucune culture ne correspond, on ajoute une erreur.
        if ($req->fetchColumn() == 0) {
            $erreurs['id_culture'] = 'Veuillez choisir une culture du catalogue.';
        }

        // -----------------------------
        // REGLE SI1 : VERIFIER LA PARCELLE ET SON PROPRIETAIRE
        // -----------------------------

        // Recherche de la parcelle avec son exploitation.
        // Cette jointure permet de vérifier à quel utilisateur
        // appartient la parcelle.
        $sql = 'SELECT p.* FROM parcelle p JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                WHERE p.id_parcelle = :pid';

        // Identifiant de la parcelle sélectionnée.
        $params = ['pid' => $simulation->getIdParcelle()];

        // Si un utilisateur est connecté, on ajoute son identifiant
        // pour empêcher l'utilisation de la parcelle d'un autre agriculteur.
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }

        // Exécution de la requête de vérification.
        $req = $db->prepare($sql);
        $req->execute($params);

        // Récupération de la parcelle.
        $parcelle = $req->fetch();

        // Si la parcelle n'existe pas ou n'appartient pas à l'utilisateur,
        // on ajoute une erreur et on arrête la validation.
        if (!$parcelle) {
            $erreurs['id_parcelle'] = 'Veuillez choisir une de vos parcelles.';
            return $erreurs;
        }

        // -----------------------------
        // REGLE SI2 : VERIFIER LA SUPERFICIE
        // -----------------------------

        // La superficie utilisée dans la simulation
        // ne doit pas dépasser la superficie réelle de la parcelle.
        //
        // On vérifie d'abord que la superficie saisie est valide.
        if (!isset($erreurs['superficie']) && $sup > $parcelle['superficie']) {
            $erreurs['superficie'] = 'La parcelle « ' . $parcelle['nom'] . ' » ne fait que '
                . number_format($parcelle['superficie'], 2, ',', ' ') . ' ha.';
        }

        // -----------------------------
        // REGLE SI4 : UNICITE DU NOM
        // -----------------------------

        // Deux simulations d'une même parcelle ne peuvent pas
        // avoir exactement le même nom.
        //
        // id_simulation <> :id permet d'exclure la simulation actuelle
        // lors d'une modification, afin qu'elle ne soit pas comparée à elle-même.
        if (!isset($erreurs['nom'])) {
            $req = $db->prepare('SELECT COUNT(*) FROM simulation WHERE id_parcelle = :pid AND nom = :nom AND id_simulation <> :id');
            $req->execute(['pid' => $simulation->getIdParcelle(), 'nom' => $nom, 'id' => $idSimulation]);

            // Si une simulation porte déjà ce nom sur cette parcelle,
            // on ajoute une erreur.
            if ($req->fetchColumn() > 0) {
                $erreurs['nom'] = 'Une simulation porte déjà ce nom sur cette parcelle.';
            }
        }

        // Retourne toutes les erreurs détectées.
        return $erreurs;
    }

    // ========================================================
    // 15. AFFICHER LE NIVEAU DE RISQUE
    // ========================================================

    // Retourne la classe CSS correspondant au niveau de risque.
    // Cette classe permet de choisir l'apparence du badge dans l'interface.
    //
    // Risque faible : aucune classe supplémentaire.
    // Risque moyen  : badge-admin.
    // Risque élevé  : badge-terre.
    public static function classeRisque($risque)
    {
        return ['faible' => '', 'moyen' => 'badge-admin', 'élevé' => 'badge-terre'][$risque] ?? '';
    }
}
?>
