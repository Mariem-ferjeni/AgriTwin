<?php
// CREATE + UPDATE (Back Office) : sans ?id = ajout, avec ?id = modification d'une semence
require_once '../../session.php';
require_once '../../Controller/SemenceC.php';
require_once '../../Controller/RecommandationSemenceC.php';
exigerAdmin();

$sc = new SemenceC();
$id = (int) ($_GET['id'] ?? 0);
$erreurs = [];
$sem = ['nom' => '', 'variete' => '', 'type_culture' => '', 'sols_adaptes' => '', 'resistance_secheresse' => '3',
        'besoins_traitement' => '', 'description' => ''];

if ($id > 0) {
    $sem = $sc->getSemence($id);
    if (!$sem) {
        message('Semence introuvable.', 'erreur');
        header('Location: listeSemences.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf();
    // Les cases à cocher arrivent dans un tableau : sols_adaptes[]
    $sols = isset($_POST['sols_adaptes']) && is_array($_POST['sols_adaptes']) ? array_values($_POST['sols_adaptes']) : [];
    $semence = new Semence(
        trim($_POST['nom'] ?? ''),
        trim($_POST['variete'] ?? ''),
        trim($_POST['type_culture'] ?? ''),
        $sols,
        trim($_POST['resistance_secheresse'] ?? ''),
        trim($_POST['besoins_traitement'] ?? ''),
        trim($_POST['description'] ?? '')
    );
    $erreurs = $sc->validerSemence($semence, $id);

    if (empty($erreurs)) {
        if ($id > 0) {
            $sc->modifierSemence($semence, $id);
            // Règle RS3 : les niveaux d'adaptabilité de ses recommandations sont recalculés
            (new RecommandationSemenceC())->recalculerSemence($id);
            message('Semence modifiée (niveaux d\'adaptabilité recalculés).');
        } else {
            $sc->ajouterSemence($semence);
            message('Semence ajoutée.');
        }
        header('Location: listeSemences.php');
        exit;
    }
    $sem = ['nom' => $semence->getNom(), 'variete' => $semence->getVariete(), 'type_culture' => $semence->getTypeCulture(),
            'sols_adaptes' => implode(',', $sols), 'resistance_secheresse' => $semence->getResistanceSecheresse(),
            'besoins_traitement' => $semence->getBesoinsTraitement(), 'description' => $semence->getDescription()];
}
$solsCoches = explode(',', $sem['sols_adaptes']);

$titre = $id > 0 ? 'Modifier une semence' : 'Ajouter une semence';
$pageActive = 'semences';
require '../layout/back_haut.php';
?>
<div class="carte carte-form">
    <h2><?= $id > 0 ? 'Semence n°' . $id : 'Nouvelle semence' ?></h2>
    <form method="POST" novalidate onsubmit="return validerSemence(this)">
        <?= champCsrf() ?>
        <div class="ligne-form">
            <div>
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($sem['nom']) ?>" placeholder="Ex. Blé dur">
                <span class="erreur" id="erreur_nom"><?= $erreurs['nom'] ?? '' ?></span>
            </div>
            <div>
                <label for="variete">Variété</label>
                <input type="text" id="variete" name="variete" value="<?= htmlspecialchars($sem['variete']) ?>" placeholder="Ex. Karim">
                <span class="erreur" id="erreur_variete"><?= $erreurs['variete'] ?? '' ?></span>
            </div>
        </div>

        <div class="ligne-form">
            <div>
                <label for="type_culture">Type de culture</label>
                <select id="type_culture" name="type_culture">
                    <option value="">-- Choisir --</option>
                    <?php foreach (SemenceC::TYPES as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>" <?= $t === $sem['type_culture'] ? 'selected' : '' ?>><?= ucfirst(htmlspecialchars($t)) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="erreur" id="erreur_type_culture"><?= $erreurs['type_culture'] ?? '' ?></span>
            </div>
            <div>
                <label for="resistance_secheresse">Résistance à la sécheresse (1 à 5)</label>
                <select id="resistance_secheresse" name="resistance_secheresse">
                    <?php for ($n = 1; $n <= 5; $n++): ?>
                        <option value="<?= $n ?>" <?= $n == $sem['resistance_secheresse'] ? 'selected' : '' ?>><?= $n ?> — <?= str_repeat('★', $n) ?></option>
                    <?php endfor; ?>
                </select>
                <span class="erreur" id="erreur_resistance_secheresse"><?= $erreurs['resistance_secheresse'] ?? '' ?></span>
            </div>
        </div>

        <label>Types de sol adaptés</label>
        <div class="cases-sols">
            <?php foreach (ParcelleC::TYPES_SOL as $sol): ?>
                <label><input type="checkbox" name="sols_adaptes[]" value="<?= htmlspecialchars($sol) ?>" <?= in_array($sol, $solsCoches, true) ? 'checked' : '' ?>> <?= htmlspecialchars($sol) ?></label>
            <?php endforeach; ?>
        </div>
        <span class="erreur" id="erreur_sols_adaptes"><?= $erreurs['sols_adaptes'] ?? '' ?></span>

        <label for="besoins_traitement">Besoins en traitement</label>
        <textarea id="besoins_traitement" name="besoins_traitement" placeholder="Ex. Fongicide contre la septoriose ; désherbage en février."><?= htmlspecialchars($sem['besoins_traitement']) ?></textarea>
        <span class="erreur" id="erreur_besoins_traitement"><?= $erreurs['besoins_traitement'] ?? '' ?></span>

        <label for="description">Description (facultatif)</label>
        <textarea id="description" name="description"><?= htmlspecialchars($sem['description']) ?></textarea>
        <span class="erreur" id="erreur_description"><?= $erreurs['description'] ?? '' ?></span>

        <div class="actions-form">
            <a class="bouton bouton-clair" href="listeSemences.php">Annuler</a>
            <button type="submit">Enregistrer</button>
        </div>
    </form>
</div>
<?php require '../layout/bas.php'; ?>
