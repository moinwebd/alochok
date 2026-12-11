# Alochok — যাচাই করা বক্তাদের ডিরেক্টরি

**Alochok** is a verified profile directory for speakers and advisors in
Bangladesh — starting with 20–30 Islamic speakers. Each profile carries
identity, designation, degrees, demo links and fees, plus the core
feature: a **24-month booking calendar with reminders**, so people can
find the real person and avoid fake pages and fraud.

- Phase 1 (this repo): Laravel 12, Bengali-first + English, verification
  centre (4 steps), 24-month calendar, booking requests with 72-hour
  holds, waitlist, in-app chat, verified-only reviews, admin panel.
- Live site: **not deployed yet**. Domain/hosting not decided. Run it
  locally (below) or on Moin's PC with XAMPP + VS Code.

## What it is / is not

- **It is:** a directory. Verification means identity + degree +
  institution + official social page were checked by an admin — the
  badge never claims the speaker's words or opinions are verified.
- **It is not:** a payment, video-chat or ad platform (Phase 1).
  Premium billing, AdSense code, video chat, SMS reminders and
  payments are deliberately NOT built yet (see "Not built yet").

## Run locally

```bash
cp .env.example .env
php artisan key:generate
composer install
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

- Site: http://127.0.0.1:8000
- Admin: http://127.0.0.1:8000/<ADMIN_PATH from .env>
  (local default in `.env.example`: change it; default admin login is
  `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env` — placeholders only,
  change before any live deploy.)
- Tests: `php artisan test` (SQLite in-memory, no real mail — the log
  driver is used locally).

On Windows (Moin's PC): double-click `update.bat` after `git pull`
— it runs composer install, migrate, storage:link and npm run build.

## Phase 1 covers

- **Speakers:** name/slug, photo, designation, institution, district/
  division, topics (tafsir, hadith, aqidah, seerat, family, youth,
  fiqh, quran), bio, education with institution names, experience,
  demo video/audio links, fee (free / fixed / negotiable, online vs
  in-person), online-available flag.
- **Verification (4 steps):** application form + NID/certificate
  upload (private disk, admin-only), video-call check note,
  institution / 2-references check, official Facebook/YouTube match.
  Admin verification centre approves (all 4 steps required) or
  rejects with a written reason; yearly re-verification due date is
  set on approval; duplicate-name warning on application.
- **24-month calendar + booking:** one booking per day by default
  (speaker can allow several), 72-hour hold on a request then
  auto-release (`bookings:release-holds`, every 15 min), double-
  booking prevention (locked slot row), waitlist with 24-hour
  offers, cancellation with reason, admin/assistant can book on a
  speaker's behalf, bulk import of already-booked dates.
- **Reminders:** on confirmation, reminders are scheduled for
  confirmation + 30d / 7d / 1d / morning of the event, sent in-app
  and by email (`reminders:send`, every 15 min). No SMS yet.
- **Chat:** one thread per speaker + organiser (+ booking), text
  only, 10 messages/minute throttle. Phone numbers stay hidden
  until a booking is confirmed.
- **Reviews:** only the organiser of a completed booking, once,
  moderated (pending until admin approves).
- **Public pages:** homepage with search, speaker list with filters
  (name in Bengali/Banglish/English, topic, district/division, fee,
  "who is free on this date"), speaker profile (bio, demo, calendar,
  booking, reviews), How verification works, About, Privacy Policy,
  Terms, Contact, sitemap.xml, per-profile JSON-LD.
- **Seed data:** 5 clearly-marked SAMPLE speakers only
  ("নমুনা বক্তা ০১–০৫", `is_sample=true`, shown with a "নমুনা তথ্য"
  badge). No real person is presented as verified.
- **Tests:** feature tests for verification, calendar holds,
  double-booking, reminders, chat access, waitlist, reviews and
  privacy (no phone/NID in public responses).

## Privacy rules (hard rules)

- NID / certificate files live on the **private** disk — no public
  URL, never in any serializer or public view.
- Personal phone numbers are never shown publicly; they appear only
  to the two parties of a confirmed booking (and admin).
- Booked calendar days show only the **district**, never the
  organiser's name.

## Not built yet (deliberate)

- Premium profiles / billing, Google AdSense code, video chat
  (meeting link after confirmation only), SMS reminders, payments
  (bKash/Nagad/gateway), public comments, blog.
- Multi-events-per-day shares one slot row: the latest booking owns
  the slot's booking_id (see CalendarService). Revisit if speakers
  use multi-per-day heavily.

## Security

- Admin panel lives at a random slug (`ADMIN_PATH` in `.env`), never
  `/admin`; the real security is auth + admin middleware + login
  throttling (5/min). Admins are rejected at the public /login.
- Passwords: min 8 chars, letters + numbers (Fortify rules).
- `.env` is never committed. Change `ADMIN_PASSWORD` and
  `ADMIN_PATH` before any live deploy.

## Tech

Laravel 12, PHP 8.3, Fortify (auth), SQLite for local dev (MySQL
config for live comes later), Tailwind CSS v4 + Vite, Hind Siliguri
+ Manrope. Design: warm paper, forest green + gold, no gradients,
no emoji icons.
