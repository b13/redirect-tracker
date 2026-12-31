# Redirects in the Page Module

The page module shows which redirects, QR codes, and short URLs point to the
current page, and how often they were hit in the last 30 days. This answers
two questions before you move, rename, or delete a page: which old URLs and
printed QR codes lead here, and are they still in use?

![The tab "Redirect Tracker (4)" above the content in the page module, next to the tab "Page Views": the open list "Redirects to this page" with two QR codes and two redirects, their status codes, and their hits in the last 30 days. One redirect is marked as not counted.](Images/page-module-redirects.png)

The section **Redirects to this page** appears above the content, but only on
pages with at least one redirect. It is closed at first and shows the number
of redirects and the sum of their hits. Open it to see the list:

- **Redirect**, linked to its form for users who may edit redirects. QR codes
  and short URLs are marked, and so are disabled, expired, and scheduled
  redirects
- **Status code** of the redirect
- **Hits** in the last 30 days, or **Not counted** if
  [hits on this redirect are not counted](Tracking.md)

The redirects with the most hits come first. The list shows up to 20
redirects and names the number of the others.

## Which Redirects Are Listed

A redirect is listed if its target is a link to the page, as the link browser
and TYPO3's automatic redirects create it. Redirects to a translation or to an
anchor on the page are included, in every language of the page module.

Redirects whose target is entered as a URL or path, such as `/contact` or
`https://www.example.com/contact`, are not listed, even if they lead to the
page.

## Who Sees the List

The same users who see the
[statistics in the redirect form](RedirectForm.md#who-sees-the-statistics).

## Tabs in the Page Module

View Tracker shows its statistics in the same place. With
[Page Info Tabs](https://b13.com/typo3-extensions/page-info-tabs) installed,
each extension gets its own tab, and the tab shows the number of redirects to
the page, for example **Redirect Tracker (4)**. Pages without redirects have
no such tab.
