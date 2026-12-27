# ABM College: Admin App

The application where the staff of ABM College manage users, students, teachers, branches, and what each person may do.

It is one of two applications that work on the same database:

| Application | Portal slug | Purpose | Local address |
| --- | --- | --- | --- |
| **Admin App** (this repository) | `ABM` | Users, roles, portals, branches, students, teachers, activity logs | http://127.0.0.1:8001 |
| Student Portal ([elara_student_mono](https://github.com/mmejaz/elara_student_mono)) | `STUDENT` | What a student sees and does | http://localhost:8003 |

> **This project owns the database.** Every migration and seeder for both applications is here, never in the Student Portal.

## Contents

- [Features](#features)
- [Technology](#technology)
- [Requirements](#requirements)
- [Installation](#installation)
- [Docker](#docker)
- [Environment settings](#environment-settings)
- [Commands](#commands)
- [Project structure](#project-structure)
- [How it works](#how-it-works)
- [Adding a module](#adding-a-module)
- [Routes](#routes)
- [Tests](#tests)
- [Going live](#going-live)
- [Troubleshooting](#troubleshooting)

## Features

### Modules

| Module | What it does |
| --- | --- |
| Dashboard | An overview of the college. The figures are sample data for now and are marked so on the page. |
| Students | Admission details, guardian, status and branch, with a login for the Student Portal |
| Teachers | Joining details, designation, qualification and branch |
| Branches | The campuses of the college |
| Portals | The applications of the college: link, maintenance mode, key link and pausing |
| Module Lookups | Shows or hides a module in a portal |
| Users | Accounts, roles, branches and profiles, and the devices a user is signed in on or has trusted |
| Activity Logs | Who changed what and when, with the old and new values |
| Roles | Roles of each portal and their permissions |
| Permissions | A read-only list. Permissions come from the code. |

### Account and security

- **Password & MFA:** change the password, and two-factor authentication with an authenticator app such as Google Authenticator, with recovery codes. An administrator can turn off a user's two-factor authentication.
- **Trusted devices:** after a correct code, a device can be trusted for 30 days. A Super Admin is asked for a code at every sign-in.
- **One device at a time:** signing in on another device or browser ends the earlier session, in both applications.
- **Encrypted emails** in the database.
- **Forgot password:** a reset link by email.

### Interface

- Tables with search and filters in the column headers, removable filter badges, and columns that can be hidden, pinned and copied.
- Every drawer has its own address, so it can be shared or reloaded.
- Theme settings: light, dark or system mode, colours, corner radius and compact layout.

## Technology

| Part | Used |
| --- | --- |
| Backend | PHP 8.3, Laravel 13, Laravel Fortify |
| Roles and history | spatie/laravel-permission, spatie/laravel-activitylog |
| Frontend | React 18, Ant Design 6, Tailwind CSS 4, React Router 6 |
| Data in the browser | TanStack Query (server data and sign-in), Redux Toolkit (theme settings) |
| Charts | @ant-design/charts |
| Build | Vite 4 |
| Database | MySQL 8, shared with the Student Portal |

## Requirements

- PHP 8.3 or later, with Composer
- Node.js and npm
- MySQL 8

## Installation

1. **Put both projects next to each other**, under exactly these folder names. The seeder and the Student Portal's tests look for them there.

   ```text
   www/
   ├── react_inside_laravel_with_antd/   this project
   └── abm_student/                      Student Portal
   ```

   ```bash
   git clone https://github.com/mmejaz/react_inside_laravel_with_antd.git
   git clone https://github.com/mmejaz/elara_student_mono.git abm_student
   cd react_inside_laravel_with_antd
   ```

2. **Install the packages.**

   ```bash
   composer install
   npm install
   ```

3. **Create the settings file.** Copy `.env.example` to `.env`, create an empty MySQL database, and fill in the `DB_*` settings and `APP_URL`.

4. **Create the key**, only once, on the first installation:

   ```bash
   php artisan key:generate
   ```

   Keep a safe copy of `APP_KEY`. Emails are encrypted with it: if it is lost or changed, they cannot be read again.

5. **Create the tables and the first data.**

   ```bash
   php artisan migrate --seed
   ```

6. **Start the app**, in two terminals:

   ```bash
   php artisan serve --port=8001
   ```

   ```bash
   npm run dev
   ```

7. Open http://127.0.0.1:8001 and sign in. With `APP_ENV=local` the seeder makes a Super Admin; the email and password are in `database/seeders/DevUserSeeder.php`.

8. Set up the Student Portal as its own README describes.

### What the seeder makes

| Always | Only with `APP_ENV=local` |
| --- | --- |
| Both portals, with their modules and permissions | A Super Admin login |
| Roles of the Admin App: Super Admin, Administrator, Teacher, Guardian, Alumni, Accountant, HR Manager | Two branches: Lahore and Multan |
| Role of the Student Portal: Student | Two students and two teachers |

Teacher, Guardian, Alumni, Accountant and HR Manager start without permissions. Choose them on the Roles page. Until then these users cannot sign in.

The seeder can be run again safely: it does not change what already exists.

## Docker

Docker runs both portals on one central MySQL. Vite stays outside, on the computer itself: it starts faster there, changes show at once, and Docker has less to do.

| Container | What it is | Address |
| --- | --- | --- |
| `web` | nginx, for both portals | http://127.0.0.1:8001 and http://localhost:8003 |
| `admin` | PHP of the Admin App | |
| `student` | PHP of the Student Portal | |
| `db` | The central MySQL 8.4 | `127.0.0.1:3308` |
| `phpmyadmin` | Only when asked for | http://127.0.0.1:8081 |

### The first time

1. Put both projects next to each other and install their packages, as in steps 1 and 2 of [Installation](#installation). Composer and npm run on the computer, not in Docker.
2. Make the `.env` of both projects. These must be the same in both:

   ```ini
   APP_KEY=the same key
   DB_HOST=127.0.0.1
   DB_PORT=3308
   DB_DATABASE=abm
   DB_USERNAME=abm
   DB_PASSWORD=a password of your own
   ```

   The database is made with this name, user and password when it starts for the first time. Changing them later in `.env` does not change the database.

3. Start everything, and make the tables:

   ```bash
   docker compose up -d
   docker compose exec admin php artisan migrate --seed
   ```

   The first start copies `vendor/` into Docker, which takes about a minute. Until then the pages answer "502 Bad Gateway".

### Every day

On Windows, double-click `start.cmd`. It starts Docker Desktop, the containers, and Vite for both projects in two minimized windows. What already runs is left alone. The commands for each part:

| Command, in this project | What it does |
| --- | --- |
| `docker compose up -d` | Starts both portals and the database |
| `npm run dev` | Starts Vite. Run it in each project you work on |
| `docker compose stop` | Stops everything. The data stays |
| `docker compose restart admin student` | After `composer install` or `composer update`, to take over the new packages |
| `docker compose exec admin php artisan ...` | An artisan command in the Admin App (`student` for the other) |
| `docker compose logs -f admin student` | Shows PHP's messages |
| `docker compose --profile tools up -d phpmyadmin` | Starts phpMyAdmin. Sign in with `DB_USERNAME` and `DB_PASSWORD` |

To work without Vite, run `npm run build` in both projects once.

> `docker compose down -v` deletes the central database with all its data. `docker compose down` without `-v` keeps it.

This setup is for development. The code is mounted from the computer, so a change in PHP shows within two seconds, without a new build.

## Environment settings

| Setting | Value |
| --- | --- |
| `APP_KEY` | The same in both applications. **Never change it** once there is data. |
| `APP_URL` | The real address of this app, locally `http://127.0.0.1:8001`. The links in emails start with it. |
| `PORTAL_SLUG` | `ABM`. The portal this app runs as. |
| `DB_*` | The MySQL database, the same in both applications. |
| `SESSION_DRIVER` | `database`, in both applications. The one-device rule depends on it. |
| `MAIL_*` | The mail server, for the password reset emails. |

Never commit `.env`.

## Commands

| Command | What it does |
| --- | --- |
| `php artisan serve --port=8001` | Starts the backend |
| `npm run dev` | Starts Vite on port 5173 |
| `npm run build` | Builds the frontend for the live site |
| `php artisan migrate` | Runs new migrations, for both applications |
| `php artisan modules:sync` | Writes this app's modules and their permissions to the database |
| `php artisan test` | Runs the tests |
| `php artisan migrate:fresh --seed` | **Deletes all data of both applications** and starts again. For local use; blocked in production. |

## Project structure

```text
compose.yaml            Both portals and the database in Docker
docker/                 The PHP image and the nginx settings

app/
├── Actions/Fortify/    Sign-in, password change and password reset
├── Auth/               Finds a user by the hash of the email
├── Casts/              Encrypts and decrypts the email
├── Console/Commands/   modules:sync
├── Contracts/          What a model needs to have a history
├── Http/
│   ├── Controllers/    Thin: they call a service and return a response
│   ├── Middleware/     Portal closed, portal access
│   ├── Requests/       Validation
│   ├── Resources/      The shape of the JSON
│   └── Responses/      The answer of the password reset form
├── Listeners/          One device, trusted devices, two-factor history
├── Models/             Eloquent models
├── Policies/           Who may do what with a record
├── Rules/              Unique email, by its hash
├── Services/           The business logic
└── Support/            The current portal and branch

database/
├── migrations/         All tables, for both applications
└── seeders/            First data, for both applications

resources/js/
├── components/         Shared components: topbar, drawers, tables, theme
├── config/             Navigation, modules, themes, query client
├── gateway/            Requests to Laravel
├── hooks/              Sign-in, server data, permissions, tables
├── layouts/            The page frame with sidebar and topbar
├── modules/            One folder per module, with its pages and components
├── routes/             The React routes
├── store/              Redux: theme settings
└── utils/              Small helpers
```

### Conventions

- Controllers stay thin. The logic goes in `app/Services`, with Eloquent and without raw SQL.
- Input is checked in a form request, access in a policy, and the JSON is shaped by a resource.
- Every change goes through `ActivityService::track()`, so it shows in the activity logs.
- Server data goes through TanStack Query (`hooks/useResource.js`). Redux is only for the theme settings.
- The design uses Ant Design and Tailwind utilities, without custom CSS.
- Models, services and sign-in code are shared with the Student Portal by copy. Change such a file in both projects.

## How it works

### Portals, roles and permissions

A portal is one application. A role belongs to one portal, so each user can have a different role in each. The role decides which portal a user can enter; there is no separate setting for it.

- A user can sign in to a portal only with at least one permission there.
- Permissions are written in each module's `module.json`, for example `students.view`, and are copied to the database by `php artisan modules:sync`.
- A Super Admin may do everything, but can sign in to the Admin App only.
- The default roles cannot be renamed or deleted. Their permissions can be changed.

### Branches

Users, students and teachers belong to branches. A model with a `branch_id` uses the `BelongsToBranch` trait, and its queries are then limited to the branches of the signed-in user. The dropdown in the topbar limits the pages to one branch. A Super Admin sees every branch.

### People

A student or teacher is a user (the login), a shared profile (personal details) and a row in `students` or `teachers` (what belongs to the college, such as the admission number and the branch).

### Sign-in

Fortify handles sign-in with a normal Laravel session, so there are no API tokens. The React app calls the endpoints under `/api`, which are defined in `routes/web.php` because they need that session. When a session has ended, the page goes to the login screen by itself once the user returns to the tab.

### Encrypted emails

`users.email` is stored encrypted, so `where('email', ...)` finds nothing. Users are looked up by the `email_hash` column, with `EncryptedEmail::hash()`. Unique emails are checked with the `UniqueEmail` rule.

### Closing a portal

Both are switched on the Portals page. The Admin App cannot close itself.

| | Maintenance | Paused |
| --- | --- | --- |
| For | A short job | Closing the portal until further notice |
| Key link | Lets you in | Does not work |
| Message | The one written for the portal | A fixed message |

## Adding a module

1. Create `resources/js/modules/<name>/` with a `pages` folder and a `module.json`:

   ```json
   {
       "key": "programs",
       "label": "Programs",
       "path": "/programs",
       "page": "ProgramsPage",
       "permissions": ["view", "add", "edit", "delete"],
       "menu": {
           "group": "Academics",
           "icon": "ReadOutlined",
           "order": 14
       }
   }
   ```

2. Write the page in `pages/ProgramsPage.jsx`. Its route and menu entry come from `module.json`. An icon that is not used yet must first be added to `ICONS` in `resources/js/config/navigation.jsx`.
3. Add the migration, model, policy, service, form request, resource and controller, and the routes in `routes/web.php`.
4. Add the model to `ActivityService::RECORDS`, so it gets a history.
5. Run `php artisan migrate` and `php artisan modules:sync`.
6. Give the new permissions to a role on the Roles page, and add tests.

A module of the Student Portal is made in that project, but its migration goes here.

## Routes

All of these need a signed-in user, and the permission of their module.

| Address | Purpose |
| --- | --- |
| `/api/user` | The signed-in user with their permissions |
| `/api/profile`, `/api/profile/picture` | One's own profile and picture |
| `/api/two-factor` | The state of one's two-factor authentication |
| `/api/users`, `/api/roles`, `/api/portals`, `/api/branches`, `/api/students`, `/api/teachers` | List, view, add, edit and delete |
| `/api/permissions` | List and view |
| `/api/modules` | List, view, show and hide |
| `/api/users/{user}/session`, `/api/users/{user}/trusted-devices` | A user's current sign-in and trusted devices |
| `/api/activity-logs`, `/api/{resource}/{id}/activities` | All changes, and those of one record |

Sign-in, sign-out, password and two-factor endpoints come from Fortify. `php artisan route:list` shows them all. Every other address opens the React app.

## Tests

```bash
php artisan test
```

The tests use an in-memory SQLite database and refuse to start on any other, so the real data is safe.

## Going live

- [ ] `APP_ENV=production` and `APP_DEBUG=false`, set **before** seeding, so that no development logins are made
- [ ] `APP_URL` is the real `https://` address
- [ ] `APP_KEY` is set, the same in both applications, with a safe backup
- [ ] `SESSION_DRIVER=database` and `SESSION_SECURE_COOKIE=true`
- [ ] A working mail server in `MAIL_*`
- [ ] `composer install --no-dev --optimize-autoloader` and `npm run build`
- [ ] `php artisan migrate --seed --force`
- [ ] The first Super Admin is made, as described below
- [ ] The Student Portal's link is set on the Portals page

### The first Super Admin

The seeder makes no login on a live site. Open `php artisan tinker` and run this with the real name and email:

```php
$user = App\Models\User::create(['name' => 'Full Name', 'email' => 'name@example.com', 'password' => Hash::make(Str::password(32))]);
$user->syncRoles('Super Admin');
```

Then choose a password with **Forgot password?** on the login page, and turn on two-factor authentication.

## Troubleshooting

| Problem | Likely cause |
| --- | --- |
| Correct password, but sign-in is refused | The user's role has no permission in this portal, or `APP_KEY` was changed |
| Signed out again and again | The same user is signed in on another device, or `SESSION_DRIVER` is not `database` |
| "Page expired" (419) while both apps are open | Both run on the same host name. Open this one at `127.0.0.1` and the Student Portal at `localhost` |
| "502 Bad Gateway" in Docker | PHP is still starting. See `docker compose logs admin student` |
| A blank page | Vite is not running (`start.cmd` starts it), or `npm run build` has not been run |
| A new module does not show | Run `php artisan modules:sync`, give a role the permission, and check that the module is not hidden in Module Lookups |
| Links in emails open the wrong site | `APP_URL` is wrong |
| Tests refuse to start | The settings are cached. Run `php artisan config:clear` |
