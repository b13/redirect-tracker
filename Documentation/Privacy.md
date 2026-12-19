# Privacy

Redirect Tracker counts hits in your own database. It sets no cookies, loads
nothing from third parties, and sends no data anywhere.

## What Is Stored

Per hit, in `tx_redirect_tracker_count`:

| Column | Content |
|---|---|
| `redirect_uid`, `redirect_type`, `source_path` | Which redirect was hit |
| `target_url` | Where it led, without query string and fragment |
| `source_host` | The host the request was sent to |
| `status_code` | The status code of the redirect |
| `timestamp` | When |
| `language` | The first language of the `Accept-Language` header, such as `de-de` |
| `referrer` | The **host** of the referring page, or `direct` |
| `browser`, `os`, `device_type` | Only with View Tracker Pro: names such as `Safari`, `iOS`, `smartphone` |
| `country` | Only with View Tracker Pro and a country source: a two-letter code |

After the retention period, these rows are rolled up into counts per hour,
day, and month, and deleted; see [Aggregation and Retention](Aggregation.md).

## What Is Not Stored

- **No IP addresses.** View Tracker GeoIP looks the country up from the IP
  address while the request runs and keeps only the country.
- **No `User-Agent` string.** It is read to recognize bots and, with View
  Tracker Pro, the browser, and then discarded.
- **No path or query string of the referrer**, which can contain search terms
  or session identifiers.
- **No query string of the target.** Redirects that keep query parameters
  pass the parameters of the request on; they are cut off before the hit is
  stored. Regular-expression redirects can copy parts of the requested path
  into the target. Do not put personal data into redirect URLs, or set such
  redirects to **Never**.
- **No cookies, no identifiers**, nothing that links two hits to the same
  person.

## In the Backend

Only administrators and backend users who may read or edit redirect records
see the statistics; see
[Who Sees the Statistics](RedirectForm.md#who-sees-the-statistics).

## Wording for a Privacy Policy

A starting point, to be adapted by whoever is responsible for your privacy
policy:

> When you open a short link or scan a QR code on our website, we count the
> visit to the link. We store the time, the language set in your browser, the
> website you came from (without the exact page), and the type of device. We
> store no IP addresses and set no cookies. Single visits are combined into
> hourly counts after eight days.
