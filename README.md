# TaskFlow — Laravel REST API

TaskFlow is a role-based project and task management application. This repository owns the REST API, authentication, database schema and task lifecycle rules. The separate Django worker updates overdue tasks in the same database; the React application consumes this API.

## Stack

Laravel 12, PHP 8.5 (local development), Laravel Sanctum, Composer, MySQL (target database). Local development was performed using MySQL through XAMPP; the production MySQL environment must be verified separately.

## Local setup (Windows PowerShell)

Prerequisites: PHP with PDO MySQL, Composer, and a running MySQL-compatible database. Create an empty database named `db_task_management_system` and a database user with appropriate privileges. Use a migration-capable account for schema setup.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Configure `.env` with your database settings and the following local URLs/session options. Do not commit the real `.env` file.

```dotenv
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://127.0.0.1:5173
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_task_management_system
DB_USERNAME=task_app
DB_PASSWORD=<your-local-password>
SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173,127.0.0.1:8000
SESSION_DRIVER=database
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

```powershell
php artisan config:clear
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Health endpoint: `http://127.0.0.1:8000/api/v1/health`.

## Demo accounts

The dedicated demo account emails are `admin@example.com` (ADMIN) and `user@example.com` (USER). These accounts must exist in the database; a fresh migration does not automatically guarantee their existence. An authorized operator can provision them using Laravel Tinker, hashing passwords with `Hash::make()` and setting roles on the server.

## API overview

All application paths below are relative to `/api/v1`. Session authentication uses Sanctum's stateful cookie flow. Obtain a CSRF cookie from `/sanctum/csrf-cookie` before login or registration, and include credentials and the XSRF header with state-changing requests.

| Method | Endpoint | Access |
|---|---|---|
| GET | `/health` | Public |
| POST | `/auth/register` | Public |
| POST | `/auth/login` | Public |
| POST | `/auth/logout` | Authenticated |
| GET | `/auth/me` | Authenticated |
| GET | `/projects` | Authenticated, scoped |
| GET | `/projects/{id}` | Authenticated, scoped |
| POST | `/projects` | Admin |
| PATCH | `/projects/{id}` | Admin |
| DELETE | `/projects/{id}` | Admin, empty projects only |
| GET | `/users` | Admin |
| GET | `/tasks` | Authenticated, scoped |
| GET | `/projects/{id}/tasks` | Authenticated, scoped |
| POST | `/projects/{id}/tasks` | Admin |
| GET | `/tasks/{id}` | Authorized users |
| PATCH | `/tasks/{id}` | Admin, eligible active tasks only |
| PATCH | `/tasks/{id}/status` | Admin or assignee, eligible active tasks only |
| PATCH | `/tasks/{id}/close` | Admin, overdue tasks only |

Successful responses use `success`, `message` and `data`; paginated lists return `data.items` and `data.pagination`. Validation errors include field errors where applicable.

## Business rules

- Admins manage projects and create, assign and edit eligible tasks. Regular users see assigned tasks and accessible projects.
- Statuses: `PENDING`, `IN_PROGRESS`, `DONE`, `OVERDUE`, `CLOSED`.
- Pending tasks may start or be completed; in-progress tasks may be completed before the deadline. An expired active task cannot be updated to in-progress or done even before the worker processes it.
- Django marks expired pending/in-progress tasks overdue. Overdue tasks cannot be restarted; only admins may close them.
- Projects containing tasks cannot be deleted. Task priorities are `LOW`, `MEDIUM`, `HIGH`.
- Task deadlines are transmitted as UTC ISO 8601 timestamps, e.g. `2027-01-01T12:00:00Z` (without milliseconds).

## Tests

```powershell
php artisan test
```

Previously recorded local result: 65 tests, 199 assertions, using SQLite test configuration. Re-run after checkout. This is not a substitute for production MySQL integration testing.

## Deployment

Configure the actual MySQL database, a unique `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, HTTPS URLs, permitted frontend origin and stateful Sanctum domains. Use secure cookies and a compatible same-site frontend/backend arrangement. Run `php artisan migrate --force` against the intended database, then serve through a production PHP web server with the document root set to `public/`. Run the Django worker separately against the same database. Never expose application secrets or real database credentials.
