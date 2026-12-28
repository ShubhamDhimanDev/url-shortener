# Deployment

Every push to `main` runs `.github/workflows/deploy.yml`. It runs the tests, builds the app on GitHub, uploads it over SSH and puts it live at https://url.insanedev.in. You can also start it by hand under **Actions > Deploy to VPS > Run workflow**.

Each deploy runs the database migrations (`php artisan migrate --force`). It never runs the seeders.

## Files on the VPS

Everything is under `/home/powerhouse/web/url.insanedev.in`:

| Path | Contents |
| --- | --- |
| `public_html/current` | The live release |
| `private/previous` | The release before it |
| `private/shared/.env` | Production settings, never touched by a deploy |
| `private/shared/storage` | Uploads, logs and sessions, kept between releases |

## First-time setup

Run the commands on the VPS as `root`. They assume the HestiaCP user is `powerhouse` and that `url.insanedev.in` already exists as a web domain under it. The domain's backend template in HestiaCP must be PHP 8.2 or newer.

### 1. Let GitHub log in

```bash
export PATH=$PATH:/usr/local/hestia/bin
v-change-user-shell powerhouse bash
ssh-keygen -t ed25519 -N '' -C github-deploy -f /root/github-deploy
v-add-user-ssh-key powerhouse "$(cat /root/github-deploy.pub)"

cat /root/github-deploy                       # secret VPS_SSH_KEY
ssh-keyscan -t ed25519 195.35.23.210          # secret VPS_KNOWN_HOSTS
```

`VPS_KNOWN_HOSTS` must be scanned with the same address as `VPS_HOST`, the server's IP and not the domain. If SSH uses another port, add `-p <port>` to `ssh-keyscan`.

In GitHub, open **Settings > Secrets and variables > Actions** and add the two outputs as repository secrets named `VPS_SSH_KEY` (the whole key, including the BEGIN and END lines) and `VPS_KNOWN_HOSTS`. Then delete the key from the VPS with `rm /root/github-deploy`.

These are optional and override the defaults. Each can be a repository secret or variable:

| Name | Default |
| --- | --- |
| `VPS_USER` | `powerhouse` |
| `VPS_HOST` | `195.35.23.210` |
| `VPS_PORT` | `22` |

The PHP version is not a setting. Each deploy uses the version that `php` runs on the VPS, which must be 8.2 or newer (check with `php -v`).

### 2. Put the production settings in place

**The app already runs on this server.** Find its folder. It is the document root shown here, without `/public` at the end:

```bash
v-list-web-domain powerhouse url.insanedev.in
```

Copy its settings and stored files. This keeps the same `APP_KEY` and database:

```bash
old=<that folder>
shared=/home/powerhouse/web/url.insanedev.in/private/shared
mkdir -p $shared
cp -a $old/.env $old/storage $shared/
chown -R powerhouse:powerhouse $shared
chmod 600 $shared/.env
grep -E '^(APP_ENV|APP_DEBUG|APP_URL|DB_CONNECTION|DB_DATABASE)=' $shared/.env
```

Check the last output: `APP_ENV` should be `production`, `APP_DEBUG` should be `false` and `APP_URL` should be `https://url.insanedev.in`. If `DB_CONNECTION` is `sqlite`, also copy the database file into `private/shared` and set `DB_DATABASE` to its full new path.

**On a new server,** create a database with `v-add-database powerhouse url url '<a strong password>'` (HestiaCP adds the `powerhouse_` prefix to both names). Then create `private/shared/.env` from `.env.example`, owned by `powerhouse`, with the production values and an `APP_KEY` from `echo "base64:$(openssl rand -base64 32)"`.

A later change to `.env` takes effect on the next deploy, or after `php artisan optimize` in `public_html/current`.

### 3. Deploy, then point the domain at the new folder

Back up the database first, because the deploy runs migrations on it. Then run the workflow. On this first run, only the last step should fail, because the domain still serves the old folder. Now switch it:

```bash
v-change-web-domain-docroot powerhouse url.insanedev.in url.insanedev.in current/public yes
```

The final `yes` matters. Without it, HestiaCP limits PHP to `current/public`, and every page fails with an empty 500 error.

Run the workflow again. All steps should pass. To return to the old folder, run the same command with the old path under `public_html` in place of `current/public`.

### 4. Start the scheduler and the queue

Add this cron job for `powerhouse` in HestiaCP, to run every minute (`* * * * *`):

```
cd /home/powerhouse/web/url.insanedev.in/public_html/current && /usr/bin/php artisan schedule:run >/dev/null 2>&1
```

Emails and click analytics need a queue worker, which Supervisor runs. This also sends every email already waiting in the queue:

```bash
cp /home/powerhouse/web/url.insanedev.in/public_html/current/deploy/supervisor.conf /etc/supervisor/conf.d/url-shortener-queue.conf
supervisorctl reread && supervisorctl update
```

Each deploy restarts the worker by itself.

### 5. New databases only: roles, plans and the admin

```bash
cd /home/powerhouse/web/url.insanedev.in/public_html/current
sudo -u powerhouse php artisan db:seed --force
```

This creates the super admin `admin@platform.test` with the password `password`, which is visible in this repository. Change both right away, also if an existing database was seeded this way.

### 6. Optional: refuse links to dangerous websites

New and edited links are checked with [Google Web Risk](https://cloud.google.com/web-risk/docs/quickstart) once there is a key. In a Google Cloud project with billing turned on, enable the **Web Risk API**, create an API key, and restrict the key to that API. Then run this as `root` with the key in place of `<key>`:

```bash
printf '\nGOOGLE_WEB_RISK_KEY=%s\n' '<key>' >> /home/powerhouse/web/url.insanedev.in/private/shared/.env
sudo -u powerhouse php /home/powerhouse/web/url.insanedev.in/public_html/current/artisan optimize
```

The app makes at most 3,000 lookups a day, which stays inside Google's 100,000 free ones a month. If Google does not answer, the link is allowed and a warning goes to the log.

## Go back to the previous release

Run as `powerhouse`. This does not undo database migrations.

```bash
cd ~/web/url.insanedev.in
mv public_html/current private/broken
mv private/previous public_html/current
php public_html/current/artisan optimize
```

Delete `private/broken` afterwards. The next push to `main` deploys again, so fix or revert the change there too.
