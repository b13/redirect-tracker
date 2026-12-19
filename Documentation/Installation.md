# Installation

## Requirements

- PHP 8.2+
- TYPO3 v14 with the system extension `redirects`
- [View Tracker](https://b13.com/typo3-extensions/view-tracker) 1.0 or newer, installed
  automatically by Composer

Optional:

| Package | What It Adds |
|---|---|
| `typo3/cms-dashboard` | The [dashboard widgets](DashboardWidgets.md) and the dashboard preset |
| `b13/view-tracker-pro` | Browser, operating system, and device type per hit, and a more precise bot filter; see [b13.com](https://b13.com/products/view-tracker-pro-for-typo3) |
| `b13/view-tracker-cdn-country` or `b13/view-tracker-geoip` | Country per hit, from CDN headers or a local GeoIP database |

The country sources need View Tracker Pro to fill the country in.

## Install the Extension

```bash
composer require b13/redirect-tracker
vendor/bin/typo3 extension:setup -e redirect_tracker
```

`extension:setup` creates the tables of Redirect Tracker and adds the field
**Count hits** to redirect records. From now on, hits on all redirects and QR
codes are counted, without bots. To count QR codes only, change the tracking
mode; see [Change the Tracking Mode](Tracking.md#change-the-tracking-mode).

Redirect Tracker does not need the site set or the pixel of View Tracker. It
uses View Tracker only for the enrichment of each hit with browser, device,
and country.

## Schedule the Aggregation

Single hits are rolled up into hourly, daily, and monthly counts by a console
command. Without it, the table of single hits keeps growing.

In the **Scheduler** module, add a task of the type **Execute console
commands**, choose `redirecttracker:aggregate`, and let it run every hour, or
at least once a day. Or call it from cron:

```bash
vendor/bin/typo3 redirecttracker:aggregate
```

See [Aggregation and Retention](Aggregation.md) for what it does.

## Smoke Test

1. Open **Link Management → QR Codes** and create a QR code, or open an
   existing one.
2. Scan the QR code with your phone, or open its URL in a browser that is not
   a bot (a `curl` request is filtered out as a bot).
3. Open the record again. The tab **Statistics** shows the chart with one
   hit for today.

If nothing shows up, check that the request reached TYPO3 (a CDN may cache
the redirect) and that the field **Count hits** is not set to **Never**.

## Permissions

Editors who work with redirects see the statistics without further setup.
Everybody else does not; see
[Statistics in the Redirect Form](RedirectForm.md#who-sees-the-statistics).
For the dashboard widgets, add them to **Dashboard widgets** in the access
settings of the backend user group.
