import { chromium } from 'playwright';
import crypto from 'node:crypto';

const base = 'http://127.0.0.1:8101';
const reference = process.env.REF;
const tracking = process.env.TRACKING;
const secret = 'nile-demo-secret';

const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
const page = await context.newPage();

await page.goto(`${base}/login`);
await page.fill('#email', 'hoda@zahrahome.test');
await page.fill('#password', 'password');
await page.click('button[type=submit]');
await page.waitForLoadState('networkidle');

await page.goto(`${base}/shipments/${reference}`);
await page.waitForLoadState('networkidle');

await page.waitForFunction(() => document.getElementById('live-dot')?.classList.contains('on'), null, { timeout: 15000 });
console.log('socket connected');

const before = await page.locator('#timeline li').count();

const body = JSON.stringify({
  event_id: `evt-live-${Date.now()}`,
  type: 'out_for_delivery',
  tracking_number: tracking,
  reason: 'driver_on_the_way',
});
const timestamp = Math.floor(Date.now() / 1000).toString();
const signature = crypto.createHmac('sha256', secret).update(`${timestamp}.${body}`).digest('hex');

const response = await fetch(`${base}/api/v1/webhooks/carriers/NILE`, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-Mizan-Timestamp': timestamp,
    'X-Mizan-Signature': signature,
  },
  body,
});
console.log('webhook status', response.status, await response.text());

await page.waitForFunction((count) => document.querySelectorAll('#timeline li').length > count, before, { timeout: 15000 });
const after = await page.locator('#timeline li').count();
const statusText = await page.locator('#shipment-status').innerText();
console.log('timeline rows', before, '->', after, 'status now', statusText.trim());

await page.waitForTimeout(300);
await page.screenshot({ path: '/tmp/mizan/docs/screenshots/10-live-status.png' });
await browser.close();
