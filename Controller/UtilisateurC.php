<?php
// Contrôleur : toutes les opérations sur la table utilisateur (CRUD + connexion + validation).
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Model/Utilisateur.php';

class UtilisateurC
{
    /* ---------- READ ---------- */

    // Recherche par nom, prénom ou email + filtre facultatif par rôle
    public function listeUtilisateurs($recherche = '', $role = '')
    {
        $db = config::getConnexion();
        $sql = 'SELECT * FROM utilisateur WHERE (nom LIKE :r1 OR prenom LIKE :r2 OR email LIKE :r3)';
        $params = ['r1' => "%$recherche%", 'r2' => "%$recherche%", 'r3' => "%$recherche%"];
        if ($role !== '') {
            $sql .= ' AND role = :role';
            $params['role'] = $role;
        }
        try {
            $req = $db->prepare($sql . ' ORDER BY id_utilisateur DESC');
            $req->execute($params);
            return $req->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Liste des agriculteurs (pour choisir le propriétaire d'une exploitation dans le Back Office)
    public function listeAgriculteurs()
    {
        $db = config::getConnexion();
        $liste = $db->query("SELECT id_utilisateur, nom, prenom FROM utilisateur WHERE role = 'agriculteur' ORDER BY nom");
        return $liste->fetchAll();
    }

    public function getUtilisateur($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('SELECT * FROM utilisateur WHERE id_utilisateur = :id');
            $req->execute(['id' => $id]);
            return $req->fetch();   // false si l'utilisateur n'existe pas
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    /* ---------- CREATE ---------- */

    public function ajouterUtilisateur($utilisateur)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, role)
                                 VALUES (:nom, :prenom, :email, :mdp, :tel, :role)');
            $req->execute([
                'nom'    => $utilisateur->getNom(),
                'prenom' => $utilisateur->getPrenom(),
                'email'  => $utilisateur->getEmail(),
                'mdp'    => password_hash($utilisateur->getMotDePasse(), PASSWORD_DEFAULT), // mot de passe haché
                'tel'    => $utilisateur->getTelephone(),
                'role'   => $utilisateur->getRole()
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    /* ---------- UPDATE ---------- */

    public function modifierUtilisateur($utilisateur, $id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE utilisateur SET nom = :nom, prenom = :prenom, email = :email,
                                 telephone = :tel, role = :role WHERE id_utilisateur = :id');
            $req->execute([
                'nom'    => $utilisateur->getNom(),
                'prenom' => $utilisateur->getPrenom(),
                'email'  => $utilisateur->getEmail(),
                'tel'    => $utilisateur->getTelephone(),
                'role'   => $utilisateur->getRole(),
                'id'     => $id
            ]);
            // Le mot de passe n'est changé que s'il a été saisi
            if ($utilisateur->getMotDePasse() !== '') {
                $req = $db->prepare('UPDATE utilisateur SET mot_de_passe = :mdp WHERE id_utilisateur = :id');
                $req->execute(['mdp' => password_hash($utilisateur->getMotDePasse(), PASSWORD_DEFAULT), 'id' => $id]);
            }
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    /* ---------- DELETE ---------- */

    public function supprimerUtilisateur($id)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('DELETE FROM utilisateur WHERE id_utilisateur = :id');
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    /* ---------- CONNEXION ---------- */

    // Renvoie l'utilisateur si l'email et le mot de passe sont corrects, sinon false
    public function connecter($email, $motDePasse)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT * FROM utilisateur WHERE email = :email');
        $req->execute(['email' => $email]);
        $user = $req->fetch();
        if ($user && password_verify($motDePasse, $user['mot_de_passe'])) {
            return $user;
        }
        return false;
    }

    /* ---------- VALIDATION (côté serveur) ---------- */

    public function emailExiste($email, $idExclu = 0)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT COUNT(*) FROM utilisateur WHERE email = :email AND id_utilisateur <> :id');
        $req->execute(['email' => $email, 'id' => $idExclu]);
        return $req->fetchColumn() > 0;
    }

    // Renvoie un tableau d'erreurs : ['champ' => 'message']. Tableau vide = tout est correct.
    // $mdpObligatoire = true pour un ajout, false pour une modification (mot de passe facultatif).
    public function validerUtilisateur($utilisateur, $mdpObligatoire, $idExclu = 0)
    {
        $erreurs = [];
        $nom = $utilisateur->getNom();
        $prenom = $utilisateur->getPrenom();
        $email = $utilisateur->getEmail();
        $tel = $utilisateur->getTelephone();
        $mdp = $utilisateur->getMotDePasse();

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $erreurs['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }
        if (mb_strlen($prenom) < 2 || mb_strlen($prenom) > 100) {
            $erreurs['prenom'] = 'Le prénom doit contenir entre 2 et 100 caractères.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Adresse email invalide.';
        } elseif ($this->emailExiste($email, $idExclu)) {
            $erreurs['email'] = 'Cet email est déjà utilisé.';
        }
        if ($tel !== '' && !preg_match('/^[0-9+ ]{8,20}$/', $tel)) {
            $erreurs['telephone'] = 'Téléphone invalide (au moins 8 chiffres).';
        }
        if ($utilisateur->getRole() !== 'admin' && $utilisateur->getRole() !== 'agriculteur') {
            $erreurs['role'] = 'Rôle invalide.';
        }
        if (($mdpObligatoire || $mdp !== '') && !$this->motDePasseValide($mdp)) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères, une lettre et un chiffre.';
        }
        return $erreurs;
    }

    // Règle U3 : au moins 8 caractères, une lettre et un chiffre
    public function motDePasseValide($mdp)
    {
        return strlen($mdp) >= 8 && preg_match('/[A-Za-z]/', $mdp) && preg_match('/[0-9]/', $mdp);
    }

    /* ---------- MOT DE PASSE OUBLIÉ (bonus) : réinitialisation par l'administrateur ---------- */

    // Mot de passe temporaire aléatoire de 12 caractères (lettres et chiffres faciles à dicter : sans 0/O, 1/l/I).
    // random_int() utilise le générateur sécurisé du système.
    public function genererMotDePasseTemporaire()
    {
        $lettres = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ';
        $chiffres = '23456789';
        $tout = $lettres . $chiffres;
        // Au moins une lettre et un chiffre (règle U3), puis 10 caractères au hasard
        $mdp = $lettres[random_int(0, strlen($lettres) - 1)] . $chiffres[random_int(0, strlen($chiffres) - 1)];
        for ($i = 0; $i < 10; $i++) {
            $mdp .= $tout[random_int(0, strlen($tout) - 1)];
        }
        // Mélange sécurisé (Fisher-Yates) pour que la lettre et le chiffre imposés ne soient pas toujours au début
        for ($i = strlen($mdp) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$mdp[$i], $mdp[$j]] = [$mdp[$j], $mdp[$i]];
        }
        return $mdp;
    }

    // L'administrateur réinitialise un compte : nouveau mot de passe temporaire HACHÉ en base
    // + doit_changer_mdp = 1. Renvoie le mot de passe temporaire en clair (affiché une seule fois,
    // jamais enregistré), ou false si le compte n'existe pas. L'ancien mot de passe n'est jamais lu.
    public function reinitialiserParAdmin($id)
    {
        $db = config::getConnexion();
        $temporaire = $this->genererMotDePasseTemporaire();
        try {
            $req = $db->prepare('UPDATE utilisateur SET mot_de_passe = :mdp, doit_changer_mdp = 1 WHERE id_utilisateur = :id');
            $req->execute(['mdp' => password_hash($temporaire, PASSWORD_DEFAULT), 'id' => $id]);
            return $req->rowCount() === 1 ? $temporaire : false;
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Vrai si l'utilisateur doit choisir un nouveau mot de passe avant d'utiliser le site
    public function doitChangerMotDePasse($id)
    {
        $db = config::getConnexion();
        $req = $db->prepare('SELECT doit_changer_mdp FROM utilisateur WHERE id_utilisateur = :id');
        $req->execute(['id' => $id]);
        return (int) $req->fetchColumn() === 1;
    }

    // Validation du nouveau mot de passe choisi après une réinitialisation
    public function validerChangementMotDePasse($id, $mdp, $confirmation)
    {
        $erreurs = [];
        $user = $this->getUtilisateur($id);
        if (!$this->motDePasseValide($mdp)) {
            $erreurs['mot_de_passe'] = 'Au moins 8 caractères, une lettre et un chiffre.';
        } elseif ($user && password_verify($mdp, $user['mot_de_passe'])) {
            // Le mot de passe temporaire ne peut pas être gardé
            $erreurs['mot_de_passe'] = 'Choisissez un mot de passe différent du mot de passe temporaire.';
        }
        if ($confirmation !== $mdp) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        return $erreurs;
    }

    // Enregistre le mot de passe personnel (haché) et lève l'obligation : le mot de passe temporaire
    // est remplacé, il ne fonctionne donc plus.
    public function changerMotDePasseObligatoire($id, $motDePasse)
    {
        $db = config::getConnexion();
        try {
            $req = $db->prepare('UPDATE utilisateur SET mot_de_passe = :mdp, doit_changer_mdp = 0 WHERE id_utilisateur = :id');
            $req->execute(['mdp' => password_hash($motDePasse, PASSWORD_DEFAULT), 'id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }
}
?>
