# Fort Weekly (WordPress plugin)

The Fort's events, approvals, region info and **The Fort Weekly** newsletter, inside the
f3thefort.com WordPress. It replaces the separate newsletter app (`server.js` in this repo):

- **PAX submit** an event on the site's `/submit/` page.
- **Editors approve** it in wp-admin.
- It appears **on the site right away**, then **in each newsletter** until its dates have passed.

It works with the **Fort** theme (`wordpress-theme/fort/`), which handles the presentation. The
plugin owns the data, so switching themes never loses events. Workouts, backblasts and FNG numbers
come from the **Fort Stats** plugin (`wordpress-plugin/fort-stats/`).

## What's in wp-admin

All of it is under **Fort Weekly**:

| Screen | What it's for |
|---|---|
| **Events** | One row per event, sorted by next date. Views: **Needs approval** (with a count on the menu), Upcoming, Held from newsletter, Past, Rejected, Archived, Everything. Filter by tag or by whether it has a flyer; search also matches the Q and location. Row actions: Approve, Reject (with a reason), Feature, Hold, Archive / Restore. |
| **Edit event** | Title and description; flyer (the featured image); tags; **Dates** (any number); **Details** (Q, where, sign-up link, video); **Newsletter** (summary, "write one for me", featured, hold); pre-blast; who submitted it. **Publish = approve.** |
| **Tags** | What's Hot, I2, Weekly… each with a colour and an order. An event shows its first tag. |
| **Desk of the Nan'tan** | The note at the top of the newsletter (heading, from, text, optional image). |
| **Shovel flags & VQs** | This week's shovel flags and VQs, for the newsletter's region table. |
| **Region** | Every week (Three F's), SLT, helpful links and the FNG goal. |
| **Newsletter** | This week's issue: preview at phone and email widths, download the email-ready HTML, **publish it to Mailchimp** (scheduled for Sunday 8pm). |
| **Import** | (administrators) Bring data in from the old app. See below. |
| **Guide** | The editor's guide (`templates/editor-guide.php`): the weekly routine, every screen, publishing, troubleshooting. Keep it in step when a screen changes. |

Some rules the screens follow:

- **Featured:** only one event at a time.
- **Hold:** the event stays on the site but leaves the newsletter.
- **Archive:** replaces deleting. WordPress's trash empties itself after 30 days.

**Roles:** the plugin adds a **Fort editor** role. It can run events, tags, region info and the
newsletter, and it lands on the approval queue when it logs in. It can't touch plugins, themes,
settings or users, and it archives rather than deletes. WordPress's **Editor** role gets the same
Fort Weekly abilities; administrators get them too, and only administrators can import or delete. Give each approver their own account.

## Settings (`wp-config.php` only, never stored in the database)

| Constant | Needed for | Without it |
|---|---|---|
| `FORT_SLACK_BOT_TOKEN`, `FORT_SLACK_CHANNEL` | "New event needs approval" in Slack | Logs what it would have sent |
| `FORT_MAILCHIMP_API_KEY` (`…-us10`), `FORT_MAILCHIMP_LIST_ID` | Publish to Mailchimp | Button disabled |
| `FORT_MAILCHIMP_FROM_NAME`, `FORT_MAILCHIMP_FROM_EMAIL` | The campaign's sender | "The Fort Weekly", newsletter@f3thefort.com |
| `FORT_MAILCHIMP_SEND_TIME` | Sunday's send time in `FORT_WEEKLY_TZ`, on the quarter hour | `'20:00'` |
| `FORT_MAILCHIMP_DRAFT_ONLY` (`true`) | Test copies of the site that have the real audience: the button saves drafts and nothing can schedule | Publishing schedules |
| `FORT_GROQ_API_KEY` | "Write one for me" summaries | Button disabled |
| `FORT_GROQ_MODEL` | Which Groq model writes them. Groq retires models now and then; if the button starts failing, the PHP error log names the problem, and a current model from console.groq.com goes here | `qwen/qwen3.8-27b` |
| `FORT_SUBMITTER_EMAILS` (`true`) | Emailing submitters when they submit, and when their event (or their change) is approved | Logs what it would have sent |
| `FORT_EMAIL_FROM` | Those emails' sender, e.g. `'The Fort Weekly <newsletter@f3thefort.com>'` | WordPress's default sender |
| `FORT_CLIENT_IP_HEADER` | Per-visitor submit limit behind a proxy/CDN (e.g. `'HTTP_CF_CONNECTING_IP'`) | Uses the connecting address |
| `FORT_WEEKLY_TZ` | What "today" is | `America/New_York` |

**Publishing to Mailchimp** creates the coming Sunday's campaign, named like the old app named them
("October 25, 2026"), or updates the one with that name, and schedules it for Sunday at 8pm, as the
old app did. One that's already scheduled is unscheduled, updated and scheduled again, so pressing it
again before Sunday replaces the issue. One that's sending or sent is left alone, and nothing is
touched in the last 15 minutes before the send time. The result links to the issue's web version
(its archive link, which works once it's scheduled; anyone can open it) and to the campaign in
Mailchimp (`https://<dc>.admin.mailchimp.com/campaigns/show?id=<web_id>`). If it is saved but can't be scheduled, the message says plainly that it won't
go out. The request helper allows only the schedule and unschedule actions: nothing can send right
away, test-send or replicate. With `FORT_MAILCHIMP_DRAFT_ONLY` it allows no actions at all.

## Times and "Add to calendar"

- **Times are stored in F3's 24-hour form** (`0530`, `1730`), whatever was typed: "6:30am",
  "6-7pm" (1800–1900), "17:30", "0900 Hours (Race Begins)". The submit form converts them as
  they're typed and says so under the boxes; the server converts again on every save
  (`fortw_normalize_occurrences()`), and events saved before this were converted once. A time
  that can't be read ("TBD") is kept as typed, and the form warns about it.
- **Add to calendar:** each event page has *iPhone · Outlook* (`/events/<slug>/?calendar=ics`,
  every upcoming date) and *Google · Android* (its next date). The newsletter has no calendar links
  of its own: readers add events from the event's page (Details). No time: an all-day event; no
  end: an hour.
- **Don't miss** is for things that need more than a week's notice (a race sign-up, a party that
  needs volunteers). An editor flags it ("Don't miss" in the events list, or the checkbox in the
  Newsletter box); several can be on at once. It shows in full between Featured and This week, on
  the homepage and in the newsletter, soonest first, as a This week entry on its own panel (no
  accent edge: that's Featured's, so Featured stays the strongest thing on the page); its
  usual place (Coming up / Ongoing) keeps a one-line link. Once its date reaches This week it's only
  there. The featured event is never in Don't miss too.
- **Things that run over several days** (a theme for the month, a week-long drive) have a **last
  day** as well as a date: the editor's "Last day" column, or the submit form's "Last day" box.
  It sits at its first day in This week / Coming up, marked "Through Sat Nov 22", and stays there
  while that day is in the week (Monday–Sunday; on the homepage This week reaches back to show
  it). From the Monday after, it's under **Happening now** (between This week and Coming up, on the
  homepage and in the newsletter, ending soonest first) until its last day passes. In the
  newsletter the week is the issue's. Add to calendar makes it one all-day
  entry from first day to last.

## Submitters editing their events

Every event sent through the form gets a **private edit link** (`/submit/?edit=…`). It shows on
the thank-you page, and it's in both emails below if they gave an address. The link opens the form
filled in with the event's current details.

- **Not approved yet:** an edit simply updates the submission.
- **Already live:** the edit becomes a **proposed change** in Needs approval, labelled "Change to
  live event". The site and newsletter keep the current version until an editor approves it.
  - The change's screen shows what's live now next to what's proposed.
  - **Approve change** (or Publish) copies it onto the live event. Reject leaves the live event
    as it is.
  - A second edit replaces a change that's still waiting.
- **Limits:** links stop working a month after the event's last date. Edits are limited to 10 an
  hour per event.
- **Resetting:** editors can see, copy or reset a link in the event's "Submitted by" box. Resetting
  stops the old link working.

**Emails** to the submitter, if they gave an address:
- **"We got your event"** straight after they submit, with the edit link, so a mistake can be fixed
  before an editor gets to it.
- **"Your event is live"** when it's approved (once per event; an event approved while emails were
  off or failing gets it the next time it's approved).
- **"Your changes are live"** when a change they made through the link is approved.

Nothing is sent unless `FORT_SUBMITTER_EMAILS` is `true` (unquoted). On HostGator, set up an SMTP
plugin (e.g. WP Mail SMTP with a real mailbox) first, or WordPress's mail may land in spam.

## Moving the data from the old app

1. **Export,** on the server running the old app. This reads the database read-only; an older
   database is migrated in memory only.

   ```
   node scripts/export-for-wordpress.mjs --db data/news.db --out fort-weekly-export.json
   ```

   The file contains submitters' emails and phone numbers. Keep it private, and delete it once the
   import is done.
2. **Import:** Fort Weekly → Import. Upload the file, leave **Dry run** ticked, and check the
   counts. Then run it again without the dry run. The command-line equivalent is
   `wp fort-weekly import <file> [--dry-run]`.
   - **Flyers** the app hosts are copied into the media library from `https://submit.f3thefort.com`
     (or the address you enter), and description images are pointed at the copies.
   - **It works in steps.** Copying flyers is slow on shared hosting, so the screen works for about
     20 seconds per page load and then moves on by itself; leave it open until it says the import
     is finished. If a page dies anyway (a host time limit), open Fort Weekly → Import again and
     press **Continue**: nothing is done twice, and an image cut off part-way gets its missing sizes
     made rather than being copied again.
   - **Running it again** only adds events that aren't here yet, so edits made in WordPress
     survive. Tick "Overwrite events…" (`--update-existing`) to replace them from the file.

## The site's old posts (backblasts and pre-blasts)

The ~11,800 posts from 2013 on are shown in one tidy format, the same as the backblasts from the
stats API: when, AO, Q, PAX (with FNGs), then the write-up with Slackblast's sections
(Warm-up, The Thang, Mary, COT…) as headings, without the old inline colours.

- The plugin reads each post's `qic` / `workout_date` / `the_pax` fields, tags (PAX) and
  categories (AOs in any spelling, topics, region-wide posts) and stores the result beside the
  post (`_fort_bb`). **The posts themselves are never changed.** Records are made on first view
  and rebuilt when a post is edited; to make them all at once, with a report:
  `wp fort-weekly convert-posts` (add `--dry-run` to only count).
- Slackblast keeps working: the `qic` and `workout_date` REST fields it posts with (registered
  by the previous theme) are registered by the plugin.
- Rehearse the switch on a local copy of the live site with
  `bash scripts/local/rehearse-live-copy.sh f3thefort.WordPress.<date>.xml` (an export from
  Tools → Export; it holds members' emails, so it stays out of git).

## Building

```
scripts/build-plugin-zip.sh    # → dist/fort-weekly.zip (with the email CSS inliner vendored)
scripts/build-theme-zip.sh     # → dist/fort-theme.zip
```

Upload both under Plugins → Add New → Upload, and Appearance → Themes → Add New → Upload. The
plugin and theme need PHP 8.3, and should only run on **PHP 8.3.36 or newer** (earlier 8.3
releases have a known security hole). f3thefort.com runs WordPress 7.1.3; the local test sites use
the same (`wordpress:7-php8.3-apache`, PHP 8.3.36).

## Tests

- **Unit tests,** for the pure date, agenda, public-shape, Slack and newsletter functions. They
  run without WordPress:

  ```
  docker run --rm -v "$PWD/wordpress-plugin/fort-weekly":/p -w /p php:8.3.36-cli php tests/run.php
  ```

- **Local site:** `docker-compose.local.yml` and `scripts/local/seed-wordpress.sh` build a
  throwaway WordPress with the theme, the plugin, sample posts, and the events imported from a
  copy of `dev.db`.
- **Ported code matches the old app:**
  - the PHP data functions return the same arrays as the old app's `/api/public/*`;
  - the PHP newsletter renderer produces byte-identical HTML to the app's `renderAgenda` from the
    same export.

## Decided

- **Old backblast URLs** (2026-10-22): no special handling. The Backblasts page and
  `/backblasts/<id>/` pages (stats data) are the backblasts; the stats database's missing
  write-ups and titles were filled from the site's posts (stats repo,
  `analytics-sync/backfill_wordpress.py`). The old posts stay on the site and still display.

## Switching over (each step with the site owner's go-ahead)

1. Set f3thefort.com to PHP 8.3 in HostGator's cPanel and check Tools → Site Health shows
   **8.3.36 or newer** (it was 8.2 on 2026-10-20). Check that backups cover the database
   and `wp-content/uploads`.
2. Back up the old app's database and the WordPress site.
3. Upload the theme and the plugin; activate the plugin.
4. Add the `wp-config.php` constants you want (Slack, Mailchimp, Groq).
5. Create a Fort editor account for each approver.
6. Export from the old app; import with a dry run first.
7. Preview the Fort theme with Live Preview, then activate it.
8. Point the old app's form at `https://f3thefort.com/submit/`, or retire it.
9. Publish the first issue to Mailchimp and check it with its Preview link before Sunday 8pm.
10. Keep the old app running read-only as a fallback until you're happy, then retire it.
