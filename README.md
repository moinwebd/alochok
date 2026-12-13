# Alochok — যাচাই করা বক্তাদের ডিরেক্টরি

**Alochok** is a verified profile directory for speakers and advisors in
Bangladesh — starting with 20–30 Islamic speakers. Each profile carries
identity, designation, degrees, demo links and fees, plus the core
feature: a **24-month booking calendar with reminders**, so people can
find the real person and avoid fake pages and fraud.

- Phase 1 (this repo): Laravel 12, Bengali-first + English, verification
  centre (4 steps), 24-month calendar, booking requests with 72-hour
  holds, waitlist, in-app chat, verified-only reviews, admin panel.
- Phase 2 (this repo): blog + Q&A, premium profiles (draft prices,
  manual bKash/Nagad approval), booking payment records (no live
  gateway), meeting link on confirmed bookings only, monthly
  visit/booking report for speakers, disabled AdSense slot positions.
- Phase 3 (this repo): admin-only prospect pipeline for the 20
  APPROVED candidates (status, 6-step checklist, contact log,
  convert to draft speaker), speaker categories (Islamic / general /
  career / business) with per-category topics and a public filter,
  launch-readiness pass (full suite + live smoke check + leak check).
- Live site: **not deployed yet**. Domain/hosting not decided. Run it
  locally (below) or on Moin's PC with XAMPP + VS Code.

## What it is / is not

- **It is:** a directory. Verification means identity + degree +
  institution + official social page were checked by an admin — the
  badge never claims the speaker's words or opinions are verified.
- **It is not:** a payment gateway, video-chat or ad platform
  (Phase 1–2). Premium billing is manual bKash/Nagad approval only;
  AdSense code, video chat, SMS reminders and live payments are
  deliberately NOT built yet (see "Not built yet").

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
— it runs composer install, migrate, storage:link, the new seeders
(premium plans + sample blog posts, idempotent) and npm run build.

**রিমাইন্ডার চালানো (গুরুত্বপূর্ণ):** বুকিং রিমাইন্ডার (৩০ দিন / ৭ দিন /
১ দিন / অনুষ্ঠানের সকাল), ৭২ ঘণ্টার হোল্ড ছাড়া, অতীত বুকিং সম্পন্ন
করা — এগুলো Laravel scheduler চালায়। শুধু `php artisan serve`
চালালে এগুলো নিজে নিজে চলবে না।

- **PC-তে (XAMPP):** আলাদা terminal-এ `php artisan schedule:work`
  চালিয়ে রাখুন — এটি প্রতি মিনিটে scheduler চালায়, বন্ধ করলে
  রিমাইন্ডারও বন্ধ। অথবা মাঝে মাঝে নিজে `php artisan reminders:send`
  চালালেও বকেয়া রিমাইন্ডার পাঠিয়ে দেবে (দেরি হলেও একবারই যাবে,
  পুরনোগুলো বাদ দিয়ে সর্বশেষটাই যাবে)।
- **Live server-এ:** cron-এ প্রতি মিনিটে একবার
  `php artisan schedule:run` বসাতে হবে — তাহলেই সব স্বয়ংক্রিয়।
- PC-তে ইমেইল আসল মেইলবক্সে যাবে না (`MAIL_MAILER=log` — মেইল
  `storage/logs/laravel.log`-এ লেখা হয়); ওয়েবসাইটের ভেতরের
  বিজ্ঞপ্তি (বেল আইকন) ঠিকই আসবে। Live-এ আসল SMTP বসালে ইমেইলও যাবে।

## Phase 2 covers

- **Blog:** posts (Bengali-first + English), categories, admin CRUD
  with publish/draft, featured image ≤200KB (JPEG/PNG/WebP), public
  list + post pages with per-post meta, sitemap entries and JSON-LD
  (BlogPosting). Seed: 2 clearly-marked SAMPLE posts only
  ("নমুনা লেখা") — generic guides, no invented speaker, event,
  interview or quote.
