# Trash Point Collector
Jabatan Kejuruteraan Elektrik, Politeknik Kota Kinabalu

Students create their own account and log in publicly to see their own
points and trash weight collected. An ESP32 + RFID reader at the trash bin
sends scans to the website automatically. A separate staff login gives an
overview of everyone.

**This is the "real" version — it replaces the earlier prototype.** Public
login was added (students have real username/password accounts, not just
a bare RFID tap), and the whole site now uses a glass/frosted visual style.

## What's included

```
trash-reward-system/
├── sql/schema.sql          ← import this first (drop old DB if upgrading from the prototype)
├── config/config.php       ← DB settings + points formula
├── login.php                ← PUBLIC student login
├── register.php             ← PUBLIC sign-up (tap card + set username/password)
├── dashboard.php             ← student's personal dashboard (points, weight, history)
├── logout.php
├── api/scan.php              ← ESP32 posts scans here (unchanged path — no ESP32 code changes needed)
├── api/get_pending.php       ← register.php polls this to detect card taps
├── admin/                    ← separate staff-only overview
│   ├── setup_admin.php       ← run once to create your staff login
│   ├── login.php / logout.php
│   └── dashboard.php         ← view every student, points, weight
├── assets/                   ← glass-styled CSS + JS
└── esp32/trash_reward_esp32.ino
```

## 1. Set up the database

1. Start Apache + MySQL in XAMPP.
2. In phpMyAdmin, if you have the old prototype database, drop it:
   `DROP DATABASE IF EXISTS trash_reward_system;`
3. Import `sql/schema.sql` — this creates the new `students`-based schema.

## 2. Create your staff (admin) login

Visit `http://localhost/trash-reward-system/admin/setup_admin.php` once,
create a username/password, then delete that file. Staff log in at
`admin/login.php` and see everyone's points/weight at `admin/dashboard.php`.

## 3. Student sign-up flow

Share `http://localhost/trash-reward-system/register.php` (or your
public/ngrok URL) with students:

1. They tap their RFID card on the reader — the UID fills in automatically
   within ~1.5 seconds (no refresh needed).
2. They fill in **Full Name**, **Registration Number** (e.g. `07DTK24F1010`),
   choose a **username** and **password**.
3. They then log in at `login.php` and see their personal dashboard —
   total points, trash collected in kg, and recent scan history.

Each scan at the bin (via the ESP32) adds to their totals automatically —
students don't need to do anything except tap their card when dropping
off trash.

## 4. ESP32 setup

Unchanged from before — the API paths (`api/scan.php`, `api/get_pending.php`)
are the same, so your existing `esp32/trash_reward_esp32.ino` sketch works
as-is. Just make sure `SERVER_URL` points at wherever you're hosting this
(local IP for XAMPP on your WiFi, or your ngrok/real domain if hosted
online — see the earlier notes on HTTPS in the sketch's comments).

## 5. Points formula

Set in `config/config.php`:
```php
define('POINTS_PER_GRAM', 0.1); // 10 points per 100g
```

## Notes

- Delete `admin/setup_admin.php` after creating your staff account.
- A student's dashboard progress ring scales to a rolling goal (next
  multiple of 500 points) so it always shows meaningful progress, even
  for brand-new accounts.
- If two students happen to have the same RFID card UID collide with an
  old prototype record, the `uid` column is unique — the database will
  reject the duplicate, which is why dropping the old DB before importing
  the new schema is recommended.
