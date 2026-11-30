# BeloPerf

## Lancer le projet en local

Utilise **PHP 8.4.1 ou plus récent** avec l’extension `pdo_mysql`, Composer et la CLI Symfony. Vérifie la version utilisée par ton terminal avec `php -v`.

1. Démarre **MySQL** (MariaDB) dans XAMPP. Démarre aussi **Apache** pour ouvrir phpMyAdmin depuis le panneau XAMPP.
2. Dans phpMyAdmin, crée une base vide nommée `beloperf`, en `utf8mb4`.
3. Depuis la racine du projet, lance les commandes suivantes :

   ```bash
   composer install
   php bin/console doctrine:migrations:migrate
   php bin/console doctrine:fixtures:load --append
   symfony serve -d
   ```

Charge les fixtures une seule fois sur ta base neuve, puis ouvre [l’adresse locale](http://127.0.0.1:8000/) ou celle affichée par Symfony.

## MAMP ou autres réglages MySQL

Le `.env` utilise les réglages courants de XAMPP en local (port `3306`, utilisateur `root` sans mot de passe). Si ton port ou tes identifiants diffèrent, définis `DATABASE_URL` dans `.env.local`, à la racine du projet. Ce fichier reste sur ta machine.

Exemple pour MAMP sur le port `8889` avec ses identifiants locaux par défaut :

```dotenv
DATABASE_URL="mysql://root:root@127.0.0.1:8889/beloperf?charset=utf8mb4"
```

Si la page ne répond pas, `symfony server:log` affiche l’erreur à vérifier.
