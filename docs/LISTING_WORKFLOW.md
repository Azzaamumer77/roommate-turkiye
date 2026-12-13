# Listing Workflow

A listing offers one property, room or bed. Types: entire apartment, studio, private room, shared room, bed space, dormitory.

| Type | Choose |
|---|---|
| Entire apartment, studio | property only |
| Private room, shared room | a room |
| Bed space, dormitory | a room and a bed |

- Rent, deposit and commission are decimals in TRY. Every price change is added to the price history.
- A new listing is a draft. The publisher submits it for review (see [publishing](PUBLISHING_WORKFLOW.md)).
- On an approved, published or paused listing, changing the title, description, type, room or bed sends it back to review. A price change does not.
- Publishing claims the units. A whole-home listing clashes with any other live listing for that home, a room listing with that room, a bed listing with that bed. A paused listing keeps its units.
- Marking a listing rented marks its beds occupied. The publisher frees a bed again on the property page.
- Listings expire after 60 days (`LISTING_LIFETIME_DAYS`). `listings:expire` runs hourly and needs the Laravel scheduler to be running. An expired listing can be submitted again.

A listing is public when it is published, not expired, not suspended, not archived, and its publisher is not suspended.
