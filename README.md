# Touche pas au klaxon

Application web de covoiturage entre les salariés de différentes agences.

- Les visiteurs peuvent consulter les trajets à venir qui ont encore des places.
- Les salariés connectés peuvent consulter les détails des trajets et gérer leurs propres trajets.
- Les administrateurs peuvent consulter la liste des utilisateurs, gérer les agences et supprimer des trajets.

## Technologies

PHP avec PDO, MySQL, Bootstrap et Sass. Le projet utilise PHPStan pour l’analyse statique et PHPUnit pour les tests d’intégration.

## Installation

Il faut disposer de PHP avec l’extension `pdo_mysql`, d’un serveur MySQL démarré et du client `mysql`. Exécuter les commandes depuis la racine du projet, dans un terminal Bash.

### Préparer la base MySQL

Importer le schéma puis les données de démonstration dans une instance MySQL dédiée au projet. Saisir le mot de passe MySQL à chaque demande.

```bash
mysql -u root -p < sql/01_creation.sql
mysql -u root -p < sql/02_donnees.sql
```

### Lancer l’application

```bash
read -rsp 'Mot de passe MySQL root : ' KLAXON_DB_PASSWORD
printf '\n'
export KLAXON_DB_PASSWORD
php -S 127.0.0.1:8001 -t public
```

Ouvrir [http://127.0.0.1:8001/](http://127.0.0.1:8001/). Le CSS compilé est fourni dans `public/css/app.css`.

### Comptes de démonstration

| Rôle | Adresse e-mail | Mot de passe de démonstration |
| --- | --- | --- |
| Salarié | `employe@example.test` | `rasmuslerdorf` |
| Administrateur | `admin@example.test` | `rasmuslerdorf` |

## Vérifications

Installer les dépendances de développement avec `composer install`, puis lancer l’analyse statique.

```bash
vendor/bin/phpstan analyse --level=1 src public
```

Les tests d’intégration utilisent une base MySQL de test initialisée avec les deux scripts SQL. Ils vérifient la création, la modification et la suppression d’une agence et d’un trajet.

Dans le terminal qui lance le serveur de test, configurer `KLAXON_DB_PASSWORD` avec le mot de passe de l’instance MySQL de test, puis démarrer le serveur sur le port attendu par les tests.

```bash
php -S 127.0.0.1:8002 -t public
```

Dans un deuxième terminal, configurer la même variable d’environnement, puis lancer PHPUnit.

```bash
vendor/bin/phpunit --do-not-cache-result tests/AgenceTest.php
```

Dernier résultat vérifié dans Codespaces avec Docker et MySQL : **2 tests réussis, 43 assertions**.# touche-pas-au-klaxon