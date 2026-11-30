// The client card and requests added by hand: every form of the CRM screens.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { chromium, seed, bookableMonth, firstSlot, wpEval, login, WP_URL } from './lib.mjs';

let browser, page, cid, bid;

const CLIENTS = 'SELECT {cols} FROM {$wpdb->prefix}bkb_clients WHERE {where}';
const one = (cols, where) => wpEval(`global $wpdb;echo $wpdb->get_var("${CLIENTS.replace('{cols}', cols).replace('{where}', where)}");`).trim();
const events = (id) => JSON.parse(wpEval(`echo wp_json_encode(bkb_crm_events(${id}));`));
const card = (id, q = '') => `${WP_URL}/wp-admin/edit.php?post_type=bk_booking&page=bkb-clients&client=${id}${q}`;

before(async () => {
  seed();
  browser = await chromium.launch();
  page = await browser.newPage();
  await login(page);
});
after(async () => { await browser?.close(); });

test('a request by hand needs a name and a contact', async () => {
  await page.goto(`${WP_URL}/wp-admin/edit.php?post_type=bk_booking&page=bkb-clients&new=1`);
  await page.fill('input[name=name]', 'Nobody');
  await Promise.all([page.waitForNavigation(), page.click('.bkb-crm-new button.button-primary')]);
  assert.match(page.url(), /bkb_err=contact/);
  assert.match(await page.textContent('.notice-error'), /at least one contact/);
});

test('a request by hand with a date makes a client, a request that holds the time, the history and a task', async () => {
  const s = await firstSlot(bookableMonth(), 1, 'hall-a');
  await page.goto(`${WP_URL}/wp-admin/edit.php?post_type=bk_booking&page=bkb-clients&new=1`);
  await page.fill('input[name=name]', 'Iris Hand');
  await page.fill('input[name=instagram]', 'https://instagram.com/iris.hand/');
  await page.selectOption('select[name=source]', 'Instagram');
  if (await page.$('select[name=location]')) await page.selectOption('select[name=location]', 'hall-a');
  await page.fill('input[name=date]', s.date);
  await page.fill('input[name=time]', s.time);
  await page.fill('textarea[name=msg]', 'Wrote in Direct');
  await page.fill('input[name=task]', 'Send the price list');
  await page.fill('input[name=task_due]', s.date);
  await Promise.all([page.waitForNavigation(), page.click('.bkb-crm-new button.button-primary')]);
  assert.match(page.url(), /bkb_msg=added/);
  assert.match(await page.textContent('.notice-success'), /Added to the history/);
  cid = Number(one('id', "instagram='iris.hand'"));
  assert.ok(cid > 0, 'the client is made');
  assert.equal(one('source', `id=${cid}`), 'Instagram');
  bid = Number(wpEval(`$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'fields'=>'ids','meta_key'=>'_bkb_client','meta_value'=>'${cid}']);echo $p[0]??0;`));
  assert.ok(bid > 0, 'the request is in the list of requests');
  assert.equal(wpEval(`echo get_post_meta(${bid},'_bkb_manual',true);`), 'Instagram');
  assert.equal(wpEval(`echo get_post_meta(${bid},'_bkb_status',true);`), 'pending');
  const ev = events(cid);
  const req = ev.find((e) => e.type === 'request');
  assert.ok(req, 'a request in the history');
  assert.equal(Number(req.booking_id), bid);
  assert.match(req.body, /Wrote in Direct/);
  const task = ev.find((e) => e.type === 'task');
  assert.equal(task.body, 'Send the price list');
  assert.ok(task.due, 'the task has a due date');
});

