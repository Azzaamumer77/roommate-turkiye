<?php

namespace App\Domains\Preview;

use App\Domains\Occupancy\AggregateSuppressor;

/**
 * SAMPLE DATA for the Phase 1 interface preview. Nothing here is real or stored.
 * Delete this module once Phase 2 reads listings from the database.
 */
final class PreviewCatalog
{
    public const UNIVERSITIES = [
        'koc' => 'Koç Üniversitesi',
        'beykoz' => 'Beykoz Üniversitesi',
        'marmara' => 'Marmara Üniversitesi',
        'istanbul' => 'İstanbul Üniversitesi',
        'ytu' => 'Yıldız Teknik Üniversitesi',
        'bogazici' => 'Boğaziçi Üniversitesi',
        'medipol' => 'İstanbul Medipol Üniversitesi',
        'odtu' => 'Orta Doğu Teknik Üniversitesi',
        'ege' => 'Ege Üniversitesi',
    ];

    public const CATEGORIES = ['apartment', 'studio', 'private_room', 'shared_room', 'bed_space', 'dormitory', 'temporary'];

    public function __construct(private readonly AggregateSuppressor $suppressor) {}

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $listings = [];

        foreach ($this->rows() as $index => $row) {
            $listings[] = $this->present($row, $index);
        }

