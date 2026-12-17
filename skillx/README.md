# SkillX: Student Skill Exchange Management Platform

Software Engineering lab project. HTML, CSS, JavaScript, PHP 8, MySQL.

Students list the skills they can **teach** and the skills they want to **learn**. SkillX finds
two-way matches, lets students agree a swap ("I teach X, you teach Y"), book sessions without
clashes, chat, rate each other and earn points. An admin manages students, the skill catalog,
exchanges and user reports.

New in version 3: an **AI assistant** chatbot, an **AI session planner**, **check-in codes** that
prove a session happened, **verified skills** (endorsements), a **reliability score**, and a
**Help board** where students post what they need, and **credits**: learn a skill without a swap
by paying in credits that the tutor earns and can redeem later. The project also has a full **test suite**
(145 automated tests) and **software metrics** scripts.

---

## 1. Run it on XAMPP

1. Copy the `skillx` folder into `C:\xampp\htdocs\` (Mac: `/Applications/XAMPP/htdocs/`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, then **Import** and choose `database/skillx.sql`.
   This creates the `skillx` database with sample data.
4. Open `http://localhost/skillx/`.

If your MySQL root user has a password, set `DB_PASS` in `config/db.php`.
Photo uploads need PHP's `fileinfo` extension, which is on by default in XAMPP.

### Demo accounts

| Role    | Email              | Password    |
|---------|--------------------|-------------|
| Student | garv@muj.edu       | password123 |
| Student | priya@muj.edu      | password123 |
| Student | rohan@muj.edu      | password123 |
| Admin   | admin@skillx.com   | admin123    |

Every sample student (arnav, ananya, kabir, meera, aditya, sana, ishaan @muj.edu) uses `password123`.

### Suggested viva demo

1. Log in as **Garv**. The dashboard shows level, points, profile strength and suggested swaps.
2. **Matches**: Priya is a two-way match, and the days you are both free are highlighted.
3. **Swaps**: accept Priya's request. You go straight to **Sessions** to book one.
4. Book a session, then try the same time again to show **clash detection**.
5. Open **Messages** in two browsers to show live chat.
6. Use the top **search** bar (type "py") and the **bell** for notifications.
7. Toggle **dark mode** with the moon icon.
8. Click the **robot button** (bottom right) and ask "who can teach me python?" or "how do points work?".
9. On an accepted swap, click **Plan sessions** to get a session-by-session syllabus.
10. Credits: as **Ishaan** (`ishaan@muj.edu`), open **Credits** (5 available, 15 held for a booked guitar lesson).
    Try to book another 90-minute lesson with Rohan: it is refused because it costs 15. As **Rohan**, see the 10 credits
    earned. As **Garv**, accept Kabir's credit-lesson request.
11. Log in as **Rohan**, open **Sessions**, and enter the 4-digit check-in code Garv sees on his ticket.
12. Open the **Help board**, post a request, and see who can help.
13. Log in as **admin**: overview charts, assistant questions, **Reports** (block a student), Skill catalog, Export CSV.

---

## 2. Modules

