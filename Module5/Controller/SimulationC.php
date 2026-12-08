<?php
// Contrôleur des simulations (paramètres) : CRUD + JOIN + moteur de calcul + règles métier.
// Les résultats calculés sont gérés par ResultatSimulationC.
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Simulation.php';

class SimulationC
{
    // Valeurs de référence par catégorie de culture (ordres de grandeur, conditions idéales) :
    // rendement (t/ha), besoin en eau de la saison (mm), prix de vente (DT/t), coût de production (DT/ha)
    const REFERENCES = [
        'Céréales'         => ['rendement' => 3.0,  'eau' => 450, 'prix' => 950,  'cout' => 1600],
        'Arbres fruitiers' => ['rendement' => 6.0,  'eau' => 650, 'prix' => 1400, 'cout' => 3500],
        'Maraîchage'       => ['rendement' => 35.0, 'eau' => 550, 'prix' => 450,  'cout' => 9000],
        'Fourrages'        => ['rendement' => 12.0, 'eau' => 800, 'prix' => 280,  'cout' => 1500],
    ];
    // Pour une catégorie ajoutée plus tard par l'administrateur
    const REFERENCE_DEFAUT = ['rendement' => 5.0, 'eau' => 500, 'prix' => 800, 'cout' => 2500];

    // Bonus 3D : modèle dessiné selon un mot du nom de la culture (sinon le modèle « generique »)
    const MODELES_3D = [
        'tomate' => 'tomate', 'olivier' => 'olivier', 'palmier' => 'palmier', 'dattier' => 'palmier',
        'grenad' => 'grenadier', 'citron' => 'citronnier', 'oranger' => 'oranger', 'pommier' => 'pommier',
        'vigne' => 'vigne', 'raisin' => 'vigne', 'blé' => 'cereale', 'orge' => 'cereale', 'avoine' => 'cereale',
    ];

    const PRIX_ENGRAIS = 2.5;    // DT par kg
    const PRIX_EAU = 0.2;        // DT par m³ (1 mm sur 1 ha = 10 m³)

    // Partie commune des requêtes de lecture : 5 JOIN (parcelle, exploitation, propriétaire, culture, catégorie)
    // + LEFT JOIN sur le DERNIER résultat de chaque simulation (sous-requête MAX) + nombre de résultats.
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

    // READ : simulations. $idUtilisateur = null pour l'admin (toutes), sinon celles de ses parcelles.
    public function listeSimulations($idUtilisateur = null, $idParcelle = 0, $idCulture = 0)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE 1 = 1';
        $params = [];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        if ($idParcelle > 0) {
            $sql .= ' AND s.id_parcelle = :pid';
            $params['pid'] = $idParcelle;
        }
        if ($idCulture > 0) {
            $sql .= ' AND s.id_culture = :cid';
            $params['cid'] = $idCulture;
        }
        $sql .= ' ORDER BY s.date_creation DESC, s.id_simulation DESC';
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ : une simulation. Si $idUtilisateur est donné, la parcelle doit lui appartenir (sinon false).
    public function getSimulation($id, $idUtilisateur = null)
    {
        $db = config::getConnexion();
        $sql = self::SELECT_COMPLET . ' WHERE s.id_simulation = :id';
        $params = ['id' => $id];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        return $req->fetch();
    }

