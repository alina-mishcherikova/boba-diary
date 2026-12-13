# Bubble Tea Journal

A Symfony web application for browsing bubble tea stores and drinks, and keeping a personal drink diary.

The catalog is maintained collaboratively. Any signed-in user (`ROLE_USER`) can add an existing drink to a store's menu through `/explore/stores/{id}/menu` and enter the price they observed in that store's configured currency. This contribution is open to all signed-in users because prices and menus can change over time.

Each drink can appear only once on a store's menu. Adding a contribution does not overwrite the price of an existing menu item. Users can report incorrect or outdated prices and other catalog information through the reporting system for administrator review.

## Requirements

- Docker with Docker Compose v2

The development stack includes PHP, MySQL, phpMyAdmin, and a Node.js service that builds the frontend assets.

## Run locally

1. Clone the repository and open its directory.
2. Generate an application secret using Docker:

   ```bash
   docker run --rm php:8.5-cli php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
   ```

   Create `.env.dev.local` in the project root and paste the generated value:

   ```dotenv
   APP_SECRET=paste-the-generated-value-here
   ```

   Keep this file private. Git ignores it, and Symfony reads it automatically in development.

3. Build and start the development stack:

   ```bash
   docker compose up --build --wait
   ```

   The assets service builds Encore before PHP starts. On first startup, the PHP container installs its dependencies, waits for MySQL, and runs the Doctrine migrations.

4. Open the application at [https://localhost](https://localhost). Your browser may ask you to accept the local development TLS certificate.

   phpMyAdmin is available at [http://localhost:8080](http://localhost:8080). Use `database` as the server, `app` as the username, and `toto` as the password.

To stop the stack, run:

```bash
docker compose down
```

To stop it and delete the local database volume as well, run `docker compose down --volumes`. This permanently removes the database data stored by this development stack.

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

The committed `.env` file contains development defaults for Docker and MySQL. Keep machine-specific overrides in `.env.local`; do not commit that file. Change the sample credentials before using this setup outside local development.

Keep `APP_SECRET=` empty in the committed `.env`. Each developer generates a private key and stores it in `.env.dev.local` as described above. Reuse that key between container restarts.

If PHP is installed locally, you can also generate the key with:

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

For production, supply `APP_SECRET` explicitly through the deployment environment or a secret manager.
