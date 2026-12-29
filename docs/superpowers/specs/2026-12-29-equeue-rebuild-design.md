# eQueue rebuild: design

Status: proposed, waiting for Mark's approval.

## Intent

Mark asked to rebuild everything, including the look, for "basically any business that would benefit from queuing": clinics, banks, salons, repair shops, offices. Today the app is written for one Kenyan government office, with its services fixed in code.

Goal: a business can install eQueue, set its own name, services and counters without touching code, and run a day's queue from it. The same install works as a demo for possible clients.

## Goals

- Nothing in the app names a sector or looks like a government site.
- An admin sets up the business, services, counters and staff in the browser.
- Customers are told which counter to go to.
- Staff can handle people who don't show up.
- One distinctive look across phone, staff screen and TV.

## Non-goals

- Several businesses in one install, sign-up or billing
- SMS or WhatsApp messages
- Appointments, multiple branches, reports
- Moving a ticket between services

## Anti-goals

- Slower for staff than calling out names
- Any name, email or phone number on the TV board
- Invented clients, reviews or usage numbers in the demo

## Approaches

1. **Keep the queue engine, rebuild around it (recommended).** Keep the locked transactions for numbering and "call next", the random ticket links, the wait estimates and the tests. Replace every screen, and add counters, no-shows, daily numbers and settings. Trade-off: some existing code shapes remain.
2. **Rewrite from an empty Laravel project.** Clean start, but it rebuilds logic that already works and is tested, with no visible gain.
3. **One hosted service for many businesses.** Best if it sells, but it needs accounts, data separation and billing before the first customer. One install per business can be sold first.

## Screens

**Join (`/`)**: business name; services as a list of large choices with people waiting and estimated minutes; name; optional email. If the business is closed to new tickets, it says so and hides the form.

**Ticket (`/status/{token}`)**: ticket fills the phone screen: number, service, people ahead, estimated minutes. When called, the whole screen changes to "Go to Counter 3". Also has states for served, missed, left, and a ticket from an earlier day. Updates by polling, as now.

**TV board (`/board`)**: the latest calls as rows, newest first, `PR-007 > Counter 3`; next numbers below; clock; join address. An optional chime, switched on by a click because browsers block sound until then. Must be readable at 1080p from across a room.

**Staff (`/staff`)**: pick a counter once per session. Then: the current ticket, one main **Call next** button, and **Recall**, **No-show**, **Done**. Call next is unavailable until the current ticket is finished. The waiting list refreshes itself. Staff can add a walk-in who has no phone.

**Settings (`/settings`, admins only)**: business name, accent colour, open/closed; services (name, prefix, active); counters (name, active, services handled); staff accounts (add, deactivate, set admin).

**Login and password reset**: same look, with visible errors.

## Rules

- **Statuses:** waiting, in_service, completed, cancelled, plus new `no_show`.
- **Calling:** a counter calls the oldest waiting person among the services it handles. A counter serves one ticket at a time.
- **Recall:** announces the same ticket again on the TV and the phone. It doesn't change its place or first call time.
- **No-show:** ends the ticket. It is never used in the average service time.
- **Daily numbers:** numbering restarts each day in the app's time zone. Lists, estimates and the board only use today's tickets, so nothing needs to run at midnight.
- **Services and counters** that have tickets are deactivated, not deleted.
- **Prefixes** are unique, so no two tickets share a number on the same day.
- **Admin safety:** the last active admin can't be deactivated or lose admin.
- **Privacy:** names and emails are cleared from tickets older than 30 days; timings are kept. This runs once a day from Laravel's scheduler, which the README must explain how to set up.

## Data

- `settings`: one row with business name, accent colour, accepting tickets
- `services`: name, slug, prefix, active, sort order
- `counters`: name, active; linked to services by `counter_service`
- `queue_entries`: add `queue_date`, `counter_id`, `last_called_at`; make `name` and `email` nullable; replace the all-time unique `queue_number` with unique (`queue_date`, `queue_number`)
- `users`: add `is_admin`, `active`

Migrations keep existing data. `queue_date` is filled from `created_at`, the five current services are copied from `config/services_list.php`, one "Counter 1" is created for them, and existing officers become admins so nobody is locked out.

`officer:create` stays as the way to make the first account and gets an `--admin` option.

## Look

The idea is a printed queue ticket. It comes from the product and suits any sector.

- **Colour:** paper `#F7F5EF`, ink `#16150F`, muted `#6B675B`, line `#D8D3C4`, and one signal colour, amber `#FFB000`, used only for "you are being called" and the main action. The admin can change the signal colour; text on it switches between ink and white for contrast.
- **Type:** Barlow Condensed for numbers and headings, Barlow for text. Served from the app, not a font CDN.
- **Shape:** perforated ticket edge, thin rules instead of shadowed cards, 8 px spacing steps, small corner radius.
- **Icons:** none unless a label can't do the job.
- **Copy:** short, plain, sentence case.
- **Motion:** only when a ticket is called; off for people who ask for reduced motion.
- **Access:** WCAG AA contrast, visible focus, full keyboard use, status changes announced to screen readers.
- The Kenyan flag, stripe and the word "Kenya" are removed from the interface.

## Building it

- Laravel 12 and Blade, one plain CSS file, small plain JavaScript files. No front-end framework or build step.
- Remove Bootstrap, Vite, `package.json` and `package-lock.json`, and the unused `welcome` page. No working screen uses the npm packages, so this also clears the 13 npm audit warnings.
- The `composer dev` script also calls `npm run dev` and `npx`; rewrite it to run without them.
- Starts from the branch in pull request 3 (updated PHP packages).
- Order: (1) static mockups of the ticket, board and staff screens for Mark to approve, (2) data and queue rules, (3) screens, (4) settings, (5) demo data, README and screenshots.

## Done means

- The existing behaviour tests pass, changed only where a rule here changes them.
- New tests cover: daily restart, counter rules, two staff calling at once, recall, no-show left out of averages, admin-only settings, last-admin rule, no personal data on the board, clearing old names, and migrating existing data.
- Pint, `composer audit` and the Docker check pass.
- Every screen is checked in a browser at phone, laptop and 1080p TV sizes.
- The demo uses an obviously made-up business, with a second example in another sector to show it adapts.

## Calls made by Claude, for Mark to check

- One install per business
- Email is optional
- A settings page is included, because "any business" can't mean editing PHP files
- Names and emails are cleared after 30 days
- The name eQueue stays; only "Kenya" is dropped
