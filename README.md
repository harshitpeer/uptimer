# Uptimer

A free, open-source uptime monitor you host yourself. It checks your sites and APIs, alerts you when something breaks, and keeps a public status page up to date.

**[Live demo: uptimer.in](https://uptimer.in)**

- HTTP checks as often as every 30 seconds, with response times, percentiles and request timing
- Incidents that open, escalate and resolve themselves, with updates you can post
- Alerts by email, Slack, Microsoft Teams, Discord, Google Chat, Telegram, SMS (Twilio), PagerDuty, Opsgenie, Zapier and signed webhooks, plus metrics to Datadog
- SSL certificate expiry warnings
- A status page people can subscribe to, on your own domain if you like
- A REST API
- Runs on cPanel shared hosting, any PHP server, or Docker

## Install

Pick one. All three end with the same app.

| | Best for | You need |
|---|---|---|
| [Shared hosting](#shared-hosting-cpanel) | cPanel and similar | PHP 8.4.1+, cron |
| [Your own server](#your-own-server) | A VPS or home server | PHP 8.4.1+, cron, a web server |
| [Docker](#docker) | Anything that runs containers | Docker with Compose |

The database can be SQLite (nothing to set up), MySQL, MariaDB or PostgreSQL. Composer and Node.js are not needed.

### Choose a version

Every install starts from `uptimer.zip`, which already includes everything Composer would install.

| | Download |
|---|---|
| **Latest version** (recommended) | [`releases/latest/download/uptimer.zip`](https://github.com/harshitpeer/uptimer/releases/latest/download/uptimer.zip) |
| **A specific version** | `releases/download/v1.0.0/uptimer.zip`, with the version you want in place of `v1.0.0` |

All versions and what changed in them are on the [releases page](https://github.com/harshitpeer/uptimer/releases). The `main` branch can hold unreleased work, so use a release for anything you rely on.

On a server, download and extract it from the command line:

```bash
# Latest version
curl -fLO https://github.com/harshitpeer/uptimer/releases/latest/download/uptimer.zip

# Or a specific version
curl -fLO https://github.com/harshitpeer/uptimer/releases/download/v1.0.0/uptimer.zip

unzip uptimer.zip
```

Run only one of the two `curl` commands. Both give you an `uptimer` folder.

### Shared hosting (cPanel)

1. **Set the PHP version.** In *MultiPHP Manager* or *Select PHP Version*, choose PHP 8.4 or newer.
2. **Upload.** Download `uptimer.zip` for the [version you want](#choose-a-version). In *File Manager*, upload and extract it in your home folder, not inside `public_html`.
3. **Point a domain at it.** In *Domains*, create a domain or subdomain and set its document root to `uptimer/public`.
4. **Create a database.** In *MySQL Databases*, create a database and a user, and give the user all privileges.
5. **Run the installer.** Open *Terminal* and run:

   ```bash
   cd ~/uptimer
   php artisan uptimer:install
   ```

   It checks the server, asks for your address, database and email settings, and creates your admin account.
6. **Add the cron job.** The installer prints the exact line. In *Cron Jobs*, choose *Once Per Minute* and paste the command.

Open your domain and log in.

**Can't change the document root?** Extract the files straight into the domain's folder. The included `.htaccess` serves only what is in `public` and keeps the rest private. Check that `https://your-domain/.env` gives a 404 before you go on.

**No Terminal?** Add a cron job that runs the installer once, and remove it after it has run. cPanel emails you the output, including the admin password:

```bash
cd ~/uptimer && php artisan uptimer:install --no-interaction --url=https://uptime.example.com --db=mysql --db-name=NAME --db-user=USER --db-password='PASSWORD' --admin-email=you@example.com
```

If `php` is an older version on the command line, use the full path, such as `/opt/cpanel/ea-php84/root/usr/bin/php`.

### Your own server

[Download and extract the version you want](#choose-a-version), then run the installer:

```bash
cd uptimer
php artisan uptimer:install
```

Then:

1. Add the cron job the installer prints, for the user your web server runs as.
2. Point your web server at the `public` folder. Never serve the project folder itself with Nginx, because it ignores `.htaccess`.
3. Make sure that user can write to `storage`, `bootstrap/cache` and, with SQLite, `database`.

### Docker

[Download and extract the version you want](#choose-a-version), then build and start it:

```bash
cd uptimer
docker compose up -d
docker compose exec uptimer php artisan uptimer:admin
```

Open <http://localhost:3000>. Checks run inside the container, so there is no cron to set up. Data lives in the `uptimer-data` volume.

Settings go in a `.env` file next to `compose.yaml`:

```ini
UPTIMER_URL=https://uptime.example.com
UPTIMER_PORT=3000
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=*
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=alerts@example.com
MAIL_PASSWORD="..."
MAIL_FROM_ADDRESS=alerts@example.com
```

Use `TRUSTED_PROXIES=*` only when Uptimer can't be reached except through your proxy.

## Accounts

Admin accounts are made on the command line:

```bash
php artisan uptimer:admin
```

Run it again with an existing email to make that person an admin or reset their password. Sign-up is closed until an admin opens it on the **Admin** page, where you also set limits for each account. Everyone starts with their own workspace and can add more from the menu at the top of the sidebar, up to the limit you set.

Admins can see every monitor on the server under **Admin → Monitors**.

### Log in with Google

1. In the [Google Cloud console](https://console.cloud.google.com/auth/clients), create an OAuth client of the type *Web application*.
2. Add the redirect address shown under **Admin → Limits and access**. It is your Uptimer address followed by `/login/google/callback`.
3. Put the client ID and secret in `.env` as `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.

People who already have an account with the same email address are logged in to it. Anyone else gets a new account, but only while sign-up is open.

### Verify email addresses

If strangers can sign up, turn on **Verify email addresses** under **Admin → Limits and access**. Members then open a link sent to their address before they can use Uptimer, so nobody can register with somebody else's. It needs working email (`MAIL_*`), and never applies to admins.

## Settings

Most settings are in the app. These are in `.env`:

| Setting | What it does |
|---|---|
| `APP_URL` | The address used for links in alerts |
| `MAIL_*` | How email is sent. `MAIL_MAILER=log` sends nothing |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Turn on [Google login](#log-in-with-google) |
| `TRUSTED_PROXIES` | IPs of the proxy in front of Uptimer, or `*` |
| `UPTIMER_LANDING_PAGE` | `true` shows the project's landing page at `/` |
| `UPTIMER_UPDATE_CHECK` | `false` stops the daily look for a new version |
| `UPTIMER_CHECK_TIMEOUT` | Seconds before a check counts as failed. Default 10 |

To use your own domain for a status page, point it at this server, add it to your web server or cPanel account, then enter it under **Settings → Workspace**.

## Updating

Uptimer asks GitHub once a day for a newer version, and tells admins on the Overview and Admin pages when there is one. Set `UPTIMER_UPDATE_CHECK=false` to turn that off.

From version 1.4.0 on, press **Update now** in that notice. Cron installs the update within a minute or so. With Docker or Git, or to use the command line, follow the steps below.

### Shared hosting or your own server

From version 1.1.0 on, run this in the `uptimer` folder, as the user who owns its files:

```bash
php artisan uptimer:update
```

It downloads and verifies the new version, pauses checks, backs up, replaces the files, updates the database and starts again. If the files can't be replaced, the old ones are put back. Add `--to=1.2.0` for a specific version.

SQLite databases are backed up for you. **With MySQL, MariaDB or PostgreSQL, make a backup yourself first.** The backup of your files, `.env` and SQLite database goes in `storage/app/backups`, which keeps the last two. Changes you made to Uptimer's own files are replaced, but stay in that backup.

**No Terminal?** Add a cron job that runs the update, set to *Once Per Minute*. cPanel emails you the output. Remove it once that says you have the new version:

```bash
cd ~/uptimer && php artisan uptimer:update --no-interaction --backed-up
```

`--backed-up` says that you have a backup of your database.

### Docker

Read the [release notes](https://github.com/harshitpeer/uptimer/releases) and back up the `uptimer-data` volume. Then [download `uptimer.zip`](#choose-a-version) into the folder that contains `uptimer`, and run:

```bash
unzip -o uptimer.zip
cd uptimer
docker compose up -d --build
```

### By hand

For version 1.0.0, or when the command can't run. Back up your database and `.env` first.

1. [Download `uptimer.zip`](#choose-a-version) into the folder that contains `uptimer`.
2. Extract it over the old files with `unzip -o uptimer.zip`. Your `.env`, database and logs are not in the zip, so they are kept.
3. In the `uptimer` folder, run:

   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   ```

4. On cPanel, check that the domain still uses PHP 8.4 or newer. cPanel keeps that setting in `.htaccess`, which the zip replaces.

**Installed with Git?** Switch to a release instead of pulling `main`, using the version you want, then do step 3:

```bash
git fetch --tags
git checkout v1.0.0
composer install --no-dev --optimize-autoloader   # not needed with Docker
```

### Going back to an older version

Installing older files does not undo database changes, so restore both from the backup made before updating. After `uptimer:update`, the old files are in `files` inside the backup folder: copy them over the current ones, restore the database, then run `php artisan optimize:clear` and `php artisan up`. If an update was left unfinished, delete `storage/app/updates/pending.json` first.

## API

Your key is under **Settings → API**.

```bash
curl https://uptime.example.com/api/v1/monitors -H "Authorization: Bearer YOUR_API_KEY"
```

| Method | Path under `/api/v1` | |
|---|---|---|
| GET, POST | `/monitors` | List or create |
| GET, PATCH, DELETE | `/monitors/{id}` | Read, change or delete |
| POST | `/monitors/{id}/pause`, `/monitors/{id}/resume` | Send `until` with a pause, such as `2026-06-10T15:00:00Z`, to resume by itself |
| GET | `/monitors/{id}/checks` | Recent checks |
| GET | `/monitors/{id}/metrics?range=24h` | `24h`, `7d`, `30d` or `90d` |
| GET | `/incidents` | |

Requests use your first workspace. To use another, send its number in an `X-Workspace` header; **Settings → API** shows it for the workspace you have open.

Fields when saving a monitor: `name`, `url`, `group`, `interval` (seconds), `threshold_ms`, `channels`, `is_public`. A monitor without a `group` has `null` there.

**Webhooks** are JSON. If you set a secret, check that the `X-Uptimer-Signature` header equals `sha256=` followed by the HMAC-SHA256 of the raw body, using your secret as the key.

## Troubleshooting

- **"Checks aren't running"**: the cron job isn't working. Run `php artisan schedule:run` by hand to see why.
- **No email**: open **Integrations → Email** and press *Send test*, then look in `storage/logs`.
- **Changes to `.env` do nothing**: run `php artisan config:clear`.

## Development

To work on Uptimer itself, clone the repository. This needs Composer.

```bash
git clone https://github.com/harshitpeer/uptimer.git
cd uptimer
composer install
cp .env.example .env    # then set APP_ENV=local and APP_DEBUG=true
php artisan key:generate
php artisan migrate --seed   # sample workspace; prints its login
php artisan serve            # and "php artisan schedule:work" to run checks
php artisan test
```

There is no build step. Styles and scripts are plain files in `public/assets`.
