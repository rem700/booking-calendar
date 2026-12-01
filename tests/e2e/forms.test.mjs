// Several forms: each one has its own fields and look, the main one keeps the settings it had.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { chromium, seed, login, wpEval, api, firstSlot, bookableMonth, requestBody, WP_URL } from './lib.mjs';

let browser;
const PROPS = {
  id: 'props', name: 'Props',
  fields: { phone: { on: false }, message: { on: false }, details: { on: true, required: true, label: { en: 'What you need' } } },
  style: { paper: '#ffffff', ink: '#1a2b4c', accent: '#e85d3a' },
};

function setForms(forms) {
  wpEval(`$c=get_option('bkb_config');$c['forms']=json_decode('${JSON.stringify(forms)}',true);update_option('bkb_config',bkb_sanitize_config($c));`);
}

before(async () => {
  seed();
  setForms([PROPS]);
  browser = await chromium.launch();
});
after(async () => { await browser?.close(); });

const post = (body) => api('request', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });

test('the shortcode and the widget page show the chosen form with its fields and colours', async () => {
  const page = await browser.newPage();
  await page.goto(WP_URL + '/?bkb_embed=1&lang=en&form=props');
  await page.waitForSelector('.bkb-form');
  assert.equal(await page.getAttribute('.bkb', 'data-form'), 'props');
  assert.match(await page.getAttribute('.bkb', 'style'), /--ink:#1a2b4c;--cream:#ffffff;--gold:#e85d3a;/);
  assert.equal(await page.locator('#bkb-phone').count(), 0);
  assert.equal(await page.locator('#bkb-msg').count(), 0);
  assert.match(await page.textContent('[data-f="details"] label'), /What you need/);

  await page.goto(WP_URL + '/?bkb_embed=1&lang=en');
  await page.waitForSelector('.bkb-form');
  assert.equal(await page.getAttribute('.bkb', 'data-form'), 'main');
  assert.equal(await page.locator('#bkb-phone').count(), 1);
  assert.equal(await page.locator('#bkb-details').count(), 0);
  await page.close();
});

test('an unknown form falls back to the main one', async () => {
  const html = await (await fetch(WP_URL + '/?bkb_embed=1&form=nope')).text();
  assert.match(html, /data-form="main"/);
});

test('a request is checked against the fields of its form and keeps the form', async () => {
  const s = await firstSlot(bookableMonth(), 1, 'hall-a');
  let r = await post(requestBody({ date: s.date, time: s.time, form: 'props' }));
  assert.equal(r.status, 422, 'the details field of this form is required');
  r = await post(requestBody({ date: s.date, time: s.time, form: 'props', details: 'Two light stands' }));
  assert.equal(r.status, 200);
  const saved = JSON.parse(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any']);echo wp_json_encode(bkb_get($p[0]->ID));`));
  assert.equal(saved.form, 'props');
  assert.equal(saved.phone, '', 'this form has no phone field');
  assert.equal(saved.details, 'Two light stands');
});

test('in the settings a form is added as a copy of the main one, and the fields tab switches between forms', async () => {
  setForms([]);
  const page = await browser.newPage();
  await login(page);
  await page.goto(WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-settings');
  await page.click('[data-tab="forms"]');
  await page.click('[data-act="add"][data-path="forms"]');
  await page.fill('[data-p="forms.0.name"]', 'Props');
  await page.fill('[data-p="forms.0.id"]', 'props');
  await page.dispatchEvent('[data-p="forms.0.id"]', 'change');
  assert.match(await page.textContent('.bkb-forms'), /\[booking_calendar form="props"\]/);
  await page.click('[data-tab="fields"]');
  await page.selectOption('[data-formpick]', '0');
  await page.uncheck('[data-p="forms.0.fields.phone.on"]');
  await Promise.all([page.waitForNavigation(), page.click('#bkb-settings-form button[type="submit"]')]);
  const forms = JSON.parse(wpEval(`echo wp_json_encode(bkb_cfg('forms'));`));
  assert.equal(forms.length, 1);
  assert.equal(forms[0].id, 'props');
  assert.equal(forms[0].fields.phone.on, false);
  assert.equal(JSON.parse(wpEval(`echo wp_json_encode(bkb_cfg('fields')['phone']['on']);`)), true, 'the main form keeps its phone');
  await page.close();
});

test('the widget page puts the chosen form into the code', async () => {
  setForms([PROPS]);
  const page = await browser.newPage();
  await login(page);
  await page.goto(WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-embed');
  await page.selectOption('#bkb-e-form', 'props');
  assert.match(await page.inputValue('#bkb-e-code'), /data-form="props"/);
  assert.match(await page.inputValue('#bkb-e-url'), /&form=props/);
  await page.close();
});
