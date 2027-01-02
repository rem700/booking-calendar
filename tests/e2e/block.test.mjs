// The "Booking form" block: chosen in the WordPress editor, shown on the page like the shortcode.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { chromium, seed, login, wpEval, WP_URL } from './lib.mjs';

let browser, page;

before(async () => {
  seed();
  wpEval(`$c=get_option('bkb_config');$c['forms']=[['id'=>'props','name'=>'Props rental']];update_option('bkb_config',bkb_sanitize_config($c));`);
  browser = await chromium.launch();
  page = await browser.newPage();
  await login(page);
});
after(async () => { await browser?.close(); });

test('the block is added in the editor, and the page shows the chosen form', async () => {
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));
  await page.goto(WP_URL + '/wp-admin/post-new.php?post_type=page');
  await page.waitForFunction(() => window.wp?.blocks?.getBlockType('shootbook/form') && window.wp.data.select('core/editor').getCurrentPostId());
  await page.evaluate(() => {
    const { dispatch } = window.wp.data;
    dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false);
    dispatch('core/preferences').set('core', 'enableChoosePatternModal', false);
    dispatch('core/editor').editPost({ title: 'Block page', status: 'publish' });
    dispatch('core/block-editor').insertBlocks(window.wp.blocks.createBlock('shootbook/form'));
  });
  // The editor draws the page in a frame, but not in every version of WordPress.
  const selector = '[data-type="shootbook/form"] select';
  await page.waitForFunction((s) => [document, ...[...document.querySelectorAll('iframe')].map((f) => f.contentDocument)].some((d) => d?.querySelector(s)), selector);
  const frame = (await page.locator('iframe[name="editor-canvas"]').count()) ? page.frameLocator('iframe[name="editor-canvas"]') : page;
  const [form, lang] = [frame.locator(selector).nth(0), frame.locator(selector).nth(1)];
  assert.deepEqual(await form.locator('option').allTextContents(), ['Main', 'Props rental']);
  await form.selectOption('props');
  await lang.selectOption('ru');
  const url = await page.evaluate(async () => {
    await window.wp.data.dispatch('core/editor').savePost();
    return window.wp.data.select('core/editor').getPermalink();
  });
  assert.deepEqual(errors, []);

  await page.goto(url);
  await page.waitForSelector('.wp-block-shootbook-form .bkb-form');
  assert.equal(await page.getAttribute('.bkb', 'data-form'), 'props');
  assert.equal(await page.getAttribute('.bkb', 'data-lang'), 'ru');
});

test('a block without settings shows the main form in the language of the page', () => {
  const html = wpEval(`echo do_blocks('<!-- wp:shootbook/form /-->');`);
  assert.match(html, /^<div class="wp-block-shootbook-form">/);
  assert.match(html, /data-lang="en" data-form="main"/);
});

test('the block has a Russian name in a Russian admin', () => {
  const name = wpEval(`switch_to_locale('ru_RU');unload_textdomain('shootbook');load_textdomain('shootbook',BKB_DIR.'languages/shootbook-ru_RU.mo');unregister_block_type('shootbook/form');bkb_service_of(Shootbook\\WordPress\\Form\\FormBlock::class)->register();echo WP_Block_Type_Registry::get_instance()->get_registered('shootbook/form')->title;`);
  assert.equal(name, 'Форма записи');
});
