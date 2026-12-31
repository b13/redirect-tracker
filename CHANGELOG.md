# Changelog

All notable changes to `b13/redirect-tracker` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- **Redirects to a page in the page module.** The page module lists the
  redirects, QR codes, and short URLs that point to the current page, with
  their hits in the last 30 days. The list is shown to users who may read or
  edit redirects, and only on pages with at least one redirect. With Page
  Info Tabs installed, the tab shows the number of redirects.

## [1.0.0] — 2026-12-19

First public release.

### Added

- **Hits on redirects and QR codes are counted.** A listener on TYPO3's
  `RedirectWasHitEvent` stores one row per hit with time, requested host,
  status code, language, and referrer host. With View Tracker Pro, browser,
  operating system, and device type are added; with a country source, the
  country.
- **Tracking per redirect and per installation.** Each redirect has a
  **Count hits** setting: Automatic, Always, or Never. Automatic follows the
  tracking mode of the extension configuration: all redirects (default), QR
  codes only, or none. Existing redirects and QR codes are counted right away,
  without a migration. Installations of the development version that counted
  QR codes only count all redirects after the update; set the tracking mode
  to `qrcode` to keep the previous behavior.
- **Bot handling.** Bots are recognized by configurable user-agent patterns
  and either not counted (default) or counted as device type "bot", to see
  which bots still request old URLs. With View Tracker Pro, its device
  detection filters further bots.
- **Statistics in the redirect form.** The section **Tracking Statistics** on
  the **Statistics** tab shows hits per day for the last 7 or 30 days and the
  breakdown by device, country, and referrer.
- **Dashboard widgets and preset.** Top QR codes, top redirects, hits over
  time, device, country, and referrer distribution, and a single-redirect
  chart. The preset "QR Code & Redirect Analytics" adds a ready-made dashboard.
- **Aggregation with configurable retention.** The `redirecttracker:aggregate`
  command rolls single hits up into hourly, daily, and monthly counts and
  deletes what it has rolled up. Days and months follow the server's time
  zone, like the statistics. The retention periods are set in the
  extension configuration (8, 32, and 400 days by default) and can be
  overridden per run. Schedule the command with the scheduler task "Execute
  console commands".
- **List of unused redirects.** `redirecttracker:unused --days=90` lists
  counted redirects without a hit in that period, as a table or as CSV.
  Disabled and expired redirects are included and marked by their status.
- **German backend labels.**

### Security

- **Statistics only for users with access to redirects.** The statistics in
  the redirect form and all widgets are shown only to administrators and to
  users who may read or edit redirect records.
- **Targets are stored without query string.** Redirects that keep query
  parameters would otherwise store parameters of the visitor's request.
- **A failing hit never breaks a redirect.** If a hit cannot be stored, for
  example before the database schema is updated, the redirect is still sent
  and a warning without request data goes to the log.

### Documentation

- **Documentation in `Documentation/`.** Installation, tracking settings,
  redirect form, dashboard widgets, aggregation, configuration, and privacy
  are described chapter by chapter. The README is a short overview that
  links to them.

[Unreleased]: https://github.com/b13/redirect-tracker/compare/1.0.0...HEAD
[1.0.0]: https://github.com/b13/redirect-tracker/releases/tag/1.0.0
