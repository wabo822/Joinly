# Déploiement de joinly.wangjiahan.com

Une fois la pull request fusionnée dans `main`, le minuteur `joinly-simple-deploy.timer` détecte le nouveau commit. Le service vérifie la syntaxe PHP, publie la version et contrôle l’accueil, la liste des activités et le forum sur le domaine public. En cas d’échec HTTP, il réactive la version précédente.

Le script installé dans `/usr/local/sbin/deploy-joinly-simple` s’exécute sous le compte non interactif `joinly-deploy`. Nginx sert `/var/www/joinly-simple-deploy/current`. Le vhost transmet `JOINLY_DATABASE_CONFIG=/etc/joinly-simple/database.php` à PHP-FPM. Ce fichier est géré sur le serveur et accessible par PHP-FPM. Les migrations MariaDB restent manuelles.

Pour consulter le journal sur le serveur :

```bash
sudo journalctl -u joinly-simple-deploy.service -n 30
```

### Vérification des adresses e-mail

Avant d’activer la version, appliquer `sql/migrations/001_verification_email.sql` à la base existante. Les comptes existants conservent leur accès. Pour une base neuve, utiliser `sql/schema.sql`.

Installer les dépendances verrouillées de `.deploy/mailer/` avec Composer (`install --no-dev`) dans `/opt/joinly-simple-mail/`, en dehors du site. Fournir `/etc/joinly-simple/mail.json` lisible par PHP-FPM, accessible uniquement à root et au groupe du processus PHP. Les clés sont `SMTP_HOST`, `SMTP_PORT` (STARTTLS), `SMTP_USER`, `SMTP_PASSWORD`, `MAIL_FROM` et `CODE_KEY` (clé aléatoire dédiée, 32 octets minimum). `JOINLY_MAIL_CONFIG` permet d’utiliser un autre fichier pour les tests.

### Centres d’intérêt

Avant d’activer la version, appliquer aussi `sql/migrations/002_centres_interet.sql`. Les comptes déjà présents ne repassent pas par l’étape. Une base neuve créée avec `sql/schema.sql` contient déjà la colonne et la table.

### Inscriptions de groupe et forum

Avant la fusion dans `main`, sauvegarder la base existante et appliquer une fois `sql/migrations/003_groupes_forum.sql` après 001 et 002. Le déploiement automatique n’exécute pas de SQL. La migration ajoute `inscription.nb_participants` avec une valeur initiale de 1 et les tables `forum_sujet` et `forum_reponse`. Elle attribue le rôle organisateur aux associations ayant le rôle membre et actualise trois réponses standard de la FAQ si elles sont encore intactes. Ne jamais réimporter les données de démonstration dans une base existante.

Vérifier après publication que la liste des activités et le forum s’ouvrent. Tester la réservation de plusieurs places, le décompte côté organisateur et l’annulation sur une activité de test.
