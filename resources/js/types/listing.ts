export type Distribution = {
    groups: { key: string; count: number }[];
    other: number;
    contributors: number;
} | null;

export type Listing = {
    id: number;
    slug: string;
    category: string;
    publisher_type: string;
    province: string;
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
    universities: string[];
    languages: string[];
    amenities: string[];
    rules: string[];
    description: string;
    description_lang: string;
    images: string[];
    household: {
        total: number;
        gender_split: { male: number; female: number } | null;
        universities: Distribution;
        nationalities: Distribution;
    };
};
