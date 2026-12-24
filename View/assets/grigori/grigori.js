// Grigori : ouverture / fermeture de la fenêtre, bulle de pensée, message de bienvenue avec sticker,
// envoi des questions au serveur (View/FrontOffice/assistant.php) et affichage des réponses.
// Les textes sont ajoutés avec textContent : aucun code HTML venant d'une réponse n'est exécuté.
(function () {
    const bloc = document.getElementById('grigori');
    if (!bloc) return;

    const bouton = document.getElementById('grigori-bouton');
    const fenetre = document.getElementById('grigori-fenetre');
    const fermer = document.getElementById('grigori-fermer');
    const zoneMessages = document.getElementById('grigori-messages');
    const zoneSuggestions = document.getElementById('grigori-suggestions');
    const formulaire = document.getElementById('grigori-form');
    const champ = document.getElementById('grigori-question');
    const cle = bloc.dataset.cle;        // historique séparé pour chaque compte (et pour les visiteurs)

    const SUGGESTIONS_ACCUEIL = ["Présente AgriTwin", "Par où commencer ?", "Comment lancer une simulation ?", "Conseils d'irrigation", "ما هو AgriTwin؟"];

    // Historique de la conversation, gardé pendant la navigation (onglet en cours seulement)
    let historique = [];
    try { historique = JSON.parse(sessionStorage.getItem(cle)) || []; } catch (e) { historique = []; }

    function sauvegarder() {
        historique = historique.slice(-30);
        try { sessionStorage.setItem(cle, JSON.stringify(historique)); } catch (e) { /* stockage plein : on ignore */ }
    }

    // Seuls les liens internes du site sont acceptés (FrontOffice/… ou BackOffice/…)
    function lienValide(url) {
        return /^(FrontOffice|BackOffice)\/[A-Za-z]+\.php$/.test(url);
    }

    function afficherMessage(message) {
        const bulle = document.createElement('div');
        bulle.className = 'grigori-message ' + (message.auteur === 'moi' ? 'grigori-moi' : 'grigori-ia');
        bulle.dir = 'auto';                                   // l'arabe s'affiche de droite à gauche
        const texte = document.createElement('p');
        texte.textContent = message.texte;
        bulle.append(texte);
        (message.liens || []).filter(l => lienValide(l.url)).forEach(function (l) {
            const a = document.createElement('a');
            a.href = '../' + l.url;
            a.textContent = l.texte + ' →';
            a.className = 'grigori-lien';
            bulle.append(a);
        });
        zoneMessages.append(bulle);
        zoneMessages.scrollTop = zoneMessages.scrollHeight;
    }

    // Message de bienvenue : sticker animé de Grigori (selon le rôle) + texte
    function afficherBienvenue() {
        const bulle = document.createElement('div');
        bulle.className = 'grigori-message grigori-ia grigori-bienvenue';
        const sticker = document.createElement('img');
        sticker.className = 'grigori-sticker';
        sticker.src = bloc.dataset.sticker;
        sticker.alt = bloc.dataset.stickerAlt;
        sticker.width = 120;
        sticker.height = 120;
        const texte = document.createElement('p');
        texte.textContent = bloc.dataset.bienvenue;
        bulle.append(sticker, texte);
        zoneMessages.append(bulle);
    }

    function afficherSuggestions(liste) {
        zoneSuggestions.replaceChildren();
        (liste || []).forEach(function (texte) {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'grigori-suggestion';
            b.dir = 'auto';
            b.textContent = texte;
            b.addEventListener('click', function () { envoyer(texte); });
            zoneSuggestions.append(b);
        });
    }

    function ajouter(message) {
        historique.push(message);
        sauvegarder();
        afficherMessage(message);
    }

    // Petits points animés pendant que le serveur répond
    function indicateur(visible) {
        let el = document.getElementById('grigori-ecrit');
        if (visible && !el) {
            el = document.createElement('div');
            el.id = 'grigori-ecrit';
            el.className = 'grigori-message grigori-ia grigori-ecrit';
            el.setAttribute('aria-label', 'Grigori écrit…');
            el.innerHTML = '<span></span><span></span><span></span>';
            zoneMessages.append(el);
            zoneMessages.scrollTop = zoneMessages.scrollHeight;
        } else if (!visible && el) {
            el.remove();
        }
    }

    async function envoyer(question) {
        question = question.trim();
        if (question === '') return;
        ajouter({ auteur: 'moi', texte: question });
        afficherSuggestions([]);
        champ.value = '';
        champ.disabled = true;
        indicateur(true);

        const donnees = new FormData();
        donnees.append('question', question);
        donnees.append('csrf', bloc.dataset.csrf);
        if (bloc.dataset.public === '1') donnees.append('public', '1');   // page d'accueil : réponses de visiteur
        try {
            const reponse = await fetch(bloc.dataset.url, { method: 'POST', body: donnees, credentials: 'same-origin' });
            const json = await reponse.json();
            indicateur(false);
            if (!reponse.ok || json.erreur) {
                ajouter({ auteur: 'ia', texte: json.erreur || "Oups, une erreur est survenue. Réessaie." });
            } else {
                ajouter({ auteur: 'ia', texte: json.reponse, liens: json.liens });
                afficherSuggestions(json.suggestions);
            }
        } catch (e) {
            // Serveur injoignable : le site continue de fonctionner, seul Grigori est indisponible
            indicateur(false);
            ajouter({ auteur: 'ia', texte: "Grigori fait une petite sieste. Réessaie dans quelques instants." });
        }
        champ.disabled = false;
        champ.focus();
    }

    // Ouvrir masque la bulle de pensée (classe « ouvert ») ; fermer la fait revenir et relance son animation
    function ouvrir(ouvert) {
        fenetre.hidden = !ouvert;
        bloc.classList.toggle('ouvert', ouvert);
        bouton.setAttribute('aria-expanded', ouvert);
        bouton.setAttribute('aria-label', ouvert ? 'Fermer la discussion avec Grigori' : 'Ouvrir la discussion avec Grigori');
        if (ouvert) {
            if (zoneMessages.childElementCount === 0) {
                afficherBienvenue();
                historique.forEach(afficherMessage);
                if (historique.length === 0) afficherSuggestions(SUGGESTIONS_ACCUEIL);
                zoneMessages.scrollTop = zoneMessages.scrollHeight;
            }
            champ.focus({ preventScroll: true });
        } else {
            bouton.focus({ preventScroll: true });
        }
    }

    bouton.addEventListener('click', function () { ouvrir(fenetre.hidden); });
    fermer.addEventListener('click', function () { ouvrir(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !fenetre.hidden) ouvrir(false);
    });
    formulaire.addEventListener('submit', function (e) {
        e.preventDefault();
        envoyer(champ.value);
    });
})();
