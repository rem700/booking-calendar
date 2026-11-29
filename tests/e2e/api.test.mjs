// What the plugin's API addresses send: status, type and headers.
import { test, before } from 'node:test';
import assert from 'node:assert/strict';
import { WP_URL, seed, wpEval, bookableMonth } from './lib.mjs';

const base = WP_URL + '/wp-json/bk-booking/v1';
before(() => { seed(); });

test('free times are JSON that is never cached', async () => {
  const r = await fetch(`${base}/slots?month=${bookableMonth()}&h=1`);
  assert.equal(r.status, 200);
  assert.match(r.headers.get('content-type'), /^application\/json/);
  assert.match(r.headers.get('cache-control'), /no-store/);
  assert.equal(typeof (await r.json()).slots, 'object');
});

test('a wrong month and a form without the spam fields are errors in the WordPress shape', async () => {
  const month = await fetch(`${base}/slots?month=12-2026`);
  assert.equal(month.status, 400);
  assert.deepEqual(await month.json(), { code: 'bad', message: 'month', data: { status: 400 } });
  const spam = await fetch(`${base}/request`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{"name":"x"}' });
  assert.equal(spam.status, 400);
  assert.equal((await spam.json()).code, 'spam');
  const wrong = await fetch(`${base}/slots`, { method: 'POST' });
  assert.equal(wrong.status, 404);
});

test('the private calendar address sends a calendar file, and nothing with a wrong key', async () => {
  const url = wpEval('echo bkb_feed_url();');
  const r = await fetch(url);
  assert.equal(r.status, 200);
  assert.equal(r.headers.get('content-type'), 'text/calendar; charset=utf-8');
  assert.equal(r.headers.get('content-disposition'), 'inline; filename="bookings.ics"');
  assert.match(r.headers.get('cache-control'), /no-store/);
  assert.match(await r.text(), /^BEGIN:VCALENDAR\r\n/);
  const bad = await fetch(url.replace(/key=[^&]+/, 'key=wrong'));
  assert.equal(bad.status, 403);
  assert.deepEqual(await bad.json(), { code: 'forbidden', message: 'forbidden', data: { status: 403 } });
});
