// Validation côté client (JavaScript).
// Les mêmes règles sont revérifiées côté serveur en PHP (UtilisateurC::validerUtilisateur).
// Chaque fonction renvoie true (le formulaire est envoyé) ou false (l'envoi est bloqué).

// Écrit le message sous le champ (dans <span id="erreur_xxx">). Message vide = pas d'erreur.
function afficherErreur(champ, message) {
    document.getElementById("erreur_" + champ).textContent = message;
}

// Formulaires d'inscription, de profil, d'ajout et de modification
function validerUtilisateur(form) {
    let valide = true;

    // Nom et prénom : 2 à 100 caractères
    const nom = form.nom.value.trim();
    if (nom.length < 2 || nom.length > 100) {
        afficherErreur("nom", "Le nom doit contenir entre 2 et 100 caractères.");
        valide = false;
    } else {
        afficherErreur("nom", "");
    }

    const prenom = form.prenom.value.trim();
    if (prenom.length < 2 || prenom.length > 100) {
        afficherErreur("prenom", "Le prénom doit contenir entre 2 et 100 caractères.");
        valide = false;
    } else {
        afficherErreur("prenom", "");
    }

    // Email : forme texte@texte.domaine
    const email = form.email.value.trim();
    if (!/^[^\s@]+@[^\s@]+\.[a-zA-Z]{2,}$/.test(email)) {
        afficherErreur("email", "Adresse email invalide.");
        valide = false;
    } else {
        afficherErreur("email", "");
    }

    // Téléphone : facultatif, sinon 8 à 20 chiffres (espaces et + acceptés)
    const telephone = form.telephone.value.trim();
    if (telephone !== "" && !/^[0-9+ ]{8,20}$/.test(telephone)) {
        afficherErreur("telephone", "Téléphone invalide (au moins 8 chiffres).");
        valide = false;
    } else {
        afficherErreur("telephone", "");
    }

    // Mot de passe : obligatoire si data-obligatoire="oui", sinon seulement s'il est saisi
    const mdp = form.mot_de_passe.value;
    const obligatoire = form.mot_de_passe.dataset.obligatoire === "oui";
    if ((obligatoire || mdp !== "") && (mdp.length < 8 || !/[A-Za-z]/.test(mdp) || !/[0-9]/.test(mdp))) {
        afficherErreur("mot_de_passe", "Au moins 8 caractères, une lettre et un chiffre.");
        valide = false;
    } else {
        afficherErreur("mot_de_passe", "");
    }

    // Confirmation (seulement sur la page d'inscription)
    if (form.confirmation) {
        if (form.confirmation.value !== mdp) {
            afficherErreur("confirmation", "Les deux mots de passe ne sont pas identiques.");
            valide = false;
        } else {
            afficherErreur("confirmation", "");
        }
    }

    return valide;
}

// Formulaire de connexion
function validerConnexion(form) {
    let valide = true;

    if (form.email.value.trim() === "") {
        afficherErreur("email", "Veuillez saisir votre email.");
        valide = false;
    } else {
        afficherErreur("email", "");
    }

    if (form.mot_de_passe.value === "") {
        afficherErreur("mot_de_passe", "Veuillez saisir votre mot de passe.");
        valide = false;
    } else {
        afficherErreur("mot_de_passe", "");
    }

    return valide;
}

// Mot de passe oublié (étape 1) : seulement l'email
function validerEmailOublie(form) {
    if (!/^[^\s@]+@[^\s@]+\.[a-zA-Z]{2,}$/.test(form.email.value.trim())) {
        afficherErreur("email", "Adresse email invalide.");
        return false;
    }
    afficherErreur("email", "");
    return true;
}

