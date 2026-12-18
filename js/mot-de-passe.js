/* Vérifie la confirmation et la complexité avant l'envoi.
   Sans ce script, le serveur refuse quand même un mot de passe différent ou trop simple. */
(function () {
	var formulaire = document.querySelector("form.formulaire");
	var nouveau = document.getElementById("mot_de_passe");
	var confirmation = document.getElementById("mot_de_passe_confirmation");
	if (!formulaire || !nouveau || !confirmation) {
		return;
	}
	var actuel = document.getElementById("mot_de_passe_actuel");
	var blocRegle = document.getElementById("regle-mot-de-passe");
	var texteRegle = blocRegle ? blocRegle.textContent : "";
	var messageConfirmation = "Les deux saisies du mot de passe ne correspondent pas.";
	if (document.currentScript) {
		var message = document.currentScript.getAttribute("data-message-confirmation");
		if (message) {
			messageConfirmation = message;
		}
	}

	function renseigne(champ) {
		return champ && champ.value !== "";
	}

	function assezComplexe(valeur) {
		if (valeur.length < 8) {
			return false;
		}
		if (!/[a-z]/.test(valeur)) {
			return false;
		}
		if (!/[A-Z]/.test(valeur)) {
			return false;
		}
		if (!/[0-9]/.test(valeur)) {
			return false;
		}
		if (!/[^A-Za-z0-9]/.test(valeur)) {
			return false;
		}
		return true;
	}

	function mettreAJour() {
		var demande = renseigne(nouveau) || renseigne(confirmation) || renseigne(actuel);
		if (actuel) {
			if (demande && actuel.value === "") {
				actuel.setCustomValidity("Indiquez votre mot de passe actuel.");
			} else {
				actuel.setCustomValidity("");
			}
		}
		if (actuel && demande && nouveau.value === "") {
			nouveau.setCustomValidity("Indiquez le nouveau mot de passe.");
		} else if (nouveau.value !== "" && !assezComplexe(nouveau.value)) {
			nouveau.setCustomValidity(texteRegle);
		} else {
			nouveau.setCustomValidity("");
		}
		if (nouveau.value !== confirmation.value) {
			confirmation.setCustomValidity(messageConfirmation);
		} else if (actuel && demande && confirmation.value === "") {
			confirmation.setCustomValidity("Confirmez le nouveau mot de passe.");
		} else {
			confirmation.setCustomValidity("");
		}
	}

	formulaire.addEventListener("input", mettreAJour);
	formulaire.addEventListener("change", mettreAJour);
	var bouton = formulaire.querySelector("input[type='submit'], button[type='submit']");
	if (bouton) {
		bouton.addEventListener("click", mettreAJour);
	}
})();
