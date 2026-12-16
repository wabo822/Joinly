# JoinLy – version simplifiée (PHP + MySQL)

[中文版](README.zh.md)

Version simplifiée de JoinLy réalisée pour l'**APP Informatique** de l'ISEP : un site d'inscription à des activités, avec les technologies vues en cours (HTML5, CSS, PHP procédural, requêtes préparées mysqli, MySQL/InnoDB/utf8mb4).

Démo en ligne : [https://isep2.wangjiahan.com](https://isep2.wangjiahan.com)  
La version complète de JoinLy (Flask + PostgreSQL) reste sur [https://isep.wangjiahan.com](https://isep.wangjiahan.com) et n'est pas modifiée.

## Correspondance avec le cahier des charges

Les exigences obligatoires viennent du « cahier des charges » du *Livret organisation détaillée APP Informatique – 2026-2027 – S5* (pages 6–7, priorité élevée). Le projet d'origine les détaille aussi dans [docs/cahier-des-charges-joinly.md](https://github.com/wabo822/G1Dlab_joinly/blob/main/docs/cahier-des-charges-joinly.md) (F01–F12 et J01–J07 pour les activités).

Cette version couvre les points de priorité élevée : page d'accueil, inscription avec différents types de profil, connexion et déconnexion, modification du profil, FAQ publique, CGU et mentions légales dans le pied de page, recherche par mot-clé, gestion des utilisateurs et des droits (y compris la désactivation d'un compte), gestion de la FAQ, des CGU et des mentions légales, formulaire de contact. On garde aussi le catalogue d'activités, la page de détail, la création et la modification d'activités, l'inscription et la désinscription, et la liste des inscrits.

Non réalisé (priorité moyenne ou faible) : mot de passe oublié par e-mail, messagerie interne, forum, multilingue, accessibilité avancée, vrai paiement. La liste des activités n'a qu'une recherche par mot-clé (titre, description ou ville), sans filtres séparés ni pagination.

## Lancer le site avec XAMPP

1. Copier le dossier `joinly-simple` dans le répertoire web de XAMPP :
   - Windows : `C:\xampp\htdocs\joinly-simple`
   - macOS : `/Applications/XAMPP/htdocs/joinly-simple`
   - Linux : `/opt/lampp/htdocs/joinly-simple`
2. Ouvrir XAMPP et démarrer **Apache** et **MySQL**.
3. Ouvrir phpMyAdmin : [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
4. Cliquer sur « Importer », choisir `sql/schema.sql` dans ce dossier, puis exécuter.  
   Ce fichier crée la base `joinly_simple`, les tables, les clés étrangères et les données de démonstration.  
   Si la base existe déjà, exécuter aussi `sql/migrations/002_centres_interet.sql`. Les comptes déjà créés ne revoient pas l'étape.
5. Ouvrir dans le navigateur : [http://localhost/joinly-simple/](http://localhost/joinly-simple/)

Si la page indique que la connexion à la base a échoué, vérifier qu'Apache et MySQL sont démarrés, ou adapter `config.php` à votre XAMPP (par défaut : `localhost`, utilisateur `root`, mot de passe vide, base `joinly_simple`).

## Comptes de démonstration

Mot de passe pour tous : `demo123` (pour la démo uniquement).

| E-mail | Rôle | Remarque |
|---|---|---|
| `alice@demo.fr` | Participant (membre) | Inscrite à plusieurs activités |
| `bob@demo.fr` | Organisateur | Activités à Paris et Marseille |
| `asso@demo.fr` | Organisateur (association) | Activités à Lyon et Fontainebleau |
| `admin@demo.fr` | Administrateur | Accès à l'administration et au tableau de bord |

## Fonctionnalités

- Accueil avec présentation et les 3 prochaines activités
- Liste des activités avec recherche par mot-clé sur le titre, la description ou la ville (formulaire GET)
- Détail d'une activité : lieu, date, places restantes
- Inscription, connexion, déconnexion
- Modification du profil (nom, e-mail, type de profil, changement de mot de passe facultatif)
- Choix des centres d'intérêt à la première connexion (catégories d'activités), modifiable depuis Mon compte
- Suggestions « Recommandé pour vous » sur l'accueil et la liste des activités, d'après ces centres d'intérêt
- Inscription et désinscription à une activité (places calculées par sous-requête)
- Espace organisateur : créer ou modifier une activité, voir les inscrits, supprimer ses activités
- Administration : utilisateurs et droits, désactiver ou réactiver un compte, FAQ, CGU et mentions légales, messages de contact, liste des activités, tableau de bord (statistiques et graphiques)
- FAQ, contact, CGU, mentions légales (accessibles depuis le pied de page)

## Volontairement absent par rapport au JoinLy complet

- Paiement Stripe, remboursements, réservation de places
- E-mails (codes de confirmation, rappels, billets avec QR code)
- Connexion Google
- Classements
- Favoris, abonnement aux organisateurs
- Avis et commentaires
- Carte (Leaflet / coordonnées GPS)
- Codes de billet, contrôle par QR code
- Assistant de discussion DeepSeek, MCP
- Envoi d'avatar, de couverture ou d'affiche
- Politique d'annulation, notifications
- Export CSV, journal d'audit, connexion en tant qu'un autre utilisateur, historique des pages légales
- E-mail de réinitialisation du mot de passe, limitation de débit
- Tri par popularité, prix ou note

## Fichiers

```text
joinly-simple/
├── index.php                 Accueil
├── activites.php             Liste et recherche des activités
├── activite.php              Détail d'une activité
├── inscription.php           Formulaire d'inscription
├── traitement_inscription.php
├── connexion.php             Formulaire de connexion
├── traitement_connexion.php
├── deconnexion.php
├── compte.php                Mon compte et modification du profil
├── traitement_profil.php
├── traitement_inscription_activite.php   Inscription ou désinscription
├── organisateur.php          Espace organisateur (avec la liste des inscrits)
├── creer_activite.php        Créer ou modifier une activité
├── traitement_creer_activite.php
├── traitement_supprimer_activite.php
├── admin.php                 Administration
├── dashboard.php             Tableau de bord admin (statistiques et graphiques)
├── traitement_admin.php
├── faq.php
├── contact.php
├── traitement_contact.php
├── cgu.php
├── mentions.php
├── config.php                Connexion à la base et fonctions communes
├── css/style.css             Feuille de style externe
├── js/dashboard.js           Graphiques Chart.js du tableau de bord
├── img/                      Logo
├── sql/schema.sql            Création de la base, des tables et des données de démo
└── README.md
```

Tous les formulaires utilisent `method="post"` (sauf la recherche, en GET). Les fichiers `traitement_*.php` vérifient les champs avec `isset`, le test de chaîne vide et `trim`, puis accèdent à la base avec `prepare` et `bind_param` de `mysqli` (les requêtes sans saisie utilisateur passent par `query`). L'affichage utilise `htmlspecialchars`. Le JavaScript du tableau de bord admin dessine les graphiques Chart.js. La page des centres d'intérêt utilise un court script pour garder « Suivant » inactif tant qu'aucun choix n'est coché ; sans JavaScript, le formulaire part quand même en POST et le serveur refuse une sélection vide. Les cartes et les tableaux du tableau de bord restent lisibles si JavaScript est désactivé.

## Ce qui dépasse le programme du cours

Les points suivants n'ont **pas encore** été vus en PHP Partie 1 / Atelier, mais la connexion et le partage de la base entre les pages en ont besoin. On peut les expliquer à la soutenance :

1. **`require "config.php"`**  
   `include` / `require` ne sont pas vus en Partie 1. Pour ne pas recopier la connexion à la base dans chaque fichier, chaque page inclut `config.php` avec cette ligne.
2. **`session_start()` et `$_SESSION`**  
   Les cookies et sessions sont au programme de PHP Partie 2 (le 4 décembre 2026). On garde la version la plus simple : après la connexion, l'identifiant, le nom et le rôle sont mis dans `$_SESSION`, et la déconnexion fait `unset` puis `session_destroy()`. Pas de redirection avec `header("Location: ...")` : la page de traitement affiche le résultat avec un lien de retour, comme dans l'Atelier.
3. **Hachage des mots de passe**
   L’inscription et la modification enregistrent le résultat de `password_hash`. À la connexion, `password_verify` compare le mot de passe saisi au hachage. Les anciens mots de passe en clair qui respectent la limite de bcrypt (72 octets) sont remplacés par un hachage après une connexion réussie.
4. **`get_result()` / `fetch_assoc()`**  
   L'Atelier ne montre que l'**insertion** préparée. Pour lister les activités ou les utilisateurs, on lit le résultat d'un `SELECT` avec `get_result` et `fetch_assoc` de mysqli (disponibles par défaut dans XAMPP). Les boucles utilisent `while`, pas `foreach`.
5. **JavaScript, `json_encode` et Chart.js (tableau de bord uniquement)**  
   Le cours se concentre sur HTML, CSS et PHP. Sur `dashboard.php` seulement, on charge Chart.js 4.4.1 depuis un CDN pour dessiner un diagramme en anneau (utilisateurs par rôle), un histogramme (inscriptions par mois) et un diagramme à barres horizontales (activités par ville). PHP prépare les tableaux, `json_encode` les convertit en données JavaScript, puis `js/dashboard.js` appelle `new Chart(...)`. Pas d'AJAX : les chiffres sont déjà dans la page. Sans JavaScript, les cartes et les tableaux restent lisibles.

Le reste suit le programme : HTML sémantique, CSS externe (variables, Flex, Grid, `@media`, `transition`, `:focus-visible`), PHP procédural, requêtes préparées mysqli, clés étrangères InnoDB, JOIN, sous-requêtes, `GROUP BY`, `LIMIT 3` sur l'accueil.
