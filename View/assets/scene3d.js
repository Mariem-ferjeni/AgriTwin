// Bonus Module 5 : scène 3D interactive de la parcelle simulée (Three.js).
// Chaque <div class="scene-3d" data-scene="{...}"> reçoit sa scène. Les données sont préparées en PHP
// (View/partials/parcelle_3d.php) à partir du résultat enregistré :
//   modele (tomate, olivier, palmier…), croissance (rendement / rendement idéal), superficie (ha),
//   pluie et irrigation (mm), besoin (mm d'eau dont la culture a besoin),
//   paysage (oasis, oliveraie, steppe, cap_bon, nord, neutre) et sol (type de sol de la parcelle)
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

const hasard = (min, max) => min + Math.random() * (max - min);

/* ---------- 1. Textures dessinées par le code (aucune image à télécharger) ---------- */
function texture(largeur, hauteur, dessiner) {
    const toile = document.createElement('canvas');
    toile.width = largeur;
    toile.height = hauteur;
    dessiner(toile.getContext('2d'));
    const t = new THREE.CanvasTexture(toile);
    t.colorSpace = THREE.SRGBColorSpace;
    t.anisotropy = 8;                       // reste nette quand on la regarde de biais
    return t;
}

// Grain (terre, herbe) : des milliers de petits points plus clairs ou plus foncés, répétés sur toute la surface
function textureGrain(nb, tailleMax, contraste, repetition) {
    const t = texture(512, 512, c => {
        c.fillStyle = '#d8d8d8';
        c.fillRect(0, 0, 512, 512);
        for (let i = 0; i < nb; i++) {
            c.fillStyle = `rgba(${Math.random() < 0.5 ? '0,0,0' : '255,255,255'},${Math.random() * contraste})`;
            const s = hasard(1, tailleMax);
            c.fillRect(Math.random() * 512, Math.random() * 512, s, s);
        }
    });
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(repetition, repetition);
    return t;
}

// Une feuille en pointe, avec sa nervure. Dessinée en gris clair : la matière lui donne sa couleur.
function dessinerFeuille(c, x, y, angle, longueur, largeur) {
    c.save();
    c.translate(x, y);
    c.rotate(angle);
    const gris = Math.round(hasard(165, 255));
    c.fillStyle = `rgb(${gris},${gris},${gris})`;
    c.beginPath();
    c.moveTo(0, 0);
    c.quadraticCurveTo(longueur * 0.45, -largeur, longueur, 0);
    c.quadraticCurveTo(longueur * 0.45, largeur, 0, 0);
    c.fill();
    c.strokeStyle = 'rgba(0,0,0,.25)';
    c.beginPath();
    c.moveTo(0, 0);
    c.lineTo(longueur * 0.9, 0);
    c.stroke();
    c.restore();
}
// Bouquet de feuilles autour d'un point (le fond reste transparent)
const bouquet = (nb, longueur, largeur) => texture(256, 256, c => {
    for (let i = 0; i < nb; i++) {
        const a = i * 2.4;
        dessinerFeuille(c, 128 + Math.cos(a) * 30, 128 + Math.sin(a) * 30, a + hasard(-0.4, 0.4), hasard(0.75, 1) * longueur, largeur);
    }
});
const TEXTURES = {
    large: bouquet(16, 92, 26),             // feuilles larges : oranger, tomate, pomme de terre…
    fine:  bouquet(30, 92, 9),              // feuilles étroites : olivier, luzerne
    palme: texture(512, 128, c => {         // palme : une nervure et des folioles des deux côtés
        c.fillStyle = '#c9c9a8';
        c.fillRect(0, 62, 505, 4);
        for (let x = 30; x < 500; x += 7) {
            const l = 68 * Math.sin(Math.PI * (0.18 + 0.78 * x / 512));
            dessinerFeuille(c, x, 64, -0.85, l, 4);
            dessinerFeuille(c, x, 64, 0.85, l, 4);
        }
    }),
    herbe: texture(128, 128, c => {         // touffe d'herbe : brins qui partent du bas
        for (let i = 0; i < 16; i++) dessinerFeuille(c, hasard(40, 88), 128, -Math.PI / 2 + hasard(-0.5, 0.5), hasard(60, 120), 4);
    }),
};

/* ---------- 2. Briques de base : une forme + une matière ---------- */
const matieres = {};
function matiere(couleur, rugosite = 0.85) {        // une seule matière par couleur (plus léger)
    const cle = couleur + '/' + rugosite;
    return matieres[cle] ??= new THREE.MeshStandardMaterial({ color: couleur, roughness: rugosite });
}
function matiereFeuille(couleur, nomTexture) {      // feuilles : on ne dessine pas les zones transparentes (alphaTest)
    const cle = couleur + '/' + nomTexture;
    if (!matieres[cle]) {
        const m = new THREE.MeshStandardMaterial({ color: couleur, map: TEXTURES[nomTexture], alphaTest: 0.45,
            side: THREE.DoubleSide, roughness: 0.75, vertexColors: true });
        // Le dos d'une feuille est éclairé comme sa face (sinon Three.js le dessine presque noir)
        const eclairage = THREE.ShaderChunk.normal_fragment_begin.replace('gl_FrontFacing ? 1.0 : - 1.0', '1.0');
        m.onBeforeCompile = s => { s.fragmentShader = s.fragmentShader.replace('#include <normal_fragment_begin>', eclairage); };
        matieres[cle] = m;
    }
    return matieres[cle];
}
function forme(geometrie, mat, x = 0, y = 0, z = 0) {
    const objet = new THREE.Mesh(geometrie, mat);
    objet.position.set(x, y, z);
    return objet;
}
// Les petites boules (fruits) ont moins de facettes : la différence ne se voit pas et c'est plus rapide
const boule = (r, couleur, x, y, z, rugosite) => forme(new THREE.SphereGeometry(r, r < 0.12 ? 8 : 14, r < 0.12 ? 6 : 10), matiere(couleur, rugosite), x, y, z);
const tige = (r, h, couleur, x, y, z) => forme(new THREE.CylinderGeometry(r * 0.75, r, h, 10), matiere(couleur), x, y + h / 2, z);
const melange = (a, b, part) => new THREE.Color(a).lerp(new THREE.Color(b), part).getHex();

// Donne une teinte à tous les points d'une géométrie (1 = normale, 0.5 = deux fois plus sombre)
function teinter(geometrie, teinte) {
    const n = geometrie.attributes.position.count;
    geometrie.setAttribute('color', new THREE.BufferAttribute(new Float32Array(n * 3).fill(teinte), 3));
    return geometrie;
}

