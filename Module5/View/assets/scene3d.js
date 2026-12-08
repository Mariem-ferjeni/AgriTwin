// Bonus Module 5 : scène 3D interactive de la parcelle simulée (Three.js).
// Chaque <div class="scene-3d" data-scene="{...}"> reçoit sa scène. Les données sont préparées en PHP
// (View/partials/parcelle_3d.php) à partir du résultat enregistré :
//   modele (tomate, olivier, palmier…), croissance (rendement / rendement idéal), superficie (ha),
//   pluie et irrigation (mm), besoin (mm d'eau dont la culture a besoin)
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

/* ---------- 1. Briques de base : une forme + une couleur ---------- */
const materiaux = {};
function matiere(couleur) {                 // une seule matière par couleur (plus léger)
    if (!materiaux[couleur]) {
        materiaux[couleur] = new THREE.MeshStandardMaterial({ color: couleur, roughness: 0.85 });
    }
    return materiaux[couleur];
}
function forme(geometrie, couleur, x = 0, y = 0, z = 0) {
    const objet = new THREE.Mesh(geometrie, matiere(couleur));
    objet.position.set(x, y, z);
    objet.castShadow = true;                // l'objet projette une ombre sur le sol
    return objet;
}
const boule = (r, couleur, x, y, z) => forme(new THREE.SphereGeometry(r, 14, 10), couleur, x, y, z);
const tige = (r, h, couleur, x, y, z) => forme(new THREE.CylinderGeometry(r * 0.8, r, h, 8), couleur, x, y + h / 2, z);

// n fruits répartis sur une boule de feuillage (spirale avec l'angle d'or : répartition régulière)
function fruits(groupe, n, centreY, rayon, couleurs, taille) {
    for (let i = 0; i < n; i++) {
        const y = 0.9 - 1.3 * (i + 0.5) / n;
        const r = Math.sqrt(1 - y * y);
        groupe.add(boule(taille, couleurs[i % couleurs.length],
            Math.cos(i * 2.4) * r * rayon, centreY + y * rayon, Math.sin(i * 2.4) * r * rayon));
    }
}

// Grappe pointe en bas (raisin, dattes) : des anneaux de grains de plus en plus petits
function grappe(groupe, x, y, z, couleur, r, etages) {
    for (let e = 0; e < etages; e++) {
        const n = (etages - e) * 2 + 1;
        const rayon = (etages - e - 1) * r * 0.9;
        for (let i = 0; i < n; i++) {
            const a = i * Math.PI * 2 / n;
            groupe.add(boule(r, couleur, x + Math.cos(a) * rayon, y - e * r * 1.6, z + Math.sin(a) * rayon));
        }
    }
}

/* ---------- 2. Un modèle par culture (f = croissance : taille et nombre de fruits) ---------- */
function arbre(f, o) {        // o : feuillage, fruits (couleurs), taille d'un fruit, nb de fruits, tronc, rayon
    const g = new THREE.Group();
    g.add(tige(0.13, 0.9, o.tronc || 0x6b4a2f, 0, 0, 0));
    const y = 0.9 + o.rayon * 0.7;
    g.add(boule(o.rayon, o.feuillage, 0, y, 0));
    g.add(boule(o.rayon * 0.7, o.feuillage, o.rayon * 0.55, y - 0.15, 0.1));
    g.add(boule(o.rayon * 0.7, o.feuillage, -o.rayon * 0.45, y - 0.1, -o.rayon * 0.3));
    fruits(g, Math.round(o.nb * f), y, o.rayon, o.fruits, o.taille);
    return g;
}

