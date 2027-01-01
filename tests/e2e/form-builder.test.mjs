// The form builder: themes, order of steps and fields, conditions, cards, thank-you page, own CSS and the guide.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { chromium, seed, login, wpEval, api, firstSlot, bookableMonth, requestBody, WP_URL } from './lib.mjs';

let browser;
const SETTINGS = WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-settings';
const GUIDE = WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-guide';

/** Change the saved settings with PHP: $c is the whole config. */
const change = (php) => wpEval(`$c=get_option('bkb_config');${php};update_option('bkb_config',bkb_sanitize_config($c));`);
const setForms = (forms) => change(`$c['forms']=json_decode(base64_decode('${Buffer.from(JSON.stringify(forms)).toString('base64')}'),true)`);

before(async () => {
  seed();
  change(`$c['services']=[['id'=>'std','label'=>['en'=>'Standard'],'price'=>50],['id'=>'pro','label'=>['en'=>'Premium'],'price'=>80]]`);
  browser = await chromium.launch();
});
after(async () => { await browser?.close(); });

function formPage(form) {
  const slug = 'builder-' + (form || 'main');
  const code = `[booking_calendar lang="en"${form ? ` form="${form}"` : ''}]`;
  return wpEval(`$p=get_page_by_path('${slug}');$id=$p?$p->ID:wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Form','post_name'=>'${slug}','post_content'=>'${code}']);echo get_permalink($id);`).trim();
}

async function open(form, opts = {}) {
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 }, ...opts });
  await page.goto(formPage(form));
  await page.waitForSelector('.bkb-form');
  return page;
}

async function settings(tab) {
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await login(page);
  await page.goto(SETTINGS);
  await page.click(`[data-tab="${tab}"]`);
  return page;
}
const save = (page) => Promise.all([page.waitForNavigation(), page.click('#bkb-settings-form button[type="submit"]')]);
const css = (page, sel, prop) => page.$eval(sel, (el, p) => getComputedStyle(el)[p], prop);
const post = (body) => api('request', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });

test('a new site starts with the neutral look, a site with settings from before keeps the classic one', () => {
  assert.equal(wpEval(`echo bkb_default_config()['style']['theme'];`), 'neutral');
  assert.equal(wpEval(`$c=get_option('bkb_config');unset($c['style']['theme']);update_option('bkb_config',$c);echo bkb_form('')['style']['theme'];`), 'classic');
});

test('neutral look: light, dark, and the colours of the device', async () => {
  setForms(['light', 'dark', 'auto'].map((scheme) => ({
    id: scheme, name: scheme,
    style: { theme: 'neutral', scheme, colors: { light: { primary: '#8a4b2a' }, dark: {} } },
  })));
  const bg = (page) => css(page, '.bkb-form', 'backgroundColor');
  let page = await open('light');
  assert.equal(await bg(page), 'rgb(255, 255, 255)');
  assert.equal(await css(page, '.bkb-seg button[aria-pressed="true"]', 'backgroundColor'), 'rgb(138, 75, 42)', 'the own colour');
  await page.close();
  page = await open('dark');
  const dark = await bg(page);
  assert.notEqual(dark, 'rgb(255, 255, 255)');
  await page.close();
  page = await open('auto', { colorScheme: 'light' });
  assert.equal(await bg(page), 'rgb(255, 255, 255)');
  await page.emulateMedia({ colorScheme: 'dark' });
  assert.equal(await bg(page), dark, 'follows the device');
  await page.close();
});

