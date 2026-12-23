// The AI assistant with the studio's own Claude API key. Needs tests/e2e/mock-ai.php in mu-plugins:
// it answers instead of api.anthropic.com and logs every call in the option bkb_test_ai_log.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { chromium, seed, api, firstSlot, bookableMonth, requestBody, wpEval, login, WP_URL } from './lib.mjs';

let browser, page, bid, cid;
const SETTINGS = `${WP_URL}/wp-admin/edit.php?post_type=bk_booking&page=bkb-ai`;
const aiLog = () => JSON.parse(wpEval("echo wp_json_encode(get_option('bkb_test_ai_log',[]));"));
const option = () => JSON.parse(wpEval("echo wp_json_encode(get_option('bkb_ai',[]));"));
const state = (s) => wpEval(`update_option('bkb_test_ai_state','${s}');delete_option('bkb_test_ai_log');`);

before(async () => {
  seed();
  wpEval("delete_option('bkb_ai');");
  state('');
  const s = await firstSlot(bookableMonth(), 1, 'hall-a');
  const r = await api('request', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(requestBody({ date: s.date, time: s.time, email: 'ai.client@example.test', name: 'Ai Client', msg: 'Hi! Is Saturday free? Write to ai.client@example.test' })) });
  assert.equal(r.status, 200);
  bid = Number(wpEval("$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'fields'=>'ids']);echo $p[0];"));
  cid = Number(wpEval(`echo get_post_meta(${bid},'_bkb_client',true);`));
  browser = await chromium.launch();
  page = await browser.newPage();
  await login(page);
});
after(async () => { await browser?.close(); });

test('without a key there is no assistant on the request', async () => {
  await page.goto(`${WP_URL}/wp-admin/post.php?post=${bid}&action=edit`);
  assert.equal(await page.$('#bkb_ai'), null);
});

test('a key that is not a Claude API key is refused', async () => {
  await page.goto(SETTINGS);
  await page.fill('#bkb-ai-key', 'hello');
  await Promise.all([page.waitForNavigation(), page.click('.bkb-ai-page button.button-primary')]);
  assert.ok(await page.$('.notice-error'));
  assert.equal(option().key ?? '', '');
});

test('the key is kept sealed, the limits are saved and the key check counts tokens only', async () => {
  await page.goto(SETTINGS);
  await page.fill('#bkb-ai-key', 'sk-ant-api03-test-key-1234');
  await page.selectOption('#bkb-ai-model', 'claude-sonnet-5-5');
  await page.fill('#bkb-ai-tokens', '200000');
  await page.fill('#bkb-ai-limit', '5');
  await Promise.all([page.waitForNavigation(), page.click('.bkb-ai-page button.button-primary')]);
  assert.ok(await page.$('.notice-success'));
  const o = option();
  assert.match(o.key, /^sb1:/);
  assert.ok(!JSON.stringify(o).includes('test-key-1234'), 'the key is not stored in clear text');
  assert.equal(o.model, 'claude-sonnet-5-5');
  assert.equal(Number(o.tokens), 200000);
  assert.equal(Number(o.limit), 5);
  assert.match(await page.getAttribute('#bkb-ai-key', 'placeholder'), /1234$/);
  state('');
  await Promise.all([page.waitForNavigation(), page.click('a[href*=bkb_ai_check]')]);
  assert.ok(await page.$('.notice-success'));
  const log = aiLog();
  assert.equal(log.length, 1);
  assert.match(log[0].url, /count_tokens/);
  assert.equal(log[0].headers['x-api-key'], 'sk-ant-api03-test-key-1234');
});

test('a wrong key is reported by the check', async () => {
  state('bad_key');
  await page.goto(SETTINGS);
  await Promise.all([page.waitForNavigation(), page.click('a[href*=bkb_ai_check]')]);
  assert.match(await page.textContent('.notice-error'), /key/i);
  state('');
});

