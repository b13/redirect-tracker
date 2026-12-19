# Security Policy

## Reporting a Vulnerability

Please report security issues to **[security@b13.com](mailto:security@b13.com)**,
not to the public issue tracker and not through any other public channel.

Helpful in a report:

- The extension version and the TYPO3 version
- What an attacker can do, and what access they need to do it
- Steps to reproduce, or a proof of concept
- Whether the issue is already public anywhere

If you would like to encrypt your report, ask us for a key first.

## What to Expect

We read every report and reply to it. You will hear back from us with an
assessment of the finding, and we agree a disclosure date with you before
anything is published.

We do not publish fixed response times. We would rather answer you quickly than
name a deadline we might miss—if a date matters for your own disclosure
process, say so in your report and we will agree one with you.

We publish a fix before we describe the issue, and we credit reporters who want
to be credited.

## Supported Versions

Security fixes go into the current minor release of each supported major
version. There are no backports to majors that have reached their end of
support. The TYPO3 versions the extension supports are declared in
`composer.json`.

## Data This Extension Handles

Worth knowing when you assess the impact of a finding:

- **One row per counted redirect hit.** Written in the frontend request that
  TYPO3 answers with the redirect. The row holds the redirect, its type, the
  requested host, the source path, the target without query string, the status
  code, a timestamp, the primary language from `Accept-Language`, and the
  referrer **host** only. Regular-expression redirects can copy parts of the
  requested path into the target.
  With View Tracker Pro and a country source installed, browser, operating
  system, device type, and country are added.
- **No IP addresses, no full user-agent strings, no cookies, no referrer paths
  or query strings.** Storing any of these, or any other request data, is a
  finding worth reporting.
- **Raw rows are aggregated and deleted** by the `redirecttracker:aggregate`
  command after the configured retention period. Aggregated tables keep hit
  counts per hour, day, or month, without request data.
- **Statistics are shown in the backend only**, in the redirect form and in
  dashboard widgets, to administrators and to users who may read or edit
  redirect records. Showing them to anyone else is a finding worth reporting.
- **Bots are not counted by default.** With bot handling set to "classify",
  bot hits are counted with device type "bot". The user-agent string itself
  is never stored.

## Scope

In scope: the code in this repository.

Out of scope: vulnerabilities in TYPO3 core (report those to the
[TYPO3 Security Team](https://typo3.org/help/security-advisories)), in View
Tracker or View Tracker Pro (report those to us as well, but they are not part
of this repository), or in a third-party extension.
