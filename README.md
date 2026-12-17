# Fitness API

Fitness API is a Laravel application that provides the backend foundation for a fitness application. It currently includes the Laravel web scaffold, an authenticated API route for the current user, SQLite database support, Sanctum personal access tokens, and role/permission support.

## Technology stack

### Backend

| Package | Version | Purpose |
| --- | --- | --- |
| PHP | `^8.3` | Application runtime |
| Laravel Framework | `13.48.0` | HTTP routing, Eloquent ORM, validation, sessions, queues, and application services |
| Laravel Sanctum | `4.5.0` | API authentication and personal access tokens |
| Laravel Tinker | `3.2.0` | Interactive Laravel REPL |
| Spatie Laravel Permission | `8.6.5` | Roles and permissions |
| Carbon | Transitive dependency | Date and time handling |

### Frontend build

| Package | Version | Purpose |
| --- | --- | --- |
| Vite | `^8.0.0` | Frontend asset bundler |
| Laravel Vite Plugin | `^3.1` | Laravel and Vite integration |
| Tailwind CSS | `^4.0.0` | Utility-first CSS framework |
| `@tailwindcss/vite` | `^4.0.0` | Tailwind CSS Vite integration |
| Concurrently | `^10.0.3` | Running development processes together |
| `@laravel/multiplex` | `^0.4.1` | Optional Laravel frontend integration |

### Development and testing

| Package | Version | Purpose |
| --- | --- | --- |
| Pest | `5.4.0` | PHP test framework |
| Pest Laravel | `5.0.1` | Laravel-specific Pest integration |
| Laravel Pint | `1.33.0` | PHP code formatter |
| Laravel Boost | `2.11.1` | Laravel-aware AI development tools and guidelines |
| Laravel Pail | `1.3.0` | Live application log tailing |
| Laravel Pao | `1.1.6` | Agent-optimized test output |
| Faker | `1.24.1` | Test and seed data generation |
| Mockery | `1.6.15` | PHP test doubles |
| Collision | `8.9.6` | Readable command-line test and CLI output |

## Requirements

- PHP `8.3` or newer
- Composer `2`
- Node.js and npm
- SQLite, MySQL, or PostgreSQL

The repository is configured for SQLite by default.

## Installation

From the project directory:

```bash
composer run setup
npm install
npm run build
```

The setup script:

1. Installs Composer dependencies.
2. Creates `.env` when it does not exist.
3. Generates the application key.
4. Runs database migrations.
5. Installs npm dependencies.
6. Builds frontend assets.

For a manual setup:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm install
npm run dev
```

## Running the application

Run the Laravel server:

```bash
php artisan serve
```

By default, the application is available at `http://127.0.0.1:8000`.

Run the frontend asset watcher in another terminal:

```bash
npm run dev
```

To run the application, queue worker, and Vite together using the Laravel development command:

```bash
composer run dev
```

## Configuration

The main environment settings are defined in `.env`. Copy `.env.example` to `.env` before local setup.

Important defaults include:

| Setting | Default |
| --- | --- |
| Application URL | `http://localhost:8000` |
| Database | SQLite |
| Session storage | Database |
| Queue connection | Database |
| Cache storage | Database |
| Mail transport | Log |
| Frontend build | Vite |

The permission package configuration is in `config/permission.php`. Sanctum configuration is in `config/sanctum.php`.

## Routes

| Method | URI | Middleware | Description |
| --- | --- | --- | --- |
| `GET` | `/` | None | Renders the Laravel welcome view |
| `GET` | `/api/user` | `auth:sanctum` | Returns the authenticated user |

Inspect all application routes with:

```bash
php artisan route:list --except-vendor
```

## Database

The application uses SQLite by default. The SQLite database file is `database/database.sqlite`.

Current migrations create:

- `users`
- `password_reset_tokens`
- `sessions`
- `cache` and `cache_locks`
- `jobs`, `job_batches`, and `failed_jobs`
- `personal_access_tokens`
- Spatie permissions tables:
  - `permissions`
  - `roles`
  - `model_has_permissions`
  - `model_has_roles`
  - `role_has_permissions`

Run migrations:

```bash
php artisan migrate
```

Reset and reseed the database:

```bash
php artisan migrate:fresh --seed
```

The default seeder creates a test user:

```text
Name: Test User
Email: test@example.com
```

The seeder does not set a custom password; update it or use a factory when creating development credentials.

## Models

### `App\Models\User`

The `User` model extends Laravel's authenticatable user model. It currently uses:

- Factory support
- Database notifications
- Email verification timestamp casting
- Automatic password hashing
- Hidden `password` and `remember_token` attributes

The model is also compatible with the Spatie Laravel Permission package.

## Project structure

```text
app/
  Http/Controllers/  Application controllers
  Models/            Eloquent models
  Providers/         Laravel service providers
bootstrap/           Application and package bootstrapping
config/              Application package configuration
database/
  factories/         Model factories
  migrations/        Database schema migrations
  seeders/           Database seeders
public/              Public entry point and built assets
resources/
  css/               Tailwind CSS source
  js/                JavaScript entry point
  views/             Blade templates
routes/
  api.php            API routes
  console.php        Console routes
  web.php            Web routes
tests/
  Feature/           HTTP feature tests
  Unit/              Unit tests
```

## Testing

Run the test suite:

```bash
php artisan test
```

Or use Pest directly:

```bash
vendor/bin/pest
```

Run a focused test file:

```bash
php artisan test --compact tests/Feature/ExampleTest.php
```

## Code quality

Format PHP files with Laravel Pint:

```bash
vendor/bin/pint --dirty --format agent
```

## Useful commands

```bash
php artisan about                 # Application summary
php artisan route:list            # Registered routes
php artisan migrate               # Run pending migrations
php artisan migrate:status        # Migration status
php artisan db:seed               # Run seeders
php artisan tinker                # Open the Laravel REPL
php artisan pail                  # Tail application logs
php artisan boost:install         # Configure Laravel Boost tools
npm run dev                       # Start the Vite development server
npm run build                     # Build frontend assets for production
```

## License

This project is licensed under the MIT License.
