# CrowdFund — plateforme de financement participatif (Symfony 7.4)

Des équipes proposent des projets, un jury les évalue, des donneurs les financent
par **crédit** ou **don gratuit**, et les équipes remboursent les crédits.

## Démarrer (Windows)

**Une seule fois** : copier le fichier `.env` du dossier parent dans ce dossier.
Démarrer MySQL dans XAMPP, double-cliquer sur `demarrer.bat`, puis ouvrir http://localhost:8000.
Il faut PHP 8.2 ou plus avec l'extension `pdo_mysql` activée dans `php.ini`.

Au premier lancement, `demarrer.bat` crée la base MySQL `crowdfunding` et y importe `crowdfunding.sql` (utilisateur `root` sans mot de passe).

## Démarrer (ligne de commande)

    composer install
    php bin/console doctrine:migrations:migrate -n
    php bin/console app:seed
    php -S localhost:8000 -t public

## Photos

Le site utilise de vraies photos (licence [Unsplash](https://unsplash.com/license) : usage libre, sans attribution obligatoire).
La liste est dans `src/Service/Photos.php` ; les crédits sont dans `public/img/photos/LISEZMOI.txt`.

- Avec internet, les photos sont chargées depuis `images.unsplash.com`.
- `php bin/console app:photos` les copie dans `public/img/photos/` pour une démonstration **sans internet**
  (`demarrer.bat` le fait au premier lancement). La copie locale est alors utilisée en priorité.
- Sans internet et sans copie locale, les anciennes illustrations s'affichent automatiquement à la place.
- Une photo envoyée par une équipe (formulaire du projet) reste prioritaire sur la photo par défaut.

## Comptes de démonstration

Chaque compte a son propre mot de passe aléatoire, écrit dans `comptes-demo.txt`
(créé au premier lancement, jamais envoyé sur Git).

| Rôle | Adresse |
| --- | --- |
| Administrateur | admin@crowdfund.local |
| Jury | jury@crowdfund.local |
| Développeur | dev@crowdfund.local |
| Donneur | donneur@crowdfund.local |

Nouveaux mots de passe : `php bin/console app:mots-de-passe` (les autres données sont gardées).

Repartir de zéro : supprimer la base `crowdfunding` dans phpMyAdmin puis relancer `demarrer.bat` (les données de `crowdfunding.sql` sont réimportées).

## Sécurité

- API avec jeton JWT, révocation des jetons et fermeture des sessions : voir `docs/Securite.md`.
- Mots de passe : 12 caractères minimum, majuscule, minuscule, chiffre et symbole ; mots courants et nom refusés.
- Connexion bloquée 15 minutes après 5 échecs sur un compte.
- Mots de passe hachés, protection CSRF, contrôle d'accès par rôle et par projet, en-têtes HTTP de protection.

## Documents (`docs/`)

- `Cahier_des_charges.pdf` et `.docx`
- `diagrammes/` : classes (identique au professeur, et détaillé), cas d'utilisation, 6 séquences
- `captures/` : écrans de l'application

## Tests

    php bin/phpunit

28 tests de cas d'utilisation et de sécurité, sur une base séparée (`var/test.db`).

## Interprétations à confirmer avec le professeur

- **Règlement** : remboursement, par l'équipe du projet, d'un crédit déjà payé (en une ou plusieurs fois).
- **approuver** : un membre de l'équipe jury approuve ou refuse le projet.
- Les attributs ajoutés au diagramme sont listés dans le cahier des charges.
