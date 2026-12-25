<?php
// Contrôleur de la messagerie interne : chaque agriculteur a une conversation privée avec l'administration.
// Les identifiants reçus ici doivent venir de la session (voir les pages messagerie.php), jamais du navigateur.
// Seule exception : l'agriculteur choisi par l'administrateur, vérifié par getConversation().
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Message.php';

class MessagerieC
{
    const LONGUEUR_MAX = 2000;

    // Qui a écrit le message ? L'opérateur <=> compare aussi les valeurs vides (administrateur supprimé).
    const DE_AGRICULTEUR = '(m.id_expediteur <=> m.id_utilisateur)';
    const DE_ADMIN = 'NOT (m.id_expediteur <=> m.id_utilisateur)';

    // Règles métier : renvoie la liste des erreurs (vide si le message est correct)
    public function validerMessage($message)
    {
        $contenu = $message->getContenu();
        // Texte obligatoire (un formulaire trafiqué peut envoyer un tableau ou des octets invalides)
        if (!is_string($contenu) || !mb_check_encoding($contenu, 'UTF-8')) {
            return ['Le message est invalide.'];
        }
        $erreurs = [];
        // \p{Z} et \p{C} : espaces et caractères invisibles, pour refuser un message qui paraît vide
        if (preg_replace('/[\p{Z}\p{C}]+/u', '', $contenu) === '') {
            $erreurs[] = 'Écrivez un message avant de l\'envoyer.';
        }
        if (mb_strlen($contenu) > self::LONGUEUR_MAX) {
            $erreurs[] = 'Le message ne doit pas dépasser ' . self::LONGUEUR_MAX . ' caractères.';
        }
        return $erreurs;
    }

    // CREATE : enregistre le message (non lu) et renvoie son identifiant
    public function envoyerMessage($message)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO message (id_utilisateur, id_expediteur, contenu) VALUES (:uid, :exp, :contenu)');
            $req->execute([
                'uid' => $message->getIdUtilisateur(),
                'exp' => $message->getIdExpediteur(),
                'contenu' => trim($message->getContenu())
            ]);
            return (int) $db->lastInsertId();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ : historique d'une conversation, du plus ancien au plus récent.
    // $apresId : seulement les messages plus récents que celui-ci (mise à jour de la page ouverte).
    public function listeMessages($idAgriculteur, $apresId = 0)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('SELECT m.*, ' . self::DE_AGRICULTEUR . ' AS de_agriculteur,
                                        u.nom AS expediteur_nom, u.prenom AS expediteur_prenom
                                 FROM message m
                                 LEFT JOIN utilisateur u ON u.id_utilisateur = m.id_expediteur
                                 WHERE m.id_utilisateur = :uid AND m.id_message > :apres
                                 ORDER BY m.id_message');
            $req->execute(['uid' => $idAgriculteur, 'apres' => $apresId]);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ (administrateur) : une ligne par agriculteur qui a écrit, avec le dernier message, sa date et les non lus
    public function listeConversations()
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('SELECT u.id_utilisateur, u.nom, u.prenom, m.contenu AS dernier_message,
                                        m.date_envoi AS dernier_date, ' . self::DE_AGRICULTEUR . ' AS de_agriculteur, c.non_lus
                                 FROM (SELECT m.id_utilisateur, MAX(m.id_message) AS dernier_id,
                                              SUM(m.lu = 0 AND ' . self::DE_AGRICULTEUR . ') AS non_lus
                                       FROM message m GROUP BY m.id_utilisateur) c
                                 JOIN message m     ON m.id_message = c.dernier_id
                                 JOIN utilisateur u ON u.id_utilisateur = c.id_utilisateur
                                 WHERE u.role = \'agriculteur\'
                                 ORDER BY m.id_message DESC');
            $req->execute();
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // READ (administrateur) : l'agriculteur choisi, seulement s'il existe et a déjà écrit (sinon false)
    public function getConversation($idAgriculteur)
    {
        $db = config::getConnexion();
        $req = $db->prepare("SELECT u.id_utilisateur, u.nom, u.prenom FROM utilisateur u
                             WHERE u.id_utilisateur = :uid AND u.role = 'agriculteur'
                               AND EXISTS (SELECT 1 FROM message m WHERE m.id_utilisateur = u.id_utilisateur)");
        $req->execute(['uid' => $idAgriculteur]);
        return $req->fetch();
    }

    // READ : nombre de messages reçus non lus (badge de la barre du haut).
    // Administrateur : ceux de tous les agriculteurs. Agriculteur : seulement les réponses qu'il a reçues.
    // Renvoie 0 si la table n'existe pas encore (migration_messagerie.sql pas importé) : les pages restent utilisables.
    public function nombreNonLus($idUtilisateur, $estAdmin)
    {
        try {
            $db = config::getConnexion();
            if ($estAdmin) {
                $req = $db->prepare("SELECT COUNT(*) FROM message m
                                     JOIN utilisateur u ON u.id_utilisateur = m.id_utilisateur AND u.role = 'agriculteur'
                                     WHERE m.lu = 0 AND " . self::DE_AGRICULTEUR);
                $req->execute();
            } else {
                $req = $db->prepare('SELECT COUNT(*) FROM message m
                                     WHERE m.id_utilisateur = :uid AND m.lu = 0 AND ' . self::DE_ADMIN);
                $req->execute(['uid' => $idUtilisateur]);
            }
            return (int) $req->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    // UPDATE : marque comme lus les messages REÇUS dans une conversation (jamais ceux que l'on a envoyés).
    // $jusquaId : dernier message affiché ; un message arrivé entre-temps reste donc non lu.
    public function marquerLus($idAgriculteur, $estAdmin, $jusquaId)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE message m SET m.lu = 1
                                 WHERE m.id_utilisateur = :uid AND m.lu = 0 AND m.id_message <= :jusqua
                                   AND ' . ($estAdmin ? self::DE_AGRICULTEUR : self::DE_ADMIN));
            $req->execute(['uid' => $idAgriculteur, 'jusqua' => $jusquaId]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }
}
?>
