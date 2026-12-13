# Bubble Tea Journal

A Symfony web application for browsing bubble tea stores and drinks, and keeping a personal drink diary.

## Requirements

- Docker with Docker Compose v2
- Node.js and npm (to build the frontend assets)

The PHP application and MySQL database run in Docker. The development stack also includes phpMyAdmin.

## Run locally

1. Clone the repository and open its directory.
2. Install and build the Encore assets:

   ```bash
   npm ci
   npm run build
   ```

3. Build and start the development stack:

   ```bash
   docker compose up --build --wait
   ```

   On first startup, Docker installs the PHP dependencies, waits for MySQL, and runs the Doctrine migrations.

4. Open the application at [https://localhost](https://localhost). Your browser may ask you to accept the local development TLS certificate.

   phpMyAdmin is available at [http://localhost:8080](http://localhost:8080). Use `database` as the server, `app` as the username, and `toto` as the password.

To stop the stack, run:

```bash
docker compose down
```

To stop it and delete the local database volume as well, run `docker compose down --volumes`. This permanently removes the database data stored by this development stack.

## Frontend development

After changing files in `assets/`, rebuild the frontend with:

```bash
npm run build
```

For automatic rebuilding while editing, run `npm run watch` in a separate terminal.

## Configuration

The committed `.env` file contains development defaults for Docker and MySQL. Keep machine-specific overrides in `.env.local`; do not commit that file. Change the sample credentials before using this setup outside local development.

Generate a local `APP_SECRET` and add it to `.env.local`:

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

```dotenv
APP_SECRET=paste-the-generated-value-here
```
