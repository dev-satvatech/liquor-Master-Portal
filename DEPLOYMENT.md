# Deployment guide

For the live server. Run all commands in `master-laravel/`, as the user that owns the files, not as root. For a computer for development, see [`README.md`](README.md).

## Check the server

```bash
php artisan portal:check-server
```

It changes nothing and shows no passwords or keys. A problem must be solved before going live. A warning is your choice. Below each one is what to do. Run it after the first installation, after every update and after a change in `.env`.

It cannot see the PHP upload limits of the website, because commands can use other PHP settings. The upload pages in the portal show the limit that applies.

## First installation

1. Point the web address to `master-laravel/public`, never to a folder above it. Otherwise visitors can open `.env`.
2. Turn on the HTTPS certificate and the redirect from `http://` to `https://` at the hosting provider.
3. Use PHP 8.3 or newer for the website and for commands. `php -v` shows the version of commands. Extensions and upload limits are in the README, Local setup.
4. Create an empty MySQL 8 database and a user for it.
5. Install:

   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   chmod 640 .env
   php artisan key:generate
   ```

6. Set these in `.env`:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-portal-address
   LOG_STACK=daily
   LOG_LEVEL=warning
   SESSION_SECURE_COOKIE=true

   DB_HOST=
   DB_DATABASE=
   DB_USERNAME=
   DB_PASSWORD=

   MAIL_MAILER=smtp
   MAIL_HOST=
   MAIL_PORT=
   MAIL_USERNAME=
   MAIL_PASSWORD=
   MAIL_FROM_ADDRESS=
   ```

   - `HSTS_SECONDS=31536000` tells browsers to refuse this address without HTTPS for a year. They remember it, so add it only when the certificate works and renews itself.
   - `TRUSTED_PROXIES` is only for a server behind a load balancer or a service such as Cloudflare. Without it, all visitors seem to have one IP address and share the sign-in limit. Fill in the addresses of the proxy, separated by commas. Leave it out otherwise.

7. Create the tables, the first user and the image link:

   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan storage:link
   php artisan portal:create-super-admin
   php artisan optimize
   ```

8. Add this to the server's cron. Use the full path of PHP 8.3 or newer when the server has several versions.

   ```text
   * * * * * cd /path/to/master-laravel && php artisan schedule:run >> /dev/null 2>&1
   ```

   It runs the cleanup of logs and of the cache. A queue worker is not needed, because the application puts nothing in a queue.

9. Set up the backups below, then check the server.

## Backups

`bin/backup.sh` saves the database, the images and `.env` in one dated folder in `~/backups/liquor-master`, and deletes its own backups older than 14 days. It needs Bash, `mysqldump` and `tar`.

1. Add the database user to `~/.my.cnf`, and make the file private with `chmod 600 ~/.my.cnf`:

   ```ini
   [client]
   user=your_database_user
   password="your_database_password"
   ```

2. Make a backup:

   ```bash
   bin/backup.sh
   ```

   Another folder and number of days: `bin/backup.sh /path/to/folder 30`. The script refuses folders inside the application and `public_html`.

3. Make one every night, with a second line in cron:

   ```text
   15 2 * * * /path/to/master-laravel/bin/backup.sh > ~/backup.log 2>&1
   ```

4. Copy the backups to another place regularly. A backup on the same server is lost together with the server. It contains passwords and `APP_KEY`, so keep it private.

## Update

Note the current version first, for when you must go back: `git rev-parse --short HEAD`.

```bash
bin/backup.sh
php artisan down --retry=60
git pull
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
php artisan optimize
php artisan up
php artisan portal:check-server
```

- Continue only when the backup says `Backup saved`.
- While the application is down, visitors and client websites get the status 503.
- `optimize:clear` must come before `migrate`: with a configuration saved before the update, new settings are missing. It also clears the cache of the API.
- Run other commands that an update asks for just before `optimize`.
- The update of 2026-12-31 moves ABV, country, style and the other product details from the sizes to the product, and removes the web title of a size. After it, run `php artisan portal:list-changed-details`. It lists the sizes that had another value or title than their product has now, so you can correct the product in the portal.
- Without Git on the server, upload the new files instead of `git pull`. Never replace `.env` or `storage/`.

## Go back to the earlier version

First try this. It keeps everything that was changed since the update. Updates normally only add to the database, and the earlier version ignores what was added. The exception is the update of 2026-12-31, which moves columns: to go back to a version from before it, also restore the backup.

```bash
php artisan down --retry=60
git checkout <version noted before the update>
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
php artisan optimize
php artisan up
```

Do not use `php artisan migrate:rollback`: it deletes columns with their data. If the earlier version does not work with the changed database, also restore the backup from before the update.

For the next update, run `git checkout main` before `git pull`.

## Restore a backup

This replaces the database and the images. Everything changed after the backup is lost, so make a new backup of the current state first, if that still works.

```bash
BACKUP=~/backups/liquor-master/2026-01-31_021500

ls "$BACKUP"
gunzip -t "$BACKUP/database.sql.gz" && tar -tzf "$BACKUP/images.tar.gz" > /dev/null && echo "Backup can be read"
```

Continue only when it says `Backup can be read`.

```bash
php artisan down --retry=60
php artisan db:wipe --force
gunzip -c "$BACKUP/database.sql.gz" | mysql -h 127.0.0.1 your_database
mv storage/app storage/app-before-restore
mkdir storage/app
tar -xzf "$BACKUP/images.tar.gz" -C storage/app
php artisan optimize:clear
php artisan migrate --force
php artisan optimize
php artisan up
php artisan portal:check-server
```

- `db:wipe` deletes all tables. Without it, tables of a newer version stay behind and stop the next update.
- On a new server, first follow the first installation up to step 6, and copy the `APP_KEY` from the file `env` in the backup. With another key, client websites keep working, but Show key and Copy key do not.
- When the images are right, delete `storage/app-before-restore`.
