# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Common commands

### Initial setup (local PHP)
```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

### Code style / lint
```bash
./vendor/bin/pint
# check-only
./vendor/bin/pint --test
```

### Tests
```bash
# full suite
php artisan test

# single test file
php artisan test tests/Feature/Auth/AuthenticationTest.php

# single test method
php artisan test tests/Feature/Auth/AuthenticationTest.php --filter test_users_can_logout
```

### Database / maintenance
```bash
php artisan migrate:fresh --seed
php artisan optimize:clear
php artisan tinker
```

### Scheduler and project commands
```bash
# run scheduler loop locally
php artisan schedule:work

# MangaDex sync commands
php artisan cron:mangadex-latest
php artisan cron:mangadex-series

# utility commands in this repo
php artisan app:rebuild-comment-reply-count
php artisan app:set-user-role {userId} {role}
php artisan app:update-user-view-count
```

### Swagger / API docs
```bash
# generate OpenAPI docs
php artisan l5-swagger:generate
```

Notes:
- Swagger UI is available at `/api/documentation`.
- Dev defaults in `.env`/`.env.example` set `L5_SWAGGER_GENERATE_ALWAYS=true` and `L5_SWAGGER_CONST_HOST="${APP_URL}/api"`.

### Docker
```bash
# compose stack from repository
docker compose up -d
docker compose down

# optional local image build from Dockerfile
docker build -t truyendex-api .
```

Notes:
- `docker-compose.yml` runs `zennomi/truyendex-api:latest` for `app` (not a local source bind-mount workflow).
- The `Dockerfile` runs php-fpm + nginx + supervisor and starts `php artisan schedule:work` inside the container.

## High-level architecture

### Bootstrap and middleware pipeline
- Laravel 11 app bootstrap is in `bootstrap/app.php`.
- Routing is registered from:
  - `routes/web.php`
  - `routes/api.php`
  - `routes/console.php`
- API middleware is prepended with:
  - `App\Http\Middleware\EnsureFrontendRequestsAreStateful` (Sanctum SPA cookie auth)
  - `App\Http\Middleware\SaveUserLastActivity` (updates `users.last_activity_at` periodically)
- `verified` alias points to `App\Http\Middleware\EnsureEmailIsVerified` (returns JSON `409` when unverified).

### Route structure
- `routes/web.php` loads `routes/auth.php` (register/login/logout/password reset/email verify/social login).
- `routes/api.php` contains domain API routes:
  - Public: comments list/recent/fetch-reply, series homepage, discussion list/show
  - `auth:sanctum`: `/api/user`
  - `auth:sanctum` + `verified`: read-list sync, profile changes, follow actions, comment write actions, discussion create
- `routes/console.php` schedules:
  - `cron:mangadex-latest` every minute
  - `cron:mangadex-series` every two minutes
  - `telescope:prune` daily

### Core domain model
- `User` (`app/Models/User.php`):
  - `Authenticatable`, `MustVerifyEmail`, Spatie `HasRoles`
  - includes `socialite_providers`, `last_activity_at`, role display accessor
- `Series` (`app/Models/Series.php`): UUID-identified series with latest chapter metadata and comment count
- `Chapter` (`app/Models/Chapter.php`): UUID-identified chapter belonging to `Series`
- `Comment` (`app/Models/Comment.php`): polymorphic comments (`Series` / `Chapter` / `Discussion`), parent/replies model, soft deletes
- `Discussion` (`app/Models/Discussion.php`): forum thread-like model, soft deletes
- `ReadList` (`app/Models/ReadList.php`): follow relation (`user_id`, `series_uuid`) with unique composite key

Schema patterns from migrations:
- Public content entities use UUIDs (`series`, `chapters`, `discussions`).
- Comments currently use numeric polymorphic IDs (`commentable_type` + `commentable_id`) after migration from UUID morphs.
- Denormalized counters exist on multiple tables:
  - `users.comment_count`
  - `series.comment_count`
  - `chapters.comment_count`
  - `comments.reply_count`

### Service-oriented business logic
- `app/Services/CommentService.php` centralizes comment logic:
  - list/recent/fetch replies
  - create/update/delete
  - transactionally maintains denormalized counters
  - sanitizes content via Purifier
- `app/Services/ReadListService.php` centralizes follow/unfollow and read-list querying.

Controllers in `app/Http/Controllers/Pub/*` are mostly thin request/response layers delegating to services/models.

### Auth, authorization, and access control
- Auth is session-based with Sanctum stateful domain configuration (`config/sanctum.php`).
- CORS allows configured frontend origins (`config/cors.php`, `FRONTEND_URL`, `FRONTEND_ALT_URLS`).
- Roles/permissions use Spatie Permission (`config/permission.php`, `app/Enums/RolesEnum.php`).
- `CommentPolicy` and `DiscussionPolicy` grant admin/moderator bypass via `before()` and enforce own-resource permissions otherwise.
- Turnstile validation (`Rule::turnstile()`) is enforced in several auth flows (login/register/password reset/verification resend).

### External integrations and background sync
- MangaDex sync commands:
  - `app/Console/Commands/MangadexLatest.php` fetches latest Vietnamese chapters and upserts chapters/series latest fields.
  - `app/Console/Commands/UpdateMangadexSeries.php` syncs series metadata updates.
- Social login: Google via Socialite (`app/Traits/Socialite/Google.php`).
- Read-list import mapping API call in `UserController::syncReadList()`.
- Analytics integration via Spatie Analytics (`config/analytics.php`, service account JSON under `storage/app/analytics`).
- Avatar uploads are processed with Intervention Image and stored via Laravel filesystem.

### Telescope and environment-specific behavior
- Providers: `bootstrap/providers.php` registers `AppServiceProvider` and `TelescopeServiceProvider`.
- Telescope is role-gated in non-local environments (`viewTelescope` requires admin role).
- `AppServiceProvider` derives frontend domain from the current host and adjusts:
  - forced HTTPS in production
  - `app.frontend_url`
  - `session.domain`

### Seeder / migration caveat
- `DatabaseSeeder` currently calls `UserSeeder` only.
- Roles/permissions are defined in `RoleAndPermissionSeeder` and also conditionally seeded from migration `2025_03_11_101045_add_new_permissions.php` if roles are missing.
- `UserSeeder` creates an admin user and assigns admin role.

## Repository-specific implementation notes
- Keep controller code thin; place multi-step domain rules in service classes (`app/Services`).
- For comment changes, preserve transactional counter updates across `comments`, `users`, `series`, and `chapters`.
- For API auth behavior changes, verify interactions among `bootstrap/app.php`, `config/sanctum.php`, `config/cors.php`, and `AppServiceProvider` together.