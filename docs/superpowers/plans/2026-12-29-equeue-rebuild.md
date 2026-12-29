# eQueue Rebuild Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Any business can set up eQueue in the browser and run a day's queue from it.

**Architecture:** Keep the Laravel app and its locked queue transactions. Move services from config to the database, add counters and daily numbering, and replace every screen with Blade, one CSS file and small plain JavaScript files.

**Tech Stack:** PHP 8.2+, Laravel 12, Blade, SQLite by default, PHPUnit 11, Pint.

**Spec:** `docs/superpowers/specs/2026-12-29-equeue-rebuild-design.md`

## Global Constraints

- No front-end framework, npm package or build step. Fonts are served from the app.
- Colours: paper `#F7F5EF`, ink `#16150F`, muted `#6B675B`, line `#D8D3C4`, signal `#FFB000`.
- Type: Barlow Condensed for numbers and headings, Barlow for text.
- Copy: short, plain, sentence case. No sector, flag or "Kenya" in the interface.
- The board and its JSON never contain a name or email.
- "Today" means the app time zone, `config('app.timezone')`.
- Each task ends with `php artisan test` and `vendor/bin/pint --test` passing, then a commit.

## Review Focus

- A stale staff page presses Done or No-show twice: the second press shows an error and changes nothing (Task 2).
- A service is switched off while people wait: they can still be called, but nobody new can join (Task 2).
- A ticket link is opened the next day: it says the ticket was for an earlier day and offers a new one (Task 3).
- A counter is switched off while serving someone: that ticket can still be finished, but the counter can't call again (Task 5).
- An accent colour that isn't a hex value is rejected, because it is printed into CSS (Task 6).

## Task 0: Approve the look

Mockups live outside the repo in `revamp-workfiles/equeue-mockups/`. Mark approves them before Task 3 starts.

### Task 1: Data

**Files:** create one migration, `app/Models/{Setting,Service,Counter}.php` and factories; modify `QueueEntry`, `User`, their factories and `CreateOfficer`; test `tests/Feature/DataTest.php`.

**Produces:**
- `Setting::current(): Setting` with `business_name`, `accent`, `accepting` (bool)
- `Service` with `name`, `slug`, `prefix`, `active`, `sort`; `Service::open(): Collection` (active, sorted)
- `Counter` with `name`, `active`; `services(): BelongsToMany`
- `QueueEntry`: `NO_SHOW = 'no_show'`, `queue_date`, `counter_id`, `last_called_at`, `counter(): BelongsTo`, `scopeToday($query)`
- `User`: `is_admin`, `active` (bools)