// Feuillage : un cœur sombre et nb petits bouquets de feuilles posés autour, tournés vers l'extérieur
function feuillage(groupe, o) {         // o : rayon, nb, couleur, texture, taille d'un bouquet, x, y, z, aplati (hauteur / largeur)
    const { rayon, nb, couleur, texture: nomTexture = 'large', taille, x = 0, y = 0, z = 0, aplati = 1 } = o;
    const coeur = boule(rayon * 0.72, melange(couleur, 0x0d1a08, 0.25), x, y, z);
    coeur.scale.y = aplati;
    groupe.add(coeur);
    const mat = matiereFeuille(couleur, nomTexture);
    for (let i = 0; i < nb; i++) {
        const h = 1 - 1.9 * (i + 0.5) / nb;         // spirale avec l'angle d'or : répartition régulière sur la boule
        const r = Math.sqrt(1 - h * h), a = i * 2.4;
        const dehors = new THREE.Vector3(Math.cos(a) * r, h, Math.sin(a) * r);
        const geo = teinter(new THREE.PlaneGeometry(taille, taille), 0.75 + 0.35 * (h + 1) / 2);      // le bas est plus sombre
        const feuille = forme(geo, mat);
        feuille.position.copy(dehors).multiplyScalar(rayon * hasard(0.78, 1)).multiply(new THREE.Vector3(1, aplati, 1));
        feuille.position.add(new THREE.Vector3(x, y, z));
        feuille.lookAt(feuille.position.clone().add(dehors));
        feuille.rotateZ(hasard(0, Math.PI * 2));
        feuille.rotateX(hasard(-0.6, 0.6));
        // Toutes les feuilles sont éclairées comme la boule qu'elles recouvrent : ombrage doux
        const normale = dehors.clone().applyQuaternion(feuille.quaternion.clone().invert());
        for (let k = 0; k < 4; k++) geo.attributes.normal.setXYZ(k, normale.x, normale.y, normale.z);
        groupe.add(feuille);
    }
}

// n fruits répartis sur une boule de feuillage (même spirale)
function fruits(groupe, n, centreY, rayon, couleurs, taille) {
    for (let i = 0; i < n; i++) {
        const y = 0.8 - 1.4 * (i + 0.5) / n;
        const r = Math.sqrt(1 - y * y);
        groupe.add(boule(taille, couleurs[i % couleurs.length],
            Math.cos(i * 2.4 + 1) * r * rayon, centreY + y * rayon, Math.sin(i * 2.4 + 1) * r * rayon, 0.35));
    }
}

// Grappe pointe en bas (raisin, dattes) : des anneaux de grains de plus en plus petits
function grappe(groupe, x, y, z, couleur, r, etages) {
    for (let e = 0; e < etages; e++) {
        const n = (etages - e) * 2 + 1;
        const rayon = (etages - e - 1) * r * 0.9;
        for (let i = 0; i < n; i++) {
            const a = i * Math.PI * 2 / n;
            groupe.add(forme(new THREE.SphereGeometry(r, 8, 6), matiere(couleur, 0.35),
                x + Math.cos(a) * rayon, y - e * r * 1.6, z + Math.sin(a) * rayon));
        }
    }
}

// Petites boules de couleur au sommet d'un buisson (fleurs)
function fleurs(groupe, nb, couleur, rayon, hauteur, taille, etirement = 1) {
    for (let i = 0; i < nb; i++) {
        const r = rayon * Math.sqrt((i + 0.5) / nb);
        const fleur = forme(new THREE.SphereGeometry(taille, 7, 5), matiere(couleur, 0.6),
            Math.cos(i * 2.4) * r, hauteur - r * 0.35, Math.sin(i * 2.4) * r);
        fleur.scale.y = etirement;
        groupe.add(fleur);
    }
}

/* ---------- 3. Un modèle par culture (f = croissance : taille, couleur et nombre de fruits) ---------- */
// Une plante qui pousse mal jaunit : on mélange sa couleur avec un jaune paille
const sante = (couleur, f) => melange(couleur, 0xb9a545, Math.min(0.75, Math.max(0, 0.85 - f)));

function arbre(f, o) {        // o : feuillage, texture, fruits (couleurs), taille d'un fruit, nb de fruits, tronc, rayon
    const g = new THREE.Group();
    const bois = o.tronc || 0x6b4a2f;
    const y = 0.9 + o.rayon * 0.7;
    g.add(tige(0.14, 1.1, bois, 0, 0, 0));
    for (let i = 0; i < 4; i++) {                       // branches qui partent du tronc
        const branche = tige(0.06, 0.8, bois, 0, 0, 0);
        branche.geometry.translate(0, 0.4, 0);
        branche.position.set(0, 0.75, 0);
        branche.rotation.set(0, i * Math.PI / 2 + 0.4, 0.75, 'YXZ');
        g.add(branche);
    }
    const commun = { couleur: sante(o.feuillage, f), texture: o.texture, taille: o.rayon * 0.62 };
    feuillage(g, { ...commun, rayon: o.rayon, nb: 110, y });
    feuillage(g, { ...commun, rayon: o.rayon * 0.68, nb: 50, x: o.rayon * 0.55, y: y - 0.15, z: 0.1 });
    feuillage(g, { ...commun, rayon: o.rayon * 0.68, nb: 50, x: -o.rayon * 0.45, y: y - 0.1, z: -o.rayon * 0.35 });
    fruits(g, Math.round(o.nb * f), y, o.rayon * 1.06, o.fruits, o.taille);
    return g;
}

function palmier(f) {
    const g = new THREE.Group();
    for (let i = 0; i < 13; i++) {                      // tronc : anneaux évasés, comme les bases des anciennes palmes
        g.add(forme(new THREE.CylinderGeometry(0.17 - i * 0.003, 0.125 - i * 0.002, 0.21, 10),
            matiere(i % 2 ? 0x8b6b45 : 0x76593a), 0, 0.1 + i * 0.2, 0));
    }
    const mat = matiereFeuille(sante(0x5f9440, f), 'palme');
    for (let i = 0; i < 24; i++) {                      // 24 palmes : celles du haut montent, celles du bas retombent
        const etage = i / 23;
        const geo = teinter(new THREE.PlaneGeometry(1.7, 0.6, 10, 2), 1 - 0.35 * etage);
        geo.rotateX(-Math.PI / 2);
        geo.translate(0.85, 0, 0);
        const p = geo.attributes.position;
        for (let k = 0; k < p.count; k++) {             // on courbe la palme et on replie un peu ses deux côtés
            const x = p.getX(k);
            p.setY(k, -0.32 * x * x - Math.abs(p.getZ(k)) * 0.35);
        }
        geo.computeVertexNormals();
        const palme = forme(geo, mat, 0, 2.62, 0);
        palme.rotation.set(0, i * 2.4, 0.95 - 1.25 * etage, 'YXZ');
        g.add(palme);
    }
    const nb = Math.max(1, Math.round(5 * f));          // régimes de dattes sous les palmes
    for (let i = 0; i < nb; i++) {
        const a = i * Math.PI * 2 / nb;
        grappe(g, Math.cos(a) * 0.3, 2.42, Math.sin(a) * 0.3, 0xb5651d, 0.05, 4);
    }
    return g;
}