test('the card saves the fields and the reason a client was lost', async () => {
  await page.goto(card(cid));
  await page.fill('input[name=name]', 'Iris Saved');
  await page.fill('input[name=phone]', '+36 30 123');
  await page.selectOption('select[name=stage]', 'lost');
  await page.fill('input[name=lost_reason]', 'Too expensive');
  await page.fill('textarea[name=notes]', 'Likes daylight');
  await Promise.all([page.waitForNavigation(), page.click('form:has(input[value=bkb_crm_save]) button.button-primary')]);
  assert.match(page.url(), /bkb_msg=saved/);
  assert.equal(one('name', `id=${cid}`), 'Iris Saved');
  assert.equal(one('phone', `id=${cid}`), '+36 30 123');
  assert.equal(one('stage', `id=${cid}`), 'lost');
  assert.equal(one('lost_reason', `id=${cid}`), 'Too expensive');
  assert.equal(one('notes', `id=${cid}`), 'Likes daylight');
});

test('a note and a task go to the history, and a task can be marked as done', async () => {
  await page.goto(card(cid));
  await page.fill('.bkb-crm-add textarea[name=body]', 'Called, no answer');
  await Promise.all([page.waitForNavigation(), page.click('.bkb-crm-add button')]);
  assert.match(page.url(), /bkb_msg=added/);
  await page.fill('.bkb-crm-add textarea[name=body]', 'Call again on Thursday');
  await page.selectOption('.bkb-crm-add select[name=type]', 'task');
  await Promise.all([page.waitForNavigation(), page.click('.bkb-crm-add button')]);
  const ev = events(cid);
  assert.ok(ev.find((e) => e.type === 'note' && e.body === 'Called, no answer'));
  const task = ev.find((e) => e.type === 'task' && e.body === 'Call again on Thursday');
  assert.ok(task);
  assert.equal(Number(task.done), 0);
  await page.goto(card(cid));
  const done = page.locator(`a[href*="action=bkb_crm_task_done"][href*="event=${task.id}"]`);
  await Promise.all([page.waitForNavigation(), done.click()]);
  assert.match(page.url(), new RegExp(`client=${cid}.*bkb_msg=done|bkb_msg=done.*client=${cid}`));
  assert.equal(Number(events(cid).find((e) => Number(e.id) === Number(task.id)).done), 1);
});

test('a task done from the list goes back to the list', async () => {
  const id = Number(wpEval(`echo bkb_crm_add_event(${cid},'task','From the list');`));
  await page.goto(`${WP_URL}/wp-admin/edit.php?post_type=bk_booking&page=bkb-clients`);
  const done = page.locator(`.bkb-crm-tasks a[href*="event=${id}"]`);
  await Promise.all([page.waitForNavigation(), done.click()]);
  assert.match(page.url(), /page=bkb-clients&bkb_msg=done$|page=bkb-clients&bkb_msg=done&/);
  assert.doesNotMatch(page.url(), /client=/);
});

test('the request shows its client', async () => {
  await page.goto(`${WP_URL}/wp-admin/edit.php?post_type=bk_booking`);
  assert.match(await page.textContent(`#post-${bid} .column-bkb_client`), /card/);
  await page.goto(`${WP_URL}/wp-admin/post.php?post=${bid}&action=edit`);
  assert.match(await page.textContent('#bkb_client'), /Iris Saved/);
});

test('a form without its nonce is refused', async () => {
  const r = await page.request.post(`${WP_URL}/wp-admin/admin-post.php`, { form: { action: 'bkb_crm_save', client: String(cid), name: 'Hacked' } });
  assert.equal(r.status(), 403);
  assert.equal(one('name', `id=${cid}`), 'Iris Saved');
});

test('a card that does not exist says so', async () => {
  await page.goto(card(999999));
  assert.match(await page.textContent('#wpbody-content h1'), /Client not found/);
});

test('removing a client removes the history and the link, the request stays', async () => {
  await page.goto(card(cid));
  page.once('dialog', (d) => d.accept());
  await Promise.all([page.waitForNavigation(), page.click('a.bkb-del')]);
  assert.match(page.url(), /bkb_msg=deleted/);
  assert.equal(one('COUNT(*)', `id=${cid}`), '0');
  assert.equal(events(cid).length, 0);
  assert.equal(wpEval(`echo get_post_status(${bid});`), 'publish');
  assert.equal(wpEval(`echo get_post_meta(${bid},'_bkb_client',true);`), '');
});
