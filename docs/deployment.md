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
ssh-keyscan -t ed25519 url.insanedev.in       # secret VPS_KNOWN_HOSTS
```

If SSH uses another port, add `-p <port>` to `ssh-keyscan`.

In GitHub, open **Settings > Secrets and variables > Actions** and add the two outputs as repository secrets named `VPS_SSH_KEY` (the whole key, including the BEGIN and END lines) and `VPS_KNOWN_HOSTS`. Then delete the key from the VPS with `rm /root/github-deploy`.

These optional repository **variables** override the defaults:

| Variable | Default |
| --- | --- |
| `VPS_USER` | `powerhouse` |
| `VPS_HOST` | `url.insanedev.in` |
| `VPS_PORT` | `22` |
| `PHP_VERSION` | `8.3` (run `ls /etc/php` to see what is installed) |

### 2. Create the production settings

If the app already runs on this server, copy its `.env` and `storage` folder into `private/shared`, and keep its `APP_KEY` and database. Otherwise create a database (HestiaCP adds the `powerhouse_` prefix to both names):

```bash
v-add-database powerhouse url url '<a strong password>'
```

Then create the file:

```bash
cd /home/powerhouse/web/url.insanedev.in/private
sudo -u powerhouse mkdir -p shared
sudo -u powerhouse nano shared/.env
chmod 600 shared/.env
```

Start from `.env.example` and change at least these:

```ini
APP_NAME="URL Shortener"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://url.insanedev.in
APP_KEY=                # output of: echo "base64:$(openssl rand -base64 32)"

DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=powerhouse_url
DB_USERNAME=powerhouse_url
DB_PASSWORD=
```

Mail and payment keys go in this file too. A change to it takes effect on the next deploy, or after `php artisan optimize` in `public_html/current`.

### 3. Deploy, then point the domain at the app

Run the workflow. On the first run, the last step fails because the domain still serves the old folder. Now switch it:

```bash
v-change-web-domain-docroot powerhouse url.insanedev.in url.insanedev.in current/public
```

Run the workflow again. All steps should pass.

### 4. Start the scheduler and the queue

Emails and click analytics are queued, so they need the second job:

```bash
app=/home/powerhouse/web/url.insanedev.in/public_html/current
v-add-cron-job powerhouse '*' '*' '*' '*' '*' "cd $app && php8.3 artisan schedule:run >/dev/null 2>&1"
v-add-cron-job powerhouse '*' '*' '*' '*' '*' "cd $app && php8.3 artisan queue:work --stop-when-empty --max-time=55 --queue=default,webhooks,notifications,analytics >/dev/null 2>&1"
```

### 5. New databases only: roles, plans and the admin

```bash
cd /home/powerhouse/web/url.insanedev.in/public_html/current
sudo -u powerhouse php8.3 artisan db:seed --force
```

This creates the super admin `admin@platform.test` with the password `password`, which is visible in this repository. Change both right away.

## Go back to the previous release

Run as `powerhouse`. This does not undo database migrations.

```bash
cd ~/web/url.insanedev.in
mv public_html/current private/broken
mv private/previous public_html/current
php8.3 public_html/current/artisan optimize
```

Delete `private/broken` afterwards. The next push to `main` deploys again, so fix or revert the change there too.
