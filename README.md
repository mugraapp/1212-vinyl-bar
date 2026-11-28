# 1212 Vinyl Bar

Website and internal app for 1212 Vinyl Bar (Coffee. Vinyl. Clothes. Culture.), open every day 12:00–20:00.

Stack: Laravel 13, Inertia 3, Svelte 5, Tailwind 4. Interface language: Macedonian.

## Phase 1 (this release)

- Public site: home, `/nastani` (events, with YouTube DJ sets), `/dj-skola` (programs and sign-up form).
- Admin at `/admin`: events (with poster upload and publish toggle), DJ school programs, sign-ups with status and notes.

Later phases: staff and shift schedule, purchasing, vinyl and merch catalog with stock, online shop.

## Local setup

```sh
composer install
npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed            # admin + DJ school programs
php artisan db:seed --class=DemoSeeder  # optional sample events
php artisan storage:link
composer run dev   # or: php artisan serve + npm run dev
```

Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before seeding. Without a password the seeder prints a random one.

## Deploy on Laravel Forge

1. Create the site, point it at this repository, PHP 8.3+.
2. Environment: set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`, and the `BAR_*` details (address, map link, phone, socials).
3. Deploy script additions after `composer install`:
   ```sh
   npm ci && npm run build
   php artisan migrate --force
   php artisan storage:link || true
   ```
4. Run `php artisan db:seed --force` once to create the admin account and the DJ school programs.

## Tests

```sh
php artisan test
```
