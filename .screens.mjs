import { chromium } from 'playwright';
import fs from 'node:fs';

const base = 'http://127.0.0.1:8101';
const out = '/tmp/mizan/docs/screenshots';

const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
const page = await context.newPage();

await page.goto(`${base}/login`);
await page.fill('#email', 'hoda@zahrahome.test');
await page.fill('#password', 'password');
await page.click('button[type=submit]');
await page.waitForLoadState('networkidle');

const shot = async (name, opts = {}) => {
  await page.waitForTimeout(400);
  await page.screenshot({ path: `${out}/${name}.png`, fullPage: false, ...opts });
  console.log('shot', name);
};

await shot('01-dashboard');

await page.click('text=Shipments');
await page.waitForLoadState('networkidle');
await shot('02-shipments');

// open a delivered shipment
await page.goto(`${base}/shipments/MZ261209-EUCGP`);
await page.waitForLoadState('networkidle');
await shot('03-shipment-detail');

await page.goto(`${base}/reconciliation`);
await page.waitForLoadState('networkidle');
await shot('04-reconciliation');

const statementHref = '/reconciliation/1';
await page.goto(`${base}${statementHref}`);
await page.waitForLoadState('networkidle');
await shot('05-statement');

await page.goto(`${base}/settings/api-keys`);
await page.waitForLoadState('networkidle');
await shot('06-api-keys');

await page.goto(`${base}/ledger`);
await page.waitForLoadState('networkidle');
await shot('07-ledger');

const mobile = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor: 2, isMobile: true });
const m = await mobile.newPage();
await m.goto(`${base}/login`);
await m.fill('#email', 'hoda@zahrahome.test');
await m.fill('#password', 'password');
await m.click('button[type=submit]');
await m.waitForLoadState('networkidle');
await m.screenshot({ path: `${out}/08-dashboard-390.png` });
await m.goto(`${base}${statementHref}`);
await m.waitForLoadState('networkidle');
await m.screenshot({ path: `${out}/09-statement-390.png` });
console.log('mobile shots done');

await browser.close();