- **Q&A:** logged-in visitors ask a speaker a question; the speaker
  (or assistant) answers and toggles publication consent; the admin
  can publish only with an answer AND consent, and can turn a
  published answer into a blog post (Q&A category). Withdrawing
  consent unpublishes immediately.
- **Premium profiles:** plans table with DRAFT prices (৳500 and
  ৳1,000/month — labelled "খসড়া মূল্য" in code, admin UI and
  speaker pages; Moin sets real prices before live). Request flow
  with manual bKash/Nagad TrxID approval by admin (same pattern as
  MadrasaKhoj). Benefits: top listing, extra video/gallery slots,
  WhatsApp button only if the speaker opts in, monthly visit/booking
  report page, no ads on premium profiles. Free verified profile
  stays free and fully functional.
- **Booking payments (scaffolding only):** advance-payment record
  (amount, bKash/Nagad, TrxID, admin approval state), commission
  field on bookings (draft 5–10%, labelled draft), refund/cancel
  rules shown on the booking page. Nothing charges anyone — no live
  gateway, no real money moves through the site.
- **Video consultation:** on CONFIRMED online bookings only, a
  meeting-link field (e.g. Google Meet) the speaker/assistant can
  set; the link is shown only to the two parties of that booking,
  never publicly. No built-in video system.
- **Calendar fix:** multi-events-per-day no longer loses the day —
  when the booking that owns a slot row is cancelled or its hold
  expires, the slot re-points to the latest still-live booking for
  that day instead of going free.
- **AdSense:** no live AdSense code. Disabled ad-slot positions
  exist (`partials/ad-slot.blade.php`, `config/ads.php` with
  `enabled => false`); nothing renders, no ad script loads. The
  Privacy Policy's future-AdSense notice stays accurate.
- **Admin:** blog + Q&A moderation, premium plans/requests, payment
  records — all in the admin panel with activity logs.
- **Tests:** 52 passed (216 assertions) — Phase 1 suite intact
  plus blog, Q&A consent, premium, payment, meeting-link and
  multi-event slot tests.

## Phase 3 covers

- **Prospect pipeline (admin only):** the 20 APPROVED candidates
  from the approved list file, seeded as prospects — name,
  base/district, topics, public FB/YT/website links, contact-route
  status (12 found, 4 partial, 4 not found — the 4 missing routes
  stay not found; search was stopped on Moin's word). Status flow:
  not contacted → contacted → verification in progress → verified /
  rejected (rejection needs a written reason). Per-prospect 6-step
  verification checklist (identity, degree, official link, fee,
  2-year schedule, contact person), contact log (channel, outcome,
  note). "Verified" can be set only when the linked speaker is
  actually verified. **Prospects are never public**: no public page,
  no verified badge, no search entry, no sitemap entry.
- **Convert to speaker:** from "verification in progress" only,
  creates a DRAFT, unverified Speaker (topics mapped where they
  match, the rest noted — never invented). The draft must still pass
  the normal 4-step verification centre before it can be published.
- **Categories:** speakers now have a category — Islamic speaker
  (launch, default), general advisor, career advisor, business
  advisor — each with its own topic list (Islamic topics unchanged).
  Public speaker list + free-on-date filter by category; category
  shown on profiles and cards; admin can change a speaker's
  category. No speakers exist in the new categories yet.
- **Launch-readiness:** full test suite green, live smoke check of
  all public pages, admin prospect pages redirect guests to login,
  and a leak check (no prospect name on any public page, no
  phone/NID/certificate strings in public speaker views).
- **Tests:** 62 passed (309 assertions) — Phase 1–2 suites intact
  plus prospect pipeline + category tests.

## Not built yet (deliberate)

- SMS reminders, live payment gateway, live AdSense code, public
  comments, real speakers in the new categories (no speakers beyond
  the 20 approved prospects exist yet), the 10 extra prospect slots
  (30 total — search stopped, names stay open).
- Multi-events-per-day still shares one slot row: the latest booking
  owns the slot's booking_id, but cancelling/expiring it now hands
  the slot to the next live booking (see CalendarService).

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
