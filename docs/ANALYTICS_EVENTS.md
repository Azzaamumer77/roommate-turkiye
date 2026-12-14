# Analytics Events

Stored in `events`, apart from the business tables. First party only.

| Event | Recorded by |
|---|---|
| `page_viewed` (home, search, listing) | server |
| `user_registered`, `contact_requested` | server |
| `listing_viewed`, `search_performed` | server |
| `listing_created`, `listing_published`, `listing_status_changed`, `listing_price_changed` | server |
| `listing_favorited`, `share_clicked`, `link_copied`, `contact_clicked`, `phone_clicked` | browser, via `POST /events` |

The browser endpoint accepts only the browser events, only for public listings, and is rate limited.

Stored: name, listing id, user id when signed in, a session hash that changes daily, locale, a small JSON payload (for searches: the filters and result count), time. IP address, user agent and page address are not stored. Requests whose user agent looks like a crawler are skipped.

The admin analytics screen counts the last 30 days of these events and nothing else. "Daily sessions" counts a session once per day, so it is not a count of unique people. `phone_clicked` covers the telephone link inside a conversation; publishers have no public WhatsApp or phone button. `listing_favorited` is recorded when saving; favourites themselves stay in the browser.

Not done: a retention period, better bot filtering, daily summaries for large volumes, traffic sources, and consent review under KVKK.