// Mot de passe oublié (étape 2) : même règle que l'inscription + confirmation identique
function validerNouveauMotDePasse(form) {
    let valide = true;
    const mdp = form.mot_de_passe.value;
    if (mdp.length < 8 || !/[A-Za-z]/.test(mdp) || !/[0-9]/.test(mdp)) {
        afficherErreur("mot_de_passe", "Au moins 8 caractères, une lettre et un chiffre.");
        valide = false;
    } else {
        afficherErreur("mot_de_passe", "");
    }
    if (form.confirmation.value !== mdp) {
        afficherErreur("confirmation", "Les deux mots de passe ne sont pas identiques.");
        valide = false;
    } else {
        afficherErreur("confirmation", "");
    }
    return valide;
}

// Mode sombre : on ajoute/retire la classe "sombre" sur <html> et on retient le choix dans le navigateur
function changerTheme() {
    const sombre = document.documentElement.classList.toggle("sombre");
    localStorage.setItem("theme", sombre ? "sombre" : "clair");
}


// Formulaire d'exploitation (Front Office et Back Office)
// Mêmes règles que ExploitationC::validerExploitation en PHP
function validerExploitation(form) {
    let valide = true;

    const nom = form.nom.value.trim();
    if (nom.length < 2 || nom.length > 100) {
        afficherErreur("nom", "Le nom doit contenir entre 2 et 100 caractères.");
        valide = false;
    } else {
        afficherErreur("nom", "");
    }

    const localisation = form.localisation.value.trim();
    if (localisation.length < 2 || localisation.length > 150) {
        afficherErreur("localisation", "La localisation doit contenir entre 2 et 150 caractères.");
        valide = false;
    } else {
        afficherErreur("localisation", "");
    }

    // Superficie : nombre > 0 (la virgule est acceptée)
    const superficie = Number(form.superficie_totale.value.trim().replace(",", "."));
    if (form.superficie_totale.value.trim() === "" || isNaN(superficie) || superficie <= 0 || superficie > 100000) {
        afficherErreur("superficie_totale", "La superficie doit être un nombre positif (en hectares).");
        valide = false;
    } else {
        afficherErreur("superficie_totale", "");
    }

    // Propriétaire : seulement dans le Back Office (liste déroulante)
    if (form.id_utilisateur && form.id_utilisateur.value === "") {
        afficherErreur("id_utilisateur", "Veuillez choisir le propriétaire.");
        valide = false;
    } else if (form.id_utilisateur) {
        afficherErreur("id_utilisateur", "");
    }

    if (form.description.value.length > 500) {
        afficherErreur("description", "La description ne doit pas dépasser 500 caractères.");
        valide = false;
    } else {
        afficherErreur("description", "");
    }

    return valide;
}


// Lit un nombre saisi (la virgule est acceptée). Renvoie NaN si le champ est vide ou invalide.
function lireNombre(champ) {
    const texte = champ.value.trim().replace(",", ".");
    return texte === "" ? NaN : Number(texte);
}

// Formulaire de parcelle (Module 2) — mêmes règles que ParcelleC::validerParcelle
function validerParcelle(form) {
    let valide = true;

    if (form.id_exploitation.value === "") {
        afficherErreur("id_exploitation", "Veuillez choisir une exploitation.");
        valide = false;
    } else {
        afficherErreur("id_exploitation", "");
    }

    const nom = form.nom.value.trim();
    if (nom.length < 2 || nom.length > 100) {
        afficherErreur("nom", "Le nom doit contenir entre 2 et 100 caractères.");
        valide = false;
    } else {
        afficherErreur("nom", "");
    }

    const superficie = lireNombre(form.superficie);
    if (isNaN(superficie) || superficie <= 0) {
        afficherErreur("superficie", "La superficie doit être un nombre positif (en hectares).");
        valide = false;
    } else {
        afficherErreur("superficie", "");
    }

    if (form.type_sol.value === "") {
        afficherErreur("type_sol", "Veuillez choisir un type de sol.");
        valide = false;
    } else {
        afficherErreur("type_sol", "");
    }

    const localisation = form.localisation.value.trim();
    if (localisation.length < 2 || localisation.length > 150) {
        afficherErreur("localisation", "La localisation doit contenir entre 2 et 150 caractères.");
        valide = false;
    } else {
        afficherErreur("localisation", "");
    }

    // Position GPS : facultative, mais latitude et longitude ensemble, et en Tunisie (même règle qu'en PHP)
    const latitude = lireNombre(form.latitude);
    const longitude = lireNombre(form.longitude);
    const latVide = form.latitude.value.trim() === "";
    const lngVide = form.longitude.value.trim() === "";
    if (latVide !== lngVide) {
        afficherErreur("latitude", "Indiquez la latitude et la longitude, ou aucune des deux.");
        valide = false;
    } else if (!latVide && (isNaN(latitude) || isNaN(longitude) || latitude < 30 || latitude > 38 || longitude < 7 || longitude > 12)) {
        afficherErreur("latitude", "La position doit se trouver en Tunisie : cliquez sur la carte.");
        valide = false;
    } else {
        afficherErreur("latitude", "");
    }

    return valide;
}


