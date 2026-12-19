# Configuration

All settings are in the extension configuration: **System → Settings →
Extension Configuration → redirect_tracker**, or in `config/system/settings.php`
under `EXTENSIONS/redirect_tracker`.

## Tracking

| Setting | Default | Description |
|---|---|---|
| `trackingMode` | `all` | Which redirects with **Count hits: Automatic** are counted: `all` (all redirects), `qrcode` (QR codes only), or `manual` (none). See [Change the Tracking Mode](Tracking.md#change-the-tracking-mode) |
| `botHandling` | `exclude` | `exclude`: bot hits are not counted. `classify`: bot hits are counted with the device type `bot` |
| `botPatterns` | empty | One pattern per line, matched case-insensitively against the `User-Agent` header. Empty: the built-in list, which matches View Tracker's |

The built-in bot patterns: `bot`, `crawl`, `spider`, `slurp`, `mediapartners`,
`fetcher`, `lighthouse`, `headless`, `curl/`, `wget/`, `python-requests`,
`go-http-client`, `okhttp`, `preview`. A request without a `User-Agent` header
always counts as a bot.

## Retention

| Setting | Default | Description |
|---|---|---|
| `rawRetentionDays` | `8` | Days single hits are kept before they are rolled up into hourly counts |
| `hourlyRetentionDays` | `32` | Days hourly counts are kept before they are rolled up into daily counts |
| `dailyRetentionDays` | `400` | Days daily counts are kept before they are rolled up into monthly counts |

The retention only takes effect when the aggregation runs; see
[Aggregation and Retention](Aggregation.md).

## Fields and Tables

| Name | What It Is |
|---|---|
| `sys_redirect.tx_redirecttracker_enable` | **Count hits**: 0 Automatic, 1 Always, 2 Never |
| `tx_redirect_tracker_count` | One row per counted hit |
| `tx_redirect_tracker_hourly`, `_daily`, `_monthly` | Hits per redirect and hour, day, or month |
| `tx_redirect_tracker_hourly_stats`, `_daily_stats`, `_monthly_stats` | Hits per redirect, dimension, value, and hour, day, or month |