test('the order of steps, choices and fields, lists instead of buttons, hidden price, texts of the form', async () => {
  setForms([{
    id: 'order', name: 'Order',
    style: { theme: 'neutral', choices: 'list', price: false },
    sections: ['slot', 'details', 'session'],
    rows: ['location', 'service'],
    fields: { order: ['email', 'name', 'phone'], phone: { on: true, required: true }, message: { on: true } },
    texts: { en: { intro_title: 'Book the studio', msg: 'Your idea' } },
  }]);
  const page = await open('order');
  assert.deepEqual(
    await page.$$eval('.bkb-step', (els) => els.map((el) => /bkb-(session|slot|details)/.exec(el.className)[1])),
    ['slot', 'details', 'session'],
  );
  assert.deepEqual((await page.$$eval('.bkb-row[data-row]', (els) => els.map((el) => el.dataset.row))).slice(0, 2), ['location', 'service']);
  assert.deepEqual((await page.$$eval('.bkb-details .bkb-f', (els) => els.map((el) => el.dataset.f))).slice(0, 3), ['email', 'name', 'phone']);
  assert.match(await page.textContent('.bkb-intro'), /Book the studio/);
  assert.match(await page.textContent('[data-f="msg"]'), /Your idea/);
  assert.match(await page.textContent('[data-f="phone"] label'), /\*/);
  assert.equal(await page.locator('.bkb-row[data-row="service"] select').count(), 1);
  assert.equal(await page.locator('.bkb-price:visible').count(), 0);
  assert.doesNotMatch(await page.textContent('.bkb'), /€/);
  await page.selectOption('.bkb-row[data-row="service"] select', 'pro');
  assert.match(await page.textContent('.bkb-recap'), /Premium/);
  await page.close();

  const s = await firstSlot(bookableMonth(), 1, 'hall-a');
  const r = await post(requestBody({ date: s.date, time: s.time, form: 'order', phone: '' }));
  assert.equal(r.status, 422, 'the server asks for the required phone too');
});

