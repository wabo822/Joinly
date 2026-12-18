/* Active « Suivant » seulement lorsqu’un centre d’intérêt est coché.
   Sans ce script, le bouton reste envoyé en POST et le serveur refuse une sélection vide. */
(function () {
	var formulaire = document.querySelector(".formulaire-interets");
	var bouton = document.getElementById("bouton-suivant");
	if (!formulaire || !bouton || bouton.getAttribute("data-facultatif") === "1") {
		return;
	}
	var cases = formulaire.querySelectorAll("input[type='checkbox']");
	var erreur = document.getElementById("erreur-interets");

	function auMoinsUn() {
		var i = 0;
		while (i < cases.length) {
			if (cases[i].checked) {
				return true;
			}
			i = i + 1;
		}
		return false;
	}

	function mettreAJour() {
		var coche = auMoinsUn();
		bouton.disabled = !coche;
		if (coche && erreur) {
			erreur.hidden = true;
		}
	}

	formulaire.addEventListener("submit", function (evenement) {
		if (!auMoinsUn()) {
			evenement.preventDefault();
			bouton.disabled = true;
			if (erreur) {
				erreur.hidden = false;
			}
		}
	});

	var j = 0;
	while (j < cases.length) {
		cases[j].addEventListener("change", mettreAJour);
		j = j + 1;
	}
	mettreAJour();
})();
