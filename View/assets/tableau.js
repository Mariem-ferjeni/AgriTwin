// Tableaux : un seul script pour toutes les listes, il cherche chaque <div class="tableau"><table>.
// - partout : sur téléphone, chaque ligne devient une fiche (styles .en-fiches) ;
// - Back Office : tri par colonne, pagination et filtre instantané.
// Sans JavaScript, le tableau complet reste affiché.

const LIGNES_PAR_PAGE = 10;
const NIVEAUX = ['faible', 'moyen', 'moyenne', 'élevé', 'élevée'];     // risque et gravité : ordre logique, pas alphabétique

// Texte simple pour comparer : minuscules, sans accents, un seul espace entre les mots
function texteSimple(texte) {
    return texte.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, ' ').trim();
}

// Texte principal d'une cellule, sans la petite ligne grise (.sous-texte).
// <td data-tri="4"> donne la valeur à trier quand le texte ne suffit pas (ex. les étoiles des semences).
function texteCellule(ligne, colonne) {
    if (ligne.cells[colonne].dataset.tri) return ligne.cells[colonne].dataset.tri;
    const copie = ligne.cells[colonne].cloneNode(true);
    copie.querySelectorAll('.sous-texte').forEach(e => e.remove());
    return copie.textContent.trim().replace(/\s+/g, ' ');
}

// « 09/12/2026 10:30 » -> nombre qui augmente avec la date ; null si ce n'est pas une date
function lireDate(texte) {
    const d = texte.match(/^(\d{2})\/(\d{2})\/(\d{4})(?: (\d{2}):(\d{2}))?/);
    return d ? Date.UTC(d[3], d[2] - 1, d[1], d[4] || 0, d[5] || 0) : null;
}

// « 1 234,50 DT » -> 1234.5 ; null si le texte ne commence pas par un nombre
function lireNombreTexte(texte) {
    const n = texte.match(/^-?(?:\d{1,3}(?: \d{3})+|\d+)(?:[.,]\d+)?/);
    return n ? parseFloat(n[0].replace(/ /g, '').replace(',', '.')) : null;
}

// Choisit la façon de lire une colonne : date, niveau, nombre, sinon texte
function lecteurColonne(textes) {
    const niveau = t => NIVEAUX.includes(t.toLowerCase()) ? NIVEAUX.indexOf(t.toLowerCase()) : null;
    const remplis = textes.filter(t => t !== '' && t !== '—');
    return [lireDate, niveau, lireNombreTexte].find(lire => remplis.length > 0 && remplis.every(t => lire(t) !== null)) || (t => t);
}

// Donne à chaque case le titre de sa colonne : le CSS l'affiche devant la valeur sur téléphone
function preparerFiches(bloc) {
    const lignes = [...bloc.querySelector('table').rows];
    const titres = [...lignes[0].cells].map(th => th.textContent.trim());
    lignes.slice(1).forEach(ligne => {
        [...ligne.cells].forEach((td, i) => { if (titres.length === ligne.cells.length) td.dataset.titre = titres[i] || (td.querySelector('[type=checkbox]') ? 'Comparer' : ''); });
    });
    bloc.classList.add('en-fiches');
}

function ameliorerTableau(bloc) {
    const table = bloc.querySelector('table');
    const entete = table.rows[0];
    let lignes = [...table.rows].slice(1).filter(l => !l.querySelector('td.vide'));
    if (lignes.length < 2) return;                  // rien à trier ni à filtrer
    let page = 1;
    let mots = [];

    // ---------- Affichage : lignes qui contiennent les mots, puis seulement celles de la page ----------
    const barre = document.createElement('div');
    barre.className = 'pagination';
    const precedent = document.createElement('button');
    const suivant = document.createElement('button');
    const position = document.createElement('span');
    precedent.type = suivant.type = 'button';
    precedent.className = suivant.className = 'action';
    precedent.textContent = '‹ Précédent';
    suivant.textContent = 'Suivant ›';
    position.setAttribute('aria-live', 'polite');
    barre.append(precedent, position, suivant);
    bloc.after(barre);

    // Texte de chaque ligne, calculé une seule fois (sans la dernière colonne : les boutons)
    const textes = new Map(lignes.map(l => [l, ' ' + texteSimple([...l.cells].slice(0, -1).map(c => c.innerText).join(' '))]));

    function afficher() {
        const trouvees = lignes.filter(l => mots.every(m => textes.get(l).includes(' ' + m)));      // début de mot
        const pages = Math.max(1, Math.ceil(trouvees.length / LIGNES_PAR_PAGE));
        page = Math.min(Math.max(page, 1), pages);
        const debut = (page - 1) * LIGNES_PAR_PAGE;
        const visibles = trouvees.slice(debut, debut + LIGNES_PAR_PAGE);
        lignes.forEach(l => { l.hidden = !visibles.includes(l); });
        position.textContent = trouvees.length === 0 ? 'Aucune ligne ne correspond.'
            : (debut + 1) + '–' + (debut + visibles.length) + ' sur ' + trouvees.length;
        precedent.disabled = page === 1;
        suivant.disabled = page === pages;
        precedent.hidden = suivant.hidden = pages === 1;
        barre.hidden = pages === 1 && mots.length === 0;
    }
    precedent.onclick = () => { page--; afficher(); };
    suivant.onclick = () => { page++; afficher(); };

    // ---------- Tri : un bouton dans chaque titre, sauf la dernière colonne (Modifier / Supprimer) ----------
    [...entete.cells].slice(0, -1).forEach((th, colonne) => {
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.className = 'tri';
        bouton.title = 'Trier par ' + th.textContent.trim().toLowerCase();
        bouton.append(...th.childNodes);
        th.append(bouton);
        bouton.onclick = () => {
            const sens = th.getAttribute('aria-sort') === 'ascending' ? -1 : 1;
            [...entete.cells].forEach(c => c.removeAttribute('aria-sort'));
            th.setAttribute('aria-sort', sens === 1 ? 'ascending' : 'descending');
            const valeurs = new Map(lignes.map(l => [l, texteCellule(l, colonne)]));
            const lire = lecteurColonne([...valeurs.values()]);
            const vide = t => t === '' || t === '—';
            lignes.sort((a, b) => {
                const x = valeurs.get(a), y = valeurs.get(b);
                if (vide(x) || vide(y)) return vide(x) - vide(y);                     // les cases vides restent à la fin
                const vx = lire(x), vy = lire(y);
                return sens * (typeof vx === 'number' ? vx - vy : vx.localeCompare(vy, 'fr', { numeric: true }));
            });
            lignes.forEach(l => l.parentNode.append(l));                              // on replace les lignes dans le nouvel ordre
            page = 1;
            afficher();
        };
    });

    // ---------- Filtre instantané, seulement si la page n'a pas déjà une recherche ----------
    if (!document.querySelector('.filtres input[name="recherche"]')) {
        const champ = document.createElement('input');
        champ.type = 'search';
        champ.className = 'filtre-tableau';
        champ.placeholder = 'Filtrer ce tableau…';
        champ.setAttribute('aria-label', 'Filtrer ce tableau');
        champ.oninput = () => {
            mots = texteSimple(champ.value).split(' ').filter(m => m !== '');
            page = 1;
            afficher();
        };
        bloc.before(champ);
    }
    afficher();
}

// Le tableau de comparaison (Module 5) garde ses colonnes côte à côte : c'est son but
document.querySelectorAll('.tableau').forEach(bloc => { if (!bloc.querySelector('.table-comparer')) preparerFiches(bloc); });
if (document.body.classList.contains('back')) document.querySelectorAll('.tableau').forEach(ameliorerTableau);
