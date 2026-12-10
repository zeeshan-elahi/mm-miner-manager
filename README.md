# Miner Manager

A Laravel 13 app for managing mining machines: register and log in with optional two-factor (TOTP), add miners, change the pool URL of your own miners with a full audit log, and upload a profile picture.

## Run it locally

Needs PHP 8.4 with the `gd`, `mbstring`, `xml`, `curl` and `sqlite3` extensions, and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve          # http://localhost:8000
php artisan test
```

## Where the task is covered

| Requirement | Code |
|---|---|
| Register, log in, TOTP 2FA with recovery codes | `app/Http/Controllers/Auth`, `app/Services/TwoFactorService.php` |
| Only the owner can change a miner | `app/Policies/MinerPolicy.php` |
| Pool URL validation | `app/Rules/PoolUrl.php` |
| Rate limits | `app/Providers/AppServiceProvider.php`, `routes/web.php` |
| Audit log: adding, changing and deleting | `app/Actions` |
| A PHP file renamed to .jpg can never run | `app/Services/AvatarService.php` |
| Security headers, no scripts allowed | `app/Http/Middleware/SecurityHeaders.php` |
| Proof by tests | `tests/Feature/MinerOwnershipTest.php`, `tests/Feature/AvatarUploadTest.php` |
| Part 2, code review | `CODE_REVIEW.md` |

The upload defence has layers: the type is read from the file's content, the picture is redrawn into a new JPEG (the uploaded bytes are never saved), the name and extension are chosen by the server, the file is stored outside the web root, and it is served only to its owner with `nosniff`.

I also added editing and soft-deleting miners, and a Bootstrap interface.

## Decisions

- Miners are addressed by a random UUID, so an address does not show how many miners exist or when one was added. Another user's miner answers exactly like a missing one (404).
- A pool URL must include a port and cannot have a path.
- The worker name is audited like the pool URL, because on many pools it decides who is paid.
- Adding and deleting are audited too. Otherwise deleting a miner and adding it again would move its hashrate with no trace.
- Deleting a miner keeps its history.
- The app ships no JavaScript, so its content security policy blocks all scripts.
- The code is indented with tabs on purpose (see `.editorconfig`). Laravel's own files are left as shipped.

## Known limits

- The history of a deleted miner is kept in the database but has no screen, and the miners list shows the latest 20 entries for each miner.
- The app's database user can edit or delete audit rows. A separate user with only SELECT and INSERT on that table would prevent it.
- Phone photos can appear rotated, because the redraw drops the orientation tag.
- Turning 2FA off needs only the password, turning it on does not end other sessions, and a pool change does not ask for the password again.
- Login attempts are limited per address and account, not per account across all addresses.
- There is no password change, reset or email verification. Someone who knows a password can use up the 2FA attempts every hour, which keeps the owner locked out.
- Sign-up says when an email already has an account.
- Tests run on SQLite. I have not run them against MySQL.
- Behind a load balancer, configure trusted proxies, or the audit log and rate limits will see the proxy's address.

## Deploy on a fresh Ubuntu server

```bash
sudo add-apt-repository ppa:ondrej/php && sudo apt update
sudo apt install nginx mysql-server composer git unzip certbot python3-certbot-nginx age \
  php8.4-{fpm,cli,mysql,gd,mbstring,xml,curl,zip}
sudo snap install aws-cli --classic        # for the backups
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

Database (use your own long random password):

```bash
sudo mysql <<'SQL'
CREATE DATABASE miner CHARACTER SET utf8mb4;
CREATE USER 'miner'@'localhost' IDENTIFIED BY 'long-random-password';
GRANT ALL PRIVILEGES ON miner.* TO 'miner'@'localhost';
SQL
```

Application:

```bash
sudo mkdir -p /var/www/miner && sudo chown "$USER" /var/www/miner
git clone https://github.com/zeeshan-elahi/mm-miner-manager.git /var/www/miner && cd /var/www/miner
php8.4 /usr/bin/composer install --no-dev --optimize-autoloader
cp .env.example .env   # APP_ENV=production, APP_DEBUG=false, APP_URL=https://example.com,
                       # DB_CONNECTION=mysql, DB_HOST=localhost, DB_DATABASE=miner,
                       # DB_USERNAME=miner, DB_PASSWORD=..., SESSION_SECURE_COOKIE=true
php8.4 artisan key:generate
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chown root:www-data .env && sudo chmod 640 .env
sudo -u www-data php8.4 artisan migrate --force
# The cached config holds APP_KEY and the database password, so it must not be world-readable.
sudo -u www-data sh -c 'umask 027 && php8.4 artisan optimize'
```

Save this as `/etc/nginx/sites-available/miner`:

```nginx
server {
    listen 80;
    server_name example.com;
    root /var/www/miner/public;
    client_max_body_size 3m;

    location / { try_files $uri /index.php$is_args$args; }

    # No dotfiles, apart from the certificate challenge.
    location ~ /\.(?!well-known) { return 404; }

    # Only the front controller ever runs as PHP.
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~ \.php$ { return 404; }
}
```

Enable it and add SSL:

```bash
sudo ln -s /etc/nginx/sites-available/miner /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d example.com --redirect
```

The app sends its own security headers, including HSTS over HTTPS.

## Backups an attacker on the web server cannot read or delete

- **Cannot read:** each backup is encrypted on the server with a public key. Make the pair elsewhere with `age-keygen`; the private key never touches the server.
- **Cannot delete:** backups go to a bucket in a separate cloud account with versioning and Object Lock (default retention of 30 days, compliance mode). The server's key may only upload (`s3:PutObject`).
- A compromised server can still upload bad new backups, so restore a version made before the break-in.

Save this as `/usr/local/sbin/miner-backup` (owner root, mode 700) and give root the upload-only key with `sudo aws configure`:

```bash
#!/bin/bash
set -euo pipefail
export PATH="$PATH:/snap/bin"

public_key='age1...'        # the public half only
bucket='your-backup-bucket'
day=$(date +%F)

mysqldump --single-transaction miner | age -r "$public_key" | aws s3 cp - "s3://$bucket/db-$day.sql.age"
tar -C /var/www/miner -cz storage/app/private | age -r "$public_key" | aws s3 cp - "s3://$bucket/files-$day.tgz.age"
```

```bash
echo '30 2 * * * root /usr/local/sbin/miner-backup' | sudo tee /etc/cron.d/miner-backup
```

Keep a copy of `APP_KEY` elsewhere, because 2FA secrets cannot be decrypted without it. Alert from the backup account when a night is missing or unusually small, and test a restore every month.

## AI workflow

I used **Claude Code** to build this, one step at a time, checking each step before the next. A separate reviewer agent then read the code, and a QA agent used the app in a real browser.

**Where the AI got it wrong:** the first test for "a PHP file renamed to .jpg is rejected" passed, but for the wrong reason. It used `UploadedFile::fake()->createWithContent()`, which takes the file's type from its **name**, so the content check never ran and the picture-size rule rejected the file instead. Removing the content check would have left the test green. The reviewer agent caught it by reading Laravel's test helper. I confirmed it (the fake reported `image/jpeg` for PHP code, a real upload reported `text/x-php`), rewrote the tests with real `UploadedFile` objects and an assertion on the exact error, and checked that the test now fails when the content check is removed.
