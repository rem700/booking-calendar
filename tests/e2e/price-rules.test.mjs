// Price rules: the price by the day, the time and the length, in the form and on the server.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { chromium, seed, wpEval, api, firstSlot, bookableMonth, requestBody, login, WP_URL } from './lib.mjs';

let browser;
const setCfg = (php) => wpEval(`$c=get_option('bkb_config');${php}update_option('bkb_config',bkb_sanitize_config($c));`);
const lastPrice = () => wpEval("$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'fields'=>'ids']);echo get_post_meta($p[0],'_bkb_price',true);");
const rules = (php) => setCfg(`$c['price_rules']=${php};`);
/** 1 Monday … 7 Sunday. */
const weekday = (date) => ((new Date(date + 'T12:00:00Z').getUTCDay() + 6) % 7) + 1;
const hour = (time) => parseInt(time, 10);

before(async () => {
  seed();
  setCfg(`$c['services'][0]['price']=50;$c['price']=['currency'=>'€','before'=>false];
    $c['options']=[['id'=>'video','type'=>'yesno','label'=>['en'=>'Video'],'price'=>20,'per_hour'=>true]];`);
  browser = await chromium.launch();
});
after(async () => {
  await browser?.close();
  seed();
});

test('a weekday rule and an option rule change the saved price', async () => {
  const s = await firstSlot(bookableMonth(), 2, 'hall-a');
  rules(`[
    ['days'=>[${weekday(s.date)}],'mode'=>'percent','value'=>50],
    ['days'=>[${(weekday(s.date) % 7) + 1}],'mode'=>'set','value'=>999],
    ['target'=>'option','option'=>'video','mode'=>'add','value'=>-5],
  ]`);
  const r = await api('request', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(requestBody({ date: s.date, time: s.time, hours: 2, price: '1\u00A0€', opts: { video: '1' } })) });
  assert.equal(r.status, 200);
  // 2 h × 75, and video 2 h × 15.
  assert.equal(lastPrice(), '180\u00A0€');
});

test('a session across the border of a time of day is counted part by part', async () => {
  const s = await firstSlot(bookableMonth(), 2, 'hall-b');
  rules(`[['mode'=>'set','value'=>80,'from'=>${hour(s.time) + 1}]]`);
  const r = await api('request', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(requestBody({ date: s.date, time: s.time, hours: 2, location: 'hall-b' })) });
  assert.equal(r.status, 200);
  assert.equal(lastPrice(), '130\u00A0€');
});

test('the form shows the new price once the day and the time are chosen', async () => {
  rules("[['mode'=>'add','value'=>10,'from'=>12,'to'=>13]]");
  const page = await browser.newPage();
  await page.goto(WP_URL + '/book/');
  await page.waitForSelector('.bkb-form');
  const price = () => page.textContent('.bkb-price');
  assert.equal(await price(), '50\u00A0€');
  for (let i = 0; i < 2 && !(await page.$('.bkb-day[data-date]')); i++) {
    await page.click('.bkb-nav[data-d="1"]');
    await page.waitForTimeout(500);
  }
  const day = await page.getAttribute('.bkb-day[data-date]', 'data-date');
  await page.click(`.bkb-day[data-date="${day}"]`);
  await page.click('.bkb-time[data-time="12:00"]');
  assert.equal(await price(), '60\u00A0€');
  await page.click('.bkb-time[data-time="14:00"]');
  assert.equal(await price(), '50\u00A0€');
  await page.close();
});

test('rules are added and saved on the Price rules tab', async () => {
  rules('[]');
  const page = await browser.newPage();
  await login(page);
  await page.goto(WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-settings');
  await page.click('[data-tab="rules"]');
  await page.click('[data-act="add"][data-path="price_rules"]');
  await page.fill('[data-p="price_rules.0.name"]', 'Weekend');
  await page.selectOption('[data-ruletarget="price_rules.0"]', 'option:video');
  await page.selectOption('[data-p="price_rules.0.mode"]', 'add');
  await page.fill('[data-p="price_rules.0.value"]', '-5');
  await page.check('[data-only="price_rules.0.days"][value="6"]');
  await page.check('[data-only="price_rules.0.days"][value="7"]');
  await page.fill('[data-p="price_rules.0.from"]', '18:00');
  await page.fill('[data-p="price_rules.0.min_hours"]', '2');
  await Promise.all([page.waitForNavigation(), page.click('form [type="submit"]')]);
  assert.match(page.url(), /bkb_saved=ok/);
  const saved = JSON.parse(wpEval("echo wp_json_encode(get_option('bkb_config')['price_rules']);"));
  assert.equal(saved.length, 1);
  assert.deepEqual(
    { name: saved[0].name, target: saved[0].target, option: saved[0].option, mode: saved[0].mode, value: saved[0].value, days: saved[0].days, from: saved[0].from, to: saved[0].to, min_hours: saved[0].min_hours },
    { name: 'Weekend', target: 'option', option: 'video', mode: 'add', value: -5, days: [6, 7], from: 18, to: null, min_hours: 2 },
  );
  await page.close();
});
