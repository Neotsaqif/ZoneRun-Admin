# ZoneRun admin panel (Laravel 13 + Inertia 3 + Vue 3.5 + Bootstrap 5 + Vite 8)

This folder is an **overlay**: it holds only the files that change in a fresh Laravel 11 project.

## Setup

```bash
composer create-project laravel/laravel zonerun-admin   # installs Laravel 13 (needs PHP 8.3+)
cd zonerun-admin
composer require inertiajs/inertia-laravel:^3.0
```

1. Copy everything from this folder into the project root. Say yes to overwrite
   `bootstrap/app.php`, `routes/web.php`, `package.json`, `vite.config.js`, `app/Models/User.php`
   and `database/seeders/DatabaseSeeder.php`. Delete the default `resources/js/bootstrap.js` if it exists.
2. In `.env` set your database and `APP_TIMEZONE=Asia/Jakarta` (or edit `config/app.php`).
3. Run:

```bash
npm install   # pulls the versions in package.json
php artisan migrate --seed
npm run dev        # in one terminal
php artisan serve  # in another
```

Open http://127.0.0.1:8000 and sign in with `admin@zonerun.test` / `password`.
The seeder adds 12 sample runners (password `password`), runs, territories, pending claims and reports around Purwokerto.

## What is in the panel

| Menu | What the admin can do |
|---|---|
| Dashboard | Review queue first (pending claims, open reports), then stats, runs per day, biggest territories |
| Users | Search, filter, add, edit, ban or reinstate, delete |
| Activities | List runs, inspect the route on a map, see anti-cheat checks, mark valid / flagged / rejected |
| Territories | One map with every territory, filter by owner, remove a territory |
| Claim review | Preview a held claim on a map, approve (creates the territory) or reject with a reason |
| Reports | Handle player reports, optionally ban the reported user |
| Settings | Minimum area, auto-close distance, cheat thresholds, route delay, decay |

## Decisions this build leaves open (same as the PRD)

- **Overlap / capture rule:** approved claims are stored as drawn, even if they overlap. See the TODO in `ClaimController@approve`.
- **Thresholds in Settings** are proposed defaults, marked "Proposed" in the UI.
- **Polygons** are stored as GeoJSON in a JSON column. Switch to a spatial column once you choose MySQL spatial or PostgreSQL + PostGIS.
- **Groups and challenges** are not included (postponed in the addendum).
- Map tiles come from OpenStreetMap through Leaflet. Check their tile usage policy before launch.
- Pace and territory colour are derived (pace from distance and duration, colour from `users.color`), not stored.

## Notes

- Versions: Laravel 13 (current major), Inertia 3 (stable), Vue 3.5 (stable on npm; 3.6 is still a release candidate), Vite 8. Bootstrap 6 is still alpha, so this stays on Bootstrap 5.3. Leaflet stays on 1.9.4 because 2.0 was still an alpha when I checked.
- Inertia 3 changed the root title attribute to `data-inertia`, which is already updated in `app.blade.php`.

- The frontend was test-built with `vite build`. The PHP side was written without running it (no PHP in my sandbox), so run `php artisan migrate --seed` and click through each menu once.
- `route_points` has no `created_at` / `updated_at` on purpose (high-volume table).
