const carrousel = document.querySelector(".carrousel-activites");
const piste = carrousel.querySelector(".piste-activites");
const cartes = Array.from(piste.children);
const commandes = carrousel.querySelector(".carrousel-commandes");
const precedent = commandes.querySelector('[data-pas="-1"]');
const suivant = commandes.querySelector('[data-pas="1"]');
const indicateurs = commandes.querySelectorAll(".carrousel-indicateurs button");
let indexActif = 0;
let finDefilement;

function marquerActivite(index) {
	indexActif = index;
	for (let i = 0; i < cartes.length; i++) {
		cartes[i].inert = i !== index;
		indicateurs[i].setAttribute("aria-current", i === index ? "true" : "false");
	}
	precedent.setAttribute("aria-disabled", index === 0 ? "true" : "false");
	suivant.setAttribute("aria-disabled", index === cartes.length - 1 ? "true" : "false");
}

function afficherActivite(index) {
	if (index < 0 || index >= cartes.length) {
		return;
	}
	marquerActivite(index);
	piste.scrollTo({ left: cartes[index].offsetLeft });
}

precedent.addEventListener("click", () => afficherActivite(indexActif - 1));
suivant.addEventListener("click", () => afficherActivite(indexActif + 1));
indicateurs.forEach((bouton, index) => {
	bouton.addEventListener("click", () => afficherActivite(index));
});

carrousel.addEventListener("keydown", (evenement) => {
	if (evenement.target !== piste && !commandes.contains(evenement.target)) {
		return;
	}
	if (evenement.key === "ArrowLeft" || evenement.key === "ArrowRight") {
		evenement.preventDefault();
		afficherActivite(indexActif + (evenement.key === "ArrowLeft" ? -1 : 1));
	}
});

// Recale les points quand le défilement natif au doigt ou au pavé tactile se termine.
piste.addEventListener("scroll", () => {
	clearTimeout(finDefilement);
	finDefilement = setTimeout(() => {
		const pas = cartes[1].offsetLeft - cartes[0].offsetLeft;
		const index = Math.max(0, Math.min(cartes.length - 1, Math.round(piste.scrollLeft / pas)));
		marquerActivite(index);
	}, 120);
}, { passive: true });

carrousel.classList.add("carrousel-actif");
piste.tabIndex = 0;
commandes.hidden = false;
marquerActivite(0);
