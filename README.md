# Task Manager Assessment (Laravel 12)
A small task-management application built with Laravel 12, PHP 8.2+, MySQL, Blade, Bootstrap 5 and SortableJS.

## Features
- Create, edit and delete tasks.
- Store task name, priority and Laravel timestamps in MySQL.
- Drag and drop tasks; priorities are saved as consecutive values starting at 1.
- Create projects and filter the task list by project.
- Tasks can optionally be left unassigned (All / No project view).
- Server-side validation and database transactions for reordering.

## Requirements

- PHP 8.2 or newer
- Composer 2
- MySQL 8 (or a compatible MySQL/MariaDB version)
- Node.js and npm are optional; Bootstrap and SortableJS are loaded from CDNs in this starter.

## Installation

This ZIP contains the assessment application files to place into a fresh Laravel 12 installation. It does not include Laravel's framework or the `vendor` directory.

1. Firsty you need to unzip file and run composer install command:

```
   composer install 
   ```
2. Open PHPMyAdmin and Create a MySQL database with below command, for example:

   ```sql
   CREATE DATABASE task_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. In the Laravel project's `.env`,please put those updated detail  :

   ```dotenv
   APP_NAME="Task Manager"
   APP_ENV=local
   APP_KEY=
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=task_manager
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   Use your own MySQL username and password.

4. Generate the application key and run migrations:

   ```bash
   php artisan key:generate
   php artisan migrate
   ```

5. Start the local server:

   ```bash
   php artisan serve
   ```

6. Open <http://127.0.0.1:8000>.

## Using the application

1. Use **New project** to create a project.
2. Choose a project from the filter dropdown.
3. Add tasks to the selected project.
4. Drag tasks up or down. The new order is saved automatically and priorities become `1, 2, 3...`.
5. Use Edit or Delete on a task as needed.

The **All projects** view shows all tasks. Tasks without a project appear there and can be created by choosing the blank project option.

## Deployment

1. Provision a server with PHP 8.2+, Composer, MySQL and a web server (Nginx or Apache).
2. Upload the Laravel project and install production dependencies:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. Configure production `.env` values (`APP_ENV=production`, `APP_DEBUG=false`, correct `APP_URL` and database credentials).
4. Generate an application key if this is a new installation:

   ```bash
   php artisan key:generate
   ```

5. Run migrations:

   ```bash
   php artisan migrate --force
   ```

6. Point the web server document root to Laravel's `public` directory. Do not expose the project root.
7. Ensure `storage` and `bootstrap/cache` are writable by the web-server user.
8. Cache configuration and routes:

   ```bash
   php artisan config:cache
   php artisan route:cache
   ```

## Design notes

- `Task` belongs to `Project`; `Project` has many tasks.
- Tasks are ordered by `priority` within their project.
- Task creation appends to the selected project's list.
- Reordering is scoped to the currently selected project. The controller validates that the submitted IDs are exactly the tasks in that project before updating priorities, and wraps updates in a database transaction.
- Laravel's `created_at` and `updated_at` timestamps are maintained automatically.

## Suggested manual test checklist

- [ ] Create two projects.
- [ ] Add multiple tasks to each project.
- [ ] Confirm the project filter only shows the selected project's tasks.
- [ ] Create a task without a project and confirm it appears in All projects.
- [ ] Edit a task name and confirm it persists.
- [ ] Delete a task and confirm remaining priorities are consecutive.
- [ ] Drag tasks into a new order, refresh, and confirm the order persists.
- [ ] Try submitting an empty task name and confirm validation is shown.

## Assessment scope

This is intentionally a small, readable CRUD application. Authentication, user ownership, project editing/deletion, pagination and automated tests can be added if the assessment requires them, but are not necessary for the stated brief.
