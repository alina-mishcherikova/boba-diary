# Bubble Tea Journal

A Symfony web application for browsing bubble tea stores and drinks, and keeping a personal drink diary.

The catalog is maintained collaboratively. Any signed-in user (`ROLE_USER`) can add an existing drink to a store's menu through `/explore/stores/{id}/menu` and enter the price they observed in that store's configured currency. This contribution is open to all signed-in users because prices and menus can change over time.

Each drink can appear only once on a store's menu. Adding a contribution does not overwrite the price of an existing menu item. Users can report incorrect or outdated prices and other catalog information through the reporting system for administrator review.

The personal diary stores ratings, drink preferences, photos, and separate tasting headlines and descriptions. Opening a drink from a store's menu carries that menu selection into the tasting form. The profile displays added drinks in pages of five.

Administrators with `ROLE_ADMIN` review reports in `/admin`. Approving a report deactivates the reported drink or store, which removes it from the public catalog, search suggestions and the diary form. Rejecting a report changes nothing. Reported drinks are also hidden from their reporter's catalog and search suggestions.

## Requirements

- Docker with Docker Compose v2

The development stack includes PHP, MySQL, phpMyAdmin, and a Node.js service that builds the frontend assets.

## Run locally

1. Clone the repository and open its directory.
2. Build and start the development stack:

   ```bash
   docker compose up --build --wait
   ```

   The assets service builds Encore before PHP starts. On first startup, the PHP container installs its dependencies, waits for MySQL, runs the Doctrine migrations, and loads the demo data into the empty database (see [Demo accounts](#demo-accounts)).

3. Open the application at [https://localhost](https://localhost). Your browser may ask you to accept the local development TLS certificate.

   phpMyAdmin is available at [http://localhost:8080](http://localhost:8080). Use `database` as the server and the `MYSQL_USER` and `MYSQL_PASSWORD` values from `.env` to sign in.

The committed `.env.dev` provides a shared development `APP_SECRET`. To use your own key, follow the configuration instructions below.

To stop the stack, run:

```bash
docker compose down
```

To stop it and delete the local database volume as well, run `docker compose down --volumes`. This permanently removes the database data stored by this development stack.

## Demo accounts

On the first start of an empty development database, the PHP container loads demo data from `src/DataFixtures/AppFixtures.php`:

- 3 currencies (EUR, USD, GBP)
- 3 stores with menus and prices: Pearl Corner (Bordeaux), Tapioca Lab (Toulouse), Moon Tea House (Lyon)
- 4 drinks with photos
- diary entries spread over several months
- 1 pending report waiting for review

All accounts use the password `BobaDemo123!`:

| Email | Role | What to try |
| --- | --- | --- |
| `user@boba.test` | `ROLE_USER` | Browse `/explore`, read the diary at `/diary`, log a tasting, report a drink or a store |
| `owner@boba.test` | `ROLE_OWNER` | Manage Pearl Corner and Tapioca Lab under `/my-locations`: edit a store, add drinks and prices to its menu |
| `admin@boba.test` | `ROLE_ADMIN` | Open `/admin`, manage the catalog and users, review the pending report |

These credentials are public development defaults. The fixtures bundle is installed only in the `dev` and `test` environments, so production never loads them.

The demo data is loaded only when the `user` table is empty, so restarting the stack keeps your data. To reset the database to the demo state, run:

```bash
docker compose exec php php bin/console doctrine:fixtures:load --no-interaction
```

This command deletes all existing data before loading the demo data. To start from a fresh database instead, run `docker compose down --volumes` and start the stack again.

## Frontend development

After changing files in `assets/`, rebuild the frontend in Docker:

```bash
docker compose run --rm assets
```

For automatic rebuilding while editing, run this in a separate terminal after starting the stack:

```bash
docker compose run --rm assets npm run watch
```

## Configuration

The committed `.env` file contains development defaults for Docker and MySQL. `DATABASE_URL` reads its password from `MYSQL_PASSWORD`. MySQL uses these credentials to initialize a new database volume. Changing the environment file later does not change the password of an existing MySQL user.

Keep `APP_SECRET=` empty in the committed `.env`. Symfony loads the shared development key from `.env.dev`. To override it privately, generate a key using Docker:

```bash
docker run --rm php:8.5-cli php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Save the output in `.env.dev.local` in the project root:

```dotenv
APP_SECRET=paste-the-generated-value-here
```

Git ignores `.env.dev.local`, and Symfony loads it automatically in development. Reuse the key between restarts. If PHP is installed locally, generate it with:

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

For private Docker Compose overrides, such as database credentials or published ports, put them in the Git-ignored `.env.local` and load both files explicitly:

```bash
docker compose --env-file .env --env-file .env.local up --build --wait
```

For production, supply a private `APP_SECRET`, database credentials, and Mercure keys through the deployment environment or a secret manager. The committed development credentials and key are public defaults.

## API

Boba Diary API documentation is available at [https://localhost/api/docs](https://localhost/api/docs). Reading API resources with `GET` or `HEAD` is public. Other methods require authentication and the resource's permissions.

Currency writes require `ROLE_ADMIN`. Store and menu writes use owner permissions, while bubble tea updates and deletion require the drink's author. The community contribution form under `/explore/stores/{id}/menu` is available to any signed-in user.

## Development commands

Open a terminal in the PHP container:

```bash
docker compose exec php bash
```

Inspect and apply Doctrine migrations:

```bash
docker compose exec php php bin/console doctrine:migrations:status
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
```

The schema is managed through migrations. A database dump is excluded from Git.

Run the functional tests and static analysis:

```bash
docker compose exec php php bin/phpunit
docker compose exec php vendor/bin/phpstan analyse
```

Tests use temporary SQLite databases and the settings in `.env.test`. The PHP runtime used for tests must have `pdo_sqlite` enabled. PHPStan runs at level 7 with Doctrine and Symfony extensions.

Preview Rector changes, review the diff, then apply them:

```bash
docker compose exec php vendor/bin/rector --dry-run
docker compose exec php vendor/bin/rector
```

Rector targets the PHP version in `composer.json` and installed Symfony packages, with dead code, code quality, and type declaration rules. Run the tests and PHPStan after applying refactorings.
