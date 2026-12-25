// Messagerie : affiche les nouveaux messages sans recharger la page.
// Toutes les 5 secondes, on redemande la même page au serveur et on ajoute seulement les bulles qui manquent.
// Sans JavaScript, la messagerie fonctionne aussi : il suffit de recharger la page.
(function () {
  const fil = document.getElementById("fil-messages");
  const form = document.getElementById("saisie-message");
  const versLeBas = () => { if (fil) fil.scrollTop = fil.scrollHeight; };
  const dernierId = () => {
    const bulles = fil.querySelectorAll("[data-id]");
    return bulles.length ? Number(bulles[bulles.length - 1].dataset.id) : 0;
  };

  async function actualiser() {
    if (document.hidden) return; // onglet caché : les messages restent « non lus »
    try {
      // Adresse sans « # » ; après un envoi refusé, on relit simplement la conversation (GET)
      const reponse = await fetch(location.pathname + location.search, { cache: "no-store" });
      if (reponse.redirected) return location.reload(); // session terminée : retour à la connexion
      if (!reponse.ok) return;
      const page = new DOMParser().parseFromString(await reponse.text(), "text/html");

      const badge = document.querySelector(".bouton-messagerie"); // badge de la barre du haut
      const nouveauBadge = page.querySelector(".bouton-messagerie");
      if (badge && nouveauBadge) badge.innerHTML = nouveauBadge.innerHTML;

      const liste = document.getElementById("liste-conversations");
      const nouvelleListe = page.getElementById("liste-conversations");
      if (liste && nouvelleListe && liste.innerHTML !== nouvelleListe.innerHTML) {
        const position = liste.scrollTop;
        liste.innerHTML = nouvelleListe.innerHTML;
        liste.scrollTop = position;
      }
      if (!fil) return;
      const dernier = dernierId();
      const enBas = fil.scrollHeight - fil.scrollTop - fil.clientHeight < 80;
      const bulles = [...page.querySelectorAll("#fil-messages [data-id]")].filter((b) => Number(b.dataset.id) > dernier);
      if (bulles.length) {
        fil.querySelector(".vide")?.remove();
        fil.append(...bulles);
        if (enBas) versLeBas(); // ne dérange pas quelqu'un qui relit d'anciens messages
      }
    } catch (e) {
      // réseau coupé un instant : on réessaie au prochain passage
    }
  }

  versLeBas();
  document.fonts?.ready.then(versLeBas);

  if (form) {
    const champ = form.contenu;
    const ajuster = () => { champ.style.height = "auto"; champ.style.height = Math.min(champ.scrollHeight + 4, 140) + "px"; };
    champ.addEventListener("input", ajuster);
    ajuster();
    // Ordinateur : Entrée envoie, Maj + Entrée va à la ligne. Téléphone : Entrée va à la ligne.
    champ.addEventListener("keydown", (e) => {
      if (e.key === "Enter" && !e.shiftKey && !e.isComposing && matchMedia("(pointer: fine)").matches) {
        e.preventDefault();
        form.requestSubmit();
      }
    });
    // Message vide refusé (le serveur vérifie aussi) et un seul envoi par clic
    form.addEventListener("submit", (e) => {
      if (champ.value.trim() === "" || form.dataset.envoi) {
        e.preventDefault();
        return;
      }
      form.dataset.envoi = "oui";
    });
    window.addEventListener("pageshow", () => { delete form.dataset.envoi; });
  }

  // Un passage se termine avant de programmer le suivant
  (function boucle() {
    setTimeout(async () => { await actualiser(); boucle(); }, 5000);
  })();
  document.addEventListener("visibilitychange", actualiser);
})();
