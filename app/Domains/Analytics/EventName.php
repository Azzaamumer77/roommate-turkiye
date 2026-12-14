<?php

namespace App\Domains\Analytics;

enum EventName: string
{
    case PageViewed = 'page_viewed';
    case UserRegistered = 'user_registered';
    case ContactRequested = 'contact_requested';
    case PhoneClicked = 'phone_clicked';
    case ListingViewed = 'listing_viewed';
    case ListingFavorited = 'listing_favorited';
    case SearchPerformed = 'search_performed';
    case ShareClicked = 'share_clicked';
    case LinkCopied = 'link_copied';
    case ContactClicked = 'contact_clicked';
    case ListingCreated = 'listing_created';
    case ListingPublished = 'listing_published';
    case ListingStatusChanged = 'listing_status_changed';
    case ListingPriceChanged = 'listing_price_changed';

    /** @return list<self> events a browser may report; the rest are recorded by the server */
    public static function fromBrowser(): array
    {
        return [self::ListingFavorited, self::ShareClicked, self::LinkCopied, self::ContactClicked, self::PhoneClicked];
    }
}