function vigne(f) {
    const g = new THREE.Group();
    g.add(tige(0.05, 0.8, 0x5b3a22, 0, 0, 0));
    for (const x of [-0.36, 0, 0.36]) {                 // feuillage palissé le long du fil
        feuillage(g, { rayon: 0.28, nb: 34, couleur: sante(0x5a9a3c, f), taille: 0.26, x, y: 0.98 });
    }
    const nb = Math.max(1, Math.round(4 * f));
    for (let i = 0; i < nb; i++) {
        grappe(g, -0.42 + i * 0.28, 0.78, i % 2 ? 0.26 : -0.26, 0x5b2a6e, 0.04, 4);
    }
    return g;
}

function tomate(f) {
    const g = new THREE.Group();
    const couleur = sante(0x4a9638, f);
    g.add(tige(0.018, 1.15, 0xc8a46a, 0, 0, 0));       // tuteur
    feuillage(g, { rayon: 0.27, nb: 42, couleur, taille: 0.27, y: 0.32 });
    feuillage(g, { rayon: 0.23, nb: 34, couleur, taille: 0.24, x: 0.04, y: 0.62, z: 0.03 });
    feuillage(g, { rayon: 0.16, nb: 22, couleur, taille: 0.2, x: -0.03, y: 0.88 });
    fruits(g, Math.round(12 * f), 0.5, 0.33, [0xd62f20, 0xd62f20, 0x9dbb3a], 0.06);   // tomates rouges et vertes
    return g;
}

function cereale(f) {
    const g = new THREE.Group();
    const paille = sante(0xa9b04a, f);
    for (let i = 0; i < 22; i++) {                      // touffe de tiges avec leurs épis penchés
        const brin = new THREE.Group();
        const r = 0.05 * Math.sqrt(i), h = hasard(0.6, 0.8);
        brin.position.set(Math.cos(i * 2.4) * r, 0, Math.sin(i * 2.4) * r);
        brin.rotation.set(hasard(-0.15, 0.15), 0, hasard(-0.15, 0.15));
        brin.add(forme(new THREE.CylinderGeometry(0.006, 0.01, h, 5), matiere(paille), 0, h / 2, 0));
        const epi = forme(new THREE.SphereGeometry(0.028, 7, 6), matiere(0xd9b54a, 0.6), 0, h + 0.05, 0);
        epi.scale.y = 3;
        brin.add(epi);
        g.add(brin);
    }
    return g;
}

function pommeDeTerre(f) {
    const g = new THREE.Group();
    const couleur = sante(0x4d8f3a, f);
    feuillage(g, { rayon: 0.29, nb: 48, couleur, taille: 0.27, y: 0.2, aplati: 0.8 });
    feuillage(g, { rayon: 0.2, nb: 26, couleur, taille: 0.23, x: 0.14, y: 0.3, z: 0.08 });
    fleurs(g, 6, 0xf3eefb, 0.2, 0.52, 0.025);
    const nb = Math.round(5 * f);                       // tubercules qui affleurent au pied de la plante
    for (let i = 0; i < nb; i++) {
        const a = i * Math.PI * 2 / nb;
        const tubercule = boule(0.07, 0xc9a063, Math.cos(a) * 0.33, 0, Math.sin(a) * 0.33, 0.8);
        tubercule.scale.set(1.3, 0.8, 1);
        g.add(tubercule);
    }
    return g;
}

function piment(f) {
    const g = new THREE.Group();
    g.add(tige(0.02, 0.35, 0x5d7a35, 0, 0, 0));
    feuillage(g, { rayon: 0.28, nb: 50, couleur: sante(0x3f8a35, f), taille: 0.24, y: 0.45 });
    const nb = Math.round(11 * f);
    for (let i = 0; i < nb; i++) {                      // piments : cônes rouges ou verts, pointe en bas
        const a = i * 2.4, h = 0.6 - 0.4 * i / nb;
        const fruit = forme(new THREE.ConeGeometry(0.032, 0.2, 8), matiere(i % 4 === 3 ? 0x5f9d2f : 0xcf2417, 0.3),
            Math.cos(a) * 0.31, h, Math.sin(a) * 0.31);
        fruit.rotation.x = Math.PI;
        g.add(fruit);
    }
    return g;
}

function luzerne(f) {
    const g = new THREE.Group();
    feuillage(g, { rayon: 0.3, nb: 60, couleur: sante(0x57a044, f), texture: 'fine', taille: 0.27, y: 0.2, aplati: 0.75 });
    fleurs(g, Math.round(12 * f), 0x8a5cc2, 0.27, 0.52, 0.022, 2);      // épis de fleurs violettes
    return g;
}

function generique(f) {         // modèle de remplacement pour une culture sans modèle spécifique
    const g = new THREE.Group();
    const couleur = sante(0x4f9a3a, f);
    feuillage(g, { rayon: 0.29, nb: 46, couleur, taille: 0.27, y: 0.22, aplati: 0.8 });
    feuillage(g, { rayon: 0.19, nb: 24, couleur, taille: 0.22, x: 0.15, y: 0.32, z: 0.1 });
    return g;
}

const MODELES = {
    tomate, palmier, vigne, cereale, generique, piment, luzerne,
    pomme_de_terre: pommeDeTerre,
    olivier:    f => arbre(f, { feuillage: 0x8fa172, texture: 'fine', fruits: [0x2b2f1e, 0x55602f], taille: 0.04, nb: 44, tronc: 0x7a6f62, rayon: 0.8 }),
    oranger:    f => arbre(f, { feuillage: 0x3c7d33, fruits: [0xf28c1b], taille: 0.085, nb: 22, rayon: 0.75 }),
    citronnier: f => arbre(f, { feuillage: 0x4a8a3a, fruits: [0xf2d93b], taille: 0.075, nb: 22, rayon: 0.7 }),
    pommier:    f => arbre(f, { feuillage: 0x5a9640, fruits: [0xc0392b, 0xc0392b, 0x8fbf3a], taille: 0.085, nb: 20, rayon: 0.75 }),
    grenadier:  f => arbre(f, { feuillage: 0x5b8a3c, fruits: [0xa8232e], taille: 0.095, nb: 14, rayon: 0.65 }),
};
// Distance entre deux plantes d'une rangée (m) : un arbre prend plus de place qu'un plant de tomate
const ESPACEMENT = { palmier: 2.6, olivier: 2.2, oranger: 2, citronnier: 2, pommier: 2, grenadier: 1.8,
                     vigne: 1.1, tomate: 0.8, pomme_de_terre: 0.8, piment: 0.8, luzerne: 0.6, cereale: 0.45, generique: 0.7 };