test('own fields for some services only, new kinds of fields, and the page after sending', async () => {
  const thanks = formPage('');
  setForms([{
    id: 'cond', name: 'Cond',
    style: { theme: 'neutral' },
    thanks: { en: thanks },
    fields: {
      custom: [
        { id: 'light', type: 'radio', label: { en: 'Light' }, required: true, services: ['pro'], choices: [{ id: 'soft', label: { en: 'Soft' } }, { id: 'hard', label: { en: 'Hard' } }] },
        { id: 'kit', type: 'multi', label: { en: 'Kit' }, choices: [{ id: 'a', label: { en: 'Softbox' } }, { id: 'b', label: { en: 'Smoke' } }] },
        { id: 'site', type: 'url', label: { en: 'Portfolio' } },
        { id: 'rules', type: 'note', label: { en: 'House rules' }, help: { en: 'No shoes.' } },
      ],
    },
  }]);
  const page = await open('cond');
  const light = '[data-f="x-light"]';
  assert.equal(await page.isVisible(light), false, 'not for the standard service');
  await page.click('.bkb-row[data-row="service"] [data-v="pro"]');
  assert.equal(await page.isVisible(light), true);
  assert.match(await page.textContent('[data-f="x-rules"]'), /No shoes/);
  for (let i = 0; i < 2 && !(await page.$('.bkb-day[data-date]')); i++) {
    await page.click('.bkb-nav[data-d="1"]');
    await page.waitForTimeout(500);
  }
  await page.click('.bkb-day[data-date] >> nth=0');
  await page.click('.bkb-times button >> nth=0');
  await page.fill('#bkb-name', 'Cond Ition');
  await page.fill('#bkb-email', 'cond@example.test');
  await page.check('input[name=consent]', { force: true });
  await page.waitForTimeout(3500);
  await page.click('.bkb-submit');
  assert.notEqual((await page.textContent('#bkb-x-light-err')).trim(), '', 'required while it is shown');
  await page.check(`${light} input[value="hard"]`, { force: true });
  await page.check('[data-f="x-kit"] input[value="a"]', { force: true });
  await page.check('[data-f="x-kit"] input[value="b"]', { force: true });
  await page.fill('#bkb-x-site', 'example.test/me');
  await Promise.all([page.waitForURL(thanks), page.click('.bkb-submit')]);
  await page.close();
  const mail = JSON.parse(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any','orderby'=>'ID']);echo wp_json_encode(bkb_get($p[0]->ID));`));
  const all = JSON.stringify(mail);
  for (const x of ['Cond Ition', 'hard', 'example.test']) assert.ok(all.includes(x), x);

  // The required field of another service does not stop a request.
  const s = await firstSlot(bookableMonth(), 1, 'hall-b');
  const body = requestBody({ date: s.date, time: s.time, form: 'cond', location: 'hall-b', email: 'std@example.test' });
  assert.equal((await post({ ...body, service: 'pro' })).status, 422);
  assert.equal((await post({ ...body, service: 'std' })).status, 200);
});

test('cards with a picture, a description and a price', async () => {
  change(`$c['services'][0]['desc']=['en'=>'Daylight <b>hall</b>'];$c['services'][0]['image']='${WP_URL}/wp-admin/images/w-logo-blue.png'`);
  setForms([{ id: 'cards', name: 'Cards', style: { theme: 'neutral', choices: 'cards' } }]);
  const page = await open('cards', { viewport: { width: 390, height: 800 } });
  const card = page.locator('.bkb-row[data-row="service"] .bkb-card').first();
  assert.match(await card.textContent(), /Standard.*Daylight hall.*50/s);
  assert.equal(await card.locator('img').count(), 1);
  assert.ok(await page.evaluate(() => document.querySelector('.bkb').scrollWidth <= innerWidth), 'fits a phone');
  await page.locator('.bkb-card').nth(1).click();
  assert.equal(await page.locator('.bkb-card').nth(1).getAttribute('aria-pressed'), 'true');
  await page.close();
});

test('the structure and the look are set in the settings', async () => {
  setForms([]);
  const page = await settings('structure');
  await page.click('[data-act="order"][data-path="sections"][data-name="slot"][data-d="-1"]');
  await page.check('[data-p="style.choices"][value="cards"]');
  await page.click('[data-tab="fields"]');
  await page.click('[data-act="order"][data-path="fields.order"][data-name="email"][data-d="-1"]');
  await page.click('[data-tab="style"]');
  await page.check('[data-p="style.theme"][value="neutral"]');
  await page.check('[data-p="style.scheme"][value="dark"]');
  const color = page.locator('input[type="text"][data-color="style.colors.light.primary"]');
  await color.fill('#dddddd');
  await color.blur();
  assert.match(await page.textContent('[data-contrast="light"]'), /hard to read/);
  await color.fill('#224466');
  await color.blur();
  assert.equal((await page.textContent('[data-contrast="light"]')).trim(), '');
  const frame = page.frameLocator('iframe[name="bkb-preview-frame"]');
  await frame.locator('.bkb[data-scheme="dark"] .bkb-form').waitFor();
  await page.click('[data-pv="done"]');
  await frame.locator('.bkb-ok').waitFor();
  await save(page);
  await page.close();
  const f = JSON.parse(wpEval(`echo wp_json_encode(bkb_form(''));`));
  assert.deepEqual(f.sections, ['slot', 'session', 'details']);
  assert.equal(f.style.choices, 'cards');
  assert.equal(f.style.scheme, 'dark');
  assert.equal(f.style.colors.light.primary, '#224466');
  assert.deepEqual(f.fields.order.slice(0, 2), ['email', 'name']);
});

test('own CSS: an example and a rule for an element picked in the preview', async () => {
  setForms([{ id: 'own', name: 'Own', style: { theme: 'neutral' } }]);
  const page = await settings('css');
  await page.selectOption('[data-formpick]', { label: 'Own' });
  await page.selectOption('#bkb-recipe', { index: 1 });
  const frame = page.frameLocator('iframe[name="bkb-preview-frame"]');
  await frame.locator('.bkb-form').waitFor();
  await page.waitForTimeout(1200);
  await page.click('[data-act="inspect"]');
  await frame.locator('[data-f="email"] .bkb-input').click();
  await page.locator('.bkb-picked button').first().waitFor();
  const sels = await page.$$eval('[data-act="rule"]', (bs) => bs.map((b) => b.dataset.sel));
  assert.ok(sels.length > 1 && sels.every((x) => x.startsWith('.bkb[data-form="own"] ')), sels.join());
  assert.ok(sels.some((x) => x.includes('[data-f="email"]')), sels.join());
  await page.locator('[data-act="rule"]').first().click();
  await page.keyboard.type('letter-spacing: 2px;');
  await save(page);
  await page.close();
  const saved = JSON.parse(wpEval(`echo wp_json_encode(bkb_form('own')['style']['css']);`));
  assert.ok(saved.includes('--bkb-primary: #8a4b2a') && saved.includes(sels[0] + ' {') && saved.includes('letter-spacing: 2px;'), saved);
  const form = await open('own');
  assert.equal(await css(form, '#bkb-email', 'letterSpacing'), '2px');
  assert.equal(await css(form, '.bkb-seg button[aria-pressed="true"]', 'backgroundColor'), 'rgb(138, 75, 42)');
  await form.close();
});

test('the CSS examples are about the chosen form only', () => {
  const all = JSON.parse(wpEval(`echo wp_json_encode(array_map(fn($r)=>Shootbook\\Form\\Recipes::for_form($r['css'],'hall'),Shootbook\\Form\\Recipes::all()));`));
  assert.ok(Object.keys(all).length >= 10);
  for (const [k, css] of Object.entries(all)) {
    assert.ok(css.includes('.bkb[data-form="hall"]'), k);
    assert.ok(!css.includes('%form%') && !css.includes('<'), k);
    assert.equal(css.split('{').length, css.split('}').length, k);
  }
});

test('no styling: the form works and hides what is not needed', async () => {
  setForms([{ id: 'bare', name: 'Bare', layout: 'steps', style: { theme: 'bare' } }]);
  const page = await open('bare');
  assert.equal(await css(page, '.bkb', 'backgroundColor'), 'rgba(0, 0, 0, 0)');
  assert.equal(await page.locator('.bkb-step:visible').count(), 1);
  await page.click('.bkb-next');
  assert.equal(await page.isVisible('.bkb-slot'), true);
  await page.close();
});

test('the guide opens in the language of the admin, shows the names of the parts and working links', async () => {
  const setLocale = (l) => wpEval(`update_user_meta(get_user_by('login','admin')->ID,'locale','${l}');`);
  setLocale('');
  const page = await browser.newPage();
  await login(page);
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  try {
    await page.goto(GUIDE);
    const en = await page.textContent('.bkb-guide');
    assert.match(en, /Quick start/);
    assert.doesNotMatch(en, /\p{Script=Cyrillic}/u);
    const heads = await page.locator('.bkb-guide section h2').count();
    const broken = await page.$$eval('.bkb-guide nav a', (as) => as.filter((a) => !document.querySelector(a.getAttribute('href'))).length);
    assert.equal(broken, 0);
    const frame = page.frameLocator('.bkb-guide iframe');
    await frame.locator('.bkb-submit').waitFor();
    await page.waitForTimeout(800);
    await frame.locator('.bkb-submit').click();
    await page.locator('.bkb-guide-picked code').first().waitFor();
    assert.match(await page.textContent('.bkb-guide-picked'), /\.bkb-submit/);

    setLocale('ru_RU');
    await page.goto(GUIDE);
    assert.match(await page.textContent('.bkb-guide'), /Быстрый старт/);
    assert.equal(await page.locator('.bkb-guide section h2').count(), heads, 'the same sections');
    // Every tab the guide names is called so in the settings.
    const guide = await page.textContent('.bkb-guide');
    await page.goto(SETTINGS);
    const tabs = await page.$$eval('[data-tab]', (bs) => bs.map((b) => b.textContent.trim()));
    for (const [, names] of guide.matchAll(/вкладк(?:а|е|у|ах) ((?:«[^»]+»(?:, | и )?)+)/g)) {
      for (const [, name] of names.matchAll(/«([^»]+)»/g)) assert.ok(tabs.includes(name), name);
    }
  } finally {
    setLocale('');
  }
  assert.deepEqual(errors, []);
  await page.close();
});
