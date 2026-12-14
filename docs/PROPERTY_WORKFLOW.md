# Property Workflow

A property is the physical home. Offering it for rent is a separate [listing](LISTING_WORKFLOW.md).

1. A signed-in user with a verified email opens `/publish` and enters the property. Province, district and neighbourhood must belong to each other. Where no neighbourhood list is loaded, the name is typed.
2. On the property page they add rooms, then beds. A room cannot hold more beds than its capacity, and bed labels are unique within a room.
3. In **People Living Here** they may report the number of residents, and how many attend each university, hold each nationality and speak each language. See below.
4. A room or bed used by a listing cannot be deleted.
5. Staff with listing management rights can search, edit and archive properties at `/admin/properties`. Archiving also archives the property's listings.

Access: only the owner and authorised staff (`PropertyPolicy`). The street address and exact coordinates are never public; public coordinates are rounded to two decimals.

## People Living Here

Figures are reported by the publisher and are not verified. No names, contacts, documents, accounts or invitations are involved. Every field is optional, but a total is needed once any group is entered.

Refused: a group larger than the total; universities or nationalities adding up to more than the total (languages may overlap); the same group twice; a row without both a choice and a number.

The owner and staff with listing management rights can edit the figures. The last editor and date are recorded, and shown on the edit page and in the admin property list. Changing figures does not send a listing back to review.

### What the public sees
- Only groups of 3 or more. "Other" is never shown.
- The total only if it is at least 3 and, for every shown figure, the difference from the total is zero or at least 3. Universities are compared as their shown sum, as are nationalities; each language on its own.
- A search by university uses the same published groups.

Example: 8 residents, universities 4 + 3 + 1 other. The page shows the two groups of 4 and 3, and hides the total, because 8 minus 7 would reveal one person.

Known limit: with the total hidden, a visitor can still tell that the household is at least as large as the biggest shown figure. Comparing the page before and after an edit can also reveal a change.