/* ---------- 4. Beaucoup de plantes sans ralentir ---------- */
// Une plante est faite de centaines de petites formes. On soude celles qui ont la même matière,
// puis InstancedMesh dessine toutes les copies en une seule fois.
function planter(scene, plante, places, ombre = true) {
    plante.updateMatrixWorld(true);
    const parMatiere = new Map();
    plante.traverse(o => {
        if (!o.isMesh) return;
        if (!parMatiere.has(o.material)) parMatiere.set(o.material, []);
        parMatiere.get(o.material).push(o.geometry.applyMatrix4(o.matrixWorld));
    });
    const nuances = places.map(() => new THREE.Color().setScalar(hasard(0.85, 1.1)));       // chaque plante est un peu différente
    parMatiere.forEach((geometries, mat) => {
        const copies = new THREE.InstancedMesh(mergeGeometries(geometries), mat, places.length);
        places.forEach((matrice, i) => {
            copies.setMatrixAt(i, matrice);
            copies.setColorAt(i, nuances[i]);
        });
        copies.castShadow = ombre;
        copies.receiveShadow = true;
        scene.add(copies);
    });
}
function place(x, y, z, rotation, echelle) {        // position, orientation et taille d'une copie
    const o = new THREE.Object3D();
    o.position.set(x, y, z);
    o.rotation.y = rotation;
    o.scale.setScalar(echelle);
    o.updateMatrix();
    return o.matrix;
}

/* ---------- 5. Le décor : un paysage par région de Tunisie ---------- */
// Le nom du paysage vient de PHP (SimulationC::paysage3D), d'après la localisation de l'exploitation.
//   ciel : [haut, horizon]   sol : couleur du terrain   collines : 2 couleurs   relief : hauteur des collines
//   herbe : [couleur, nombre]   buissons : [couleur, nombre]   bois : couleur de la clôture
//   arbres : plantes de la région (mêmes modèles que les cultures, plus cypres, cactus et feuillu)
//   cultures : cultures que l'on trouve vraiment dans cette région (elles entourent alors la parcelle)
//   alignes : arbres plantés en lignes   maison : [murs, toit, portes]   tuiles : toit en pente (sinon terrasse)
//   champs : couleurs des champs au loin   nbArbres : 30 par défaut   dunes, bassin : seulement dans l'oasis
const PAYSAGES = {
    oasis:     { ciel: ['#4f9bd6', '#f6e3c0'], nuages: 3, sol: 0xe2bf82, rides: true, collines: [0xdcb06c, 0xcf9f5c], relief: [0.12, 0.22],
                 herbe: [0xb5a862, 120], buissons: [0x8f9a5a, 22], bois: 0x9c7a4e, arbres: ['palmier'], cultures: ['palmier', 'grenadier'],
                 maison: [0xd09a5e, 0xc08a50, 0x6b4526], dunes: true, bassin: true },
    oliveraie: { ciel: ['#4796da', '#efe9d8'], nuages: 7, sol: 0xb99d63, collines: [0xb9a06c, 0xa99a66], relief: [0.08, 0.16],
                 herbe: [0xa3a458, 700], buissons: [0x7f8c50, 34], bois: 0x8f6f48, arbres: ['olivier'], cultures: ['olivier', 'grenadier'], alignes: true,
                 maison: [0xf6f1e6, 0xe9e0cf, 0x2f6f9f] },
    steppe:    { ciel: ['#5a9fd4', '#f1e4c9'], nuages: 5, sol: 0xc3a56c, collines: [0xb08c58, 0x9c8452], relief: [0.25, 0.5],
                 herbe: [0xbca65a, 620], buissons: [0x8d9058, 70], bois: 0x8a6a44, arbres: ['cactus', 'olivier', 'cactus'], cultures: ['olivier', 'grenadier', 'pommier'],
                 maison: [0xe8d6b4, 0xd8c39c, 0x3f7a5a] },
    cap_bon:   { ciel: ['#3a8edb', '#dff0f6'], nuages: 12, sol: 0x9db058, collines: [0x6c9a55, 0x7fa65c], relief: [0.2, 0.35],
                 herbe: [0x94b254, 800], buissons: [0x5d8a42, 40], bois: 0x8a6238, arbres: ['oranger', 'cypres', 'citronnier'],
                 cultures: ['oranger', 'citronnier', 'olivier', 'grenadier'], champs: [0x7d9f46, 0xa9784c, 0x6d9440],
                 maison: [0xfaf6ee, 0xb5532f, 0x2f6f9f], tuiles: true },
    nord:      { ciel: ['#3f88cc', '#dbe9ef'], nuages: 20, sol: 0x6f9d42, collines: [0x4f8040, 0x5f9148], relief: [0.35, 0.6],
                 herbe: [0x7cae48, 1100], buissons: [0x46773a, 50], bois: 0x7a5632, arbres: ['feuillu', 'cypres', 'feuillu'], cultures: ['olivier', 'pommier'], nbArbres: 13,
                 champs: [0xd9bb4e, 0x6ea03c, 0xe0c662, 0x8a5f3c], maison: [0xe9dcc3, 0x9c4527, 0x6b4526], tuiles: true },
    neutre:    { ciel: ['#3f8fd8', '#dcebf2'], nuages: 16, sol: 0x86a653, collines: [0x6f9450, 0x7d9f58], relief: [0.22, 0.4],
                 herbe: [0x8fb054, 900], buissons: [0x5d8a42, 0], bois: 0x8a6238, arbres: ['feuillu'], cultures: [],
                 maison: [0xf3ece0, 0xa34a2a, 0x2f6f9f], tuiles: true },
};
// Couleur de la terre cultivée selon le type de sol de la parcelle : [terre sèche, terre humide]
const TERRES = { argileux: [0xc98a5a, 0x6e3820], sableux: [0xe3c48c, 0x94693f], limoneux: [0xd9b47a, 0x6b4529],
                 calcaire: [0xe2d0b0, 0x8c7054], 'humifère': [0xa07c54, 0x402a1c] };

