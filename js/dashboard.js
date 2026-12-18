/* Graphiques du tableau de bord admin (Chart.js). Les données viennent de donneesTableauBord, préparé en PHP. */
function dessinerGraphique(id, config) {
	var zone = document.getElementById(id);
	if (!zone) {
		return;
	}
	new Chart(zone, config);
}

if (typeof Chart !== "undefined" && typeof donneesTableauBord !== "undefined") {
	dessinerGraphique("graphique-roles", {
		type: "doughnut",
		data: {
			labels: donneesTableauBord.roles.libelles,
			datasets: [{
				data: donneesTableauBord.roles.valeurs,
				backgroundColor: ["#1d4f91", "#e07a5f", "#2b6cb0"]
			}]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			plugins: { legend: { position: "bottom" } }
		}
	});

	dessinerGraphique("graphique-mois", {
		type: "bar",
		data: {
			labels: donneesTableauBord.mois.libelles,
			datasets: [{
				label: "Places réservées",
				data: donneesTableauBord.mois.valeurs,
				backgroundColor: "#1d4f91"
			}]
		},
		options: {
			responsive: true,
			maintainAspectRatio: false,
			scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
		}
	});

	dessinerGraphique("graphique-villes", {
		type: "bar",
		data: {
			labels: donneesTableauBord.villes.libelles,
			datasets: [{
				label: "Activités",
				data: donneesTableauBord.villes.valeurs,
				backgroundColor: "#2b6cb0"
			}]
		},
		options: {
			indexAxis: "y",
			responsive: true,
			maintainAspectRatio: false,
			scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
		}
	});
}