// Formulaire d'intervention (Module 2) — mêmes règles que InterventionC::validerIntervention
function validerIntervention(form) {
    let valide = true;

    if (form.id_parcelle.value === "") {
        afficherErreur("id_parcelle", "Veuillez choisir une parcelle.");
        valide = false;
    } else {
        afficherErreur("id_parcelle", "");
    }

    if (form.type_intervention.value === "") {
        afficherErreur("type_intervention", "Veuillez choisir un type d'intervention.");
        valide = false;
    } else {
        afficherErreur("type_intervention", "");
    }

    // Règle I3 : réalisée => pas dans le futur ; planifiée => aujourd'hui ou plus tard
    const date = form.date_intervention.value;
    const aujourdhui = new Date().toISOString().slice(0, 10);
    if (date === "" || date < "2000-01-01") {
        afficherErreur("date_intervention", "Veuillez saisir une date valide.");
        valide = false;
    } else if (form.statut.value === "réalisée" && date > aujourdhui) {
        afficherErreur("date_intervention", "Une intervention réalisée ne peut pas être dans le futur.");
        valide = false;
    } else if (form.statut.value === "planifiée" && date < aujourdhui) {
        afficherErreur("date_intervention", "Une intervention planifiée doit être prévue aujourd'hui ou plus tard.");
        valide = false;
    } else {
        afficherErreur("date_intervention", "");
    }

    const cout = lireNombre(form.cout);
    if (isNaN(cout) || cout < 0 || cout > 100000) {
        afficherErreur("cout", "Le coût doit être un nombre entre 0 et 100 000 DT.");
        valide = false;
    } else {
        afficherErreur("cout", "");
    }

    if (form.description.value.length > 255) {
        afficherErreur("description", "La description ne doit pas dépasser 255 caractères.");
        valide = false;
    } else {
        afficherErreur("description", "");
    }
    return valide;
}


// Formulaire de semence (Module 3) — mêmes règles que SemenceC::validerSemence
function validerSemence(form) {
    let valide = true;
    const nom = form.nom.value.trim();
    if (nom.length < 2 || nom.length > 80) {
        afficherErreur("nom", "Le nom doit contenir entre 2 et 80 caractères.");
        valide = false;
    } else {
        afficherErreur("nom", "");
    }
    const variete = form.variete.value.trim();
    if (variete.length < 2 || variete.length > 80) {
        afficherErreur("variete", "La variété doit contenir entre 2 et 80 caractères.");
        valide = false;
    } else {
        afficherErreur("variete", "");
    }
    if (form.type_culture.value === "") {
        afficherErreur("type_culture", "Veuillez choisir un type de culture.");
        valide = false;
    } else {
        afficherErreur("type_culture", "");
    }
    // Au moins une case « sol adapté » cochée
    if (form.querySelectorAll("input[name='sols_adaptes[]']:checked").length === 0) {
        afficherErreur("sols_adaptes", "Cochez au moins un type de sol adapté.");
        valide = false;
    } else {
        afficherErreur("sols_adaptes", "");
    }
    if (form.besoins_traitement.value.length > 255) {
        afficherErreur("besoins_traitement", "Les besoins en traitement ne doivent pas dépasser 255 caractères.");
        valide = false;
    } else {
        afficherErreur("besoins_traitement", "");
    }
    if (form.description.value.length > 500) {
        afficherErreur("description", "La description ne doit pas dépasser 500 caractères.");
        valide = false;
    } else {
        afficherErreur("description", "");
    }
    return valide;
}