// Végétation qui sert seulement au paysage
const VEGETATION = {
    feuillu: () => arbre(1, { feuillage: 0x4f8a3c, fruits: [0], taille: 0.01, nb: 0, rayon: 0.85 }),
    cypres() {                                          // feuillage étroit et très haut
        const g = new THREE.Group();
        g.add(tige(0.09, 0.5, 0x6b4a2f, 0, 0, 0));
        [[0.36, 0.75], [0.35, 1.25], [0.28, 1.75], [0.19, 2.2], [0.1, 2.55]].forEach(([rayon, y]) =>
            feuillage(g, { rayon, nb: 34, couleur: 0x2f5f35, texture: 'fine', taille: 0.36, y, aplati: 1.35 }));
        return g;
    },
    cactus() {                                          // figuier de Barbarie : raquettes plates posées les unes sur les autres
        const g = new THREE.Group();
        for (const [x, y, z, r, angle] of [[0, 0.3, 0, 0.3, 0], [0.22, 0.72, 0.05, 0.25, 0.5], [-0.2, 0.75, -0.04, 0.26, -0.5], [0.02, 0.85, 0.16, 0.23, 1.3],
            [0.42, 1.08, 0.04, 0.2, 0.2], [-0.4, 1.12, 0, 0.2, -0.9], [-0.1, 1.2, -0.1, 0.2, 0.6], [0.5, 0.28, 0.2, 0.26, 1], [-0.48, 0.28, 0.14, 0.25, -0.8]]) {
            const raquette = boule(r, 0x7a9a55, x, y, z);
            raquette.scale.set(0.8, 1.15, 0.24);
            raquette.rotation.set(0, angle, -x * 0.7);
            g.add(raquette);
            if (y > 1) g.add(boule(0.045, 0xc8452f, x, y + r * 1.15, z), boule(0.04, 0xd9822f, x + 0.08, y + r * 1.05, z));       // figues
        }
        return g;
    },
};

