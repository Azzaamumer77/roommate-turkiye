// Adds interface strings to lang/*/ui.php.
// Usage: node scripts/add-translations.mjs <file of "key|tr|en|ur|ar|ru|es" lines; "=" repeats the key>
import { readFileSync, writeFileSync } from 'node:fs';

const locales = ['tr', 'en', 'ur', 'ar', 'ru', 'es'];
const rows = readFileSync(process.argv[2], 'utf8')
    .replaceAll('\r', '')
    .split('\n')
    .filter(Boolean)
    .map((l) => l.split('|'));
const bad = rows.filter((r) => r.length !== 7).map((r) => r[0]);
if (bad.length) throw new Error(`Wrong column count: ${bad.join(', ')}`);
const quote = (s) => `'${s.replaceAll('\\', '\\\\').replaceAll("'", "\\'")}'`;

locales.forEach((locale, i) => {
    const file = `lang/${locale}/ui.php`;
    let text = readFileSync(file, 'utf8').replaceAll('\r\n', '\n');
    const fresh = rows.filter((r) => !text.includes(`    ${quote(r[0])} => `));
    const lines = fresh.map(
        (r) =>
            `    ${quote(r[0])} => ${quote(r[i + 1] === '=' ? r[0] : r[i + 1])},\n`,
    );
    writeFileSync(file, text.replace(/\n\];\n$/, `\n${lines.join('')}];\n`));
    console.log(locale, fresh.length, 'added');
});
