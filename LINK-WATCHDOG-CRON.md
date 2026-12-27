# Link Watchdog cron setup

1. Review `bug-fix/migrations/017-link-watchdog.sql`, take a verified database backup, and apply the migration.
2. In the hosting control panel's Cron Jobs page, create a job with this schedule:

   ```text
   */10 * * * *
   ```

3. Use the host's PHP CLI and the absolute path to the deployed script:

   ```text
   php /absolute/path/to/site/app/cron/link-watchdog.php
   ```

The command is CLI-only, reads the same `APP_URL` and database settings as the site, and uses a MySQL advisory lock to avoid overlapping scheduled scans. Full and automatic scans require PHP cURL and a reachable site URL. Scan history and captured errors appear in the admin-only Link Watchdog page. Adding this file to GitHub does not create the hosting cron job; it must be enabled in the hosting control panel.