test('a reply draft on the request: contacts are hidden from Claude, tokens are counted first', async () => {
  await page.goto(`${WP_URL}/wp-admin/post.php?post=${bid}&action=edit`);
  assert.ok(await page.$('#bkb_ai'));
  await page.fill('#bkb_ai [data-ai-wish]', 'offer Saturday');
  await page.click('#bkb_ai [data-ai=reply]');
  await page.waitForSelector('#bkb_ai .bkb-ai-draft:not([hidden])');
  assert.match(await page.inputValue('#bkb_ai [data-ai-reply]'), /Mock draft/);
  assert.match(await page.textContent('#bkb_ai [data-ai-translation]'), /Здравствуйте/);
  const log = aiLog();
  assert.equal(log.length, 2, 'count tokens, then the request');
  assert.match(log[0].url, /count_tokens/);
  const body = log[1].body;
  assert.equal(body.model, 'claude-sonnet-5-5');
  assert.ok(!JSON.stringify(body).includes('ai.client@example.test'), 'the e-mail is masked');
  assert.match(JSON.stringify(body), /offer Saturday/);
  assert.ok(body.max_tokens <= 200000 - 1200);
  assert.equal(body.fallbacks, undefined, 'no fallback model under a token limit');
  const o = option();
  assert.equal(Number(o.used), 1200);
  assert.equal(o.journal.length, 1);
  assert.equal(o.journal[0].feature, 'reply');
});

test('the summary on the client card suggests a step that the owner applies with a button', async () => {
  state('');
  await page.goto(`${WP_URL}/wp-admin/edit.php?post_type=bk_booking&page=bkb-clients&client=${cid}`);
  await page.click('.bkb-ai [data-ai=review]');
  await page.waitForFunction(() => /Mock summary/.test(document.querySelector('.bkb-ai-review')?.textContent || ''));
  assert.match(await page.textContent('.bkb-ai-review'), /Mock summary/);
  const before = JSON.parse(wpEval(`echo wp_json_encode(bkb_crm_events(${cid}));`)).filter((e) => e.type === 'task').length;
  await Promise.all([page.waitForNavigation(), page.click('.bkb-ai-review [data-ai-task]')]);
  const tasks = JSON.parse(wpEval(`echo wp_json_encode(bkb_crm_events(${cid}));`)).filter((e) => e.type === 'task');
  assert.equal(tasks.length, before + 1);
  assert.match(tasks[tasks.length - 1].body, /Call the client/);
});

test('a pasted message fills in the new request form, e-mail put back from the mark', async () => {
  state('');
  await page.goto(`${WP_URL}/wp-admin/edit.php?post_type=bk_booking&page=bkb-clients&new=1`);
  await page.fill('.bkb-ai [data-ai-text]', 'Hi, I am Maria, maria@example.test, want a shoot next week at 12');
  await page.click('.bkb-ai [data-ai=read]');
  await page.waitForFunction(() => document.querySelector('.bkb-crm-new input[name=name]')?.value === 'Maria Test');
  assert.equal(await page.inputValue('.bkb-crm-new input[name=email]'), 'maria@example.test');
  assert.equal(await page.inputValue('.bkb-crm-new input[name=time]'), '12:00');
  assert.ok(!JSON.stringify(aiLog()).includes('maria@example.test'));
});

test('the token limit stops the assistant before any call', async () => {
  wpEval("$o=get_option('bkb_ai');$o['used']=199500;update_option('bkb_ai',$o);");
  state('');
  await page.goto(`${WP_URL}/wp-admin/post.php?post=${bid}&action=edit`);
  assert.match(await page.textContent('#bkb_ai'), /monthly limit is reached/);
  assert.equal(await page.$('#bkb_ai [data-ai=reply]'), null);
  const r = await page.evaluate(async () => {
    const box = document.querySelector('#bkb_ai .bkb-ai');
    const f = new FormData();
    f.append('action', 'bkb_ai'); f.append('what', 'reply'); f.append('_ajax_nonce', box.dataset.nonce);
    f.append('booking', box.dataset.booking); f.append('client', box.dataset.client);
    return (await fetch(box.dataset.ajax, { method: 'POST', body: f })).json();
  });
  assert.equal(r.success, false);
  assert.match(JSON.stringify(r.data), /limit/i);
  assert.equal(aiLog().length, 0);
});

test('a busy Claude is shown as a message, the work is not lost', async () => {
  wpEval("$o=get_option('bkb_ai');$o['used']=0;update_option('bkb_ai',$o);");
  state('busy');
  await page.goto(`${WP_URL}/wp-admin/post.php?post=${bid}&action=edit`);
  await page.fill('#bkb_ai [data-ai-wish]', 'keep me');
  await page.click('#bkb_ai [data-ai=reply]');
  await page.waitForFunction(() => /busy|later/i.test(document.querySelector('#bkb_ai .bkb-ai-status')?.textContent || ''));
  assert.equal(await page.inputValue('#bkb_ai [data-ai-wish]'), 'keep me');
  state('');
});