// Formulaire de recommandation (Module 3) — mêmes règles que RecommandationSemenceC::validerRecommandation
function validerRecommandation(form) {
    let valide = true;
    if (form.id_parcelle.value === "") {
        afficherErreur("id_parcelle", "Veuillez choisir une parcelle.");
        valide = false;
    } else {
        afficherErreur("id_parcelle", "");
    }
    if (form.id_semence.value === "") {
        afficherErreur("id_semence", "Veuillez choisir une semence.");
        valide = false;
    } else {
        afficherErreur("id_semence", "");
    }
    if (form.commentaire.value.length > 255) {
        afficherErreur("commentaire", "Le commentaire ne doit pas dépasser 255 caractères.");
        valide = false;
    } else {
        afficherErreur("commentaire", "");
    }
    // Règle RS4 : une semence peu adaptée (score < 50) ne peut pas être acceptée
    const score = apercuScore(form);
    if (valide && form.statut.value === "acceptée" && score < 50) {
        afficherErreur("statut", "Impossible d'accepter une semence peu adaptée (" + score + "/100).");
        valide = false;
    } else {
        afficherErreur("statut", "");
    }
    return valide;
}

// Bonus Module 3 : aperçu du score d'adaptabilité (même calcul que SemenceC::detailAdaptabilite)
function apercuScore(form) {
    const parcelle = form.id_parcelle.selectedOptions[0];
    const semence = form.id_semence.selectedOptions[0];
    const zone = document.getElementById("apercu-score");
    if (!parcelle || !semence || parcelle.value === "" || semence.value === "") {
        zone.textContent = "Choisissez une parcelle et une semence pour voir leur score.";
        return 0;
    }
    const solAdapte = semence.dataset.sols.split(",").includes(parcelle.dataset.sol);
    const pointsSol = solAdapte ? 60 : 15;
    const pointsSecheresse = Number(semence.dataset.resistance) * 8;
    const score = Math.min(100, pointsSol + pointsSecheresse);
    const libelle = score >= 75 ? "Très adaptée" : (score >= 50 ? "Adaptée" : "Peu adaptée");
    zone.textContent = "Score prévu : " + score + "/100 (" + libelle + ") — sol " + parcelle.dataset.sol
        + (solAdapte ? " adapté" : " non adapté") + " : +" + pointsSol + " · sécheresse : +" + pointsSecheresse;
    return score;
}

// Formulaire de catégorie de conseils (Module 6) — mêmes règles que CategorieConseilC::validerCategorie
function validerCategorieConseil(form) {
    let valide = true;
    const nom = form.nom.value.trim();
    if (nom.length < 3 || nom.length > 60) {
        afficherErreur("nom", "Le nom doit contenir entre 3 et 60 caractères.");
        valide = false;
    } else {
        afficherErreur("nom", "");
    }
    if (form.description.value.length > 255) {
        afficherErreur("description", "La description ne doit pas dépasser 255 caractères.");
        valide = false;
    } else {
        afficherErreur("description", "");
    }
    return valide;
}

// Formulaire de conseil (Module 6) — mêmes règles que ConseilAgricoleC::validerConseil
function validerConseil(form) {
    let valide = true;
    const titre = form.titre.value.trim();
    if (titre.length < 5 || titre.length > 150) {
        afficherErreur("titre", "Le titre doit contenir entre 5 et 150 caractères.");
        valide = false;
    } else {
        afficherErreur("titre", "");
    }
    const champsListe = {
        id_categorie_conseil: "Veuillez choisir une catégorie.",
        type_culture: "Veuillez choisir un type de culture.",
        saison: "Veuillez choisir une saison."
    };
    for (const champ in champsListe) {
        if (form[champ].value === "") {
            afficherErreur(champ, champsListe[champ]);
            valide = false;
        } else {
            afficherErreur(champ, "");
        }
    }
    const contenu = form.contenu.value.trim();
    if (contenu.length < 20 || contenu.length > 3000) {
        afficherErreur("contenu", "Le contenu doit contenir entre 20 et 3000 caractères.");
        valide = false;
    } else {
        afficherErreur("contenu", "");
    }
    return valide;
}

