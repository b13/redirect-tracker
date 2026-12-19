# Dashboard Widgets

With the system extension `dashboard` installed, Redirect Tracker adds a widget
group **Redirect Tracker**:

| Widget | Shows |
|---|---|
| Top QR Codes (last 7 or 30 days) | The most scanned QR codes, with the trend against the period before |
| Top Redirects (last 7 or 30 days) | The counted redirects with the most hits, with the trend |
| Redirect Hits Chart (last 7 or 30 days) | Hits per day, stacked into QR codes and other redirects |
| Device Types (last 7 or 30 days) | Hits by device type (with View Tracker Pro) |
| Countries (last 7 or 30 days) | Hits by country (with View Tracker Pro and a country source) |
| Referrers (last 7 or 30 days) | Hits by referrer host; `direct` means no referrer |
| Single Redirect Tracker | Hits per day of one redirect; set its uid in the widget settings |

A click on a redirect in the top lists opens its record.

![The dashboard widget "Top QR Codes (Last 30 Days)": the three QR codes with their hits in the last 30 days, each marked as new because there were no hits in the 30 days before.](Images/dashboard-top-qr-codes.png)

![The dashboard widget with the hits per day of the last 30 days, stacked by QR codes and other redirects.](Images/dashboard-hits-chart.png)

![The dashboard widget with the device types of all counted hits of the last 30 days as a doughnut chart: smartphone, desktop, and tablet.](Images/dashboard-device-types.png)

## Dashboard Preset

The preset **QR Code & Redirect Analytics** creates a dashboard with top QR
codes, the hits chart, device types, referrers, countries, and top
redirects. Choose it when you add a dashboard.

## Permissions

Non-admin users need two things to see the widgets:

1. The widgets in **Dashboard widgets** in the access settings of their
   backend user group, as for any widget.
2. Read or write access to redirect records; see
   [Who Sees the Statistics](RedirectForm.md#who-sees-the-statistics).
   Without it, every widget shows a note instead of numbers.