        return $listings;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->all()[$id - 1] ?? null;
    }

    /**
     * Each row: category|publisher|province|district|neighborhood|lat|lng|rent|deposit|commission|
     * bills|furnished|gender|free rooms|free beds|sample match|nearby universities.
     * Residents are "gender,university,nationality"; a lone gender means no consent.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: string}>
     */
    private function rows(): array
    {
        return [
            ['private_room|tenant|İstanbul|Sarıyer|Rumeli Hisarı|41.085|29.056|18500|37000|0|1|1|female|1|1|92|bogazici,koc',
                'f,koc,TR f,koc,TR f,koc,PK f,koc,PK f,bogazici,TR f,bogazici,ES',
                'Boğaz’a yakın, sessiz bir evde aydınlık oda. Ders çalışmaya uygun bir ortam arayanlar için ideal.', 'tr'],
            ['bed_space|provider|İstanbul|Beşiktaş|Sinanpaşa|41.043|29.006|8500|8500|0|1|1|male|0|2|80|ytu,bogazici',
                'm,ytu,TR m,ytu,TR m,ytu,EG m,ytu,EG m',
                'Walking distance to the ferry and Yıldız campus. Shared study desk, fast internet and weekly cleaning.', 'en'],
            ['shared_room|tenant|İstanbul|Kadıköy|Caferağa|40.987|29.027|11000|11000|0|0|1|mixed|0|1|35|marmara',
                'm,marmara,TR f,marmara,RU f',
                'Moda sahiline beş dakika. Sosyal ve misafir seven bir ev.', 'tr'],
            ['apartment|owner|İstanbul|Şişli|Mecidiyeköy|41.067|28.994|42000|84000|42000|0|0|mixed|3|3||istanbul',
                '', 'Metroya 3 dakika, 3+1 boş daire. Öğrenci grupları için uygundur.', 'tr'],
            ['studio|agent|İstanbul|Üsküdar|Altunizade|41.022|29.041|24000|48000|24000|0|1|mixed|1|1||marmara',
                '', 'Newly renovated studio near the metrobus with a fitted kitchen and balcony.', 'en'],
            ['private_room|tenant|İstanbul|Beykoz|Kavacık|41.092|29.092|12500|12500|0|1|1|female|1|1|87|beykoz',
                'f,beykoz,TR f,beykoz,TR f,beykoz,AZ f,medipol,AZ f,medipol,TR',
                'Kampüse yürüme mesafesinde, kız öğrenci evinde tek kişilik oda.', 'tr'],
            ['dormitory|provider|İstanbul|Fatih|Vezneciler|41.013|28.956|9800|9800|0|1|1|male|4|9|64|istanbul',
                'm,istanbul,TR m,istanbul,TR m,istanbul,UZ m,istanbul,UZ m,istanbul,TR m,marmara,SY m,marmara,SY m m m m m',
                'Öğrenci yurdunda üç kişilik odalar. Yemekhane ve etüt salonu mevcut.', 'tr'],
            ['private_room|tenant|Ankara|Çankaya|İşçi Blokları|39.900|32.781|10500|21000|0|0|1|mixed|1|1|78|odtu',
                'm,odtu,TR m,odtu,TR f,odtu,IR f,odtu,IR',
                'ODTÜ 100. Yıl kapısına yakın, geniş salonlu evde oda.', 'tr'],
            ['bed_space|tenant|İzmir|Bornova|Kazımdirik|38.459|27.222|6500|6500|0|1|1|female|0|1|71|ege',
                'f,ege,TR f,ege,TR f,ege,TR',
                'Ege Üniversitesi’ne yakın, faturalar dahil yatak.', 'tr'],
            ['temporary|owner|İstanbul|Beyoğlu|Cihangir|41.032|28.983|30000|30000|0|1|1|mixed|1|1|58|istanbul',
                'f', 'A furnished room for one semester while our flatmate is on exchange.', 'en'],
            ['studio|owner|İzmir|Konak|Alsancak|38.438|27.143|17500|35000|0|0|1|mixed|1|1||ege',
                '', 'Kordon’a yakın, eşyalı stüdyo daire.', 'tr'],
            ['apartment|agent|Ankara|Çankaya|Bahçelievler|39.922|32.823|28000|56000|28000|0|0|mixed|2|2||odtu',
                '', 'Ankaray durağına yakın 2+1 daire.', 'tr'],
        ];
    }

    /**
     * @param  array{0: string, 1: string, 2: string, 3: string}  $row
     * @return array<string, mixed>
     */
    private function present(array $row, int $index): array
    {
        [$facts, $people, $description, $language] = $row;
        [$category, $publisher, $province, $district, $neighborhood, $lat, $lng, $rent, $deposit, $commission, $bills, $furnished, $gender, $freeRooms, $freeBeds, $match, $universities] = explode('|', $facts);

        $residents = array_map(fn (string $p) => explode(',', $p), array_values(array_filter(explode(' ', $people))));
        $consented = array_values(array_filter($residents, fn (array $r) => count($r) === 3));
        $male = count(array_filter($residents, fn (array $r) => $r[0] === 'm'));
        $match = $match === '' ? null : (int) $match;
        $id = $index + 1;

        return [
            'id' => $id,
            'slug' => str("$neighborhood $district $category")->replace('_', ' ')->slug().'-'.$id,
            'category' => $category,
            'publisher_type' => $publisher,
            'province' => $province,
            'district' => $district,
            'neighborhood' => $neighborhood,
            // Approximate on purpose: exact addresses are never sent to the browser.
            'lat' => (float) $lat,
            'lng' => (float) $lng,
            'rent' => (int) $rent,
            'deposit' => (int) $deposit,
            'commission' => (int) $commission,
            'bills_included' => $bills === '1',
            'furnished' => $furnished === '1',
            'gender' => $gender,
            'free_rooms' => (int) $freeRooms,
            'free_beds' => (int) $freeBeds,
            'available_from' => $category === 'temporary' ? '2027-02-01' : ($id % 2 === 0 ? '2027-01-15' : '2027-01-01'),
            'min_months' => match ($category) {
                'temporary' => 4,
                'apartment' => 12,
                default => 6,
            },
            'match' => $match,
            'match_factors' => $match === null ? [] : [
                'cleanliness' => min(100, $match + 5),
                'sleep' => max(10, $match - 8),
                'noise' => $match,
                'guests' => max(10, $match - 14),
                'smoking' => min(100, $match + 8),
            ],
            'universities' => explode(',', $universities),
            'languages' => $language === 'en' ? ['en', 'tr', 'ar'] : ['tr', 'en'],
            'amenities' => ['wifi', 'washer', 'heating', $furnished === '1' ? 'desk' : 'kitchen'],
            'rules' => ['no_smoking', 'quiet_hours', $gender === 'mixed' ? 'pets_ok' : 'no_overnight'],
            'description' => $description,
            'description_lang' => $language,
            'images' => array_map(fn (int $n) => '/preview/scene-'.(($index + $n) % 6 + 1).'.png', [0, 1, 2]),
            'household' => [
                'total' => count($residents),
                'gender_split' => $this->suppressor->genderSplit($male, count($residents) - $male),
                'universities' => $this->suppressor->distribution(array_column($consented, 1)),
                'nationalities' => $this->suppressor->distribution(array_column($consented, 2)),
            ],
        ];
    }
}
