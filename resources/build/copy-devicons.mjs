// Copia un logo por tecnología de Devicon a public/devicons y genera el índice del buscador.
// Se ejecuta solo antes de `npm run build` / `npm run dev`.
import { readFileSync, writeFileSync, mkdirSync, existsSync, rmSync } from 'node:fs';
import { join } from 'node:path';

const src = 'node_modules/devicon';
const out = 'public/devicons';
const list = JSON.parse(readFileSync(join(src, 'devicon.json'), 'utf8'));
const PREFERENCE = ['original', 'plain', 'original-wordmark', 'plain-wordmark', 'line'];
const DANGEROUS = /<script|\son[a-z]+\s*=|javascript:|<foreignObject|xlink:href\s*=\s*["'](?!#)|href\s*=\s*["']https?:/i;

rmSync(out, { recursive: true, force: true });
mkdirSync(out, { recursive: true });

const index = [];
let skipped = 0;
for (const tech of list) {
    if (!/^[a-z0-9-]+$/.test(tech.name)) { skipped++; continue; }
    const version = PREFERENCE.find((v) => tech.versions.svg.includes(v)) ?? tech.versions.svg[0];
    const file = join(src, 'icons', tech.name, `${tech.name}-${version}.svg`);
    if (!version || !existsSync(file)) { skipped++; continue; }
    const svg = readFileSync(file, 'utf8');
    if (DANGEROUS.test(svg)) { skipped++; continue; }
    writeFileSync(join(out, `${tech.name}.svg`), svg);
    index.push({ n: tech.name, a: [...(tech.altnames || []), ...(tech.aliases || []).map((x) => x.alias || '')].filter(Boolean) });
}
writeFileSync(join(out, 'index.json'), JSON.stringify(index));
console.log(`devicons: ${index.length} logos copiados, ${skipped} omitidos`);
