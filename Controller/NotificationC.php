<?php
// Bonus Module 6 : notifications (cloche en haut de page).
// Elles sont créées par le serveur quand un conseil change de statut (ConseilAgricoleC::notifier),
// jamais par un formulaire : il n'y a donc pas de classe Model à remplir.
require_once __DIR__ . '/../config.php';

class NotificationC
{
    // CREATE : une notification pour un utilisateur
    public function ajouter($idUtilisateur, $message, $lien)
    {
        $db = config::getConnexion();
        $req = $db->prepare('INSERT INTO notification (message, lien, id_utilisateur) VALUES (:m, :l, :uid)');
        $req->execute(['m' => $message, 'l' => $lien, 'uid' => $idUtilisateur]);
    }

    // CREATE : la même notification pour tous les administrateurs (INSERT … SELECT)
    public function notifierAdmins($message, $lien)
    {
        $db = config::getConnexion();
        $req = $db->prepare("INSERT INTO notification (message, lien, id_utilisateur)
                             SELECT :m, :l, id_utilisateur FROM utilisateur WHERE role = 'admin'");
        $req->execute(['m' => $message, 'l' => $lien]);
    }

    // CREATE : les agriculteurs concernés par un conseil publié (sauf son auteur) :
    // tous si « Toutes cultures », sinon ceux qui ont planté une culture de cette catégorie (Module 4)
    public function notifierAgriculteurs($typeCulture, $idAuteur, $message, $lien)
    {
        $db = config::getConnexion();
        $req = $db->prepare("INSERT INTO notification (message, lien, id_utilisateur)
            SELECT :m, :l, u.id_utilisateur FROM utilisateur u
            WHERE u.role = 'agriculteur' AND u.id_utilisateur <> :auteur
              AND (:type = 'Toutes cultures' OR u.id_utilisateur IN (
                  SELECT e.id_utilisateur
                  FROM plantation pl
                  JOIN parcelle p           ON p.id_parcelle = pl.id_parcelle
                  JOIN exploitation e       ON e.id_exploitation = p.id_exploitation
                  JOIN culture cu           ON cu.id_culture = pl.id_culture
                  JOIN categorie_culture kc ON kc.id_categorie = cu.id_categorie
                  WHERE kc.nom_categorie = :type2))");
        $req->execute(['m' => $message, 'l' => $lien, 'auteur' => $idAuteur, 'type' => $typeCulture, 'type2' => $typeCulture]);
    }

    // READ : nombre de notifications non lues (pastille de la cloche).
    // Renvoie 0 si la table n'existe pas encore (module6_notifications.sql pas importé) : les pages restent utilisables.
    public function nombreNonLues($idUtilisateur)
    {
        try {
            $db = config::getConnexion();
            $req = $db->prepare('SELECT COUNT(*) FROM notification WHERE id_utilisateur = :uid AND lue = 0');
            $req->execute(['uid' => $idUtilisateur]);
            return (int) $req->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    // READ : les 30 dernières notifications de l'utilisateur
    public function listeNotifications($idUtilisateur)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT * FROM notification WHERE id_utilisateur = :uid
                             ORDER BY date_creation DESC, id_notification DESC LIMIT 30');
        $req->execute(['uid' => $idUtilisateur]);
        return $req->fetchAll();
    }

    // UPDATE : tout marquer comme lu (quand l'utilisateur ouvre la page des notifications)
    public function marquerLues($idUtilisateur)
    {
        $db = config::getConnexion();
        $req = $db->prepare('UPDATE notification SET lue = 1 WHERE id_utilisateur = :uid AND lue = 0');
        $req->execute(['uid' => $idUtilisateur]);
    }

    // DELETE : une notification, seulement si elle appartient à l'utilisateur ; 0 = toutes ses notifications lues
    public function supprimer($id, $idUtilisateur)
    {
        $db = config::getConnexion();
        if ($id > 0) {
            $req = $db->prepare('DELETE FROM notification WHERE id_notification = :id AND id_utilisateur = :uid');
            $req->execute(['id' => $id, 'uid' => $idUtilisateur]);
        } else {
            $req = $db->prepare('DELETE FROM notification WHERE id_utilisateur = :uid AND lue = 1');
            $req->execute(['uid' => $idUtilisateur]);
        }
    }
}
?>
