// Prüft die öffentlichen Seiten mit axe-core (WCAG 2.x A/AA). Scheitert bei kritischen Verstößen.
// Aufruf: npm run a11y:public -- --base=http://localhost:8000
// Voraussetzungen: laufende App (z. B. php artisan serve) und `npx playwright install chromium`.

import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { chromium } from 'playwright';

const require = createRequire(import.meta.url);
const axeSource = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

const base = (process.argv.find((a) => a.startsWith('--base='))?.slice(7) ?? 'http://localhost:8000').replace(/\/$/, '');
const pages = ['/', '/ueber-das-portal', '/kontakt', '/zugang-zum-portal'];
const failOn = ['critical'];

const browser = await chromium.launch();
const context = await browser.newContext({ locale: 'de-DE' });
let failed = 0;

try {
    for (const path of pages) {
        const page = await context.newPage();
        const response = await page.goto(base + path, { waitUntil: 'domcontentloaded' });

        if (!response || response.status() >= 400) {
            console.log(`FAIL ${path}: HTTP ${response?.status() ?? 'keine Antwort'}`);
            failed++;
            await page.close();
            continue;
        }

        await page.addScriptTag({ content: axeSource });
        const result = await page.evaluate(async () => {
            const run = await window.axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] } });
            return run.violations.map((v) => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.length }));
        });

        const blocking = result.filter((v) => failOn.includes(v.impact));
        const minor = result.filter((v) => !failOn.includes(v.impact));

        for (const v of minor) console.log(`  hinweis ${path}: ${v.impact ?? '-'} ${v.id} (${v.nodes}x) ${v.help}`);
        for (const v of blocking) console.log(`FAIL ${path}: ${v.impact} ${v.id} (${v.nodes}x) ${v.help}`);

        if (blocking.length === 0) console.log(`ok   ${path}`);
        failed += blocking.length > 0 ? 1 : 0;
        await page.close();
    }
} finally {
    await browser.close();
}

process.exit(failed > 0 ? 1 : 0);
