# BeloPerf

## Lancer le projet en local

Utilise **PHP 8.4.1 ou plus récent**, Composer et la CLI Symfony. Active les extensions `pdo_mysql`, `intl`, `dom`, `xml` et `xmlwriter`. Les tests utilisent aussi `pdo_sqlite`. Vérifie ton installation avec `php -v` et, après `composer install`, `composer check-platform-reqs`.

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

La commande `doctrine:fixtures:load --append` ajoute les données de démonstration ; la relancer sur une base déjà remplie peut provoquer des doublons. Les migrations peuvent être relancées : Doctrine applique uniquement celles qui manquent.

## Connexion à l’administration

Ouvre [la connexion admin](http://127.0.0.1:8000/admin/connexion). Le compte créé sur un ordinateur n’est pas copié par Git : il se trouve dans sa base de données.

Sur une nouvelle installation, crée le compte dans phpMyAdmin après les migrations :

1. Exécute `php bin/console security:hash-password` et saisis le mot de passe choisi. Symfony produit un hachage.
2. Dans la table `admin`, ajoute une ligne avec `username` = `admin`, une adresse dans `email`, `roles` = `["ROLE_ADMIN"]` et le hachage dans `password`. Laisse `id` se remplir automatiquement.
3. Connecte-toi avec l’identifiant et le mot de passe choisis. Le mot de passe en clair ne doit pas être placé dans la table.

## Vérifier le projet

Depuis la racine du projet :

```bash
php bin/console lint:twig templates
php bin/console lint:yaml config
php bin/console lint:container
php bin/console doctrine:schema:validate
php bin/phpunit
```

Les tests HTTP créent une base SQLite en mémoire grâce à `phpunit.dist.xml`. Ils ne vident pas la base MySQL utilisée par le site.

## MAMP ou autres réglages MySQL

Le `.env` utilise les réglages courants de XAMPP en local (port `3306`, utilisateur `root` sans mot de passe). Si ton port ou tes identifiants diffèrent, définis `DATABASE_URL` dans `.env.local`, à la racine du projet. Ce fichier reste sur ta machine.

Exemple pour MAMP sur le port `8889` avec ses identifiants locaux par défaut :

```dotenv
DATABASE_URL="mysql://root:root@127.0.0.1:8889/beloperf?charset=utf8mb4"
```

Si la page ne répond pas, `symfony server:log` affiche l’erreur à vérifier.
