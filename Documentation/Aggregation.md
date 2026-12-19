# Aggregation and Retention

Every counted hit is one row in `tx_redirect_tracker_count`. The command
`redirecttracker:aggregate` rolls these rows up step by step and deletes what
it has rolled up:

| Step | Default | Kept Afterward |
|---|---|---|
| Single hits older than 8 days → hourly counts | `rawRetentionDays = 8` | Hits per hour, plus device type, language, browser, operating system, country, and referrer per hour |
| Hourly counts older than 32 days → daily counts | `hourlyRetentionDays = 32` | The same per day |
| Daily counts older than 400 days → monthly counts | `dailyRetentionDays = 400` | The same per month, kept for good |

Days and months follow the time zone of the server, like the statistics.

Totals do not change through aggregation: the statistics in the redirect form
and on the dashboard read all four levels. Only the detail gets coarser, and
the combination of values within one hit is lost. After 8 days you know how
many hits came from smartphones and how many from Germany, but no longer how
many came from smartphones in Germany.

## Scheduling

Add a task of the type **Execute console commands** in the **Scheduler**
module, choose `redirecttracker:aggregate`, and run it hourly, or at least
daily. The command takes a lock, so overlapping runs skip instead of counting
twice.

## Options

```bash
vendor/bin/typo3 redirecttracker:aggregate [--raw-retention=8] [--hourly-retention=32] [--daily-retention=400] [--dry-run]
```

The options override the [extension configuration](Configuration.md) for one
run. `--dry-run` shows how many rows each step would roll up, and changes
nothing.

## Unused Redirects

```bash
vendor/bin/typo3 redirecttracker:unused --days=90
vendor/bin/typo3 redirecttracker:unused --days=180 --format=csv > unused-redirects.csv
```

lists the counted redirects without a hit in the given number of days, with
their last hit or `never`. The status column shows `active`, `disabled`,
`expired`, or `scheduled`: disabled and expired redirects cannot be hit and
are often the first to go. Left out are:

- redirects that are not counted, because there is no data about them: those
  set to **Never**, and with the tracking mode `qrcode` or `manual` all others
  that are not set to **Always**
- redirects created within the period, because they have not had the chance
  to be hit
- deleted redirects

The list is a basis for a decision, not a decision. A redirect for a printed
QR code may have no hits for months and still be needed.
