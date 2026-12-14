export type Picture = { large: string; card: string; thumb: string };

export type ResidentGroup = { name: string; count: number };

export type Listing = {
    id: number;
    slug: string;
    title: string;
    category: string;
    publisher_type: string | null;
    province: string;
    province_id: number;
    district: string;
    neighborhood: string;
    lat: number;
    lng: number;
    rent: number;
    deposit: number;
    commission: number;
    bills_included: boolean;
    furnished: boolean;
    gender: 'male' | 'female' | 'mixed';
    free_rooms: number;
    free_beds: number;
    available_from: string;
    min_months: number;
    match: number | null;
    match_factors: Record<string, number>;
    images: Picture[];
    is_sample: boolean;
};

/** A card plus what only the listing's own page needs. */
export type ListingDetail = Listing & {
    description: string;
    description_lang: string;
    amenities: string[];
    rules: string[];
    household: {
        total: number | null;
        universities: ResidentGroup[];
        nationalities: ResidentGroup[];
        languages: ResidentGroup[];
    };
};