// Formulaire d'observation (Module 7) — mêmes règles que ObservationC::validerObservation
function validerObservation(form) {
    let valide = true;
    const titre = form.titre.value.trim();
    if (titre.length < 3 || titre.length > 150) {
        afficherErreur("titre", "Le titre doit contenir entre 3 et 150 caractères.");
        valide = false;
    } else {
        afficherErreur("titre", "");
    }
    const champsListe = {
        id_parcelle: "Veuillez choisir une parcelle.",
        type_observation: "Veuillez choisir un type d'observation.",
        gravite: "Veuillez choisir une gravité."
    };
    for (const champ in champsListe) {
        if (form[champ].value === "") {
            afficherErreur(champ, champsListe[champ]);
            valide = false;
        } else {
            afficherErreur(champ, "");
        }
    }
    const date = form.date_observation.value;
    const aujourdhui = new Date().toISOString().slice(0, 10);
    if (date === "") {
        afficherErreur("date_observation", "Veuillez saisir une date valide.");
        valide = false;
    } else if (date > aujourdhui) {
        afficherErreur("date_observation", "Une observation ne peut pas être datée dans le futur.");
        valide = false;
    } else {
        afficherErreur("date_observation", "");
    }
    const description = form.description.value.trim();
    if (description.length < 10 || description.length > 2000) {
        afficherErreur("description", "La description doit contenir entre 10 et 2000 caractères.");
        valide = false;
    } else {
        afficherErreur("description", "");
    }
    // Photo facultative : JPG, PNG ou WEBP de 2 Mo au maximum (revérifié par le serveur)
    const photo = form.photo.files[0];
    if (photo && !["image/jpeg", "image/png", "image/webp"].includes(photo.type)) {
        afficherErreur("photo", "Choisissez une image JPG, PNG ou WEBP.");
        valide = false;
    } else if (photo && photo.size > 2 * 1024 * 1024) {
        afficherErreur("photo", "La photo ne doit pas dépasser 2 Mo.");
        valide = false;
    } else {
        afficherErreur("photo", "");
    }
    return valide;
}

// Formulaire d'action agricole (Module 7) — mêmes règles que ActionAgricoleC::validerAction
function validerAction(form) {
    let valide = true;
    const choix = form.id_observation.options[form.id_observation.selectedIndex];
    if (form.id_observation.value === "") {
        afficherErreur("id_observation", "Veuillez choisir une observation.");
        valide = false;
    } else {
        afficherErreur("id_observation", "");
    }
    const nom = form.nom_action.value.trim();
    if (nom.length < 3 || nom.length > 150) {
        afficherErreur("nom_action", "Le nom de l'action doit contenir entre 3 et 150 caractères.");
        valide = false;
    } else {
        afficherErreur("nom_action", "");
    }
    const date = form.date_action.value;
    const aujourdhui = new Date().toISOString().slice(0, 10);
    const dateObservation = choix ? choix.dataset.date : "";
    if (date === "") {
        afficherErreur("date_action", "Veuillez saisir une date valide.");
        valide = false;
    } else if (dateObservation && date < dateObservation) {
        afficherErreur("date_action", "L'action ne peut pas être antérieure à l'observation.");
        valide = false;
    } else if (form.statut.value === "terminée" && date > aujourdhui) {
        afficherErreur("date_action", "Une action terminée ne peut pas être dans le futur.");
        valide = false;
    } else {
        afficherErreur("date_action", "");
    }
    if (form.description.value.length > 500) {
        afficherErreur("description", "La description ne doit pas dépasser 500 caractères.");
        valide = false;
    } else {
        afficherErreur("description", "");
    }
    return valide;
}

