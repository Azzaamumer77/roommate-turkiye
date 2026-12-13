# Property Workflow

A property is the physical home. Offering it for rent is a separate [listing](LISTING_WORKFLOW.md).

1. A signed-in user with a verified email opens `/publish` and enters the property. Province, district and neighbourhood must belong to each other. Where no neighbourhood list is loaded, the name is typed.
2. On the property page they add rooms, then beds. A room cannot hold more beds than its capacity, and bed labels are unique within a room.
3. Optionally they record current residents, without names. A resident is counted only with consent, which can be withdrawn. "Moved out" ends the stay.
4. A room or bed used by a listing or resident record cannot be deleted.
5. Staff with listing management rights can search, edit and archive properties at `/admin/properties`. Archiving also archives the property's listings.

Access: only the owner and authorised staff (`PropertyPolicy`). The street address and exact coordinates are never public; public coordinates are rounded to two decimals.
