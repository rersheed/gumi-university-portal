# Putting SAGU Portals on cPanel (about 20 minutes)

The React frontend is already built (`public/build`). You do **not** need Node or Docker.
You need: cPanel with **PHP 8.2+**, **MySQL**, and **Terminal** (or SSH).

## 1. PHP version (2 min)
cPanel → **Select PHP Version** (or MultiPHP Manager) → choose **8.2 or 8.3**.
Tick these extensions: `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `fileinfo`, `openssl`.

## 2. Database (2 min)
cPanel → **MySQL Databases**:
1. Create a database, e.g. `gumi`. cPanel names it `cpaneluser_gumi`.
2. Create a user with a strong password.
3. Add the user to the database with **All Privileges**.

## 3. Upload (5 min)
1. **File Manager** → your home folder (NOT public_html) → **Upload** `gumi-portal-cpanel.zip` → **Extract**.
   You now have `/home/cpaneluser/gumi-portal/`.
2. Point the website at it, using **one** of these:
   - **Best:** cPanel → **Domains** → your domain or a new subdomain (e.g. `portal.yourdomain.com`) → set **Document Root** to `gumi-portal/public`.
   - **If you cannot change the document root:** extract into `public_html/` instead. The included `.htaccess` sends everything into `public/` automatically.

## 4. Settings (3 min)
In File Manager, inside `gumi-portal`, rename **`.env.cpanel`** to **`.env`** (enable "Show hidden files" in Settings), then edit:
```
APP_URL=https://portal.yourdomain.com
DB_DATABASE=cpaneluser_gumi
DB_USERNAME=cpaneluser_gumi
DB_PASSWORD=the password from step 2
PAYSTACK_SECRET_KEY=sk_live_...   (payments will not work until this is set)
```

## 5. Install (5 min)
cPanel → **Terminal**, paste these one block at a time:
```bash
cd ~/gumi-portal
curl -sS https://getcomposer.org/installer | php
php composer.phar install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force --seed
```
Then, **on its own** (it asks questions, so don't paste other commands with it):
```bash
php artisan portal:create-admin --staff-no="SP/0001" --email="you@gumiuniversity.example" --surname="Surname" --first-name="First"
```
Then:
```bash
php artisan config:cache && php artisan route:cache
chmod -R 775 storage bootstrap/cache
```
`portal:create-admin` asks for your staff number, email, name and a password: that is your first login.

Open `https://portal.yourdomain.com` and sign in at **/staff**.

### Want the demo data too (sample students, results, staff)?
Only on a test site, because every demo account shares the password `Demo@2026`:
```bash
php artisan db:seed --class="Database\Seeders\StaffSeeder" --force
php artisan db:seed --class="Database\Seeders\DemoDataSeeder" --force
```

## If something goes wrong
- **Blank page or "500 error":** set `APP_DEBUG=true` in `.env`, reload to see the message, then set it back to `false`. The log is in `storage/logs/laravel.log`.
- **"composer: memory exhausted":** run `php -d memory_limit=-1 composer.phar install --no-dev --optimize-autoloader`.
- **Changed `.env` but nothing happened:** run `php artisan config:clear`.
- **No Terminal in your cPanel:** ask your host to enable it (most do on request), or send me the error and I will give you an alternative.

## Updating an existing install

1. Upload the new zip and extract it over your existing folder. Your `.env`, `vendor/` and uploaded files are kept.
2. In Terminal, from the project folder:
```bash
php composer.phar install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class="Database\Seeders\ContentSeeder" --force
php artisan db:seed --class="Database\Seeders\FormSectionSeeder" --force
php artisan db:seed --class="Database\Seeders\PublicContentSeeder" --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
The `ContentSeeder` line adds the default exam rules, misconduct penalties, user guide, oath, hostel rules and the two public admissions pages (general requirements, what to bring to screening); it never overwrites text ICT has edited. `FormSectionSeeder` sets the starting application form sections, and `PublicContentSeeder` gives every programme a public address and adds the starting FAQs and the MBA's public page; both only fill what is empty.

After updating, fill in **Staff portal > Public website > Website settings** (phone numbers, emails, address, office hours, map link). The public pages hide anything not set; nothing is made up. The migration adds part payments, waivers, deferment, discipline, hostels, timetable, evaluation, verification and the calendar; it keeps all existing data.
3. To make an existing account the **super administrator** (who assigns duties under Staff portal > Roles and duties), run on its own:
```bash
php artisan portal:create-admin --staff-no="SP/1112" --email="haruna.saidu@gumiuniversity.example" --surname="Saidu" --first-name="Haruna"
```
It keeps the account's other roles and adds super administrator. It asks for a password; enter the current one or a new one.
