# Releasing the plugins and theme

Fort Weekly, Fort Stats and the Fort theme update themselves from this repository's GitHub
releases. A release is a deploy: with auto-updates on, f3thefort.com installs it within about 12
hours, or straight away from Dashboard → Updates.

## How it works

- **The release.** Pushing a tag like `v2026.12.07` (on `master`) runs `.github/workflows/release.yml`.
  It runs the plugins' tests, a gitleaks scan and `scripts/release-check.sh`, then builds the three
  zips and publishes a GitHub Release with them and `updates.json` (`scripts/release-manifest.sh`).
- **The sites.** Each package's header has `Update URI: https://github.com/thefortf3/f3thefort`, so
  WordPress (6.1+) asks the package instead of wordpress.org. The package's `github-updates.php`
  reads the latest release's `updates.json`, at most once an hour (straight away after
  Dashboard → Updates → "Check again"). A newer version shows like any other update.
- **Auto-updates** are switched on per plugin ("Enable auto-updates" on the Plugins screen) and for
  the theme (Appearance → Themes → Fort → "Enable auto-updates"). WordPress runs them from cron
  twice a day. A plugin stays active through the update. If the site crashes after a plugin update,
  WordPress puts the previous version back on its own.
- **After an update** each package refreshes its addresses (rewrite rules) once, and Fort Weekly
  re-syncs its roles, because an update doesn't run the activation steps.

## Cutting a release

1. Bump the version of each package you changed: the header and the constant, together
   (`Version:` and `FORT_WEEKLY_VERSION` in `fort-weekly.php`, `FORT_STATS_VERSION` in
   `fort-stats.php`, `Version:` in the theme's `style.css` and `FORT_THEME_VERSION` in
   `functions.php`). A package changed since the last release without a bump stops the release.
   One left unchanged keeps its version, and sites skip it.
2. Merge to `master` and push.
3. Tag and push the tag (one tag per day; add `.2`, `.3` for more):
   ```bash
   git tag -a v2026.12.07 -m "v2026.12.07" && git push origin v2026.12.07
   ```
4. Watch the Release workflow under Actions. The release appears under Releases when it passes.

`scripts/release-check.sh <tag>` runs the same checks locally.

## What doesn't update itself

- **SQL in Supabase.** When `supabase/stats-api.sql` changes, run it in the SQL editor before the
  release reaches the site (or make sure the code works without it until then).
- **`wp-config.php` constants.** New ones are added by hand on HostGator.
- **The first install.** A site gets updates once it has a version with the updater (Fort Weekly
  0.4.0, Fort Stats 0.3.0, Fort 0.9.0 or later). Install that once by uploading the zip.

## Rolling back

Upload the previous release's zip (Releases → that tag → Assets) under Plugins → Add New → Upload
plugin, or Appearance → Themes → Add New → Upload theme, and choose "Replace current with uploaded".
Then fix forward with a new, higher version. Deleting a release doesn't downgrade sites: they never
go to a lower version.

To stop updates for a while, turn auto-updates off on the site, or add
`define( 'FORT_UPDATES_URL', false );` to `wp-config.php`.
