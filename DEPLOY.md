# DEPLOY.md

Deploying this archive to Hostinger shared hosting.

`README.md` covers local setup. `SPEC.md` is authoritative for behaviour. This file
covers only production: what the server looks like, what to run when code changes, and
the traps this setup already sprang.

| | |
|---|---|
| App root | `~/document-lixicon` |
| Served from | `~/public_html/docs` → symlink to `public/` |
| SSH host alias | `github-document` (key `~/.ssh/docs_key`) |
| Branch | `main` |
| Front-end assets | built locally, uploaded by hand |

## The redeploy loop

Six steps in order. 1–3 local, 4–5 on the server, 6 in a browser. Skip step 3 only when
the change touched no CSS or JS.

### 1. Merge, test, push — local

```bash
php artisan test                    # 294 tests, ~21s; nothing ships red
git checkout main
git merge --no-ff <branch> -m "Merge branch '<branch>' into main"
git branch --no-merged main         # must print nothing
git push origin main
```

`git status` saying **ahead N** means the server cannot see your work yet. This cost an
afternoon of "why is it still the old version".

### 2. Build the assets — local

```bash
npm ci
npm run build                       # writes public/build/manifest.json + assets/
```

The server has no Node (`npm: command not found`) and `public/build` is gitignored, so
compiled assets never travel through git.

### 3. Ship `public/build/` — local → server

```bash
scp -P 65002 -r "public/build" u119898947@YOUR_SERVER_IP:~/document-lixicon/public/
```

Or hPanel File Manager → `public_html/docs` → upload → extract. File Manager is rooted at
`public_html` and cannot see the app root, but that symlink lands in the right place.

Zip extraction preserves `700`, which does not serve:

```bash
chmod 755 ~/document-lixicon/public/build ~/document-lixicon/public/build/assets
chmod 644 ~/document-lixicon/public/build/manifest.json \
          ~/document-lixicon/public/build/assets/*
```

### 4. Pull, install, migrate — server

```bash
cd ~/document-lixicon
php artisan down
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
```

If a seeder needs to run, run it **here**, before step 5. See "Never" below.

### 5. Rebuild caches — server

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
chmod -R 775 storage bootstrap/cache
php artisan up
```

`optimize:clear` first is not optional — stale compiled Blade views in
`storage/framework/views` are the classic "I pulled but it still looks old" symptom.

### 6. Verify — browser

```bash
git log --oneline -1                # matches what you pushed
php artisan migrate:status | tail -5
```

Hard-reload (Ctrl+Shift+R), then:

| URL | Expected |
|---|---|
| `/up` | health page renders |
| `/` | login, styled — unstyled means step 3 failed |
| `/.env` | **404** |
| `/storage/` | **404** |
| `/vendor/` | **404** |

Then log in as admin, upload one PDF record, download it back, and log in as a department
role to confirm it sees only its granted SOP codes.

## Why the app sits outside the web root

The archive holds signed employee evaluations. Anything under `public_html` is reachable
by URL, and `public/.htaccess` guards only `public/`, never its parent. So the Laravel
root lives one level up and the subdomain's document root is a symlink into `public/`.

```
/home/u119898947/
├── document-lixicon/          .env, storage/app/private — never web-reachable
│   ├── app/  config/  storage/
│   ├── .env                   DB password, APP_KEY
│   └── public/                only this is served
│       ├── index.php
│       ├── .htaccess
│       └── build/             uploaded by hand each deploy
│
└── public_html/
    └── docs ─────────────────> symlink to document-lixicon/public
```

A subdomain does not force the app into the document root. The document root only needs
what is *served*, and that is `public/` alone.

If the symlink breaks, recreate it — do not fix it by moving the app inward:

```bash
rm -rf ~/public_html/docs
ln -s ~/document-lixicon/public ~/public_html/docs
namei -l ~/document-lixicon/public/index.php   # every dir needs x for others
```

## One-time setup

Already done. Kept for the day the account is rebuilt, moved to a VPS, or a second
environment is stood up.

### Deploy key for a private repo

A deploy key is a read-only SSH key registered to *one* repository. GitHub allows a given
key on only one repo account-wide, and this account already spends keys on other projects
(`id_rsa` → LixiconEMS, `id_guestbook` → guestbook).

```bash
ssh-keygen -t ed25519 -C "hostinger-deploy-document-lixicon" -f ~/.ssh/docs_key -N ""
cat ~/.ssh/docs_key.pub     # paste into repo Settings → Deploy keys
```

No passphrase — an unattended `git pull` cannot answer a prompt. Leave **write access
unchecked**: the server only reads, so a compromised server cannot rewrite history.

Because several keys share `github.com`, each repo gets its own alias in `~/.ssh/config`:

```
Host github-document
    HostName github.com
    User git
    IdentityFile ~/.ssh/docs_key
    IdentitiesOnly yes
