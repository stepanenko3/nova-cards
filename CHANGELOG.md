# Release Notes

## 2.1.0

- Translations (#11): the cards use the app's locale. English and Ukrainian are shipped (`resources/lang`), loaded
  for Nova and for `__()` in PHP. `php artisan vendor:publish --tag=nova-cards-lang` copies them to
  `lang/vendor/nova-cards` to change them or add a language; the app's files win. The SSL card's "days" and the
  weather's sunrise/sunset times were the last untranslated parts.
- README: the cards on resource index and detail pages (#9), via the resource's `cards()` method.

## 2.0.1

Found on a real Nova 5.12.3 dashboard:

- Fixed: `GreeterCard` buttons were plain text on Nova 5, which has no `OutlineButtonInertiaLink`; they are Nova 5's
  `InertiaButton` now (a normal link for other sites), and the card wraps instead of overlapping in a narrow column.
- Fixed: `SslCard` showed a negative number of days left ("73 days" was "-73 days", Carbon 3).
- Fixed: `WorldClockCard` cut off the zone names in a narrow card; it shows the city, the zone is the tooltip.
- `WeatherCard` says when `OPENWEATHER_API_KEY` is missing or rejected instead of staying empty; errors are not cached.
- README: the `GreeterCard` example no longer uses `storage_url()` from the removed `laravel-helpers`.

## 2.0.0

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
