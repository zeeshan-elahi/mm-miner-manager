# Deploy and backups: full commands

The summary is in the [README](README.md). I have not run these steps or the backup script on a server.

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