function creerDecor(scene, taille, demiL, demiP, sombre, d, plusieurs) {
    const p = PAYSAGES[d.paysage] || PAYSAGES.neutre;
    const haut = sombre ? '#0f1a2b' : p.ciel[0], horizon = sombre ? '#34465a' : p.ciel[1];
    scene.fog = new THREE.Fog(horizon, taille * 5, taille * 20);
    const cx = demiL + 2.1, cz = demiP + 1.5;           // position de la clôture
    const fx = -cx * 0.75 - 1, fz = -cz - 3.6;          // position de la maison
    const bx = -cx - 3.2, bz = cz * 0.35;               // position du bassin (oasis)

    // Ciel : une grande boule vue de l'intérieur, avec un dégradé et quelques nuages
    const ciel = texture(2048, 1024, c => {
        const fond = c.createLinearGradient(0, 330, 0, 512);
        fond.addColorStop(0, haut);
        fond.addColorStop(1, horizon);
        c.fillStyle = fond;
        c.fillRect(0, 0, 2048, 1024);
        for (let n = 0; n < p.nuages; n++) {
            const x = n * 2048 / p.nuages + hasard(0, 60), y = hasard(425, 485);
            for (let i = 0; i < 14; i++) {              // un nuage = plusieurs taches floues
                const r = hasard(12, 30), tx = x + hasard(-60, 60), ty = y + hasard(-6, 6);
                const tache = c.createRadialGradient(tx, ty, 0, tx, ty, r);
                tache.addColorStop(0, sombre ? 'rgba(150,165,185,.10)' : 'rgba(255,255,255,.5)');
                tache.addColorStop(1, 'rgba(255,255,255,0)');
                c.fillStyle = tache;
                c.fillRect(tx - r, ty - r, r * 2, r * 2);
            }
        }
    });
    scene.add(new THREE.Mesh(new THREE.SphereGeometry(taille * 16, 40, 20),
        new THREE.MeshBasicMaterial({ map: ciel, side: THREE.BackSide, fog: false, toneMapped: false, depthWrite: false })));

    // Terrain et collines au loin (la brume les éclaircit)
    const terrain = new THREE.Mesh(new THREE.CircleGeometry(taille * 15, 48),
        new THREE.MeshStandardMaterial({ color: p.sol, map: p.rides ? textureSable() : textureGrain(26000, 4, 0.22, 60), roughness: 1 }));
    terrain.rotation.x = -Math.PI / 2;
    terrain.position.y = -0.1;
    terrain.receiveShadow = true;
    scene.add(terrain);
    for (let i = 0; i < 11; i++) {
        const a = i * Math.PI * 2 / 11 + hasard(-0.2, 0.2), r = taille * hasard(2.2, 3.6);
        const colline = forme(new THREE.SphereGeometry(r, 28, 14), matiere(p.collines[i % 2]),
            Math.cos(a) * taille * 11, -0.4, Math.sin(a) * taille * 11);
        colline.scale.y = hasard(...p.relief);
        scene.add(colline);
    }
    if (p.dunes) {                                      // dunes plus proches, derrière les palmiers
        for (let i = 0; i < 9; i++) {
            const a = Math.PI * (0.75 + i / 8), r = taille * hasard(4.6, 6);
            const dune = forme(new THREE.SphereGeometry(taille * hasard(1.1, 1.7), 36, 16), matiere(p.collines[i % 2]), Math.cos(a) * r, -0.3, Math.sin(a) * r);
            dune.scale.set(1.5, hasard(0.16, 0.28), 0.8);
            dune.rotation.y = hasard(-0.5, 0.5);
            scene.add(dune);
        }
    }
    (p.champs || []).concat(p.champs || []).forEach((couleur, i, tous) => {      // champs cultivés au loin, en bandes
        const a = Math.PI * (0.85 + 0.8 * i / (tous.length - 1)), r = taille * (i % 2 ? 4.9 : 3.5);
        const champ = new THREE.Mesh(new THREE.PlaneGeometry(taille * 2, taille * 1.1), new THREE.MeshStandardMaterial({ color: couleur, map: textureSillons(), roughness: 1 }));
        champ.rotation.set(-Math.PI / 2, 0, -a + Math.PI / 2);
        champ.position.set(Math.cos(a) * r, -0.08, Math.sin(a) * r);
        scene.add(champ);
    });

    // Position au hasard autour de la parcelle : jamais sur la culture, la maison ou le bassin
    const libre = (x, z, marge) => (Math.abs(x) > demiL + marge || Math.abs(z) > demiP + marge)
        && Math.hypot(x - fx, z - fz) > 2 + marge * 0.6 && !(p.bassin && Math.hypot(x - bx, z - bz) < 2 + marge * 0.4);
    const semer = (nb, marge, min, max) => {
        const places = [];
        while (places.length < nb) {
            const x = hasard(-1, 1) * taille * 2, z = hasard(-1, 1) * taille * 2;
            if (libre(x, z, marge)) places.push(place(x, -0.1, z, hasard(0, 6), hasard(min, max)));
        }
        return places;
    };

    // Touffes d'herbe et buissons : nombreux dans le nord, rares dans le sud
    const touffe = new THREE.Group();
    for (const angle of [0, Math.PI / 3, Math.PI * 2 / 3]) {
        const geo = teinter(new THREE.PlaneGeometry(0.34, 0.3), 1);
        for (let k = 0; k < 4; k++) geo.attributes.normal.setXYZ(k, 0, 1, 0);       // éclairée comme le sol
        const brins = forme(geo, matiereFeuille(p.herbe[0], 'herbe'), 0, 0.14, 0);
        brins.rotation.y = angle;
        touffe.add(brins);
    }
    planter(scene, touffe, semer(plusieurs ? p.herbe[1] / 2 : p.herbe[1], 0.8, 0.5, 1), false);
    if (p.buissons[1] > 0) {
        const buisson = new THREE.Group();
        feuillage(buisson, { rayon: 0.34, nb: 34, couleur: p.buissons[0], texture: 'fine', taille: 0.3, y: 0.18, aplati: 0.7 });
        planter(scene, buisson, semer(p.buissons[1], 2.8, 0.5, 1.2));
    }

    // Clôture en bois autour de la parcelle : des poteaux et deux traverses par côté
    const cloture = new THREE.Group();
    for (const [longueur, recul, angle] of [[cx, cz, 0], [cx, cz, Math.PI], [cz, cx, Math.PI / 2], [cz, cx, -Math.PI / 2]]) {
        const cote = new THREE.Group();
        const nb = Math.round(longueur);                    // un poteau tous les 2 m environ
        for (let i = 0; i < nb; i++) cote.add(forme(new THREE.BoxGeometry(0.11, 0.8, 0.11), matiere(p.bois), -longueur + i * 2 * longueur / nb, 0.3, recul));
        for (const y of [0.28, 0.56]) cote.add(forme(new THREE.BoxGeometry(longueur * 2, 0.08, 0.045), matiere(melange(p.bois, 0xffffff, 0.12)), 0, y, recul));
        cote.rotation.y = angle;
        cloture.add(cote);
    }
    planter(scene, cloture, [place(0, 0, 0, 0, 1)]);

    // Maison derrière la parcelle : toit de tuiles au nord, toit en terrasse au centre et au sud
    const [murs, couleurToit, portes] = p.maison;
    const ferme = new THREE.Group();
    ferme.add(forme(new THREE.BoxGeometry(3.6, 1.7, 2.4), matiere(murs), 0, 0.85, 0),
        forme(new THREE.BoxGeometry(0.6, 1.1, 0.06), matiere(portes), 0, 0.55, 1.21),
        forme(new THREE.BoxGeometry(0.55, 0.5, 0.06), matiere(portes), -1.15, 1, 1.21),
        forme(new THREE.BoxGeometry(0.55, 0.5, 0.06), matiere(portes), 1.15, 1, 1.21));
    if (p.tuiles) {
        ferme.add(forme(new THREE.BoxGeometry(0.35, 0.9, 0.35), matiere(melange(murs, 0x000000, 0.06)), 0.9, 2.3, -0.3));
        const toit = forme(new THREE.ConeGeometry(Math.SQRT1_2, 1, 4, 1).rotateY(Math.PI / 4), matiere(couleurToit), 0, 2.15, 0);
        toit.scale.set(4.2, 0.95, 3);
        ferme.add(toit);
    } else {                                            // terrasse : un rebord tout autour et une petite pièce au-dessus
        ferme.add(forme(new THREE.BoxGeometry(3.75, 0.22, 2.55), matiere(couleurToit), 0, 1.76, 0),
            forme(new THREE.BoxGeometry(1.3, 0.85, 1.3), matiere(murs), -1, 2.25, -0.4),
            forme(new THREE.BoxGeometry(1.42, 0.14, 1.42), matiere(couleurToit), -1, 2.7, -0.4));
    }
    planter(scene, ferme, [place(fx, -0.1, fz, 0.5, 1.25)]);

    if (p.bassin) {                                     // bassin d'eau de l'oasis, entouré de pierres
        const eau = new THREE.Mesh(new THREE.CircleGeometry(1.7, 40), new THREE.MeshStandardMaterial({ color: 0x3f9aa8, roughness: 0.08, metalness: 0.15 }));
        eau.rotation.x = -Math.PI / 2;
        eau.position.set(bx, 0.02, bz);
        const rebord = forme(new THREE.TorusGeometry(1.75, 0.16, 8, 40), matiere(0xc9a26a), bx, 0, bz);
        rebord.rotation.x = Math.PI / 2;
        eau.receiveShadow = rebord.castShadow = rebord.receiveShadow = true;
        scene.add(eau, rebord);
    }

    // Arbres derrière la parcelle (pour ne pas la cacher). Si la culture pousse vraiment dans la région, elle domine.
    const especes = p.cultures.includes(d.modele) ? [d.modele, d.modele, ...p.arbres] : p.arbres;
    const derriere = (x, z) => { const a = (Math.atan2(z, x) + Math.PI * 2) % (Math.PI * 2); return a > Math.PI * 0.8 && a < Math.PI * 1.7; };
    const positions = [];
    if (p.alignes) {                                    // oliveraie : lignes régulières jusqu'à l'horizon
        const pas = 3.6;
        for (let x = -taille * 4; x < taille * 2; x += pas) {
            for (let z = -taille * 4; z < taille * 2; z += pas) if (derriere(x, z) && libre(x, z, 3.6)) positions.push([x, z]);
        }
        positions.sort((a, b) => Math.hypot(...a) - Math.hypot(...b));      // les plus proches d'abord
    } else {
        const nb = p.nbArbres || 30;
        for (let i = 0; i < nb; i++) {
            const a = Math.PI * 0.8 + i / (nb - 1) * Math.PI * 0.9, r = taille * hasard(1.9, 3.2);
            const x = Math.cos(a) * r, z = Math.sin(a) * r;
            if (libre(x, z, 4)) positions.push([x, z]);
        }
    }
    const parEspece = {};
    positions.slice(0, plusieurs ? 22 : 60).forEach(([x, z], i) => {
        const espece = especes[i % especes.length];
        (parEspece[espece] ??= []).push(place(x, -0.1, z, hasard(0, 6), p.alignes ? hasard(1.15, 1.4) : hasard(1.1, 1.8)));
    });
    for (const [espece, places] of Object.entries(parEspece)) planter(scene, (VEGETATION[espece] || MODELES[espece])(1), places);
}