function palmier(f) {
    const g = new THREE.Group();
    g.add(tige(0.13, 2.6, 0x8b6b45, 0, 0, 0));
    for (let i = 0; i < 9; i++) {                       // 9 palmes autour du sommet, penchées vers le bas
        const pivot = new THREE.Group();
        pivot.position.y = 2.6;
        pivot.rotation.order = 'YZX';
        pivot.rotation.set(0, i * Math.PI * 2 / 9, -0.5);
        const palme = forme(new THREE.ConeGeometry(0.17, 1.5, 4), 0x4e8b3a, 0.75, 0, 0);
        palme.rotation.z = -Math.PI / 2;               // cône couché le long de l'axe x
        palme.scale.z = 0.3;                           // aplati comme une feuille
        pivot.add(palme);
        g.add(pivot);
    }
    const nb = Math.max(1, Math.round(4 * f));         // régimes de dattes sous les palmes
    for (let i = 0; i < nb; i++) {
        const a = i * Math.PI * 2 / nb;
        grappe(g, Math.cos(a) * 0.28, 2.4, Math.sin(a) * 0.28, 0xb5651d, 0.05, 3);
    }
    return g;
}

function vigne(f) {
    const g = new THREE.Group();
    g.add(tige(0.05, 0.75, 0x5b3a22, 0, 0, 0));
    g.add(forme(new THREE.BoxGeometry(0.95, 0.35, 0.42), 0x5a9a3c, 0, 0.9, 0));      // feuillage palissé
    const nb = Math.max(1, Math.round(3 * f));
    for (let i = 0; i < nb; i++) {
        grappe(g, -0.3 + i * 0.3, 0.68, 0.24, 0x5b2a6e, 0.04, 4);
    }
    return g;
}

function tomate(f) {
    const g = new THREE.Group();
    g.add(tige(0.015, 1.0, 0xc8a46a, 0, 0, 0));        // tuteur
    g.add(boule(0.28, 0x3f8a32, 0, 0.35, 0));
    g.add(boule(0.24, 0x4a9638, 0.05, 0.62, 0.03));
    g.add(boule(0.17, 0x3f8a32, -0.03, 0.85, 0));
    fruits(g, Math.round(10 * f), 0.5, 0.3, [0xd62f20, 0xd62f20, 0x7fb03a], 0.06);   // tomates rouges et vertes
    return g;
}

function cereale() {
    const g = new THREE.Group();
    for (let i = 0; i < 7; i++) {
        const x = Math.cos(i * 2.4) * 0.12, z = Math.sin(i * 2.4) * 0.12;
        g.add(tige(0.012, 0.7, 0x9bb04a, x, 0, z));
        const epi = boule(0.035, 0xd9b54a, x, 0.76, z);
        epi.scale.y = 2.5;
        g.add(epi);
    }
    return g;
}

function generique() {         // modèle de remplacement pour une culture sans modèle spécifique
    const g = new THREE.Group();
    const b = boule(0.3, 0x4f9a3a, 0, 0.22, 0);
    b.scale.y = 0.75;
    g.add(b, boule(0.2, 0x5fae45, 0.15, 0.3, 0.1));
    return g;
}

const MODELES = {
    tomate, palmier, vigne, cereale, generique,
    olivier:    f => arbre(f, { feuillage: 0x8a9a6a, fruits: [0x2b2f1e, 0x55602f], taille: 0.045, nb: 40, tronc: 0x7a6f62, rayon: 0.8 }),
    oranger:    f => arbre(f, { feuillage: 0x2f6b2a, fruits: [0xf28c1b], taille: 0.09, nb: 18, rayon: 0.75 }),
    citronnier: f => arbre(f, { feuillage: 0x3b7a30, fruits: [0xf2d93b], taille: 0.08, nb: 18, rayon: 0.7 }),
    pommier:    f => arbre(f, { feuillage: 0x4c8a35, fruits: [0xc0392b, 0xc0392b, 0x8fbf3a], taille: 0.09, nb: 16, rayon: 0.75 }),
    grenadier:  f => arbre(f, { feuillage: 0x4f7d34, fruits: [0xa8232e], taille: 0.1, nb: 12, rayon: 0.65 }),
};
// Distance entre deux plantes d'une rangée (m) : un arbre prend plus de place qu'un plant de tomate
const ESPACEMENT = { palmier: 2.6, olivier: 2.2, oranger: 2, citronnier: 2, pommier: 2, grenadier: 1.8,
                     vigne: 1.1, tomate: 0.8, cereale: 0.6, generique: 0.7 };

