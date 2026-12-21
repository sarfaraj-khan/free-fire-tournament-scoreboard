# 🏆 Free Fire Tournament Scoreboard — Live Points Table & OBS Overlay

**Free Fire tournament management system** with a **live scoreboard, points table calculator and admin panel** for online gaming tournaments, custom rooms and esports live streams. Add match results (rank, kills, Booyah) from the admin panel and the scoreboard updates itself every 3 seconds — perfect as an **OBS Studio browser-source overlay** for YouTube / Facebook gaming streams.

Perfect for: Free Fire custom room tournaments · online gaming / esports tournament organizers · live stream points table · Booyah & kill points calculation · 3-match cumulative standings (Bermuda, Kalahari, Purgatory) · small gaming communities and noob-friendly tournament hosting.

Built by **Sarfaraj Khan** ([Balasore Esports](https://youtube.com/@balasore_esports)) with help from Gemini, and used in real Free Fire tournaments in Balasore, Odisha. Free for anyone to use. 🎮

![Free Fire Tournament Live Scoreboard Preview](screenshot.png)

## ✨ Features

- **Live scoreboard** (`scoreboard.php`) — 1200×850 overlay with transparent page background, made for OBS
- **6 ready-made templates** — Classic Orange, Neon Blue, Royal Purple, Emerald Green, Inferno Red and Gold Black Premium; switch from the admin panel or with `?template=` in the OBS URL
- **Auto-refresh every 3 seconds** — no flicker, the board only redraws when scores actually change
- **Admin panel** (`scoreboard.admin.php`) — password-protected control panel
- **Registered teams / Secure Slot page** (`team.php`) — shows which teams registered (PAID teams from database), slot filled/left status, empty slots, **works in OBS** (`team.php?obs=1`) and one-click **Instagram export** (Post 1080×1350, Story 1080×1920 PNG) — full details in the Secure Slot section below
- **No-database manual panel** (`scoreboard.admin_no_db.php`) — fully manual, zero database: type team names, pick logos from the `rn4/` folder, and the same teams auto-suggest in the next matches
- **12 team slots** per match (standard Free Fire lobby), with maps: Bermuda, Kalahari, Purgatory
- **Per-player kills** — enter P1–P4 kills, team kills are added automatically
- **Position points** — Rank 1–12 points (12, 9, 8, 7, 6, 5, 4, 3, 2, 1, 0, 0) applied automatically
- **Booyah tracking** — tick the Booyah box for the winning team
- **Smart ranking** — sorted by Total points → Booyah → Kills (tie-breaker)
- **Top 3 highlight** — gold / silver / bronze rows for the podium teams
- **Team logos** — pulled from your registration database, or an auto-generated avatar if a team has no logo
- **Searchable team dropdown** — type to search teams, and the same team can't be selected twice in one match
- **Edit / delete / reset** — fix any team's kills, points or Booyah anytime, or reset the whole tournament
- Scores are stored in a simple `data.json` file — no database needed for the scoreboard itself

## 🎨 Scoreboard Templates

Pick your tournament look — no code editing needed. Change the template from the **Admin Panel → Event & Scoreboard Template**, and the live scoreboard updates within 3 seconds. Or add it straight to your OBS Browser Source URL, for example:

```
scoreboard.php?template=neon-blue
```

| 🟠 Classic Orange (Original) | 🔵 Neon Blue |
| --- | --- |
| ![Classic Orange template](templates/classic.png) | ![Neon Blue template](templates/neon-blue.png) |
| **🟣 Royal Purple** | **🟢 Emerald Green** |
| ![Royal Purple template](templates/royal-purple.png) | ![Emerald Green template](templates/emerald.png) |
| **🔴 Inferno Red** | **🟡 Gold Black Premium** |
| ![Inferno Red template](templates/inferno-red.png) | ![Gold Black Premium template](templates/gold-black.png) |

Template names for the URL: `classic` · `neon-blue` · `royal-purple` · `emerald` · `inferno-red` · `gold-black`


## 🎟️ Registered Teams / Secure Slot Page (`team.php`)

Tournament se pehle ye page dikhata hai ki **kaun-kaun si team register ho chuki hai aur kitne slot bache hain** — OBS stream par slot status dikhane aur Instagram par post/story lagane ke liye perfect.

![Secure Slot Instagram export preview](templates/team-export.png)

### Features
- **Live slot status** — PAID registered teams `team_regs` database table se auto aati hain, upar **"10/12 Slots Filled • 2 Slots Left"** status pill ke saath
- **12 slot cards** — har card par slot number (SLOT 01–12), team logo aur team naam; khali slot par **"SLOT AVAILABLE"** dikhta hai taaki nayi teams register karein
- **OBS me chalta hai** 📺 — Browser Source me `team.php?obs=1` lagao, export buttons hide ho jayenge aur sirf slot page stream par dikhega (recommended size 1920×1080, page responsive hai)
- **Instagram export** 📸 — ek click me PNG download:
  - **Instagram Post** — 1080×1350 (4:5)
  - **Instagram Story** — 1080×1920 (9:16)
  - Export me esports design aata hai: diagonal slashes, glow, angular cards, organizer + Free Fire logo, team logos, social handles aur "REGISTER NOW" footer
- **Team logo fallback** — logo na ho ya toot jaye to auto-avatar ban jata hai, page crash nahi hota
- **Database down ho to bhi page khulta hai** — khali slot grid ke saath warning message dikhta hai
- **Mobile friendly** — phone par bhi grid sahi dikhta hai, wahi se export karke seedha Instagram par post karo
- **6 templates** 🎨 — Classic Orange, Neon Blue, Royal Purple, Emerald Green, Inferno Red, Gold Black Premium. Page par neeche-left **🎨 TEMPLATE** dropdown se badlo (page + Instagram export dono ka colour badal jata hai), ya OBS URL me lagao: `team.php?obs=1&template=royal-purple`

| 🟠 Classic Orange | 🔵 Neon Blue | 🟣 Royal Purple |
| --- | --- | --- |
| ![Classic](templates/team-classic.png) | ![Neon Blue](templates/team-neon-blue.png) | ![Royal Purple](templates/team-royal-purple.png) |
| **🟢 Emerald Green** | **🔴 Inferno Red** | **🟡 Gold Black Premium** |
| ![Emerald](templates/team-emerald.png) | ![Inferno Red](templates/team-inferno-red.png) | ![Gold Black](templates/team-gold-black.png) |

### Setup (`team.php`)
1. `team.php` ko `scoreboard.php` wali hi folder me upload karo.
2. Database chahiye (registered teams ke liye): `schema.sql` se `team_regs` table banao, teams add karo with `status = 'PAID'` — sirf PAID teams slot page par dikhengi. Team logo files `rn4/` folder me rakho aur `image_path` me file ka naam do (`'N/A'` = auto-avatar).
3. `team.php` ke upar apni database details dalo (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables, ya file me values edit karo).
4. Browser me `team.php` kholo — slot status dikhega, neeche right corner me **📸 Instagram Post** aur **📱 Story** export buttons milenge.
5. OBS ke liye Browser Source URL: `team.php?obs=1`

> 🇮🇳 **Hindi me:** Ye page batata hai kaun si team register hui aur kitne slot bache. Stream par dikhana hai to OBS me `team.php?obs=1` lagao. Instagram par post karna hai to page kholo, **Instagram Post** ya **Story** button dabao — photo download ho jayegi, seedha post kar do. 🔥


## 🧰 Requirements

- Any PHP hosting (shared hosting / free hosting works) with **PHP 7.4+** and the `mysqli` extension
- *(Optional)* A MySQL database with a `team_regs` table for the registered-teams dropdown (see `schema.sql`) — only teams with `status = 'PAID'` appear in the dropdown. **No database? No problem** — if no registered teams are found, the admin panel lets you type team names manually, so the scoreboard works without designing any database.
- Write permission on `data.json` for the web server

## 🚀 Setup

1. Download this repo (**Code → Download ZIP** on GitHub), unzip it, and upload `scoreboard.php`, `scoreboard.admin.php` (or `scoreboard.admin_no_db.php` for the fully manual no-database panel) and `data.json` to your PHP hosting file manager (same folder, e.g. `htdocs/` or `public_html/`). Make sure `data.json` is writable by the web server (permission `644` usually works; if saving fails, try `666`).
2. *(Optional, for the team dropdown + logos)* Create the database table using [`schema.sql`](schema.sql), then add your registered teams. Skip this step if you just want to type team names manually in the admin panel:

   ```sql
   INSERT INTO team_regs (team_name, image_path, status) VALUES
   ('Team Alpha', 'N/A', 'PAID'),
   ('Team Bravo', 'team-bravo.jpg', 'PAID');
   ```

   `image_path` is the team logo file name inside an `rn4/` folder next to these files. Use `'N/A'` if a team has no logo — an avatar will be generated automatically.
3. Set your admin login and database details. Either set environment variables (`ADMIN_USERNAME`, `ADMIN_PASSWORD`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`), or simply edit the values at the top of `scoreboard.admin.php` — on most shared/free hosting, editing the file is easier.

   > ⚠️ **Change the default admin password (`change-me`) before going live.**
4. Open `scoreboard.admin.php`, log in, select the map, pick teams by their finishing rank, enter each player's kills, tick Booyah for the winner, and hit **Save Match to Live Scoreboard**.
5. Add `scoreboard.php` as a **Browser Source in OBS** (width 1200, height 850) and go live. 📺

## 📁 Files

| File | What it does |
| --- | --- |
| `scoreboard.php` | Public live scoreboard / OBS overlay (reads `data.json`) |
| `scoreboard.admin.php` | Admin panel — login, add match data, edit/delete teams, reset (optional database dropdown) |
| `team.php` | Registered teams / Secure Slot status page with Instagram Post & Story PNG export (`?obs=1` hides export buttons) |
| `scoreboard.admin_no_db.php` | **Fully manual admin panel — no database at all.** Type team names, pick logos from `rn4/` folder, teams auto-suggest in next matches |
| `data.json` | Current tournament scores (sample data included, reset from admin) |
| `schema.sql` | Example `team_regs` table for registered teams |

## 🎨 Customize

- Event name, organizer name, logo and template: change them anytime in the **Admin Panel → Event & Scoreboard Template** — no code editing needed. Resetting the tournament only clears teams; your event settings stay saved.
- Colors: search for `#FF6600` (orange) and `#FFD700` (gold) in both files.
- Position points: edit the `$rankPoints` array in `scoreboard.admin.php`.
- Maps: edit the `match_map` dropdown options in `scoreboard.admin.php`.

## 🔒 Security notes

- Always change the default admin password and use HTTPS if your host supports it.
- The admin panel includes CSRF protection, secure session cookies and server-side validation (position points are calculated on the server, duplicate teams and negative kills are rejected). Still, don't share the admin URL publicly.
- `data.json` is publicly readable by design (the scoreboard reads it). It only contains team names and scores.

## 📜 License

[MIT](LICENSE) — free to use, modify and share. If it helps your tournament, a credit to **Balasore Esports** is appreciated. ❤️

---

Made with ❤️ in Balasore, Odisha by [Sarfaraj Khan](https://github.com/sarfaraj-khan) · [YouTube](https://youtube.com/@balasore_esports) · [Instagram](https://instagram.com/balasore_esports)

## 🇮🇳 Team data kaise dalein? (Hindi guide)

Team ka data **code me nahi dalna hai** — admin panel se dalna hai:

**Bina database (sabse aasan):**
1. `scoreboard.admin.php` kholo aur login karo
2. Map select karo (Bermuda / Kalahari / Purgatory)
3. Rank ke hisaab se team ka naam type karo, har player (P1–P4) ke kills dalo
4. Booyah wali team par 👑 tick karo aur **Save Match** dabao
5. Scoreboard (`scoreboard.php`) 3 second me khud update ho jayega. 3 match ka total apne aap judta rahega

**Database ke saath (team dropdown + logo ke liye):**
1. phpMyAdmin me `schema.sql` import karo
2. `team_regs` table me apni teams dalo — `team_name`, `image_path` (logo file ka naam, `rn4/` folder me rakho; logo nahi hai to `'N/A'`), aur `status = 'PAID'`
3. `scoreboard.admin.php` ke upar apni database details dalo
4. Ab admin panel me team naam type karne ki jagah searchable dropdown se select hogi, logo bhi auto lagega


## ❓ FAQ / Troubleshooting (noob friendly)

- **Scoreboard blank / LOADING par atka hai?** `data.json` scoreboard.php ke same folder me hona chahiye. Browser me `data.json` khol kar dekho — data dikhna chahiye.
- **Admin me team dropdown khaali hai?** Database set nahi hai, isliye manual mode chal raha hai — team ka naam type karo, kaam ho jayega. Dropdown + logo chahiye to upar wala optional database setup karo.
- **Save karne par error aata hai?** `data.json` ki write permission check karo.
- **Purane tournament ke points jud rahe hain?** Naya tournament shuru karne se pehle admin panel me **Reset Data** dabao.
- **Logo nahi dikh raha?** Database mode me logo file `rn4/` folder me rakho aur `image_path` me sirf file ka naam likho. Logo nahi hai to `N/A` likho, auto-avatar ban jayega.
- **OBS me scoreboard kaise add karu?** OBS → Sources → **+** → Browser → URL me apni `scoreboard.php` ka link, Width `1200`, Height `850`. Bas, live ho gaya.
- **Admin password kaise badlu?** `scoreboard.admin.php` ke upar `$valid_password` wali line me apna password likho (ya `ADMIN_PASSWORD` environment variable set karo).

## 🔎 Keywords

free fire tournament, free fire scoreboard, free fire points table, ff tournament manager, online gaming tournament, esports tournament management, live scoreboard overlay, obs studio overlay, obs browser source, custom room tournament, booyah points, kill points calculator, tournament admin panel, php mysql scoreboard, gaming live stream overlay, balasore esports, ff tournament bls

## 🎮 More from Balasore Esports

- 📱 **[FF Tournament B.L.S Android App](https://ff-tournament-b-l-s.en.uptodown.com/android)** — my Free Fire tournament app on Uptodown (4.5k+ downloads, since 2020) for custom-room tournaments, registrations and match updates
- 🌐 **[FF Tournament B.L.S Website](https://ff-tournament-bls.gamer.gd/)** — tournament registration and updates
- ▶️ **[Balasore Esports on YouTube](https://youtube.com/@balasore_esports)** — live Free Fire custom-room tournaments from Balasore, Odisha
- 📸 **[Balasore Esports on Instagram](https://instagram.com/balasore_esports)** — solo, duo & squad tournament updates