```

```bash
chmod 700 ~/.ssh
chmod 600 ~/.ssh/config ~/.ssh/docs_key
chmod 644 ~/.ssh/*.pub

ssh -T git@github-document
# Hi MelvinSven/document-lixicon! ... exit code 1 is normal
```

The greeting names the *key* that authenticated. If it names another repo, the wrong key
won the handshake — the alias plus `IdentitiesOnly yes` is what prevents that.

```bash
git clone git@github-document:MelvinSven/document-lixicon.git document-lixicon
```

### Database and `.env`

Create the database in hPanel → Databases → MySQL first. Hostinger prefixes both the
database and the user with the account id; copy them verbatim.

```bash
cd ~/document-lixicon
cp .env.example .env
nano .env
chmod 600 .env
```

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://docs.your-domain.com
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u119898947_xxxxx
DB_USERNAME=u119898947_xxxxx
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
LOG_LEVEL=error

ADMIN_PASSWORD=...
DEFAULT_ROLE_PASSWORD=...
```

`.env.example` ships `DB_HOST` through `DB_PASSWORD` **commented out**. Uncomment all
five — changing only `DB_CONNECTION` leaves `config/database.php` defaults in play, and
the connection is attempted as `root` against a database named `laravel`.

`QUEUE_CONNECTION=sync` because nothing queues and no worker runs. `APP_DEBUG=false`
because a stack trace on this app leaks SOP codes and storage paths.

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force     # SOP catalogue + accounts
```

Later edits to `.env` have no effect until `php artisan config:cache` runs again.

### PHP configuration

hPanel → Advanced → PHP Configuration. Needs **8.2 or newer**.

Records cap at 100 MB in application code (`MAX_UPLOAD_KB = 102400` in
`RecordController`, `FormTemplateController` and `SopDocumentController`), so PHP must
sit above it:

| Directive | Value | Why |
|---|---|---|
| `upload_max_filesize` | `110M` | above the 100 MB app ceiling |
| `post_max_size` | `128M` | file plus form fields |
| `memory_limit` | `256M` | headroom for PDF handling |
| `max_execution_time` | `300` | a 100 MB upload on site Wi-Fi |

A request larger than `post_max_size` is rejected by PHP **before** Laravel validates it,
so the user sees an empty request rather than the Indonesian size message. Keep these
above the app ceiling, never level with it.

`max_file_uploads` is irrelevant — the Alpine `uploader` posts one file per request by
design, so a 40-scan batch is 40 requests.

Extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`,
`bcmath`, `fileinfo`, `curl`, `zip`.

### SSL

hPanel → Security → SSL, install the free Let's Encrypt certificate, enable **Force
HTTPS**, then set `SESSION_SECURE_COOKIE=true`.

If generated links come out `http://` behind the proxy, add to `AppServiceProvider::boot()`:

```php
if ($this->app->environment('production')) {
    URL::forceScheme('https');
}
```

Served at a subdomain root, so `APP_URL` takes no path suffix and no `RewriteBase` is needed.

## Errors already hit, and what they meant

| Symptom | Real cause | Fix |
|---|---|---|
| `Hi MelvinSven/LixiconEMS!` from `ssh -T git@github.com` | Default key `id_rsa` offered first and accepted; the document-lixicon key was never tried | Alias `github-document` with `IdentitiesOnly yes` |
| `github@github.com: Permission denied (publickey)` | User typed as `github@`, overriding the config's `User git` | `ssh -T git@github-document` |
| Shell stuck at a `>` prompt after a heredoc | Terminator `EOF` was indented; it must sit at column 0 | Ctrl+C, append with `printf` instead |
| `ERROR: Repository not found` on clone | Cloned via `git@github.com:`, so the wrong key authenticated | Clone via `git@github-document:` |
| `Access denied for user 'root'@'127.0.0.1' ... Database: laravel` | `DB_*` lines left commented in `.env`; `config/database.php` defaults applied | Uncomment all five, then `php artisan config:clear` |
| `ViteManifestNotFoundException` | `public/build` is gitignored — the clone never had compiled assets | Build locally, upload `build/` |
| `npm: command not found` | No Node on Hostinger shared hosting | Permanent — assets always build locally |
| Assets 403 or silently missing | Zip extraction left `build/` at `drwx------` | `chmod 755` dirs, `644` files |
| App root invisible in File Manager | File Manager is rooted at `public_html`; the app sits above it | Working as intended — edit over SSH |
| Site serves old code after a pull | `main` merged locally but never pushed | `git status` — watch for *ahead N* |

## Never, on this app

- **Never run `php artisan storage:link`.** The `local` disk roots at
  `storage/app/private`; a symlink into `public/` would expose every scanned evaluation by
  URL. All reads go through `records.view`, `records.download`, `templates.download`.
- **Never put the Laravel root under `public_html`.** `.env` and `storage/app/private`
  become URL-reachable, and one `.htaccess` mistake exposes the archive.
- **Never ship with `APP_DEBUG=true`.** A stack trace here prints SOP codes, storage paths
  and connection details.
- **Never seed after `config:cache`.** Cached config stops `.env` from loading, so
  `UserSeeder`'s `env('ADMIN_PASSWORD')` falls back to the hardcoded `lixicon2026` — a
  known password on a live account.
- **Never assume `git pull` updated the interface.** `public/build` is untracked; without
  step 3 the server runs new PHP against old CSS and JS.

## Two ways to make this shorter

**Commit the built assets.** Remove `/public/build` from `.gitignore` and commit it. Step
3 disappears and `git pull` carries the interface. Cost: build output in history, and a
merge conflict whenever two people build the same file.

**Move to a VPS.** Ubuntu with nginx, PHP-FPM and MySQL. `root
/var/www/document-lixicon/public;` removes the document-root problem outright, Node lives
on the box so `npm run build` runs during deploy, and `certbot` plus real backups come
with it. Roughly an extra hour of setup, and every workaround in this file goes away.