/* ---------- 3. La scène : terrain, rangées, irrigation, lumière, caméra ---------- */
function creerScene(conteneur, d) {
    const fabriquer = MODELES[d.modele] || MODELES.generique;
    const esp = ESPACEMENT[d.modele] || ESPACEMENT.generique;
    const rangees = Math.min(7, Math.max(3, Math.round(Math.sqrt(d.superficie) * 2)));   // plus de rangées si la parcelle est grande
    const parRang = Math.min(12, Math.max(4, Math.round(8 / esp)));
    const ecartRangs = Math.max(esp, 1.2);
    const largeur = parRang * esp, profondeur = rangees * ecartRangs;
    const taille = Math.max(largeur, profondeur) / 2 + 1.5;

    const scene = new THREE.Scene();
    const sombre = document.documentElement.classList.contains('sombre');
    scene.background = new THREE.Color(sombre ? 0x1f2a24 : 0xdbeaf3);
    scene.fog = new THREE.Fog(scene.background, taille * 2.5, taille * 5);

    // Lumière naturelle : ciel + sol (douce) et soleil (ombres)
    scene.add(new THREE.HemisphereLight(0xeaf4ff, 0x6b5233, 0.9));
    const soleil = new THREE.DirectionalLight(0xfff1d6, 1.8);
    soleil.position.set(taille, taille * 1.6, taille * 0.7);
    soleil.castShadow = true;
    soleil.shadow.mapSize.set(1024, 1024);
    Object.assign(soleil.shadow.camera, { left: -taille, right: taille, top: taille, bottom: -taille, far: taille * 6 });
    soleil.shadow.camera.updateProjectionMatrix();
    scene.add(soleil);

    // Herbe autour, puis la parcelle et ses buttes (une par rangée)
    const herbe = new THREE.Mesh(new THREE.PlaneGeometry(taille * 20, taille * 20), matiere(0x7a9a50));
    herbe.rotation.x = -Math.PI / 2;
    herbe.position.y = -0.12;
    herbe.receiveShadow = true;
    scene.add(herbe);
    const matiereSol = new THREE.MeshStandardMaterial({ roughness: 1 });     // couleur changée selon l'eau
    const matiereButte = new THREE.MeshStandardMaterial({ roughness: 1 });
    const sol = new THREE.Mesh(new THREE.BoxGeometry(largeur + 1, 0.12, profondeur + 1), matiereSol);
    sol.position.y = -0.06;
    sol.receiveShadow = true;
    scene.add(sol);

    // Réseau d'irrigation : citerne, tuyau principal, un goutte-à-goutte par rangée, flaques et gouttes
    const reseau = new THREE.Group();
    const bleu = new THREE.MeshStandardMaterial({ color: 0x4aa3df, transparent: true, opacity: 0.85 });
    const flaque = new THREE.MeshStandardMaterial({ color: 0x3d8fd1, transparent: true, opacity: 0.4 });
    reseau.add(tige(0.5, 1.3, 0x9fb3bd, -largeur / 2 - 1.3, -0.12, -profondeur / 2 - 0.3));      // citerne
    const principal = tige(0.04, profondeur, 0x2b2b2b, -largeur / 2 - 0.4, 0, 0);
    principal.rotation.x = Math.PI / 2;
    principal.position.y = 0.05;
    reseau.add(principal);
    scene.add(reseau);
    const flaques = [], gouttes = [];

    for (let r = 0; r < rangees; r++) {
        const z = -profondeur / 2 + ecartRangs * (r + 0.5);
        const butte = new THREE.Mesh(new THREE.BoxGeometry(largeur, 0.08, 0.5), matiereButte);
        butte.position.set(0, 0.04, z);
        butte.receiveShadow = true;
        scene.add(butte);

        const tuyau = tige(0.025, largeur, 0x2b2b2b, 0, 0, z + 0.3);
        tuyau.rotation.z = Math.PI / 2;
        tuyau.position.set(0, 0.09, z + 0.3);
        reseau.add(tuyau);
        if (d.modele === 'vigne') {                    // fil de palissage de la vigne
            const fil = tige(0.01, largeur, 0x777777, 0, 0, z);
            fil.rotation.z = Math.PI / 2;
            fil.position.set(0, 0.9, z);
            scene.add(fil);
        }
        for (let i = 0; i < 12; i++) {                 // gouttes au-dessus du tuyau (animées)
            const goutte = new THREE.Mesh(new THREE.SphereGeometry(0.035, 8, 6), bleu);
            goutte.position.set(-largeur / 2 + largeur * (i + 0.5) / 12, 0.1, z + 0.3);
            goutte.userData.phase = Math.random() * 6;
            gouttes.push(goutte);
            reseau.add(goutte);
        }
        for (let i = 0; i < parRang; i++) {
            const x = -largeur / 2 + esp * (i + 0.5);
            const plante = fabriquer(d.croissance);
            plante.position.set(x, 0.08, z);
            if (d.modele !== 'vigne') plante.rotation.y = Math.random() * Math.PI * 2;   // variété (la vigne reste alignée sur le fil)
            plante.scale.setScalar((0.45 + 0.55 * d.croissance) * (0.9 + Math.random() * 0.2));
            scene.add(plante);
            const tache = new THREE.Mesh(new THREE.CircleGeometry(esp * 0.35, 20), flaque);
            tache.rotation.x = -Math.PI / 2;
            tache.position.set(x, 0.085, z);
            flaques.push(tache);
            scene.add(tache);
        }
    }

    // L'eau change le dessin : sol sec (sable) → sol humide (brun foncé), flaques et gouttes selon l'irrigation
    function majEau(irrigation) {
        const humidite = Math.min(1, (d.pluie + irrigation) / d.besoin);
        matiereSol.color.set(0xc9a46b).lerp(new THREE.Color(0x5a3b24), humidite);
        matiereButte.color.copy(matiereSol.color).multiplyScalar(0.85);
        const part = Math.min(1, irrigation / d.besoin);
        flaque.opacity = 0.15 + 0.5 * part;
        flaques.forEach(t => { t.visible = irrigation > 0; t.scale.setScalar(0.4 + 0.8 * part); });
        reseau.visible = irrigation > 0;
        gouttes.forEach((g, i) => { g.visible = i % 12 < Math.round(12 * part); });
    }
    majEau(d.irrigation);

    // Caméra + contrôles : glisser = tourner autour, molette = zoom
    const camera = new THREE.PerspectiveCamera(45, 1, 0.1, taille * 10);
    camera.position.set(taille * 0.95, taille * 0.75, taille * 0.95);
    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    conteneur.replaceChildren(renderer.domElement);
    const controles = new OrbitControls(camera, renderer.domElement);
    controles.target.set(0, 0.6, 0);
    controles.enableDamping = true;
    controles.minDistance = 3;
    controles.maxDistance = taille * 4;
    controles.maxPolarAngle = 1.45;                    // on ne passe pas sous le sol
    controles.autoRotate = true;                       // tourne seule jusqu'au premier clic
    controles.autoRotateSpeed = 0.8;
    controles.addEventListener('start', () => { controles.autoRotate = false; });

    function redimensionner() {
        const w = conteneur.clientWidth, h = conteneur.clientHeight;
        renderer.setSize(w, h);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
    }
    new ResizeObserver(redimensionner).observe(conteneur);
    redimensionner();
    // Scène étroite (comparaison, téléphone) : on recule la caméra pour voir toute la parcelle
    camera.position.multiplyScalar(Math.max(1, 1.6 / camera.aspect));
    controles.maxDistance = camera.position.length() * 2;

    renderer.setAnimationLoop(temps => {
        gouttes.forEach(g => { g.position.y = 0.1 + Math.abs(Math.sin(temps / 300 + g.userData.phase)) * 0.35; });
        controles.update();
        renderer.render(scene, camera);
    });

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
        div.textContent = 'La vue 3D ne peut pas s\'afficher dans ce navigateur.';
    }
});
