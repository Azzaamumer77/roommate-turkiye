<?php

namespace Database\Seeders;

use App\Domains\Listing\ListingStatus;
use App\Domains\Listing\ListingWorkflow;
use App\Domains\Listing\Models\Listing;
use App\Domains\Property\Models\Property;
use App\Domains\Reference\Models\Amenity;
use App\Domains\Reference\Models\District;
use App\Domains\Reference\Models\HouseRule;
use App\Domains\Reference\Models\Language;
use App\Domains\Reference\Models\ListingType;
use App\Domains\Reference\Models\Nationality;
use App\Domains\Reference\Models\Neighborhood;
use App\Domains\Reference\Models\PropertyType;
use App\Domains\Reference\Models\University;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Made-up homes and residents for development, marked is_sample and labelled on
 * screen. Run after the reference data. Never runs in production.
 */
class SampleDataSeeder extends Seeder
{
    /** type|publisher|province code|district|neighbourhood|rent|deposit|commission|bills|furnished|gender|university|residents|language|title */
    private const ROWS = [
        'private_room|tenant|34|Sarıyer|Rumelihisarı|18500|37000|0|1|1|female|Boğaziçi Üniversitesi|f:Koç:TR,f:Koç:TR,f:Koç:TR,f:Boğaziçi:PK,f:Boğaziçi:PK,f:Boğaziçi:PK|tr|Boğaz’a yakın aydınlık oda',
        'bed_space|provider|34|Beşiktaş|Sinanpaşa|8500|8500|0|1|1|male|Yıldız Teknik Üniversitesi|m:Yıldız:TR,m:Yıldız:TR,m:Yıldız:TR|en|Bed near the ferry and campus',
        'shared_room|tenant|34|Kadıköy|Caferağa|11000|11000|0|0|1|any|Marmara Üniversitesi|m:Marmara:TR,f:Marmara:RU|tr|Moda sahiline yakın paylaşımlı oda',
        'apartment|owner|34|Şişli|Mecidiyeköy|42000|84000|42000|0|0|any|İstanbul Üniversitesi||tr|Metroya yakın 3+1 boş daire',
        'studio|agent|34|Üsküdar|Altunizade|24000|48000|24000|0|1|any|Marmara Üniversitesi||en|Renovated studio near the metrobus',
        'private_room|tenant|34|Beykoz|Kavacık|12500|12500|0|1|1|female|Beykoz Üniversitesi|f:Beykoz:TR,f:Beykoz:TR,f:Beykoz:AZ,f:Beykoz:AZ,f:Beykoz:AZ|tr|Kampüse yürüme mesafesinde oda',
        'dormitory|provider|34|Fatih|Kalenderhane|9800|9800|0|1|1|male|İstanbul Üniversitesi|m:İstanbul:TR,m:İstanbul:TR,m:İstanbul:TR,m:İstanbul:UZ,m:İstanbul:UZ,m:İstanbul:UZ|tr|Öğrenci yurdunda yatak',
        'private_room|tenant|06|Çankaya|İşçi Blokları|10500|21000|0|0|1|any|Orta Doğu Teknik Üniversitesi|m:Orta Doğu:TR,m:Orta Doğu:TR,f:Orta Doğu:IR|tr|ODTÜ yakınında geniş evde oda',
        'bed_space|tenant|35|Bornova|Kazımdirik|6500|6500|0|1|1|female|Ege Üniversitesi|f:Ege:TR,f:Ege:TR,f:Ege:TR|tr|Ege Üniversitesi yakınında yatak',
        'temporary|owner|34|Beyoğlu|Cihangir|30000|30000|0|1|1|any|İstanbul Üniversitesi||en|Furnished room for one semester',
        'studio|owner|35|Konak|Alsancak|17500|35000|0|0|1|any|Ege Üniversitesi||tr|Kordon’a yakın eşyalı stüdyo',
        'apartment|agent|06|Çankaya|Bahçelievler|28000|56000|28000|0|0|any|Orta Doğu Teknik Üniversitesi||tr|Ankaray yakınında 2+1 daire',
    ];

