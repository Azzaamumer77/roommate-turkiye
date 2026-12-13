# Analytics Events

Stored in `events`, apart from the business tables.

| Event | Recorded by |
|---|---|
| `listing_viewed`, `search_performed` | server |
| `listing_created`, `listing_published`, `listing_status_changed`, `listing_price_changed` | server |
| `listing_favorited`, `share_clicked`, `link_copied`, `contact_clicked` | browser, via `POST /events` |

The browser endpoint accepts only the four browser events, only for public listings, and is rate limited.

Stored: name, listing id, user id when signed in, a session hash that changes daily, locale, a small JSON payload (for searches: the filters and result count), time. IP address and user agent are not stored.

Not done yet: a dashboard (the admin analytics screen still shows labelled sample numbers), a retention period, bot filtering, and consent review under KVKK.
