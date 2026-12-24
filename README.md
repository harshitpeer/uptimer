# Uptimer

A free, open-source uptime monitor you host yourself. It checks your sites and APIs, alerts you when something breaks, and keeps a public status page up to date.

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
| [Your own server](#your-own-server) | A VPS or home server | PHP 8.4.1+, Composer, cron, a web server |
| [Docker](#docker) | Anything that runs containers | Docker with Compose |

The database can be SQLite (nothing to set up), MySQL, MariaDB or PostgreSQL. Node.js is never needed.

### Shared hosting (cPanel)

1. **Set the PHP version.** In *MultiPHP Manager* or *Select PHP Version*, choose PHP 8.4 or newer.
2. **Upload.** Download `uptimer.zip` from the [latest release](https://github.com/harshitpeer/uptimer/releases/latest). It already includes everything Composer would install. In *File Manager*, upload and extract it in your home folder, not inside `public_html`.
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

```bash
git clone https://github.com/harshitpeer/uptimer.git
cd uptimer
composer install --no-dev --optimize-autoloader
php artisan uptimer:install
```

Then:

1. Add the cron job the installer prints, for the user your web server runs as.
2. Point your web server at the `public` folder. Never serve the project folder itself with Nginx, because it ignores `.htaccess`.
3. Make sure that user can write to `storage`, `bootstrap/cache` and, with SQLite, `database`.

### Docker

```bash
git clone https://github.com/harshitpeer/uptimer.git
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

## Settings

Most settings are in the app. These are in `.env`:

| Setting | What it does |
|---|---|
| `APP_URL` | The address used for links in alerts |
| `MAIL_*` | How email is sent. `MAIL_MAILER=log` sends nothing |
| `TRUSTED_PROXIES` | IPs of the proxy in front of Uptimer, or `*` |
| `UPTIMER_LANDING_PAGE` | `true` shows the project's landing page at `/` |
| `UPTIMER_CHECK_TIMEOUT` | Seconds before a check counts as failed. Default 10 |

To use your own domain for a status page, point it at this server, add it to your web server or cPanel account, then enter it under **Settings → Workspace**.

## Updating

Back up your database and `.env` first.

- **Release zip:** extract the new files over the old ones, then run `php artisan migrate --force`
- **Git:** `git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force`
- **Docker:** `git pull && docker compose up -d --build`

## API

Your key is under **Settings → API**.

```bash
curl https://uptime.example.com/api/v1/monitors -H "Authorization: Bearer YOUR_API_KEY"
```

| Method | Path under `/api/v1` | |
|---|---|---|
| GET, POST | `/monitors` | List or create |
| GET, PATCH, DELETE | `/monitors/{id}` | Read, change or delete |
| POST | `/monitors/{id}/pause`, `/monitors/{id}/resume` | |
| GET | `/monitors/{id}/checks` | Recent checks |
| GET | `/monitors/{id}/metrics?range=24h` | `24h`, `7d`, `30d` or `90d` |
| GET | `/incidents` | |

Requests use your first workspace. To use another, send its number in an `X-Workspace` header; **Settings → API** shows it for the workspace you have open.

Fields when saving a monitor: `name`, `url`, `group`, `interval` (seconds), `threshold_ms`, `channels`, `is_public`.

**Webhooks** are JSON. If you set a secret, check that the `X-Uptimer-Signature` header equals `sha256=` followed by the HMAC-SHA256 of the raw body, using your secret as the key.

## Troubleshooting

- **"Checks aren't running"**: the cron job isn't working. Run `php artisan schedule:run` by hand to see why.
- **No email**: open **Integrations → Email** and press *Send test*, then look in `storage/logs`.
- **Changes to `.env` do nothing**: run `php artisan config:clear`.

## Development

```bash
composer install
cp .env.example .env    # then set APP_ENV=local and APP_DEBUG=true
php artisan key:generate
php artisan migrate --seed   # sample workspace; prints its login
php artisan serve            # and "php artisan schedule:work" to run checks
php artisan test
```

There is no build step. Styles and scripts are plain files in `public/assets`.
