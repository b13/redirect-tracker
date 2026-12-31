# Statistics in the Redirect Form

When you edit a redirect, QR code, or short URL in **Link Management**, the
tab **Statistics** shows the statistics of this redirect below the field
**Count hits**:

![The tab with the statistics in the form of the QR code "Summer flyer": the field "Count hits" set to Automatic, buttons for the last 7 and 30 days, a bar chart of the hits per day of the last 30 days, and pie charts of the device types and countries of these hits.](Images/redirect-form-statistics.png)

- **Hits per day**, as a bar chart, with buttons for the **Last 7 days** and
  the **Last 30 days**
- **Device types** and **countries**, as pie charts, when View Tracker Pro and
  a country source are installed
- **Referrers**, as a pie chart, for redirects that are not QR codes. For QR
  codes nearly every hit is `direct`, so the chart is left out

Only charts with data are shown. A redirect without any counted hit shows a
short note instead, and a redirect that is not counted says so.

The charts use the hourly, daily, and monthly counts as well as the single
hits, so they stay complete after the [aggregation](Aggregation.md) has run.
The day boundaries follow the time zone of the server.

TYPO3's own hit counter (**Hit count** and **Last hit on**, when the feature
`redirects.hitCount` is enabled) stays on the same tab and works
independently.

## Who Sees the Statistics

The statistics are shown to administrators and to backend users who may read
or edit redirect records, that is, whose group lists `sys_redirect` under
**Tables (listing)** or **Tables (modify)**. This applies to the redirect
form, the [list in the page module](PageModule.md), and every dashboard widget.