| # | Module | Pages | Highlights |
|---|--------|-------|------------|
| 1 | Authentication | `register.php`, `login.php`, `logout.php` | bcrypt hashing, session regeneration, blocked-user check, password strength meter |
| 2 | Profile | `profile.php` | photo upload, bio, availability days and time, LinkedIn/GitHub links, change password |
| 3 | Skills | `skills.php` | teach/learn lists with level, demand count per skill, add new skill to catalog |
| 4 | Browse | `browse.php` | filter by skill, category, level, free day; sort; pagination |
| 5 | Matching engine | `matches.php`, `includes/matching.php` | two-way and one-way matches, shared free days, score ranking |
| 6 | Swap requests | `request.php`, `requests.php` | send, accept, decline, cancel, complete (state machine) |
| 7 | Sessions | `sessions.php` | month calendar, online or on campus, clash detection, Google Calendar link |
| 8 | Messaging | `messages.php` | one-to-one chat, unread counts, AJAX send, 4-second polling |
| 9 | Reviews and points | `requests.php`, `leaderboard.php` | 1 to 5 stars, points and levels, leaderboard, most-wanted skills |
| 10 | Notifications | `notifications.php`, bell in top bar | request, accept, decline, session, completion and review alerts |
| 11 | Saved students | `saved.php` | bookmark any student (AJAX) |
| 12 | Reports | report button on profiles, `admin/reports.php` | students flag misuse, admin resolves or blocks |
| 13 | Admin panel | `admin/*.php` | KPIs, demand vs supply chart, status donut, user / skill / exchange management, CSV export, assistant analytics |
| 14 | AI assistant | `assistant.php`, `includes/ai.php`, `includes/knowledge.php` | intent detection, typo-tolerant skill search, finds teachers, next session, pending requests, FAQ; optional Gemini; rate-limited and logged |
| 15 | AI session planner | `planner.php` | 2 to 8 session syllabus per side of a swap, by level; cached; printable |
| 16 | Check-in codes | `sessions.php` | 4-digit code shown to the booker; partner enters it to mark the session done; 5 tries, opens 30 min before |
| 17 | Endorsements and reliability | `requests.php`, `profile.php` | "verified" badge on skills endorsed after a swap; reliability % from attended vs missed sessions |
| 18 | Help board | `board.php` | post what you need (max 3 open), teachers of that skill are notified, offer a swap from a post |
| 19 | Credits | `credits.php`, `includes/credits.php`, `admin/credits.php` | learn without a swap; 30 welcome credits; 10 credits/hour; full cost needed before booking and held; paid to the tutor at check-in; refunded on cancel; earned credits redeemable for rewards the admin approves; full ledger |

Also: global live search (`api.php`), dark mode, responsive layout down to phones, toast messages.

## 3. Folder structure

```
skillx/
├── index.php              Landing page
├── login.php, register.php, logout.php
├── dashboard.php          Level, points, profile strength, suggestions, activity
├── matches.php            Matching engine results
├── browse.php             Search and filter students
├── skills.php             My teach / learn skills
├── profile.php            View / edit profile, photo, availability, report
├── request.php            Send a swap request
├── requests.php           Incoming / sent / active / history, reviews
├── sessions.php           Calendar and booking
├── messages.php           Chat
├── notifications.php      All notifications
├── saved.php              Saved students
├── leaderboard.php        Points ranking and most-wanted skills
├── api.php                JSON: live search, notifications, bookmarks
├── assistant.php          JSON: AI assistant endpoint
├── planner.php            AI session planner
├── board.php              Help board
├── admin/                 index, users, skills, exchanges, reports
├── config/db.php          PDO connection
├── config/ai.php          Optional Gemini API key
├── includes/              functions, matching, ai, knowledge, header, footer, icons, auth_aside
├── tests/                 test runner, unit / integration / system tests, coverage, metrics
├── assets/css/style.css   Design tokens, light and dark themes
├── assets/js/main.js      Validation, live search, chat, bell, bookmarks, theme
├── assets/fonts/          Bundled fonts (works offline)
├── uploads/avatars/       Profile photos (scripts blocked by .htaccess)
└── database/skillx.sql
```

## 4. Database (17 tables)

`users`, `categories`, `skills`, `user_skills`, `exchange_requests`, `sessions`, `messages`,
`reviews`, `notifications`, `bookmarks`, `reports`, `endorsements`, `skill_requests` (Help board),
`session_plans` (planner cache), `assistant_logs`, `credit_transactions` (credit ledger),
`redemptions` (reward requests). All foreign keys use `ON DELETE CASCADE`.

## 5. Exchange request state machine

```
pending ──accept──▶ accepted ──complete──▶ completed ──▶ review (1–5 stars)
   ├──decline──▶ rejected
   └──cancel───▶ cancelled
```