    // CREATE : renvoie l'identifiant de la nouvelle simulation
    public function ajouterSimulation($simulation)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO simulation (nom, superficie, pluie_mm, temperature, irrigation_mm, engrais_kg_ha,
                                     variation_prix, id_parcelle, id_culture)
                                 VALUES (:nom, :sup, :pluie, :temp, :irr, :eng, :prix, :pid, :cid)');
            $req->execute($this->valeurs($simulation));
            return $db->lastInsertId();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // UPDATE
    public function modifierSimulation($simulation, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE simulation SET nom = :nom, superficie = :sup, pluie_mm = :pluie, temperature = :temp,
                                     irrigation_mm = :irr, engrais_kg_ha = :eng, variation_prix = :prix,
                                     id_parcelle = :pid, id_culture = :cid
                                 WHERE id_simulation = :id');
            $req->execute($this->valeurs($simulation) + ['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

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

    // DELETE (ses résultats sont supprimés en cascade par MySQL)
    public function supprimerSimulation($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM simulation WHERE id_simulation = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    /* ---------------------------------------------------------------
       Moteur de simulation
       --------------------------------------------------------------- */

    // Calcul pur (sans base de données) : facile à expliquer et à tester.
    //  1. eau disponible = pluie + irrigation ; facteur eau = eau disponible / besoin (max 1,
    //     et 0,9 si l'eau dépasse 1,5 fois le besoin : excès d'eau)
    //  2. facteur température = 1 - 2,5 % par degré d'écart avec 20 °C (minimum 0,5)
    //  3. facteur engrais = de 0,85 (sans engrais) à 1,10 (200 kg/ha ou plus)
    //  4. rendement = rendement de référence × facteur eau × facteur température × facteur engrais
    //  5. revenu = production × prix de référence × (1 + variation de prix)
    //  6. coût = surface × (coût de référence + engrais) + eau d'irrigation
    public static function calculerValeurs($categorie, $superficie, $irrigation, $engrais, $pluie, $temperature, $variationPrix)
    {
        $ref = self::REFERENCES[$categorie] ?? self::REFERENCE_DEFAUT;

        $eauDisponible = $pluie + $irrigation;
        $facteurEau = min(1, $eauDisponible / $ref['eau']);
        if ($eauDisponible > 1.5 * $ref['eau']) {
            $facteurEau = 0.9;
        }
        $facteurTemperature = max(0.5, 1 - abs($temperature - 20) * 0.025);
        $facteurEngrais = 0.85 + min($engrais, 200) / 200 * 0.25;

        $rendement = $ref['rendement'] * $facteurEau * $facteurTemperature * $facteurEngrais;
        $production = $rendement * $superficie;
        $revenu = $production * $ref['prix'] * (1 + $variationPrix / 100);
        $eauM3 = $irrigation * 10 * $superficie;
        $cout = $superficie * ($ref['cout'] + $engrais * self::PRIX_ENGRAIS) + $eauM3 * self::PRIX_EAU;

        // Risque : selon les conditions de culture (eau × température)
        $conditions = $facteurEau * $facteurTemperature;
        if ($conditions < 0.6) {
            $risque = 'élevé';
        } elseif ($conditions < 0.8) {
            $risque = 'moyen';
        } else {
            $risque = 'faible';
        }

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

    // Calcule les valeurs d'une simulation enregistrée (ligne de getSimulation : contient nom_categorie)
    public static function calculerSimulation($s)
    {
        return self::calculerValeurs($s['nom_categorie'], (float) $s['superficie'], (int) $s['irrigation_mm'],
            (int) $s['engrais_kg_ha'], (int) $s['pluie_mm'], (float) $s['temperature'], (int) $s['variation_prix']);
    }

    // Bonus 3D : modèle à dessiner pour une culture (« Pomme de terre » ne contient pas « pommier » : générique)
    public static function modele3D($nomCulture)
    {
        $nom = mb_strtolower($nomCulture);
        foreach (self::MODELES_3D as $mot => $modele) {
            if (str_contains($nom, $mot)) {
                return $modele;
            }
        }
        return 'generique';
    }

    // Bonus 3D : relit la surface, la pluie et l'irrigation dans le résumé enregistré avec un résultat
    public static function lireParametres($texte)
    {
        preg_match('/([\d ]+,\d+) ha/', $texte, $ha);
        preg_match('/pluie (\d+) mm/', $texte, $pluie);
        preg_match('/irrigation (\d+) mm/', $texte, $irrigation);
        return [
            'superficie' => isset($ha[1]) ? (float) str_replace([' ', ','], ['', '.'], $ha[1]) : 1.0,
            'pluie'      => (int) ($pluie[1] ?? 0),
            'irrigation' => (int) ($irrigation[1] ?? 0),
        ];
    }

    // Résumé lisible des paramètres (enregistré avec chaque résultat pour garder l'historique)
    public static function resumeParametres($s)
    {
        return number_format($s['superficie'], 2, ',', ' ') . ' ha · pluie ' . $s['pluie_mm'] . ' mm · '
            . number_format($s['temperature'], 1, ',', ' ') . ' °C · irrigation ' . $s['irrigation_mm'] . ' mm · engrais '
            . $s['engrais_kg_ha'] . ' kg/ha · prix ' . ($s['variation_prix'] > 0 ? '+' : '') . $s['variation_prix'] . ' %';
    }

    // Validation + règles métier. $idSimulation : 0 = ajout. $idUtilisateur : agriculteur connecté ou null (admin).
    public function validerSimulation($simulation, $idSimulation = 0, $idUtilisateur = null)
    {
        $erreurs = [];
        $db = config::getConnexion();
        $nom = $simulation->getNom();
        $sup = $simulation->getSuperficie();

        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 80) {
            $erreurs['nom'] = 'Le nom doit contenir entre 3 et 80 caractères.';
        }

        // Règle SI3 : paramètres réalistes
        $pluie = $simulation->getPluieMm();
        if (!ctype_digit((string) $pluie) || $pluie > 2000) {
            $erreurs['pluie_mm'] = 'La pluie doit être un nombre entier entre 0 et 2000 mm.';
        }
        $temp = $simulation->getTemperature();
        if (!is_numeric($temp) || $temp < -5 || $temp > 50) {
            $erreurs['temperature'] = 'La température moyenne doit être comprise entre -5 et 50 °C.';
        }
        $irr = $simulation->getIrrigationMm();
        if (!ctype_digit((string) $irr) || $irr > 1500) {
            $erreurs['irrigation_mm'] = "L'irrigation doit être un nombre entier entre 0 et 1500 mm.";
        }
        $eng = $simulation->getEngraisKgHa();
        if (!ctype_digit((string) $eng) || $eng > 400) {
            $erreurs['engrais_kg_ha'] = "L'engrais doit être un nombre entier entre 0 et 400 kg/ha.";
        }
        $prix = $simulation->getVariationPrix();
        if (filter_var($prix, FILTER_VALIDATE_INT) === false || $prix < -50 || $prix > 100) {
            $erreurs['variation_prix'] = 'La variation de prix doit être un entier entre -50 et +100 %.';
        }
        if (!is_numeric($sup) || $sup <= 0) {
            $erreurs['superficie'] = 'La surface doit être un nombre positif (en hectares).';
        }

        // Règle SI5 : la culture doit exister dans le catalogue (Module 4)
        $req = $db->prepare('SELECT COUNT(*) FROM culture WHERE id_culture = :id');
        $req->execute(['id' => $simulation->getIdCulture()]);
        if ($req->fetchColumn() == 0) {
            $erreurs['id_culture'] = 'Veuillez choisir une culture du catalogue.';
        }

        // Règle SI1 : la parcelle doit exister (et appartenir à l'agriculteur connecté)
        $sql = 'SELECT p.* FROM parcelle p JOIN exploitation e ON e.id_exploitation = p.id_exploitation
                WHERE p.id_parcelle = :pid';
        $params = ['pid' => $simulation->getIdParcelle()];
        if ($idUtilisateur !== null) {
            $sql .= ' AND e.id_utilisateur = :uid';
            $params['uid'] = $idUtilisateur;
        }
        $req = $db->prepare($sql);
        $req->execute($params);
        $parcelle = $req->fetch();
        if (!$parcelle) {
            $erreurs['id_parcelle'] = 'Veuillez choisir une de vos parcelles.';
            return $erreurs;
        }

        // Règle SI2 : la surface simulée ne dépasse pas la superficie de la parcelle
        if (!isset($erreurs['superficie']) && $sup > $parcelle['superficie']) {
            $erreurs['superficie'] = 'La parcelle « ' . $parcelle['nom'] . ' » ne fait que '
                . number_format($parcelle['superficie'], 2, ',', ' ') . ' ha.';
        }

        // Règle SI4 : deux simulations d'une même parcelle ne peuvent pas avoir le même nom
        if (!isset($erreurs['nom'])) {
            $req = $db->prepare('SELECT COUNT(*) FROM simulation WHERE id_parcelle = :pid AND nom = :nom AND id_simulation <> :id');
            $req->execute(['pid' => $simulation->getIdParcelle(), 'nom' => $nom, 'id' => $idSimulation]);
            if ($req->fetchColumn() > 0) {
                $erreurs['nom'] = 'Une simulation porte déjà ce nom sur cette parcelle.';
            }
        }
        return $erreurs;
    }

    // Couleur du badge de risque
    public static function classeRisque($risque)
    {
        return ['faible' => '', 'moyen' => 'badge-admin', 'élevé' => 'badge-terre'][$risque] ?? '';
    }
}
?>