// Formulaire de catégorie (Module 4) — mêmes règles que CategorieCultureC::validerCategorie
function validerCategorieCulture(form) {
    let valide = true;
    const nom = form.nom_categorie.value.trim();
    if (nom.length < 2 || nom.length > 60) {
        afficherErreur("nom_categorie", "Le nom doit contenir entre 2 et 60 caractères.");
        valide = false;
    } else {
        afficherErreur("nom_categorie", "");
    }
    if (form.description.value.length > 255) {
        afficherErreur("description", "La description ne doit pas dépasser 255 caractères.");
        valide = false;
    } else {
        afficherErreur("description", "");
    }
    return valide;
}

// Formulaire de culture (Module 4) — mêmes règles que CultureC::validerCulture
function validerCulture(form) {
    let valide = true;

    // Les listes déroulantes doivent être choisies
    const listes = { id_categorie: "Veuillez choisir une catégorie.",
                     type_culture: "Veuillez choisir un type de la liste.",
                     saison: "Veuillez choisir une saison de la liste." };
    for (const champ in listes) {
        if (form[champ].value === "") {
            afficherErreur(champ, listes[champ]);
            valide = false;
        } else {
            afficherErreur(champ, "");
        }
    }

    const nom = form.nom.value.trim();
    if (nom.length < 2 || nom.length > 80) {
        afficherErreur("nom", "Le nom doit contenir entre 2 et 80 caractères.");
        valide = false;
    } else {
        afficherErreur("nom", "");
    }

    const variete = form.variete.value.trim();
    if (variete.length < 2 || variete.length > 80) {
        afficherErreur("variete", "La variété doit contenir entre 2 et 80 caractères.");
        valide = false;
    } else {
        afficherErreur("variete", "");
    }

    // Durée : nombre entier de jours entre 1 et 3650
    const duree = form.duree_cycle.value.trim();
    if (!/^[0-9]+$/.test(duree) || Number(duree) < 1 || Number(duree) > 3650) {
        afficherErreur("duree_cycle", "La durée du cycle doit être un nombre entier de jours (1 à 3650).");
        valide = false;
    } else {
        afficherErreur("duree_cycle", "");
    }

    if (form.description.value.length > 500) {
        afficherErreur("description", "La description ne doit pas dépasser 500 caractères.");
        valide = false;
    } else {
        afficherErreur("description", "");
    }
    return valide;
}

// Formulaire de plantation (Module 4) — mêmes règles que PlantationC::validerPlantation
function validerPlantation(form) {
    let valide = true;

    if (form.id_parcelle.value === "") {
        afficherErreur("id_parcelle", "Veuillez choisir une parcelle.");
        valide = false;
    } else {
        afficherErreur("id_parcelle", "");
    }

    if (form.id_culture.value === "") {
        afficherErreur("id_culture", "Veuillez choisir une culture du catalogue.");
        valide = false;
    } else {
        afficherErreur("id_culture", "");
    }

    const date = form.date_plantation.value;
    const aujourdhui = new Date().toISOString().slice(0, 10);
    if (date === "" || date < "1950-01-01") {
        afficherErreur("date_plantation", "Veuillez saisir une date valide.");
        valide = false;
    } else if (date > aujourdhui) {
        afficherErreur("date_plantation", "La date de plantation ne peut pas être dans le futur.");
        valide = false;
    } else {
        afficherErreur("date_plantation", "");
    }

    const superficie = lireNombre(form.superficie);
    if (isNaN(superficie) || superficie <= 0) {
        afficherErreur("superficie", "La superficie doit être un nombre positif (en hectares).");
        valide = false;
    } else {
        afficherErreur("superficie", "");
    }
    return valide;
}

