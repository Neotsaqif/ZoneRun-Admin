# ZoneRun Admin Panel

Admin panel for ZoneRun, the running app that combines Strava-style tracking with Paper.io-style territory capture.

**Stack:** Laravel 13 · Inertia.js 3 · Vue 3.5 · Bootstrap 5.3 · Leaflet 1.9 · Vite 8 · MySQL

## Requirements

- PHP 8.3 or newer
- Composer 2
- Node.js 20 or newer, with npm
- MySQL 8.0+ or MariaDB 10.4+

## Getting the code

```bash
git clone https://github.com/<your-username>/zonerun-admin.git
cd zonerun-admin
composer install
npm install
cp .env.example .env
php artisan key:generate
```

`.env` holds local secrets, so it should be listed in `.gitignore` and never pushed to GitHub. Only `.env.example` belongs in the repo.

## Configuration

Set your database in `.env`:

```env
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=zonerun
DB_USERNAME=root
DB_PASSWORD=
```

Create the empty `zonerun` database before you migrate. Or use `zonerun_mysql.sql` instead (see below).

## Running locally

Migrate and seed the database:

```bash
php artisan migrate --seed
```

Start the app in two terminals:

```bash
npm run dev        # terminal 1: Vite
php artisan serve  # terminal 2: Laravel
```

Open http://127.0.0.1:8000 and sign in:

- **Email:** `admin@zonerun.test`
- **Password:** `password`

The seeder adds 12 sample runners (password `password`), runs, territories, pending and rejected claims, and reports around Purwokerto. Change the admin password before you share the app.

## Using the SQL file instead of migrations

`zonerun_mysql.sql` creates the same schema without Laravel. Use it either/or, not both:

- **Migrations (recommended):** run `php artisan migrate --seed`. Laravel tracks what has run and gives you sample data.
- **SQL file:** run `mysql -u root -p < zonerun_mysql.sql`. This skips the `migrations` table, so don't run `php artisan migrate` afterwards.

## Screens

| Menu | What it does |
|---|---|
| Dashboard | Claims waiting for review and open reports first, then stats, runs per day, and the biggest territories |
| Users | Search, filter by role or status, add, edit, ban or reinstate, delete |
| Activities | List runs, inspect a route on a map, see anti-cheat checks, mark valid / flagged / rejected |
| Territories | Map of every territory, filter by owner, remove a territory |
| Claim review | Preview a held claim on a map, approve (creates the territory) or reject with a reason |
| Reports | Handle player reports, optionally ban the reported user |
| Settings | Minimum claim area, auto-close distance, cheat thresholds, route delay, territory decay |

## Project structure

```
app/
  Http/
    Controllers/Admin/   AuthController, DashboardController, UserController,
                         ActivityController, TerritoryController, ClaimController,
                         ReportController, SettingController
    Middleware/          EnsureAdmin, HandleInertiaRequests
  Models/                User, Activity, RoutePoint, Territory, TerritoryClaim, Report, Setting
database/
  migrations/            Schema for all tables
  seeders/               DatabaseSeeder (sample data)
resources/
  css/app.css            ZoneRun theme on top of Bootstrap
  js/
    app.js               Inertia + Vue entry point
    format.js            Number, distance, pace, and date helpers
    Layouts/             AdminLayout (sidebar, flash messages)
    Components/          Modal, Pagination, StatusBadge, MapView
    Pages/               Login, Dashboard, Users/, Activities/, Territories/,
                         Claims/, Reports/, Settings/
  views/app.blade.php    Root template
routes/web.php           All admin routes under /admin
```

## Open decisions

These match the PRD and are not final:

- **Overlap and capture rule:** approved claims are stored as drawn, even if they overlap another territory. See the `TODO` in `ClaimController@approve`.
- **Settings values** are proposed defaults and are labelled "Proposed" in the UI.
- **Polygons** are stored as GeoJSON in JSON columns. Switch to a spatial column once you choose MySQL spatial or PostgreSQL with PostGIS.
- **Groups and challenges** are not included. They're postponed in the addendum.
- **Map tiles** come from OpenStreetMap through Leaflet. Check their tile usage policy before launch.

## Notes

- **Derived values:** pace is calculated from distance and duration, and territory colour comes from the owner (`users.color`). Neither is stored.
- **Estimated values:** steps and calories are estimates, and the UI labels them that way.
- **`route_points`** has no `created_at` or `updated_at` on purpose, because it's a high-volume table.
- **Versions:** Vue 3.6 is still a release candidate on npm, so this uses 3.5. Bootstrap 6 is in alpha, and Leaflet 2.0 was in alpha when I checked.
- **Testing:** the frontend builds with `vite build`. The PHP side hasn't been run yet, so if `migrate --seed` throws an error, send it over and it'll get fixed.