- [ ] Write failing tests: `test_same_number_is_allowed_on_different_days_only`, `test_name_and_email_can_be_empty`, `test_existing_install_keeps_its_services_and_staff_become_admins` (roll back the migration, insert an old-shape user and ticket, migrate, assert 5 services, one "Counter 1" linked to all 5, `is_admin` true, `queue_date` equal to the ticket's created date), `test_new_install_starts_with_no_services`
- [ ] Run `php artisan test --filter=DataTest`; expect failures for missing tables
- [ ] Write the migration. The five old services are listed inside it, since the config file goes away. They are copied only when users or tickets already exist
- [ ] Add `officer:create --admin`; the first account is always an admin
- [ ] Run all tests; commit

### Task 2: Queue rules

**Files:** modify `QueueEntry`; test `tests/Feature/QueueRulesTest.php`. Delete `config/services_list.php`; move its two number settings to `config/equeue.php`.

**Produces:**
- `QueueEntry::join(Service $service, ?string $name, ?string $email): self`
- `QueueEntry::callNext(Counter $counter): ?self`
- `recall(): bool`, `complete(): bool`, `noShow(): bool`, `leave(): bool`; false when the status doesn't allow it
- `peopleAhead(): int`, `estimatedWaitMinutes(): ?int`

- [ ] Write failing tests: numbering restarts at `001` the next day; a counter only calls services it handles, oldest first; a counter already serving gets null; two counters calling get different tickets; an inactive counter gets null; recall changes `last_called_at` but not `called_at`; no-shows are left out of the average; yesterday's waiting tickets are never called; a second `complete()` or `noShow()` returns false; a switched-off service can still be called
- [ ] Implement inside transactions, locking the counter row and then the ticket. Estimate = (people ahead + tickets being served) x average / active counters handling the service, with a minimum of one counter
- [ ] Run all tests; commit

### Task 3: Look and customer screens

**Files:** create `public/css/equeue.css`, `public/fonts/`, `public/js/ticket.js`; replace `layouts/app`, `applicant/form`, `applicant/status`, `auth/*`, `emails/now-serving`; modify `ApplicantController`; delete `welcome.blade.php`.

**Consumes:** Task 1 models, Task 2 `join()` and `leave()`.
**Produces:** ticket JSON `{status, ahead, estimate, counter, line, last_called_at}`, where `line` is a list of ticket numbers only.

- [ ] Write failing tests: joining without an email works and sends no mail; `accepting = false` hides the form and refuses a post; a called ticket shows its counter name; yesterday's ticket shows the earlier-day message; ticket JSON has no names; a wrong password shows an error
- [ ] Build the screens to match the approved mockup; run all tests; commit

### Task 4: TV board

**Files:** replace `board.blade.php`; create `public/js/board.js`; modify `BoardController`.

**Produces:** board JSON `{calls: [{number, service, counter, called_at}], next: [number]}`, newest `last_called_at` first, at most 6 calls and 8 next.

- [ ] Write failing tests: newest call first; recall moves a ticket to the top; no names or emails; yesterday's calls are absent
- [ ] Build the board and the optional chime; run all tests; commit

### Task 5: Staff screen

**Files:** create `StaffController`, `staff/show.blade.php`, `public/js/staff.js`, `EnsureActiveUser` middleware; delete `OfficerController` and its view; update routes.

**Produces:** `/staff`, `/staff/json`, and POST `/staff/counter`, `/staff/call-next`, `/staff/{entry}/recall|complete|no-show`, `/staff/walk-in`. `/officer` redirects to `/staff`. The chosen counter is kept in the session.

- [ ] Write failing tests: guests are sent to login; a deactivated user is logged out; calling needs a counter; staff can't finish another counter's ticket; walk-in with no email works; a counter switched off while serving can finish but not call; a mail failure doesn't undo the call
- [ ] Build it; run all tests; commit

### Task 6: Settings

**Files:** create `SettingsController`, `settings/index.blade.php`, `EnsureAdmin` middleware; test `tests/Feature/SettingsTest.php`.

- [ ] Write failing tests: non-admins get 403; prefixes are unique, 1 to 3 capital letters; accent must match `/^#[0-9A-Fa-f]{6}$/`; services and counters with tickets can be switched off but not deleted; the last active admin can't be deactivated or lose admin
- [ ] Build it. With no services or counters yet, show what to set up first; run all tests; commit

### Task 7: Clean-up, demo and docs

**Files:** `routes/console.php`, `DatabaseSeeder`, `README.md`, `docs/screenshots/`, `composer.json`, `Dockerfile`, `.github/workflows/tests.yml`; delete `package.json`, `package-lock.json`, `vite.config.js`, `resources/{css,js,sass}`.

- [ ] Write a failing test for `equeue:forget-customers`: clears name and email on tickets older than 30 days and keeps their timings
- [ ] Schedule it daily; rewrite `composer dev` to run without npm or npx
- [ ] Seed "Demo Clinic", with "Demo Repairs" as a second example (`DEMO_BUSINESS=repairs`)
- [ ] Update the README, the CI page checks and the Docker setup, including the scheduler
- [ ] Check every screen in a browser at 375, 1366 and 1920 px wide, then replace the screenshots
- [ ] Run all tests, Pint, `composer audit --locked`; commit
