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

/** A page with the shortcode of the form ('' for the main one), in English. */
function formPage(form) {
  const slug = 'form-' + (form || 'main');
  const code = `[booking_calendar lang="en"${form ? ` form="${form}"` : ''}]`;
  return wpEval(`$p=get_page_by_path('${slug}');$id=$p?$p->ID:wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Form','post_name'=>'${slug}','post_content'=>'${code}']);echo get_permalink($id);`).trim();
}

const post = (body) => api('request', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });

test('the shortcode shows the chosen form with its fields and colours', async () => {
  const page = await browser.newPage();
  await page.goto(formPage('props'));
  await page.waitForSelector('.bkb-form');
  assert.equal(await page.getAttribute('.bkb', 'data-form'), 'props');
  assert.match(await page.getAttribute('.bkb', 'style'), /--ink:#1a2b4c;--cream:#ffffff;--gold:#e85d3a;/);
  assert.equal(await page.locator('#bkb-phone').count(), 0);
  assert.equal(await page.locator('#bkb-msg').count(), 0);
  assert.match(await page.textContent('[data-f="details"] label'), /What you need/);

  await page.goto(formPage(''));
  await page.waitForSelector('.bkb-form');
  assert.equal(await page.getAttribute('.bkb', 'data-form'), 'main');
  assert.equal(await page.locator('#bkb-phone').count(), 1);
  assert.equal(await page.locator('#bkb-details').count(), 0);
  await page.close();
});

test('an unknown form falls back to the main one', async () => {
  const html = await (await fetch(formPage('nope'))).text();
  assert.match(html, /data-form="main"/);
});

test('a request is checked against the fields of its form and keeps the form', async () => {
  const s = await firstSlot(bookableMonth(), 1, 'hall-a');
  let r = await post(requestBody({ date: s.date, time: s.time, form: 'props' }));
  assert.equal(r.status, 422, 'the details field of this form is required');
  r = await post(requestBody({ date: s.date, time: s.time, form: 'props', details: 'Two light stands' }));
  assert.equal(r.status, 200);
  const saved = JSON.parse(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any','orderby'=>'ID']);echo wp_json_encode(bkb_get($p[0]->ID));`));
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

const OWN = [
  { id: 'models', type: 'number', label: { en: 'Models' }, required: true },
  { id: 'bg', type: 'choice', label: { en: 'Background' }, choices: [{ id: 'white', label: { en: 'White' } }, { id: 'black', label: { en: 'Black' } }] },
  { id: 'pets', type: 'check', label: { en: 'With a pet' } },
  { id: 'idea', type: 'textarea', label: { en: 'Idea' }, placeholder: { en: 'Mood, references' } },
  { type: 'text', label: { en: 'No code' } },
];

test('own fields: the form shows them, checks the required ones and sends the answers', async () => {
  seed();
  setForms([{ ...PROPS, fields: { ...PROPS.fields, details: { on: false }, custom: OWN } }]);
  const cfg = JSON.parse(wpEval(`echo wp_json_encode(bkb_form('props')['fields']['custom']);`));
  assert.deepEqual(cfg.map((f) => f.id), ['models', 'bg', 'pets', 'idea', 'field5'], 'a field without a code gets one');

  const page = await browser.newPage();
  await page.goto(formPage('props'));
  await page.waitForSelector('.bkb-form');
  assert.match(await page.textContent('[data-f="x-models"] label'), /Models \*/);
  assert.equal(await page.locator('select#bkb-x-bg option').count(), 3);
  assert.equal(await page.getAttribute('#bkb-x-idea', 'placeholder'), 'Mood, references');
  assert.equal(await page.locator('[data-f="x-pets"] input[type=checkbox]').count(), 1);

  for (let i = 0; i < 2 && !(await page.$('.bkb-day[data-date]')); i++) {
    await page.click('.bkb-nav[data-d="1"]');
    await page.waitForTimeout(500);
  }
  await page.click('.bkb-day[data-date] >> nth=0');
  await page.click('.bkb-times button >> nth=0');
  await page.fill('#bkb-name', 'Own Fields');
  await page.fill('#bkb-email', 'own@example.test');
  await page.check('input[name=consent]', { force: true });
  await page.waitForTimeout(4000); // the form must be open 4 seconds
  await page.click('.bkb-submit');
  assert.match(await page.textContent('#bkb-x-models-err'), /fill in/);
  await page.fill('#bkb-x-models', '3');
  await page.selectOption('#bkb-x-bg', 'black');
  await page.check('#bkb-x-pets', { force: true });
  await page.fill('#bkb-x-idea', 'Film noir');
  await page.click('.bkb-submit');
  await page.waitForSelector('.bkb-ok');
  await page.close();

  const saved = JSON.parse(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any','orderby'=>'ID']);echo wp_json_encode(bkb_get($p[0]->ID));`));
  assert.deepEqual(saved.extra, { models: '3', bg: 'black', pets: '1', idea: 'Film noir' });
  const lines = JSON.parse(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any','orderby'=>'ID']);echo wp_json_encode(bkb_summary_lines(bkb_get($p[0]->ID),'en',true));`));
  const text = lines.map((l) => l.join(': ')).join('\n');
  assert.match(text, /Models: 3/);
  assert.match(text, /Background: Black/);
  assert.match(text, /With a pet: Yes/);
  assert.match(text, /Idea: Film noir/);
});

test('own fields: the server refuses a request without a required answer and drops answers it does not know', async () => {
  const s = await firstSlot(bookableMonth(), 1, 'hall-a');
  let r = await post(requestBody({ date: s.date, time: s.time, form: 'props', extra: { bg: 'white' } }));
  assert.equal(r.status, 422);
  r = await post(requestBody({ date: s.date, time: s.time, form: 'props', extra: { models: 'many', bg: 'pink' } }));
  assert.equal(r.status, 422, 'a number field takes only a number');
  r = await post(requestBody({ date: s.date, time: s.time, form: 'props', extra: { models: '2,5', bg: 'pink', other: 'x' } }));
  assert.equal(r.status, 200);
  const saved = JSON.parse(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any','orderby'=>'ID']);echo wp_json_encode(bkb_get($p[0]->ID));`));
  assert.deepEqual(saved.extra, { models: '2.5' });
});

test('own fields are added in the settings', async () => {
  setForms([]);
  const page = await browser.newPage();
  await login(page);
  await page.goto(WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-settings');
  await page.click('[data-tab="fields"]');
  await page.click('[data-act="add"][data-path="fields.custom"]');
  await page.selectOption('[data-p="fields.custom.0.type"]', 'choice');
  await page.fill('[data-p="fields.custom.0.label.en"]', 'Background');
  await page.fill('[data-p="fields.custom.0.id"]', 'bg');
  await page.click('[data-act="add"][data-path="fields.custom.0.choices"]');
  await page.fill('[data-p="fields.custom.0.choices.0.label.en"]', 'White');
  await page.fill('[data-p="fields.custom.0.choices.0.id"]', 'white');
  await page.check('[data-p="fields.custom.0.required"]');
  await Promise.all([page.waitForNavigation(), page.click('#bkb-settings-form button[type="submit"]')]);
  const own = JSON.parse(wpEval(`echo wp_json_encode(bkb_cfg('fields')['custom']);`));
  assert.equal(own.length, 1);
  assert.equal(own[0].id, 'bg');
  assert.equal(own[0].type, 'choice');
  assert.equal(own[0].required, true);
  assert.deepEqual(own[0].choices, [{ id: 'white', label: { en: 'White' } }]);
  await page.close();
});

test('a form shows only the services, locations, packages and options ticked for it', async () => {
  seed();
  wpEval(`$c=get_option('bkb_config');
    $c['services'][]=['id'=>'props','label'=>['en'=>'Props'],'price'=>10];
    $c['packages']=[['id'=>'day','label'=>['en'=>'Full day'],'hours'=>8,'price'=>300]];
    $c['options']=[['id'=>'video','type'=>'yesno','label'=>['en'=>'Video'],'price'=>20],['id'=>'smoke','type'=>'yesno','label'=>['en'=>'Smoke'],'price'=>5]];
    $c['forms']=[['id'=>'props','name'=>'Props','only'=>['services'=>['props'],'locations'=>['hall-b'],'packages'=>['nope'],'options'=>['smoke']]]];
    update_option('bkb_config',bkb_sanitize_config($c));`);
  const page = await browser.newPage();
  await page.goto(formPage('props'));
  await page.waitForSelector('.bkb-form');
  const C = await page.evaluate(() => window.BKB);
  assert.deepEqual(C.services.map((x) => x.id), ['props']);
  assert.deepEqual(C.locations.map((x) => x.id), ['hall-b']);
  assert.deepEqual(C.packages, []);
  assert.deepEqual(C.options.map((x) => x.id), ['smoke']);
  assert.equal(await page.locator('[data-row="service"]').count(), 0, 'one service: no row to choose');
  await page.goto(formPage(''));
  await page.waitForSelector('.bkb-form');
  const M = await page.evaluate(() => window.BKB);
  assert.equal(M.services.length, 2, 'the main form shows everything');
  assert.equal(M.options.length, 2);
  await page.close();

  const s = await firstSlot(bookableMonth(), 1, 'hall-b');
  let r = await post(requestBody({ date: s.date, time: s.time, form: 'props', service: 'standard', location: 'hall-b' }));
  assert.equal(r.status, 422, 'a service the form does not show');
  r = await post(requestBody({ date: s.date, time: s.time, form: 'props', service: 'props', location: 'hall-a' }));
  assert.equal(r.status, 422, 'a location the form does not show');
  r = await post(requestBody({ date: s.date, time: s.time, form: 'props', service: 'props', location: 'hall-b', opts: { video: '1', smoke: '1' } }));
  assert.equal(r.status, 200);
  const saved = JSON.parse(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any','orderby'=>'ID']);echo wp_json_encode(bkb_get($p[0]->ID));`));
  assert.deepEqual(saved.opts, { smoke: '1' }, 'an option the form does not show is not taken');
});

test('the ticks of a form are set on the Forms tab', async () => {
  const page = await browser.newPage();
  await login(page);
  await page.goto(WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-settings');
  await page.click('[data-tab="forms"]');
  await page.uncheck('[data-only="forms.0.only.locations"][value="hall-b"]');
  await page.check('[data-only="forms.0.only.locations"][value="hall-a"]');
  await page.check('[data-only="forms.0.only.packages"][value="day"]');
  await Promise.all([page.waitForNavigation(), page.click('#bkb-settings-form button[type="submit"]')]);
  const only = JSON.parse(wpEval(`echo wp_json_encode(bkb_cfg('forms')[0]['only']);`));
  assert.deepEqual(only, { services: ['props'], locations: ['hall-a'], packages: ['day'], options: ['smoke'] });
  await page.close();
});

test('one step at a time: the visitor goes step by step and sends from the last one', async () => {
  seed();
  setForms([{ id: 'steps', name: 'Steps', layout: 'steps' }]);
  const page = await browser.newPage({ viewport: { width: 420, height: 800 } });
  await page.goto(formPage('steps'));
  await page.waitForSelector('.bkb-form.bkb-steps');
  const visible = () => page.$$eval('.bkb-step', (els) => els.filter((el) => el.offsetParent !== null).map((el) => el.id || el.className));
  assert.deepEqual(await page.$$eval('.bkb-bar button', (bs) => bs.map((b) => b.textContent)), ['01Your booking', '02Date and time', '03Your details']);
  assert.equal((await visible()).length, 1);
  assert.match((await visible())[0], /bkb-session/);
  assert.equal(await page.isVisible('.bkb-submit'), false);
  assert.equal(await page.isVisible('.bkb-back'), false);

  await page.click('.bkb-next');
  assert.deepEqual(await visible(), ['bkb-slot']);
  await page.click('.bkb-next');
  assert.deepEqual(await visible(), ['bkb-slot'], 'no time chosen: stays on the step');
  assert.match(await page.textContent('#bkb-slot-err'), /choose a day/);
  for (let i = 0; i < 2 && !(await page.$('.bkb-day[data-date]')); i++) {
    await page.click('.bkb-nav[data-d="1"]');
    await page.waitForTimeout(500);
  }
  await page.click('.bkb-day[data-date] >> nth=0');
  await page.click('.bkb-times button >> nth=0');
  await page.click('.bkb-next');
  assert.match((await visible())[0], /bkb-details/);
  assert.equal(await page.isVisible('.bkb-submit'), true);
  assert.equal(await page.isVisible('.bkb-next'), false);

  await page.click('.bkb-bar button[data-step="0"]');
  assert.match((await visible())[0], /bkb-session/, 'the row of steps goes back');
  await page.click('.bkb-bar button[data-step="2"]');
  assert.match((await visible())[0], /bkb-session/, 'but does not jump over a step');
  await page.click('.bkb-next');
  await page.click('.bkb-next');
  await page.fill('#bkb-name', 'Step By Step');
  await page.fill('#bkb-email', 'steps@example.test');
  await page.check('input[name=consent]', { force: true });
  await page.waitForTimeout(4000);
  await page.click('.bkb-submit');
  await page.waitForSelector('.bkb-ok');
  await page.close();
  const saved = JSON.parse(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any','orderby'=>'ID']);echo wp_json_encode(bkb_get($p[0]->ID));`));
  assert.equal(saved.form, 'steps');
  assert.equal(saved.name, 'Step By Step');
});

test('the layout is chosen on the Form structure tab, also for the main form', async () => {
  const page = await browser.newPage();
  await login(page);
  await page.goto(WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-settings');
  await page.click('[data-tab="structure"]');
  await page.check('[data-p="layout"][value="steps"]');
  await Promise.all([page.waitForNavigation(), page.click('#bkb-settings-form button[type="submit"]')]);
  assert.equal(JSON.parse(wpEval(`echo wp_json_encode(bkb_form('')['layout']);`)), 'steps');
  await page.close();
  wpEval(`$c=get_option('bkb_config');$c['layout']='all';update_option('bkb_config',$c);`);
});

test('request without a calendar: a day instead of a time, and the time is set before confirming', async () => {
  seed();
  setForms([{ id: 'req', name: 'Request', layout: 'request' }]);
  const page = await browser.newPage();
  await page.goto(formPage('req'));
  await page.waitForSelector('.bkb-form');
  assert.equal(await page.locator('.bkb-cal').count(), 0);
  const [min, max] = await page.evaluate(() => window.BKB.days);
  assert.equal(await page.getAttribute('#bkb-date', 'min'), min);
  assert.equal(await page.getAttribute('#bkb-date', 'max'), max);
  await page.fill('#bkb-name', 'No Time');
  await page.fill('#bkb-email', 'notime@example.test');
  await page.check('input[name=consent]', { force: true });
  await page.waitForTimeout(4000);
  await page.click('.bkb-submit');
  assert.match(await page.textContent('#bkb-slot-err'), /fill in/);
  const day = new Date(Date.now() + 5 * 86400000).toISOString().slice(0, 10);
  await page.fill('#bkb-date', day);
  await page.dispatchEvent('#bkb-date', 'change');
  assert.match(await page.textContent('.bkb-recap-when'), /time to be agreed/);
  await page.click('.bkb-submit');
  await page.waitForSelector('.bkb-ok');
  await page.close();

  const id = wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'post_status'=>'any','orderby'=>'ID']);echo $p[0]->ID;`).trim();
  const saved = JSON.parse(wpEval(`echo wp_json_encode(bkb_get(${id}));`));
  assert.equal(saved.date, day);
  assert.equal(saved.time, '');
  assert.equal(saved.flex, '1');
  assert.match(JSON.parse(wpEval(`echo wp_json_encode(bkb_summary(bkb_get(${id}),'en'));`)), /time to be agreed/);

  // Outside the days the form takes requests for.
  let r = await post(requestBody({ date: '2000-01-01', time: '', form: 'req' }));
  assert.equal(r.status, 422);

  // In the admin: no Confirm until the time is set.
  const adm = await browser.newPage();
  await login(adm);
  await adm.goto(`${WP_URL}/wp-admin/post.php?post=${id}&action=edit`);
  assert.match(await adm.textContent('#wpbody'), /did not choose a time/);
  assert.equal(await adm.locator('a.button:has-text("Confirm")').count(), 0);
  const nonce = wpEval(`wp_set_current_user(1);echo wp_create_nonce('bkb_status_${id}');`).trim();
  await adm.goto(`${WP_URL}/wp-admin/admin-post.php?action=bkb_status&id=${id}&s=confirmed&_wpnonce=${nonce}`);
  assert.equal(JSON.parse(wpEval(`echo wp_json_encode(bkb_get(${id})['status']);`)), 'pending', 'not confirmed without a time');
  await adm.goto(`${WP_URL}/wp-admin/post.php?post=${id}&action=edit`);
  await adm.fill('input[name=time]', '14:00');
  await Promise.all([adm.waitForNavigation(), adm.click('#bkb-move button[type=submit], button[form="bkb-move"]')]);
  const moved = JSON.parse(wpEval(`echo wp_json_encode(bkb_get(${id}));`));
  assert.equal(moved.time, '14:00');
  assert.equal(moved.flex, '');
  assert.equal(await adm.locator('a.button:has-text("Confirm")').count(), 1);
  await adm.close();
});

test('look of a form: corners, step numbers, one column, button text and own CSS', async () => {
  seed();
  setForms([{ id: 'look', name: 'Look', style: { radius: 12, numbers: false, onecol: true, submit: { en: 'Book the studio' }, css: '.bkb[data-form="look"] .bkb-submit{letter-spacing:3px}</style><script>alert(1)</script>' } }]);
  const html = await (await fetch(formPage('look'))).text();
  assert.doesNotMatch(html, /<script>alert/);
  const page = await browser.newPage({ viewport: { width: 1200, height: 900 } });
  await page.goto(formPage('look'));
  await page.waitForSelector('.bkb-form');
  assert.equal(await page.getAttribute('.bkb', 'class'), 'bkb bkb-nonum bkb-onecol');
  assert.equal(await page.textContent('.bkb-submit'), 'Book the studio');
  const st = await page.evaluate(() => {
    const cs = (s) => getComputedStyle(document.querySelector(s));
    return {
      radius: cs('.bkb-submit').borderTopLeftRadius,
      spacing: cs('.bkb-submit').letterSpacing,
      num: cs('.bkb-n').display,
      cols: cs('.bkb-top').gridTemplateColumns.split(' ').length,
    };
  });
  assert.deepEqual(st, { radius: '12px', spacing: '3px', num: 'none', cols: 1 });
  await page.goto(formPage(''));
  await page.waitForSelector('.bkb-form');
  assert.equal(await page.getAttribute('.bkb', 'class'), 'bkb', 'the main form keeps its look');
  assert.equal(await page.locator('style[id^="bkb-css"]').count(), 0);
  await page.close();
});

test('the settings page shows a preview of the form being edited, before saving', async () => {
  seed();
  const page = await browser.newPage();
  await login(page);
  await page.goto(WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-settings');
  await page.click('[data-tab="fields"]');
  const frame = page.frameLocator('iframe[name="bkb-preview-frame"]');
  await frame.locator('.bkb-form').waitFor();
  assert.equal(await frame.locator('#bkb-phone').count(), 1);
  await page.uncheck('[data-p="fields.phone.on"]');
  await page.waitForTimeout(1500);
  await frame.locator('.bkb-form').waitFor();
  assert.equal(await frame.locator('#bkb-phone').count(), 0, 'the preview follows the change');
  assert.equal(JSON.parse(wpEval(`echo wp_json_encode(bkb_cfg('fields')['phone']['on']);`)), true, 'nothing is saved');
  await page.click('[data-tab="general"]');
  assert.equal(await page.isVisible('.bkb-preview'), false);

  // Without the nonce the preview shows the saved form.
  const unsaved = { form: { bkb_preview: '{"fields":{"phone":{"on":false}}}' } };
  const r = await page.request.post(WP_URL + '/?bkb_form_preview=1', unsaved);
  assert.match(await r.text(), /"phone":true/);
  assert.match(r.headers()['content-security-policy'], /frame-ancestors 'self'/);
  await page.close();

  // A visitor gets the usual site, not the preview.
  const html = await (await fetch(WP_URL + '/?bkb_form_preview=1', { method: 'POST', body: new URLSearchParams(unsaved.form) })).text();
  assert.doesNotMatch(html, /bkb-form-preview/);
});