// Sable : grain fin et petites vagues dessinées par le vent
function textureSable() {
    const t = texture(512, 512, c => {
        c.fillStyle = '#e4e4e4';
        c.fillRect(0, 0, 512, 512);
        for (let y = 0; y < 512; y += 16) {
            c.strokeStyle = y % 32 ? 'rgba(0,0,0,.07)' : 'rgba(255,255,255,.28)';
            c.lineWidth = 6;
            c.beginPath();
            for (let x = 0; x <= 512; x += 8) c.lineTo(x, y + 8 + 5 * Math.sin(x / 512 * Math.PI * 4 + y / 512 * Math.PI * 6));
            c.stroke();
        }
        for (let i = 0; i < 14000; i++) {
            c.fillStyle = `rgba(${Math.random() < 0.5 ? '80,50,10' : '255,255,255'},${Math.random() * 0.16})`;
            c.fillRect(Math.random() * 512, Math.random() * 512, 2, 2);
        }
    });
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(45, 45);
    return t;
}
// Champ labouré ou semé : des lignes parallèles
function textureSillons() {
    return texture(256, 256, c => {
        for (let x = 0; x < 256; x += 8) {
            const gris = Math.round(hasard(195, 225));
            c.fillStyle = `rgb(${gris},${gris},${gris})`;
            c.fillRect(x, 0, 5, 256);
            c.fillStyle = `rgb(${gris - 35},${gris - 35},${gris - 35})`;
            c.fillRect(x + 5, 0, 3, 256);
        }
    });
}