    public function run(ListingWorkflow $workflow): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Sample data must not be loaded in production.');
        }
        if (Listing::query()->where('is_sample', true)->exists()) {
            return;
        }

        foreach (self::ROWS as $row) {
            [$type, $publisherType, $province, $districtName, $neighborhood, $rent, $deposit, $commission, $bills, $furnished, $gender, $university, $residents, $language, $title] = explode('|', $row);

            $publisher = User::query()->firstWhere('email', "sample-$publisherType@example.test")
                ?? User::factory()->create([
                    'name' => "Sample $publisherType", 'email' => "sample-$publisherType@example.test",
                    'password' => Str::password(40), 'publisher_type' => $publisherType,
                ]);
            $district = District::query()->where('name', $districtName)
                ->whereHas('province', fn ($q) => $q->where('code', $province))->firstOrFail();
            $loaded = Neighborhood::query()->where('district_id', $district->id)->where('name', $neighborhood)->first();
            $wholeHome = in_array($type, ['apartment', 'studio'], true);

            $property = new Property([
                'property_type_id' => PropertyType::query()->where('code', match ($type) {
                    'studio' => 'studio', 'dormitory' => 'dormitory', default => 'apartment',
                })->valueOrFail('id'),
                'title' => $title,
                'province_id' => $district->province_id,
                'district_id' => $district->id,
                'neighborhood_id' => $loaded?->id,
                'neighborhood_name' => $loaded === null ? $neighborhood : null,
                'total_rooms' => 4, 'bedrooms' => 3, 'bathrooms' => 1,
                'furnished' => $furnished === '1' ? 'full' : 'none',
            ]);
            $property->owner_id = $publisher->id;
            $property->is_sample = true;
            $property->save();

            $property->amenities()->sync(Amenity::query()->whereIn('code', ['internet', 'washing_machine', 'kitchen', 'elevator'])->pluck('id'));
            $property->houseRules()->sync(HouseRule::query()->whereIn('code', ['no_smoking', 'quiet_hours'])->pluck('id'));
            $property->universities()->sync(University::query()->where('name', $university)->pluck('id'));

            // Homes offered by the room or bed get rooms and beds.
            $room = null;
            $bed = null;
            $residentList = $residents === '' ? [] : explode(',', $residents);
            if (! $wholeHome) {
                $room = $property->rooms()->create([
                    'name' => 'Oda 1', 'room_type' => $type === 'dormitory' ? 'dormitory_room' : 'bedroom',
                    'is_private' => in_array($type, ['private_room', 'temporary'], true),
                    'gender_preference' => $gender, 'capacity' => 2,
                ]);
                $bed = $room->beds()->create(['label' => 'A']);
            }

            $listing = new Listing([
                'property_id' => $property->id,
                'room_id' => $room?->id,
                'bed_id' => in_array($type, ['bed_space', 'dormitory'], true) ? $bed->id ?? null : null,
                'listing_type_id' => ListingType::query()->where('code', $type)->valueOrFail('id'),
                'title' => $title,
                'description' => $language === 'en'
                    ? 'Sample listing for development. The home, its residents and the price are made up.'
                    : 'Geliştirme için örnek ilan. Ev, sakinler ve fiyat gerçek değildir.',
                'text_locale' => $language,
                'rent' => $rent, 'deposit' => $deposit, 'commission' => $commission,
                'bills_included' => $bills === '1',
                'available_from' => now()->addMonth()->startOfMonth()->toDateString(),
                'min_stay_months' => $type === 'apartment' ? 12 : 6,
                'gender_preference' => $gender,
            ]);
            $listing->publisher_id = $publisher->id;
            $listing->is_sample = true;
            $listing->save();

            $workflow->transition($listing, ListingStatus::Submitted);
            $workflow->transition($listing, ListingStatus::Approved);
            $workflow->transition($listing, ListingStatus::Published);

            if ($residentList !== []) {
                $this->residents($property, $residentList);
            }
        }
    }

    /**
     * Adds the made-up residents up into the counts a publisher would report.
     *
     * @param  list<string>  $residents  "gender:university:nationality"
     */
    private function residents(Property $property, array $residents): void
    {
        $universities = [];
        $nationalities = [];
        foreach ($residents as $resident) {
            [, $university, $nationality] = explode(':', $resident);
            $universities[] = (int) University::query()->where('name', 'like', "$university%")->value('id');
            $nationalities[] = (int) Nationality::query()->where('code', $nationality)->value('id');
        }
        $groups = [
            'university' => array_count_values($universities),
            'nationality' => array_count_values($nationalities),
            'language' => [(int) Language::query()->where('code', 'tr')->value('id') => count($residents)],
        ];

        foreach ($groups as $category => $counts) {
            foreach ($counts as $id => $count) {
                $property->residentCounts()->create(['category' => $category, 'reference_id' => $id, 'residents' => $count]);
            }
        }

        $property->forceFill([
            'residents_total' => count($residents),
            'residents_updated_by' => $property->owner_id,
            'residents_updated_at' => now(),
        ])->save();
    }
}