## 6. Credits

| Rule | Value (change in `includes/credits.php`) |
|---|---|
| Welcome credits | 30 on sign-up |
| Price | 10 credits per hour (`lesson_cost()` rounds up: 45 min = 8) |
| Minimum to ask for a lesson | 10 (one hour) |
| Booking | refused unless the learner already has the full cost; the cost is then **held** |
| Check-in (or learner marks done) | held credits are **paid** to the tutor |
| Cancel or "did not happen" | held credits are **refunded** to the learner |
| Redeem | only credits **earned by teaching**; the admin approves, or rejects and refunds |

Every change is one row in `credit_transactions`, written in a database transaction, and a balance can never go
below zero. Rewards are a list in `CREDIT_REWARDS` that you can edit.

```
book ──hold──▶ held ──check-in──▶ paid (tutor +)
                 └──cancel────▶ refunded (learner +)
```

## 7. Points

50 per completed swap, 20 per completed session, 10 for every review star received.
Levels: Newcomer (0), Learner (100), Mentor (250), Expert (500), Legend (900).

## 8. Security

- Passwords hashed with `password_hash()` (bcrypt)
- PDO prepared statements everywhere (no SQL injection)
- All output escaped with `htmlspecialchars()` (no XSS)
- CSRF token on every POST form and AJAX call
- `session_regenerate_id()` on login and logout; role checks on every page
- Photo uploads checked by MIME type, real image check and 2 MB limit, renamed randomly; `.htaccess` stops scripts running in `uploads/`
- Server-side validation on every form, plus client-side validation in JS

## 9. AI assistant: offline and online modes

The assistant works with no internet and no API key. It understands intents with rules,
keyword lists and typo-tolerant matching (Levenshtein distance), and answers from the database.

To let it also answer general questions and write richer session plans with Google Gemini:

1. Get a free key at https://aistudio.google.com/app/apikey
2. Open `config/ai.php` and paste the key **between the quotes**:
   `$geminiKey = 'AIzaSy...your-key...';` (keep both quotes and the semicolon),
   or set the `GEMINI_API_KEY` environment variable instead.
3. Log in as admin, open **AI status** and click **Test Gemini connection**. It shows exactly
   what is wrong if Google refuses the key (invalid key, quota used up, model not available,
   no internet, SSL certificate problem).

If the key is missing, mistyped or Google does not answer, SkillX keeps answering with its
built-in engine. A typo in `config/ai.php` no longer breaks the assistant.
`config/cacert.pem` lets PHP make HTTPS calls on XAMPP for Windows, which has no certificate
list by default. The model is `gemini-flash-latest`, Google's alias for its current Flash model.

## 10. Testing and metrics

Run from the `skillx` folder (XAMPP: `C:\xampp\php\php.exe` instead of `php`).

```
php tests/run.php unit           # 69 unit tests, no server needed
php tests/run.php integration    # 42 tests against a test database (skillx_test)
php tests/run.php system         # 67 end-to-end tests over HTTP
php tests/run.php all            # all 178
php tests/metrics.php            # LOC, cyclomatic complexity, Halstead, maintainability index
```

- Unit and integration tests build their own database, `skillx_test`. System tests use the running
  site: they register two temporary students, run every workflow, then delete them through the admin panel.
- System tests need the site running. Default URL `http://localhost/skillx`; change it with
  `SKILLX_URL`, for example `set SKILLX_URL=http://localhost:8080` on Windows.
- Results are written to `tests/results/` as JSON and Markdown.
- Coverage: run with Xdebug and `SKILLX_COVERAGE=1`, then `php tests/coverage_report.php`.
- Static analysis: `php phpstan.phar analyse -c tests/phpstan.neon.dist` (level 5, 0 errors).

Final results: 178/178 pass (145 before credits were added, 91.6% statement coverage then), 0 PHPStan errors, 0 axe accessibility
violations, 19 defects found and fixed.
