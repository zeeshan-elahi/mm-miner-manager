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
| Part 3, deploy and backups | below, full commands in `DEPLOY.md` |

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
- The row lock around pool changes takes effect on MySQL but not on SQLite, and no test sends two requests at once.
- I have not run the deploy steps or the backup script on a server.
- Behind a load balancer, configure trusted proxies, or the audit log and rate limits will see the proxy's address.

## Deploy and back up

The full commands are in [DEPLOY.md](DEPLOY.md).

**Fresh Ubuntu server**

- **Web server:** Nginx with `public/` as the document root. Only `index.php` runs as PHP, and dotfiles are denied.
- **PHP:** PHP 8.4 FPM from `ppa:ondrej/php`, Composer without dev packages, and MySQL with a user limited to its own database.
- **SSL:** Let's Encrypt through `certbot --nginx --redirect`. The app sends HSTS.
- **Firewall:** `ufw` allows only SSH and Nginx.
- **Secrets:** `APP_DEBUG=false`, and neither `.env` nor the cached config is world-readable.

**Backups someone on the web server cannot read or delete**

- The database and uploaded files are backed up nightly and encrypted with a public key (`age`). The private key is never on the server.
- They go to a bucket in a separate cloud account with versioning and Object Lock (30 days, compliance mode). The server's key can only upload.
- A compromised server can still upload bad new backups, so restore a version from before the break-in.
- Keep `APP_KEY` elsewhere, alert on a missing or unusually small backup, and test a restore every month.

## AI workflow

I used **Claude Code** to build this, one step at a time, checking each step before the next. A separate reviewer agent then read the code, and a QA agent used the app in a real browser.

**Where the AI got it wrong:** the first test for "a PHP file renamed to .jpg is rejected" passed, but for the wrong reason. It used `UploadedFile::fake()->createWithContent()`, which takes the file's type from its **name**, so the content check never ran and the picture-size rule rejected the file instead. Removing the content check would have left the test green. The reviewer agent caught it by reading Laravel's test helper. I confirmed it (the fake reported `image/jpeg` for PHP code, a real upload reported `text/x-php`), rewrote the tests with real `UploadedFile` objects and an assertion on the exact error, and checked that the test now fails when the content check is removed.

**A second one, which I caught:** the AI put the database ID in miner addresses (`/miners/1/edit`), and the review and browser checks passed it. I noticed it while using the app: the numbers show how many miners the platform holds. Ownership checks blocked any access, so no test failed. Miners now use a random `public_id`. Laravel's two built-in UUID traits both begin with the current time, so the model uses `Str::uuid()` instead, and a test fails if the IDs become time-based again.
