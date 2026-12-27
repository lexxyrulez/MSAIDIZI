# Msaidizi

House helpers for homes in Tanzania. A helper registers, writes her profile and uploads the introduction letter from her street (mtaa) or village government. The admin checks the letter, and only then can households see her and call her. Laravel 13, Swahili and English, works as an app on phones (PWA).

- **Helpers** register with their phone number, choose "I am looking for work", and fill in year of birth (18 or older only), region and district, the work they can do, living at the workplace or going home, experience, the pay they ask, a short description, an optional photo and the **letter**. Phone numbers and links are refused in the description, so every call goes through the app's records.
- **The letter is private**: only the helper and the admin can open it. A new letter, or a change of region or district, sends the profile back for checking.
- **Households** search by region, kind of work and living. They see her number only after signing in and pressing **Show her number**. Each number opened is recorded, and a household can open 20 new numbers a day.
- **The helper sees every household that opened her number**, so she knows who may call, and can report one. Households can report a helper too. The admin sees all reports and can block accounts.
- **No money is sent through the app.** Every contact page says: do not send money for her fare; buy her bus ticket in her name, or let her come on her own.
- When she finds a job she presses **I found a job, hide me**.

## Run it here

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=DemoSeeder   # optional examples: household 0700000001, helper 0700000002, password demo1234
php artisan serve
```

Never run the DemoSeeder on the real website.

## Put it on cPanel

In the subdomain's folder:

```bash
git init -b main && git remote add origin https://github.com/lexxyrulez/MSAIDIZI.git
git fetch origin && git checkout -f -B main origin/main
php ~/composer.phar install --no-dev --optimize-autoloader
cp .env.example .env     # then fill in APP_ENV, APP_DEBUG, APP_URL and DB_*
php artisan key:generate --force
php artisan migrate --force
php artisan optimize
```

Copy the `.htaccess` of another app on the same server, register on the site, then:

```bash
php artisan app:admin 07XXXXXXXX
```

Uploaded photos and letters are kept in `storage/app/private`, never in `public`.

To update: `git pull && php ~/composer.phar install --no-dev -o && php artisan migrate --force && php artisan optimize`.

## Tests

`php vendor/bin/phpunit`
