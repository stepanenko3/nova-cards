# Release Notes

## 2.0.0 (unreleased)

- Requires PHP 8.2+, Laravel 12 or 13 and Nova 5. Installs on Laravel 12/13 again (#130): needs
  `stepanenko3/laravel-system-resources` 2.0; `stepanenko3/laravel-helpers` and `erusev/parsedown` are no longer needed.
- Fixed: the bundle registered an undefined `Cache` component, which stopped all cards from loading where the browser
  has no `window.Cache` (pages not served over HTTPS).
- Fixed: toolbar (refresh, polling) and world-clock icons were missing on Nova 5: icons now come from
  `laravel-nova-ui` with Heroicons v2 names (same problem as stepanenko3/nova-logs-tool#32).
- Fixed: `<script>` tags in `HtmlCard` content now run (#163).
- Fixed: `ScheduledJobsCard` was always empty for schedules defined in `routes/console.php` or `withSchedule()`;
  closure jobs no longer raise a `preg_match()` deprecation (#10).
- Fixed: `VersionsCard` failed on SQLite and SQL Server (now uses the connection's server version).
- Fixed: `->pollingTime()` and `->startPolling()` were ignored by the cards.
- Fixed: `WeatherCard` showed sunrise/sunset in Kyiv time for every city; the icon is loaded over HTTPS.
- Fixed: `WorldClockCard` showed the time shifted by the browser's UTC offset.
- Fixed: `PercentageCard` ignored `->name()` and showed "NaN%" when the total is 0.
- Fixed: world-clock endpoint failed for `UTC` and invalid zones.
- Build: Vite 8, @vitejs/plugin-vue 6, Tailwind 3.4 (same major as Nova 5), Nova 5 globals as externals.
- Added PHPUnit tests (with a Nova stub), a JSDOM test of every card, and CI for PHP 8.2–8.5 × Laravel 12/13.
- The Nova Composer repository is now `https://nova.laravel.com`.
