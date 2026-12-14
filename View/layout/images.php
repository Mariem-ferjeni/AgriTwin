<?php
// Photo d'une culture, trouvée à partir de son nom.
// Exemple : "Blé dur" -> "ble-dur" -> ../assets/images/cultures/ble-dur.jpg
// Si aucune photo n'existe pour ce nom (ou s'il n'y a pas de culture), on renvoie la photo par défaut.
function imageCulture($nomCulture)
{
    // 1. On fabrique un nom de fichier simple : minuscules, sans accents, espaces remplacés par des tirets
    $nom = mb_strtolower((string) $nomCulture);
    $nom = strtr($nom, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a',
                        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c']);
    $nom = trim(preg_replace('/[^a-z0-9]+/', '-', $nom), '-');

    // 2. Si le fichier existe, on l'utilise ; sinon, photo par défaut
    if ($nom !== '' && file_exists(__DIR__ . '/../assets/images/cultures/' . $nom . '.jpg')) {
        return '../assets/images/cultures/' . $nom . '.jpg';
    }
    return '../assets/images/cultures/defaut.jpg';
}

// Photo représentant un type de culture (Module 6 : conseils agricoles)
function imageTypeCulture($type)
{
    $photos = ['Céréales' => 'ble-dur', 'Arbres fruitiers' => 'olivier', 'Maraîchage' => 'tomate', 'Fourrages' => 'luzerne'];
    if (isset($photos[$type])) {
        return '../assets/images/cultures/' . $photos[$type] . '.jpg';
    }
    return '../assets/images/champ.jpg';
}

// Vidéo d'une culture : même nom que sa photo, dans ../assets/videos/cultures/
// Renvoie '' s'il n'y a pas de vidéo pour cette culture : la photo reste alors seule.
function videoCulture($nomCulture)
{
    $nom = basename(imageCulture($nomCulture), '.jpg');
    return file_exists(__DIR__ . "/../assets/videos/cultures/$nom.mp4") ? "../assets/videos/cultures/$nom.mp4" : '';
}

// Vidéo décorative (muette, en boucle) posée par-dessus la photo.
// Si elle ne se charge pas, ou si l'utilisateur demande moins d'animations, la photo reste visible.
function videoFond($src, $classe)
{
    return $src ? '<video class="' . $classe . '" src="' . $src . '" autoplay muted loop playsinline aria-hidden="true"></video>' : '';
}
?>
