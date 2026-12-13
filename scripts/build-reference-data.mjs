// GeoNames keeps older numbers for some provinces, so codes are taken from the
// official plate order instead.
const plates = 'Adana,Adıyaman,Afyonkarahisar,Ağrı,Amasya,Ankara,Antalya,Artvin,Aydın,Balıkesir,Bilecik,Bingöl,Bitlis,Bolu,Burdur,Bursa,Çanakkale,Çankırı,Çorum,Denizli,Diyarbakır,Edirne,Elazığ,Erzincan,Erzurum,Eskişehir,Gaziantep,Giresun,Gümüşhane,Hakkari,Hatay,Isparta,Mersin,İstanbul,İzmir,Kars,Kastamonu,Kayseri,Kırklareli,Kırşehir,Kocaeli,Konya,Kütahya,Malatya,Manisa,Kahramanmaraş,Mardin,Muğla,Muş,Nevşehir,Niğde,Ordu,Rize,Sakarya,Samsun,Siirt,Sinop,Sivas,Tekirdağ,Tokat,Trabzon,Tunceli,Şanlıurfa,Uşak,Van,Yozgat,Zonguldak,Aksaray,Bayburt,Karaman,Kırıkkale,Batman,Şırnak,Bartın,Ardahan,Iğdır,Yalova,Karabük,Kilis,Osmaniye,Düzce'.split(',').map(lower);
const plate = (name) => {
    const index = plates.indexOf(lower(name));
    if (index < 0) throw new Error(`Unknown province: ${name}`);
    return String(index + 1).padStart(2, '0');
};
const provinces = geo.filter((r) => r[7] === 'ADM1');
const codes = new Map(provinces.map((r) => [r[10], plate(r[1])]));
writeFileSync('database/data/provinces.csv', csv([['code', 'name', 'latitude', 'longitude'], ...provinces.map((r) => [codes.get(r[10]), r[1], r[4], r[5]]).sort((a, b) => a[0].localeCompare(b[0]))]));

// Turns downloaded source files into database/data/*.csv. See docs/DATA_SOURCES.md.
// Usage: node scripts/build-reference-data.mjs <folder with TR.txt, muhtar.geojson, uni.csv>
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const source = process.argv[2];
const read = (name) => readFileSync(join(source, name), 'utf8');
const lower = (value) =>
    value.toLocaleLowerCase('tr').replaceAll('â', 'a').replaceAll('î', 'i');
const title = (value) =>
    value
        .trim()
        .toLocaleLowerCase('tr')
        .replace(
            /(^|[\s\-/(.])(\p{L})/gu,
            (_, gap, letter) => gap + letter.toLocaleUpperCase('tr'),
        );
const csv = (rows) =>
    rows
        .map((row) =>
            row
                .map((v) => `"${String(v ?? '').replaceAll('"', '""')}"`)
                .join(','),
        )
        .join('\n') + '\n';

mkdirSync('database/data', { recursive: true });

const geo = read('TR.txt')
    .split('\n')
    .map((line) => line.split('\t'));
const provinces = geo
    .filter((r) => r[7] === 'ADM1')
    .sort((a, b) => a[10].localeCompare(b[10]));
writeFileSync(
    'database/data/provinces.csv',
    csv([
        ['code', 'name', 'latitude', 'longitude'],
        ...provinces.map((r) => [r[10], r[1], r[4], r[5]]),
    ]),
);

const districts = geo
    .filter((r) => r[7] === 'ADM2')
    .map((r) => [
        r[0],
        r[10],
        r[1]
            .replace(/ İlçesi$/u, '')
            .replace(/^.+ Merkez$/u, 'Merkez')
            .trim(),
        r[4],
        r[5],
    ])
    .sort((a, b) => a[1].localeCompare(b[1]) || a[2].localeCompare(b[2], 'tr'));
writeFileSync(
    'database/data/districts.csv',
    csv([
        ['code', 'province_code', 'name', 'latitude', 'longitude'],
        ...districts,
    ]),
);

const istanbul = new Map(
    districts.filter((d) => d[1] === '34').map((d) => [lower(d[2]), d[0]]),
);
const neighborhoods = new Map();
const unmatched = new Set();
for (const { properties: p } of JSON.parse(read('muhtar.geojson')).features) {
    const district = istanbul.get(lower((p['İlçe Adı'] ?? '').trim()));
    const name = title(p['Mahalle Adı'] ?? '');
    if (!district || !name) {
        unmatched.add(p['İlçe Adı'] || '(empty)');
        continue;
    }
    neighborhoods.set(`${district}|${lower(name)}`, [district, name]);
}
writeFileSync(
    'database/data/neighborhoods.csv',
    csv([
        ['district_code', 'name'],
        ...[...neighborhoods.values()].sort(
            (a, b) =>
                a[0].localeCompare(b[0]) || a[1].localeCompare(b[1], 'tr'),
        ),
    ]),
);

const parse = (line) =>
    [...line.matchAll(/("(?:[^"]|"")*"|[^,]*)(,|$)/g)].map((m) =>
        m[1].replace(/^"|"$/g, '').replaceAll('""', '"'),
    );
const byName = new Map(provinces.map((r) => [lower(r[1]), codes.get(r[10])]));
const universities = new Map();
for (const line of read('uni.csv').replaceAll('\r', '').split('\n').slice(1)) {
    if (!line) continue;
    const [uri, tr, en, city] = parse(line);
    universities.set(uri, [
        uri.split('/').pop(),
        tr,
        en,
        byName.get(lower(city ?? '')) ?? '',
    ]);
}
writeFileSync(
    'database/data/universities.csv',
    csv([
        ['code', 'name', 'name_en', 'province_code'],
        ...[...universities.values()].sort((a, b) =>
            a[1].localeCompare(b[1], 'tr'),
        ),
    ]),
);

console.log({
    provinces: provinces.length,
    districts: districts.length,
    neighborhoods: neighborhoods.size,
    universities: universities.size,
    unmatched: [...unmatched],
});