/* ---------- 6. La scène : terrain, rangées, irrigation, lumière, caméra ---------- */
function creerScene(conteneur, d) {
    const fabriquer = MODELES[d.modele] || MODELES.generique;
    const esp = ESPACEMENT[d.modele] || ESPACEMENT.generique;
    const rangees = Math.min(7, Math.max(3, Math.round(Math.sqrt(d.superficie) * 2)));   // plus de rangées si la parcelle est grande
    const parRang = Math.min(16, Math.max(4, Math.round(8 / esp)));
    const ecartRangs = Math.max(esp, 1.2);
    const largeur = parRang * esp, profondeur = rangees * ecartRangs;
    const taille = Math.max(largeur, profondeur) / 2 + 1.5;

    const scene = new THREE.Scene();
    const sombre = document.documentElement.classList.contains('sombre');
    const plusieurs = document.querySelectorAll('.scene-3d').length > 1;
    creerDecor(scene, taille, largeur / 2, profondeur / 2, sombre, d, plusieurs);

    // Lumière naturelle : ciel + sol (douce) et soleil (ombres). Plus faible en mode sombre (fin de journée)
    scene.add(new THREE.HemisphereLight(0xdcecff, 0x7a6544, sombre ? 1 : 1.7));
    const soleil = new THREE.DirectionalLight(sombre ? 0xffcf9a : 0xfff0d2, sombre ? 1.6 : 3.2);
    soleil.position.set(taille * 2, taille * 2.8, taille);
    soleil.castShadow = true;
    const finesse = plusieurs ? 2048 : 4096;      // ombres moins fines si plusieurs scènes
    soleil.shadow.mapSize.set(finesse, finesse);
    soleil.shadow.autoUpdate = false;                   // rien ne bouge : ombres calculées une seule fois (bien plus rapide)
    soleil.shadow.normalBias = 0.03;                    // évite les rayures sur les surfaces éclairées
    const bord = taille * 2.7;                           // zone éclairée : parcelle, ferme et arbres
    Object.assign(soleil.shadow.camera, { left: -bord, right: bord, top: bord, bottom: -bord, far: taille * 8 });
    soleil.shadow.camera.updateProjectionMatrix();
    scene.add(soleil);

    // La parcelle et ses buttes arrondies (une par rangée), avec un grain de terre en couleur et en relief
    const grain = textureGrain(16000, 7, 0.4, 3);
    const matiereSol = new THREE.MeshStandardMaterial({ roughness: 1, map: grain, bumpMap: grain, bumpScale: 2 });     // couleur changée selon l'eau
    const matiereButte = matiereSol.clone();
    const sol = new THREE.Mesh(new THREE.BoxGeometry(largeur + 1, 0.14, profondeur + 1), matiereSol);
    sol.position.y = -0.07;
    sol.receiveShadow = true;
    scene.add(sol);

    // Réseau d'irrigation : citerne, tuyau principal, un goutte-à-goutte par rangée, flaques et gouttes
    const reseau = new THREE.Group();
    const bleu = new THREE.MeshStandardMaterial({ color: 0x4aa3df, transparent: true, opacity: 0.85, roughness: 0.1 });
    const flaque = new THREE.MeshStandardMaterial({ color: 0x3d8fd1, transparent: true, opacity: 0.4, roughness: 0.05, metalness: 0.2, depthWrite: false });
    const citerne = new THREE.Group();
    citerne.add(forme(new THREE.CylinderGeometry(0.5, 0.5, 1.2, 32), matiere(0x9fb7c2, 0.45), 0, 0.6, 0),
        forme(new THREE.ConeGeometry(0.54, 0.22, 32), matiere(0x7d97a3, 0.45), 0, 1.31, 0));
    for (const y of [0.15, 0.6, 1.05]) citerne.add(forme(new THREE.CylinderGeometry(0.515, 0.515, 0.05, 32), matiere(0x7d97a3, 0.45), 0, y, 0));
    citerne.position.set(-largeur / 2 - 1.3, -0.1, -profondeur / 2 - 0.3);
    reseau.add(citerne);
    const principal = tige(0.04, profondeur, 0x2b2b2b, 0, 0, 0);
    principal.rotation.x = Math.PI / 2;
    principal.position.set(-largeur / 2 - 0.4, 0.05, 0);
    reseau.add(principal);
    scene.add(reseau);
    const flaques = [], gouttes = [];
    const varietes = [[], [], []];                      // places des plantes, partagées entre 3 plantes un peu différentes

    for (let r = 0; r < rangees; r++) {
        const z = -profondeur / 2 + ecartRangs * (r + 0.5);
        const butte = new THREE.Mesh(new THREE.CylinderGeometry(0.36, 0.36, largeur + 0.3, 24), matiereButte);
        butte.rotation.z = Math.PI / 2;                 // cylindre couché et aplati, à moitié enterré
        butte.scale.x = 0.42;
        butte.position.set(0, 0, z);
        butte.receiveShadow = true;
        scene.add(butte);

        const tuyau = tige(0.025, largeur, 0x2b2b2b, 0, 0, 0);
        tuyau.rotation.z = Math.PI / 2;
        tuyau.position.set(0, 0.04, z + 0.42);
        reseau.add(tuyau);
        if (d.modele === 'vigne') {                    // poteaux et fil de palissage de la vigne
            const fil = tige(0.01, largeur, 0x777777, 0, 0, 0);
            fil.rotation.z = Math.PI / 2;
            fil.position.set(0, 1.05, z);
            scene.add(fil);
            for (const x of [-largeur / 2, 0, largeur / 2]) scene.add(tige(0.045, 1.45, 0x8a6a48, x, 0, z));
        }
        for (let i = 0; i < 12; i++) {                 // gouttes au-dessus du tuyau (animées)
            const goutte = new THREE.Mesh(new THREE.SphereGeometry(0.03, 8, 6), bleu);
            goutte.position.set(-largeur / 2 + largeur * (i + 0.5) / 12, 0.1, z + 0.42);
            goutte.userData.phase = Math.random() * 6;
            gouttes.push(goutte);
            reseau.add(goutte);
        }
        for (let i = 0; i < parRang; i++) {
            const x = -largeur / 2 + esp * (i + 0.5);
            const rotation = d.modele === 'vigne' ? 0 : hasard(0, Math.PI * 2);              // la vigne reste alignée sur le fil
            varietes[(r + i) % 3].push(place(x, 0.13, z, rotation, (0.45 + 0.55 * d.croissance) * hasard(0.9, 1.1)));
            const tache = new THREE.Mesh(new THREE.CircleGeometry(Math.min(0.24, esp * 0.35), 20), flaque);
            tache.rotation.x = -Math.PI / 2;
            tache.position.set(x, 0.012, z + 0.46);
            flaques.push(tache);
            scene.add(tache);
        }
    }
    varietes.forEach(places => planter(scene, fabriquer(d.croissance), places));
    reseau.traverse(o => { o.castShadow = o.receiveShadow = o.isMesh && o.material !== bleu; });

    // L'eau change le dessin : sol sec (sable) → sol humide (brun foncé), flaques et gouttes selon l'irrigation
    const [terreSeche, terreHumide] = TERRES[d.sol] || TERRES.limoneux;      // dépend du type de sol de la parcelle
    function majEau(irrigation) {
        const humidite = Math.min(1, (d.pluie + irrigation) / d.besoin);
        matiereSol.color.set(terreSeche).lerp(new THREE.Color(terreHumide), humidite);
        matiereButte.color.copy(matiereSol.color).multiplyScalar(0.88);
        matiereSol.roughness = matiereButte.roughness = 1 - 0.25 * humidite;                 // la terre mouillée brille un peu
        const part = Math.min(1, irrigation / d.besoin);
        flaque.opacity = 0.15 + 0.5 * part;
        flaques.forEach(t => { t.visible = irrigation > 0; t.scale.setScalar(0.4 + 0.8 * part); });
        reseau.visible = irrigation > 0;
        soleil.shadow.needsUpdate = true;               // la citerne peut apparaître ou disparaître : on recalcule les ombres
        gouttes.forEach((g, i) => { g.visible = i % 12 < Math.round(12 * part); });
    }
    majEau(d.irrigation);

    // Caméra + contrôles : glisser = tourner autour, molette = zoom
    const camera = new THREE.PerspectiveCamera(40, 1, 0.1, taille * 40);
    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, plusieurs ? 1 : 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;       // bords des ombres adoucis
    renderer.toneMapping = THREE.ACESFilmicToneMapping;     // contraste et lumière plus naturels, comme une photo
    renderer.toneMappingExposure = 1.25;
    conteneur.replaceChildren(renderer.domElement);
    const controles = new OrbitControls(camera, renderer.domElement);
    controles.target.set(0, 0.5, 0);
    controles.enableDamping = true;
    controles.minDistance = 2;
    controles.maxPolarAngle = 1.45;                    // on ne passe pas sous le sol
    controles.autoRotate = !matchMedia('(prefers-reduced-motion: reduce)').matches;      // bouge seule jusqu'au premier clic
    controles.autoRotateSpeed = 0.5;
    controles.addEventListener('start', () => { controles.autoRotate = false; });

    function redimensionner() {
        const w = conteneur.clientWidth, h = conteneur.clientHeight;
        if (w === 0 || h === 0) return;
        renderer.setSize(w, h);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    }
    new ResizeObserver(redimensionner).observe(conteneur);
    redimensionner();
    // On recule la caméra, petit à petit, jusqu'à ce que les 4 coins de la parcelle soient visibles
    const coins = [-1, 1].flatMap(i => [-1, 1].map(k => new THREE.Vector3(i * (largeur / 2 + 0.6), 0, k * (profondeur / 2 + 0.6))));
    let distance = 4;
    const tousVisibles = () => [0.25, 0.67, 1.1].every(angle => {          // pour les angles du balayage automatique
        camera.position.set(Math.sin(angle), 0.36, Math.cos(angle)).normalize().multiplyScalar(distance).add(controles.target);
        camera.lookAt(controles.target);
        camera.updateMatrixWorld();
        return coins.every(c => { const p = c.clone().project(camera); return Math.abs(p.x) < 0.94 && Math.abs(p.y) < 0.9; });
    });
    while (distance < 60 && !tousVisibles()) distance += 0.3;
    camera.position.set(Math.sin(0.67), 0.36, Math.cos(0.67)).normalize().multiplyScalar(distance).add(controles.target);
    controles.maxDistance = Math.min(distance * 2, taille * 9);

    let dernier = 0;
    const dessiner = temps => {
        if (temps - dernier < (plusieurs ? 45 : 30)) return;      // environ 30 images par seconde (20 si plusieurs scènes) : ménage le PC
        dernier = temps;
        gouttes.forEach(g => { g.position.y = 0.06 + Math.abs(Math.sin(temps / 300 + g.userData.phase)) * 0.3; });
        // Balayage lent de gauche à droite : on garde toujours la parcelle devant la ferme
        const angle = controles.getAzimuthalAngle();
        if (angle < 0.25) controles.autoRotateSpeed = -0.5;
        if (angle > 1.1) controles.autoRotateSpeed = 0.5;
        controles.update();
        renderer.render(scene, camera);
    };
    // On ne dessine que si la scène est visible à l'écran (économise la batterie et la carte graphique)
    new IntersectionObserver(zones => {
        renderer.setAnimationLoop(zones[zones.length - 1].isIntersecting ? dessiner : null);
    }).observe(conteneur);

    // Curseur « Irrigation (aperçu) » sous la scène
    const curseur = conteneur.closest('figure').querySelector('.eau-3d input');
    curseur.addEventListener('input', () => {
        curseur.previousElementSibling.textContent = curseur.value;
        majEau(Number(curseur.value));
    });
}

document.querySelectorAll('.scene-3d').forEach(div => {
    try {
        creerScene(div, JSON.parse(div.dataset.scene));
    } catch (e) {                                       // navigateur sans WebGL : message au lieu de la scène
        console.error(e);
        div.textContent = 'La vue 3D ne peut pas s\'afficher dans ce navigateur.';
    }
});
