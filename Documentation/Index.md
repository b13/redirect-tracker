# Redirect Tracker for TYPO3

Redirect Tracker counts the hits on TYPO3 redirects and QR codes. For every
hit it stores when it happened, on which host, in which language, and from
which site the visitor came. With View Tracker Pro, browser, operating system,
and device type are added; with a country source, the country.

Editors see the numbers where they work: in the redirect form, per day for the
last 7 or 30 days, in the page module, for all redirects to a page, and on the
dashboard, across all redirects. Integrators get a list of redirects nobody
uses anymore.

Redirect Tracker belongs to the View Tracker family and requires
[View Tracker](https://b13.com/typo3-extensions/view-tracker).

## Compatibility

TYPO3 v14, PHP 8.2 or newer. QR codes and short URLs exist in TYPO3's
redirects module from v14 on, so there is no version for TYPO3 v13.

Release notes live in the [changelog](../CHANGELOG.md).

## Contents

| Chapter | What It Covers |
|---|---|
| [Installation](Installation.md) | Composer, database, scheduler, optional packages, smoke test |
| [Which Redirects Are Counted](Tracking.md) | The setting per redirect, the tracking mode, bots |
| [Statistics in the Redirect Form](RedirectForm.md) | Charts per redirect, who sees them |
| [Redirects in the Page Module](PageModule.md) | Redirects to the current page with their hits |
| [Dashboard Widgets](DashboardWidgets.md) | The widgets and the dashboard preset |
| [Aggregation and Retention](Aggregation.md) | How long single hits are kept, the scheduler, unused redirects |
| [Configuration](Configuration.md) | Every setting and its default |
| [Privacy](Privacy.md) | What is stored, what is not |
| [Related Extensions](RelatedExtensions.md) | View Tracker Pro, Lost & Found, AI Bot Tracker |

## Where to Start

**Setting it up?** Read [Installation](Installation.md). The one step people
miss is scheduling the aggregation.

**Too many hits counted, or only campaigns of interest?** By default, all
redirects are counted. Read
[Change the Tracking Mode](Tracking.md#change-the-tracking-mode) to count QR
codes only, or single redirects.

**Cleaning up old redirects?** Read
[Aggregation and Retention](Aggregation.md#unused-redirects) for the list of
redirects without hits.
