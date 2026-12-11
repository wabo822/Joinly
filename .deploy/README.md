# Déploiement d’isep2.wangjiahan.com

Une fois la pull request fusionnée dans `main`, le minuteur `joinly-simple-deploy.timer` détecte le nouveau commit. Le service vérifie la syntaxe PHP, publie la version et contrôle l’accueil et la liste des activités. En cas d’échec HTTP, il réactive la version précédente.

Le script installé dans `/usr/local/sbin/deploy-joinly-simple` s’exécute sous le compte non interactif `joinly-deploy`. Nginx sert `/var/www/joinly-simple-deploy/current`. Le vhost transmet `JOINLY_DATABASE_CONFIG=/etc/joinly-simple/database.php` à PHP-FPM. Ce fichier est géré sur le serveur et accessible par PHP-FPM. Les migrations MariaDB restent manuelles.

Pour consulter le journal sur le serveur :

```bash
sudo journalctl -u joinly-simple-deploy.service -n 30
```
