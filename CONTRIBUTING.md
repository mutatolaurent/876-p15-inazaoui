# Guide de contribution — Ina Zaoui

Bienvenue ! Ce document définit les conventions, le workflow de travail et les standards de qualité à suivre pour contribuer au projet **Ina Zaoui** (Symfony 7.4). Il s'adresse à tout développeur ou repreneur souhaitant corriger un bug, ajouter une fonctionnalité ou maintenir la base de code.

---

## Sommaire

- [1. Conventions de nommage (Branches & Commits)](#1-conventions-de-nommage-branches--commits)
- [2. Procédure de contribution (Workflow)](#2-procédure-de-contribution-workflow)
- [3. Bonnes pratiques & qualité de code](#3-bonnes-pratiques--qualité-de-code)
- [4. Politique de validation d'une contribution](#4-politique-de-validation-dune-contribution)

---

## 1. Conventions de nommage (Branches & Commits)

### Branches

La branche principale du dépôt est **`main`**. Elle reçoit les évolutions validées via des Pull Requests.

Toute modification doit être développée dans une branche dédiée créée depuis `main`, en suivant le format `<type>/<description-courte-en-kebab-case>` :

| Préfixe      | Usage                                           | Exemples issus du dépôt                                       |
| :----------- | :---------------------------------------------- | :------------------------------------------------------------ |
| `feat/`      | Nouvelle fonctionnalité                         | `feat/guests-management`, `feat/extend-front-and-back-navbar` |
| `fix/`       | Correction de bug                               | `fix/bugs-original-version`                                   |
| `chore/`     | Maintenance, CI, performance, dépendances       | `chore/Pipeline-CI`, `chore/performance-optimisation`         |
| `docs/`      | Documentation (`README.md`, commentaires, etc.) | `docs/documentation-du-projet`                                |
| `test/`      | Ajout ou adaptation de tests                    | `test/implementer-des-tests`                                  |
| `migration/` | Montée de version technique                     | `migration/sf54-to-sf74`                                      |

> **Note sur l'historique :** Quelques branches plus anciennes utilisent une majuscule (ex. `Test/Implementer-des-tests` ou `chore/Pipeline-CI`). Pour les nouvelles branches, privilégiez systématiquement les minuscules et le `kebab-case`.

### Commits

Le projet suit le format **Conventional Commits**, principalement rédigé **en français** :

```text
<type>(<portée>): <description concise>
```

- **Types utilisés dans l'historique :** `feat`, `fix`, `chore`, `test`, `docs`.
- **Portées courantes :** `admin-guests`, `nav`, `upload`, `auth`, `unit`, `func-test`, `fixture`, `perf`, `Pipeline-CI`, `README`, `src`, `tests`.
- **Description :** Claire, concise, rédigée en français (sauf terme technique consacré) et centrée sur l'action réalisée.

**Exemples inspirés de l'historique réel du dépôt :**

```text
feat(admin-guests): Ajout des actions de révocation et suppression des invités
fix(upload): Correction pagination page Media et validation formulaire ajout media
test(func-test): Ajout de tests fonctionnels sur les routes du back-office Admin
chore(perf): Limitation du nombre de requêtes sur la page invité
docs(README): Ajout V1 du fichier README.md
```

> **Note sur l'historique :** L'historique Git présente quelques variations typographiques (ex. `Feat(...)`, `Fix(...)`, ou espace avant les deux-points `type(portée) : ...`). Pour homogénéiser les prochains commits, utilisez le préfixe et la portée en **minuscules** sans espace avant `:` (`type(portée): ...`).

---

## 2. Procédure de contribution (Workflow)

1. **Mettre à jour la branche de référence `main`**

    ```bash
    git checkout main
    git pull origin main
    ```

2. **Créer une branche dédiée**

    ```bash
    git checkout -b feat/ma-fonctionnalite
    ```

3. **Développer et respecter le formatage**
    - Respectez les règles de `.editorconfig` : encodage `UTF-8`, fins de ligne `LF`, indentation de **4 espaces** (2 espaces pour `compose.yaml`), saut de ligne final.
    - Effectuez des commits atomiques (un commit par changement logique).

4. **Exécuter les contrôles locaux avant de pousser**
    - Vérifiez le style avec PHP CS Fixer.
    - Lancez l'analyse statique PHPStan.
    - Exécutez la suite de tests PHPUnit.

5. **Pousser la branche et ouvrir une Pull Request vers `main`**

    ```bash
    git push -u origin feat/ma-fonctionnalite
    ```

    Dans la description de la Pull Request, précisez systématiquement :
    - **Contexte / Problème :** Pourquoi ce changement est nécessaire.
    - **Changements effectués :** Résumé des modifications apportées (`src/`, `templates/`, `migrations/`, etc.).
    - **Impacts éventuels :** Migrations Doctrine à jouer, nouvelles variables d'environnement, changement de comportement Front/Admin.
    - **Tests :** Tests unitaires/fonctionnels ajoutés ou mis à jour et résultat de l'exécution locale.

---

## 3. Bonnes pratiques & qualité de code

### Outils d'analyse, de style et linters

Toutes les commandes suivantes sont celles exécutées localement et dans la CI :

- **PHP CS Fixer** (règles `@Symfony` et `@Symfony:risky` définies dans `.php-cs-fixer.dist.php`) :

    ```bash
    # Installation initiale de l'outil isolé dans tools/php-cs-fixer
    composer install --working-dir=tools/php-cs-fixer --no-interaction --prefer-dist

    # Vérification sans modifier les fichiers (mode CI)
    php tools/php-cs-fixer/vendor/bin/php-cs-fixer fix --dry-run --diff --allow-risky=yes

    # Correction automatique
    php tools/php-cs-fixer/vendor/bin/php-cs-fixer fix --allow-risky=yes
    ```

- **PHPStan** (niveau **6** avec extensions Symfony et Doctrine dans `phpstan.dist.neon`, analysant `config/`, `public/`, `src/` et `tests/`) :

    ```bash
    php bin/console cache:warmup --env=dev
    vendor/bin/phpstan analyse -c phpstan.dist.neon
    ```

- **Linters Symfony :**

    ```bash
    php bin/console lint:twig templates/
    php bin/console lint:yaml config/
    php bin/console lint:container
    ```

### Tests (PHPUnit)

La configuration de test se trouve dans `phpunit.xml.dist` et `.env.test`. En environnement `test`, Doctrine ajoute automatiquement le suffixe `_test` au nom de la base de données (`config/packages/doctrine.yaml`).

1. **Préparer / réinitialiser la base de données de test :**

    ```bash
    php bin/console cache:clear --env=test
    php bin/console doctrine:database:create --if-not-exists --env=test
    php bin/console doctrine:migrations:migrate --no-interaction --env=test
    php bin/console doctrine:fixtures:load --no-interaction --env=test
    ```

2. **Lancer la suite de tests :**

    ```bash
    vendor/bin/phpunit
    ```

3. **Organisation des tests à respecter :**
    - `tests/Unit/` : tests unitaires isolés (entités `User`, `Album`, `Media`, logique unitaire de contrôleur).
    - `tests/Functional/` : tests fonctionnels `WebTestCase` couvrant les parcours publics (`Front/`), l'authentification (`Auth/`) et le back-office (`Admin/`).
    - Toute nouvelle fonctionnalité ou correction de bug doit être accompagnée d'un test unitaire et/ou fonctionnel pertinent (en particulier pour les cas limites : pagination hors bornes, accès non autorisé, révocation, jetons CSRF invalides, upload invalide).

### Règles d'architecture et sécurité

- **Respect de l'architecture `src/` :**
    - `Controller/` : séparation stricte entre le public (`HomeController`) et l'administration (`Controller/Admin/`). Les contrôleurs restent fins et s'appuient sur les formulaires (`Form/`), les repositories (`Repository/`) et les DTOs (`Dto/`).
    - `Repository/` & `Dto/` : privilégiez les requêtes DQL dédiées et les projections DTO (ex. `GuestSummary`) pour éviter les requêtes N+1 et le chargement inutile d'entités.
    - `EventListener/` : les traitements transverses restent découplés des contrôleurs (`MediaRemoveListener` pour la suppression des fichiers sur disque via `Events::preRemove`, `ExceptionListener` pour le rendu des erreurs hors mode debug).
    - `Entity/` : maintenez les annotations de typage PHPStan (génériques Doctrine `Collection<int, Media>`, `list<string>`) et les contraintes d'intégrité (`cascade`, `orphanRemoval`).
- **Sécurité :**
    - Protégez les contrôleurs et routes d'administration via `config/packages/security.yaml` et l'attribut `#[IsGranted('ROLE_ADMIN')]` ou `#[IsGranted('ROLE_USER')]`.
    - Protégez toute action modifiant ou supprimant des données (`POST`) avec un jeton CSRF explicite (`$this->isCsrfTokenValid(...)`).
    - Validez systématiquement les entrées utilisateur dans les classes `Form/` (ex. contraintes `Image` avec `detectCorrupted: true`, taille max `%app.media.max_size%`, types MIME `%app.media.mime_types%`) et les paramètres de requête avec `#[MapQueryParameter]`.
    - Conservez la vérification de révocation via `App\Security\UserChecker` et ne stockez jamais de mot de passe en clair en session (`User::__serialize()`).
- **Variables d'environnement & données sensibles :**
    - Ne commitez jamais `.env.local`, `.env.test.local`, de mots de passe ou de clés secrètes (`APP_SECRET`, `DATABASE_URL`).
    - Documentez toute nouvelle variable d'environnement dans `.env` (avec une valeur par défaut sûre) et dans `README.md`.

---

## 4. Politique de validation d'une contribution

Une Pull Request ciblant `main` ne peut être fusionnée que si l'ensemble des critères suivants est satisfait :

1. **Pipeline CI au vert (`.github/workflows/ci.yml`) :**
    - Préparation de l'environnement de test et exécution des migrations + fixtures sans erreur.
    - Zéro écart détecté par **PHP CS Fixer** (`--dry-run --diff --allow-risky=yes`).
    - Zéro erreur remontée par **PHPStan** (niveau 6).
    - **100 % des tests PHPUnit** passent avec succès sur PHP 8.5 et MySQL 8.
2. **Périmètre maîtrisé :** la PR répond à un objectif clair, sans modifications hors sujet ni code mort commenté.
3. **Revue de code :** le code est lisible, typé, commenté sur les points non triviaux (PHPDoc conforme aux classes existantes) et accompagné des tests et migrations Doctrine nécessaires.