// Formulaire de simulation (Module 5) — mêmes règles que SimulationC::validerSimulation
function validerSimulation(form) {
    let valide = true;
    const nom = form.nom.value.trim();
    if (nom.length < 3 || nom.length > 80) {
        afficherErreur("nom", "Le nom doit contenir entre 3 et 80 caractères.");
        valide = false;
    } else {
        afficherErreur("nom", "");
    }

    const parcelle = form.id_parcelle.options[form.id_parcelle.selectedIndex];
    if (form.id_parcelle.value === "") {
        afficherErreur("id_parcelle", "Veuillez choisir une parcelle.");
        valide = false;
    } else {
        afficherErreur("id_parcelle", "");
    }

    if (form.id_culture.value === "") {
        afficherErreur("id_culture", "Veuillez choisir une culture du catalogue.");
        valide = false;
    } else {
        afficherErreur("id_culture", "");
    }

    // Règle SI2 : la surface ne dépasse pas celle de la parcelle (lue dans data-superficie)
    const superficie = lireNombre(form.superficie);
    if (isNaN(superficie) || superficie <= 0) {
        afficherErreur("superficie", "La surface doit être un nombre positif (en hectares).");
        valide = false;
    } else if (form.id_parcelle.value !== "" && superficie > Number(parcelle.dataset.superficie)) {
        afficherErreur("superficie", "La parcelle ne fait que " + parcelle.dataset.superficie + " ha.");
        valide = false;
    } else {
        afficherErreur("superficie", "");
    }

    // Règle SI3 : paramètres réalistes
    valide = verifierEntier(form.pluie_mm, 0, 2000, "La pluie doit être un nombre entier entre 0 et 2000 mm.") && valide;
    valide = verifierEntier(form.irrigation_mm, 0, 1500, "L'irrigation doit être un nombre entier entre 0 et 1500 mm.") && valide;
    valide = verifierEntier(form.engrais_kg_ha, 0, 400, "L'engrais doit être un nombre entier entre 0 et 400 kg/ha.") && valide;
    valide = verifierEntier(form.variation_prix, -50, 100, "La variation de prix doit être un entier entre -50 et +100 %.") && valide;

    const temperature = lireNombre(form.temperature);
    if (isNaN(temperature) || temperature < -5 || temperature > 50) {
        afficherErreur("temperature", "La température moyenne doit être comprise entre -5 et 50 °C.");
        valide = false;
    } else {
        afficherErreur("temperature", "");
    }
    return valide;
}

// Vérifie qu'un champ contient un entier entre min et max (affiche le message sinon)
function verifierEntier(champ, min, max, message) {
    const texte = champ.value.trim();
    if (!/^[-+]?\d+$/.test(texte) || Number(texte) < min || Number(texte) > max) {
        afficherErreur(champ.name, message);
        return false;
    }
    afficherErreur(champ.name, "");
    return true;
}

// Raccourcis « saison prévue » : remplissent la pluie, la température et la variation de prix
function remplirSaison(form, pluie, temperature, prix) {
    form.pluie_mm.value = pluie;
    form.temperature.value = temperature;
    form.variation_prix.value = prix;
}

// Formulaire de résultat (Module 5) : seul le commentaire est saisi (règle R4)
function validerResultat(form) {
    if (form.commentaire.value.length > 255) {
        afficherErreur("commentaire", "Le commentaire ne doit pas dépasser 255 caractères.");
        return false;
    }
    afficherErreur("commentaire", "");
    return true;
}

// Comparaison (Module 5) : compte les cases cochées et vérifie qu'il y en a entre 2 et 4 (règle R5)
function compterCoches() {
    const nb = document.querySelectorAll("input[form='comparer']:checked").length;
    document.getElementById("nb-coches").textContent = nb;
    return nb;
}

function validerComparaison(form) {
    const nb = compterCoches();
    if (nb < 2 || nb > 4) {
        afficherErreur("comparer", "Cochez entre 2 et 4 résultats.");
        return false;
    }
    afficherErreur("comparer", "");
    return true;
}

// Aperçu du score dès l'ouverture du formulaire de recommandation (utile en modification)
if (document.getElementById("apercu-score")) {
    apercuScore(document.getElementById("apercu-score").closest("form"));
}
