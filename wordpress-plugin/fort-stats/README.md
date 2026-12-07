# Fort Stats (WordPress plugin)

The Fort's stats site inside WordPress. It covers:

- the dashboard (leaderboards, AOs, trends, streaks, FNGs) at **/stats/**;
- the backblast feed, archive, single backblasts and Q schedule that the Fort theme shows;
- the AO map data (places, days, site Qs, whether an AO needs a Q) for the theme's **Schedule** page (`fort_stats_map()`).

**The AO map** (`includes/pure/map.php`) comes from GloomSchedule's AO list, the same source as the schedule, not a separate sheet:
- AOs are grouped into the places they meet: within 25 m, or the same venue within 300 m. Each place is named by the venue its AOs give most often.
- Each AO has its days, start time, kind (1st / 2nd / 3rd F), workout types and site Qs.
- At read time each AO also gets its next workout and Q from the schedule, plus its stats page and this year's average PAX.
- AOs past their shutdown date are left out. One with no position borrows another AO's at the same venue, or is listed as "not on the map yet".
- To move a pin or fix a venue name, change it in GloomSchedule; the map follows within the hour.

It replaces stats.f3thefort.com (the Flask app in the stats repo), so no separate server is needed. It uses the same data but not the same pages.

**The pages are the site's own.** The plugin provides the addresses and the data; the theme renders them, server-side and in its own style, through its `fort-stats.php` template (the Fort theme's is in `wordpress-theme/fort/`). Filters are plain links and GET forms, so no JavaScript app is involved:

| Address | What it shows |
|---|---|
| `/stats/` | the leaderboard (`?range=ytd\|last90\|last30\|all_time`, `?month=YYYY-MM`, `?sort=qs`, `?q=`, `?pg=`) |
| `/stats/pax/<id>/` | one PAX |
| `/stats/aos/` | the AOs (`?range=`, `?month=`, `?sort=workouts\|pax_posts\|unique_pax\|avg_pax`) |
| `/stats/aos/<id>/` | one AO |
| `/stats/trends/` | trends |
| `/stats/streaks/` | streaks (`?type=`) |
| `/stats/fngs/` | FNGs (`?when=all`) |
| `/stats/yeti/` | the Yeti Challenge, the winter board (below) |

A theme without `fort-stats.php` gets a plain leaderboard (`templates/dashboard.php`). `includes/pure/views.php` has the helpers the theme uses: ranks, search, one PAX, one AO, streak lists, month series.

## How it gets the data

f3thefort.com's host refuses outbound Postgres connections (ports 5432 and 6543). So the plugin reads the stats Supabase project over **HTTPS**, through Supabase's REST API:

- **Supabase functions:** each query is a read-only function, `stats_api_*`, defined in [`supabase/stats-api.sql`](../../supabase/stats-api.sql). They are called with the **anon key**, which can only run these functions and read what it could already read. The plugin never holds the service_role key or a database password.
- **The page logic:** `includes/pure/` is a line-for-line port of the stats repo's `web/payload.py` and `web/fng_sheet.py`. For the same data it gives the same JSON as the Flask API.
- **GloomSchedule** (the Q schedule) and the **FNG sign-up sheet** are fetched over HTTPS, as before.

**Background refresh, so pages never wait.** Everything the homepage and the stats pages show is fetched by a background job (`includes/refresh.php`), never while a page is being built. That covers the Q schedule, the AO map, the backblast feed and last week's summary, the dashboard, streaks and the FNG sheet. Pages read the stored copy (the homepage answers in under 0.1 s), and a copy that's due for a refresh asks for one in the background.

The job runs every 10 minutes:
- the schedule (14 days), AO map, dashboard, streaks and FNG numbers refresh every hour;
- the backblast feed, last week's summary and the first Backblasts page refresh every 15 minutes;
- the 14 schedule days are fetched in parallel, so a full refresh takes about 9 s;
- it stops starting new jobs after 40 s, to stay inside the host's 60-second limit.

Only what's opened on request is fetched live, and cached: archive pages and searches, single backblasts, single months. Each takes about 0.3 s. When a source can't be reached, the last good copy stays.

**FNG numbers** come only from the FNG sign-up sheet.

## Setting it up

1. **In Supabase** (SQL Editor): run `supabase/stats-api.sql` from this repo.
   - It only adds functions; no table or data changes, and the Flask app and sync are unaffected.
   - It's safe to re-run. The file's header explains how to remove the functions.
2. **In `wp-config.php`:**
   ```php
   define( 'FORT_STATS_REST_URL', 'https://<project>.supabase.co/rest/v1' );
   define( 'FORT_STATS_ANON_KEY', '<the anon / publishable key>' );   // Supabase → Settings → API
   define( 'FORT_GS_API_ENDPOINT', '<GloomSchedule API URL>' );       // as GS_API_ENDPOINT in the stats .env
   define( 'FORT_GS_API_KEY', '<GloomSchedule API key>' );            // as GS_API_KEY
   // Optional: define( 'FORT_STATS_CACHE_TTL', 3600 );                // seconds
   // Optional: define( 'FORT_STATS_YETI_START', '2026-12-21' );       // the Yeti Challenge's dates,
   //           define( 'FORT_STATS_YETI_END', '2027-03-20' );         // if not Dec 21 – Mar 20
   ```
3. **Install the plugin:** upload `dist/fort-stats.zip` (`scripts/build-plugin-zip.sh`) under Plugins → Add New → Upload, then activate it.
4. **A real cron job for WordPress's scheduled jobs.** WordPress normally starts them from visitors' page loads, which is unreliable on quiet sites and behind proxies.
   - In `wp-config.php`: `define( 'DISABLE_WP_CRON', true );`
   - In cPanel → Cron Jobs, every 5 minutes:
     ```
     */5 * * * * wget -q -O /dev/null https://f3thefort.com/wp-cron.php
     ```
   Fort Weekly's daily job uses the same mechanism. Locally, the `wpcron` service in `docker-compose.local.yml` plays this part.
5. **Settings → Fort Stats:**
   - enter the FNG sheet's published CSV link;
   - check that the "set up" lines show ✓.

   "Refresh now" fetches everything straight away.

The theme and Fort Weekly read stats only from this plugin, and the nav's Stats link goes to /stats/. Without it, those parts of the site show as unavailable; nothing falls back to stats.f3thefort.com.

## JSON

`/wp-json/fort-stats/v1/…` mirrors stats.f3thefort.com's `/api/…`, with the same paths, arguments and answers:

- `core`, `month/<YYYY-MM>`, `streaks`;
- `backblasts?days=&limit=`, `backblasts/summary`, `backblasts/archive?page=&per_page=&ao=&month=&type=&q=`, `backblasts/<id>`;
- `schedule?days=`, `fng`;
- `map` (new; the Flask app has no equivalent), which returns the AO map.

These routes are public and read-only.

## Developing and checking

- **Unit tests:**
  `docker run --rm -v "$PWD/wordpress-plugin/fort-stats":/p -w /p php:8.3.36-cli php tests/run.php`
- **Local stand-in for Supabase** (`docker-compose.local.yml`, profile `stats`): Postgres with Supabase's API roles and limits, PostgREST, and the Flask app on the same data.
  ```bash
  docker compose -f docker-compose.local.yml --profile stats up -d
  bash scripts/local/seed-stats-db.sh     # read-only copy of the live data + stats-api.sql
  ```
- **Parity with the Flask app**, every endpoint, same data:
  ```bash
  node scripts/local/stats-parity.mjs
  ```
  The last run (2026-10-22) gave 52 of 56 identical and 4 differing only in the order of equal-ranked rows. The SQL has no tie-breaker, so Postgres may return ties in any order, even in the Flask app itself. None were really different.

One deliberate difference since then: the monthly trend's FNG numbers (`/core` → `monthly_trend[].fngs`). The Flask app counts each workout's FNGs once per man who posted; Fort Stats counts them once per workout, so this field differs from stats.f3thefort.com.

## The Yeti Challenge

The winter challenge, ported from the stats repo's `/yeti/` page (`yeti_payload()`), at **/stats/yeti/** with a Yeti tab from December to April. Every PAX who posts between the first day of winter (Dec 21) and the first day of spring (Mar 20) is on the board. Days count, not workouts: two posts on one day count once.

- **Beast Mode:** 50+ beatdowns, 10+ different AOs, 6+ Qs.
- **Winter Warrior:** 25+ beatdowns and 3+ Qs.

The board is sorted by best award, then beatdowns, Qs, AOs and name. It refreshes hourly in the background (`stats_api_challenge_standings`, new in `stats-api.sql`). The season shown follows the calendar:
- from Dec 1 the coming winter ("starts in N days", no board yet);
- Dec 21 – Mar 20 the live board;
- until the next Dec 1, that winter's final standings.

On last winter's data it gives the same board as the Flask page: 190 PAX, the same 2 Beast Mode and 36 Winter Warriors, in the same order.

The Slack congratulations when someone earns an award (the stats repo's `reports/yeti.py`) aren't part of this plugin: they go with the other Slack jobs, below.

## Not part of this plugin

The monthly Slack reports, the backblast reminders and the Yeti award announcements still run from the stats repo on the VPS (host cron). Before the VPS can be retired, they need a new home: a scheduled GitHub Action, the sync's Apps Script, or a PHP port.

## Switching over (each step with the site owner's go-ahead)

1. Run `stats-api.sql` in Supabase (again after each update that changes it: 0.2.0 adds the Yeti Challenge's function). Then check parity against the live site:
   `node scripts/local/stats-parity.mjs https://stats.f3thefort.com/api https://f3thefort.com/wp-json/fort-stats/v1`
   (after step 2).
2. Add the constants on HostGator, upload and activate Fort Stats, and check /stats/ and the theme's pages.
3. Redirect stats.f3thefort.com to https://f3thefort.com/stats/ (and `/fng-challenge` to `/stats/fngs/`; the plugin dropped the FNG challenge board, and its old /stats/fng-challenge/ address redirects there too; `/yeti` goes to `/stats/yeti/`).
4. Move the Slack jobs (see above), then retire the VPS.
