# Redirect Tracker for TYPO3

> 📖 **Full documentation with screenshots and changelog:**
> [b13.com/typo3-extensions/redirect-tracker/documentation](https://b13.com/typo3-extensions/redirect-tracker/documentation?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker)

Count the hits on TYPO3 redirects and QR codes: when, on which host, in which
language, and from which site. With View Tracker Pro, browser, operating
system, device type, and country are added.

Editors see the numbers in the redirect form, in the page module, and on the
dashboard.
Integrators get a list of redirects nobody uses anymore.

![The tab with the statistics in the form of the QR code "Summer flyer": the field "Count hits" set to Automatic, buttons for the last 7 and 30 days, a bar chart of the hits per day of the last 30 days, and pie charts of the device types and countries of these hits.](https://raw.githubusercontent.com/b13/redirect-tracker/main/Documentation/Images/redirect-form-statistics.png)

## Documentation

Read it [on b13.com](https://b13.com/typo3-extensions/redirect-tracker/documentation?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker),
or start at [Documentation/Index.md](Documentation/Index.md) in this
repository. Release notes live in [CHANGELOG.md](CHANGELOG.md).

| Chapter | What It Covers |
|---|---|
| [Installation](Documentation/Installation.md) | Composer, database, scheduler, optional packages |
| [Which Redirects Are Counted](Documentation/Tracking.md) | The setting per redirect, the tracking mode, bots |
| [Statistics in the Redirect Form](Documentation/RedirectForm.md) | Charts per redirect, who sees them |
| [Redirects in the Page Module](Documentation/PageModule.md) | Redirects to the current page with their hits |
| [Dashboard Widgets](Documentation/DashboardWidgets.md) | The widgets and the dashboard preset |
| [Aggregation and Retention](Documentation/Aggregation.md) | Rollups, the scheduler, unused redirects |
| [Configuration](Documentation/Configuration.md) | Every setting and its default |
| [Privacy](Documentation/Privacy.md) | What is stored, what is not |
| [Related Extensions](Documentation/RelatedExtensions.md) | View Tracker Pro, Lost & Found, AI Bot Tracker |

## Compatibility

- TYPO3 v14
- PHP 8.2 or newer
- [b13/view-tracker](https://b13.com/typo3-extensions/view-tracker?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker) 1.x

QR codes and short URLs exist in TYPO3's redirects module from v14 on, so
there is no version for TYPO3 v13.

## Installation

```bash
composer require b13/redirect-tracker
vendor/bin/typo3 extension:setup -e redirect_tracker
```

Then schedule the aggregation, for example once an hour:

```bash
vendor/bin/typo3 redirecttracker:aggregate
```

Without it, single hits are never rolled up and the raw table keeps growing.

## Which Redirects Are Counted

Every redirect gets the field **Count hits**: Automatic, Always, or Never.
**Automatic** follows the tracking mode in the extension configuration:
`all` (default), `qrcode` (QR codes only), or `manual`. Bot hits are not
counted by default. How to change the mode:
[Change the Tracking Mode](Documentation/Tracking.md#change-the-tracking-mode).

## Privacy

Redirect Tracker sets no cookies and stores no IP addresses or user-agent
strings. It keeps the time, host, status code, language, referrer host, and,
with View Tracker Pro, browser, operating system, device type, and country.
See [Privacy](Documentation/Privacy.md).

## Related Extensions

- **[View Tracker](https://b13.com/typo3-extensions/view-tracker?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker)**—counts page views
  with a cache-safe tracking pixel. Redirect Tracker builds on it.
- **[View Tracker Pro](https://b13.com/products/view-tracker-pro-for-typo3?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker)**—adds
  browser, operating system, device type, and country to every hit, plus
  bot detection beyond user-agent patterns.
- **[Lost & Found](https://b13.com/typo3-extensions/lost-found?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker)**—records
  404 errors. Where Redirect Tracker shows which redirects are used, Lost &
  Found shows which ones are missing.
- **[AI Bot Tracker](https://b13.com/typo3-extensions/ai-bot-tracker?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker)**—shows
  which AI crawlers visit your site.

## Issues

Found a bug or missing a feature? Open an
[issue on GitHub](https://github.com/b13/redirect-tracker/issues).

## Security

Please report security issues to security@b13.com, not to the public issue
tracker. [SECURITY.md](SECURITY.md) describes the process.

## License

GPL-2.0-or-later—see the [LICENSE](LICENSE) file for details.

## Credits

Redirect Tracker was created by David Steeb and is maintained by
[b13 GmbH](https://b13.com/?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker), Stuttgart, Germany.

[Find more TYPO3 extensions we have developed](https://b13.com/typo3-extensions?utm_source=readme&utm_medium=referral&utm_campaign=redirect-tracker)
that help us deliver value in client projects. As part of our work, we focus on
testing and best practices to ensure long-term performance, reliability, and
results in all our code.

The charts in the redirect form use [Frappe Charts](https://github.com/frappe/charts)
1.2.4 (MIT license), shipped in `Resources/Public/Contrib/` with its license
text.
