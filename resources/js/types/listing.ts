export type Distribution = {
    groups: { key: string; count: number }[];
    other: number;
    contributors: number;
} | null;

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
    images: string[];
    is_sample: boolean;
};

/** A card plus what only the listing's own page needs. */
export type ListingDetail = Listing & {
    description: string;
    description_lang: string;
    amenities: string[];
    rules: string[];
    household: {
        total: number;
        gender_split: { male: number; female: number } | null;
        universities: Distribution;
        nationalities: Distribution;
        languages: Distribution;
    };
};
