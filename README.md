# eQueue

[![tests](https://github.com/kinuthia-mark/Equeue-project/actions/workflows/tests.yml/badge.svg)](https://github.com/kinuthia-mark/Equeue-project/actions/workflows/tests.yml)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![License: MIT](https://img.shields.io/badge/license-MIT-blue)

**A digital queue for any business where people wait their turn:** clinics, banks, salons, repair shops, offices. Customers get a ticket on their phone and wait wherever they like. Staff call the next person with one button, and a TV shows who should go where.

![Three phone screens: getting a ticket, waiting in line, and being called to Counter 1](docs/screenshots/phone.png)

## What it does

**Customers** need no account or app. They pick a service, get a number such as `C-008`, and see the line in front of them get shorter. When they are called, the whole screen tells them which counter to go to. Email is optional.

**Staff** choose their counter and press **Call next**. They can call someone again, mark them as done or as not here, and add walk-ins who have no phone.

**The TV board** shows the latest calls and who is next. It shows ticket numbers only, never names, and can play a chime.

**Admins** set the business name, colour, services, counters and staff in the browser.

![TV board with the newest call highlighted](docs/screenshots/board.png)

| Staff screen | Settings |
|---|---|
| ![Staff screen with the current ticket and the waiting list](docs/screenshots/staff.png) | ![Settings page for the business, services, counters and staff](docs/screenshots/settings.png) |

## Try it with Docker

```bash
git clone https://github.com/kinuthia-mark/Equeue-project.git
cd Equeue-project
docker compose up --build
```

Open <http://localhost:8000>. The TV board is at `/board`, and staff log in at `/login`:

| Account | Email | Password |
|---|---|---|
| Admin | `staff@example.com` | `password` |
| Staff | `counter@example.com` | `password` |

The demo is a made-up clinic. For a repair shop instead, start with an empty database: `docker compose down -v`, then `DEMO_BUSINESS=repairs docker compose up --build`.

**These demo accounts are public. Remove `DEMO_DATA` from `docker-compose.yml` before using eQueue for real.**

## Set it up for a business

You need PHP 8.2 or newer with SQLite, and Composer. There is no Node or build step.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan officer:create you@example.com --name="Your name"
php artisan serve
```

The first account is always an admin. Log in, open **Settings**, and add your services and counters.

Before going live, set these in `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_TIMEZONE`, and the `MAIL_` settings if you want emails and password resets.

Also add Laravel's scheduler to cron. It clears old customer details each day (the Docker image already runs it):

```
* * * * * cd /path/to/equeue && php artisan schedule:run >> /dev/null 2>&1
```

### Upgrading from the first version

Back up the database, then run `php artisan migrate`. Existing tickets and the five original services are kept, one "Counter 1" is created, and existing officers become admins. `/officer` redirects to `/staff`. The `/board/json` and `/status/{token}/json` addresses are gone.

## How it works

| Rule | How it is kept |
|---|---|
| Two people never get the same number | Numbers are given out in a transaction that locks the service, backed by a unique rule on date and number |
| Two staff never call the same person | Calling locks the counter and the next ticket |
| A counter serves one person at a time | Call next is refused until the current ticket is finished |
| Numbers restart every day | Every ticket stores its date, and every screen asks only for today's, so nothing has to run at midnight |
| An old page can't undo newer work | An action only applies if the ticket still has the status that page expected |
| Ticket links can't be guessed | Links use a random ID, not a number |
| Customer details aren't kept forever | Names and emails are cleared from tickets after 30 days; timings stay |

**Wait estimates** are the people ahead plus those being served, times the average of the last 20 visits for that service, shared between the counters that handle it. No-shows don't count. A new service starts at 5 minutes (`QUEUE_DEFAULT_SERVICE_MINUTES`).

**Live screens** use one small script, `public/js/equeue.js`. It fetches the page again every few seconds and swaps the parts that changed, so each screen is written once, in Blade. If the connection drops, the screen says so.

## Tests

```bash
php artisan test
vendor/bin/pint --test
```

GitHub runs the tests on PHP 8.2 and 8.3, checks the code style, and starts the Docker image on every push.

## Not included

Appointments, SMS, reports, multiple branches, and several businesses in one install.

## License

MIT. See [LICENSE](LICENSE). The Barlow fonts are under the [SIL Open Font License](public/fonts/README.txt).

Made by **Mark Kinuthia**, [github.com/kinuthia-mark](https://github.com/kinuthia-mark)
