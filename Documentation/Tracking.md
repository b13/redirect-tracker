# Which Redirects Are Counted

## The Setting per Redirect

Every redirect record has the field **Count hits** on the tab **Statistics**:

| Value | Effect |
|---|---|
| **Automatic** (default) | Follows the tracking mode of the installation |
| **Always** | Hits on this redirect are counted, whatever the mode |
| **Never** | Hits on this redirect are not counted, whatever the mode |

Switching a redirect to **Never** stops new hits from being counted. The hits
counted so far stay and are still shown.

## The Tracking Mode

The tracking mode in the [extension configuration](Configuration.md) decides
what **Automatic** means:

| Mode | Counted Automatically |
|---|---|
| `all` (default) | Every redirect, QR code, and short URL, except those set to **Never** |
| `qrcode` | QR codes. Other redirects and short URLs only with **Always** |
| `manual` | Nothing. Only redirects set to **Always** |

`all` tells you which redirects are still needed, for example before cleaning
up years of redirects after a relaunch. Each hit is one row in the database
until it is aggregated. Bots are not counted by default (see [Bots](#bots)),
so the rows come from real visits. On a site with heavy redirect traffic,
check the table size after the first days, and switch to `qrcode` if you only
want to measure campaigns.

## Change the Tracking Mode

**In the backend:** open **System → Settings → Extension Configuration**
(system maintainers only), choose **redirect_tracker**, and set **Tracking mode**
on the tab **Tracking** to one of the values above. Save.

**In code**, for example to set it per environment in
`config/system/additional.php`:

```php
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['redirect_tracker']['trackingMode'] = 'qrcode';
```

A value in `additional.php` wins over the one saved in the backend. Unknown
values fall back to `all`.

**For a single redirect:** set **Count hits** to **Always** or **Never**. This
overrides the mode for that redirect, whatever the mode is.

The mode only decides which hits are counted from now on. Hits counted so far
stay and are still shown.

## Bots

A hit from a bot is recognized by its `User-Agent` header. A request without a
`User-Agent` header counts as a bot too. The patterns are configurable, and the
default list is the one View Tracker uses.

**Bot handling** in the extension configuration decides what happens:

| Value | Effect |
|---|---|
| `exclude` (default) | Bot hits are not counted |
| `classify` | Bot hits are counted, with the device type `bot` |

`classify` answers the question which crawlers still request old URLs. The
device type charts then show `bot` as a slice of its own, and bot hits are
part of every total.

With View Tracker Pro, a second filter runs after the patterns: its device
detection recognizes further bots, and these are never counted, in either
mode.

## What Is Stored per Hit

| Value | Source |
|---|---|
| Redirect, type, source path, target | The redirect record and the redirect TYPO3 sends. The target is stored without query string |
| Host | The host the request was sent to, so redirects for all hosts (`*`) can still be told apart per site |
| Status code | The status code TYPO3 sends, such as 301 or 307 |
| Time | When the hit happened |
| Language | The first language of the `Accept-Language` header, such as `de-de` |
| Referrer | The host of the `Referer` header only, or `direct` when there is none. For QR codes, `direct` usually means a scan |
| Browser, operating system, device type | With View Tracker Pro |
| Country | With View Tracker Pro and View Tracker CDN Country or View Tracker GeoIP |

See [Privacy](Privacy.md) for what is not stored.

## When a Hit Cannot Be Stored

Counting never gets in the way of the redirect. If a hit cannot be stored, for
example because the database schema has not been updated after an upgrade,
TYPO3 still sends the redirect and Redirect Tracker writes a warning to the
TYPO3 log. The warning names the error class and code only, never request
data.
