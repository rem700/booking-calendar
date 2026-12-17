// The connector for the Claude app: discovery, registration, consent, tokens and the MCP tools,
// the way the Claude app goes through them.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { createHash, randomBytes } from 'node:crypto';
import { chromium, seed, api, firstSlot, bookableMonth, requestBody, wpEval, login, WP_URL } from './lib.mjs';

const BASE = WP_URL + '/wp-json/bk-booking/v1';
const MCP = BASE + '/mcp';
// A host that never resolves: the test reads the redirect from the consent page's answer.
const CALLBACK = 'https://claude-callback.invalid/api/mcp/auth_callback';
const verifier = randomBytes(32).toString('base64url');
const challenge = createHash('sha256').update(verifier).digest('base64url');
let browser, page, client, tokens, bid, cid;

const setConnector = (on, writes) => wpEval(`update_option('bkb_mcp',['on'=>${on},'writes'=>${writes}]);`);
const form = (o) => new URLSearchParams(o).toString();
const token = (o) => fetch(BASE + '/oauth/token', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: form(o) });
let rpcId = 0;
async function rpc(method, params = {}, bearer = tokens?.access_token) {
  const res = await fetch(MCP, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream', ...(bearer ? { Authorization: 'Bearer ' + bearer } : {}) },
    body: JSON.stringify({ jsonrpc: '2.0', id: ++rpcId, method, params }),
  });
  return { status: res.status, headers: res.headers, body: res.status === 202 ? null : await res.json() };
}
const call = async (name, args = {}) => (await rpc('tools/call', { name, arguments: args })).body.result;

/** Goes through the consent page and returns the address the browser was sent back to. */
async function consent(button, clientId = client.client_id) {
  const q = new URLSearchParams({ response_type: 'code', client_id: clientId, redirect_uri: CALLBACK, code_challenge: challenge, code_challenge_method: 'S256', state: 'xyz', scope: 'crm offline_access', resource: MCP });
  let done;
  const back = new Promise((resolve) => { done = resolve; });
  // The decision is posted to admin-post.php; its answer is read here and not followed.
  await page.route('**/wp-admin/admin-post.php', async (route) => {
    if (route.request().method() !== 'POST') return route.continue();
    const res = await route.fetch({ maxRedirects: 0 });
    done(res.headers().location);
    await route.fulfill({ status: 200, contentType: 'text/plain', body: 'sent back' });
  });
  await page.goto(BASE + '/oauth/authorize?' + q);
  assert.match(await page.textContent('h1'), /Connect Claude/);
  assert.match(await page.textContent('body'), /claude-callback\.invalid/);
  await page.click(`button[name=${button}]`);
  const url = await back;
  await page.unroute('**/wp-admin/admin-post.php');
  return new URL(url);
}

before(async () => {
  seed();
  wpEval("delete_option('bkb_mcp_oauth');");
  setConnector(1, 0);
  const s = await firstSlot(bookableMonth(), 1, 'hall-a');
  const r = await api('request', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(requestBody({ date: s.date, time: s.time, email: 'mcp.client@example.test', name: 'Mcp Client', msg: 'Is the hall free?' })) });
  assert.equal(r.status, 200);
  bid = Number(wpEval("$p=get_posts(['post_type'=>'bk_booking','numberposts'=>1,'fields'=>'ids']);echo $p[0];"));
  cid = Number(wpEval(`echo get_post_meta(${bid},'_bkb_client',true);`));
  browser = await chromium.launch();
  page = await browser.newPage();
  await login(page);
});
after(async () => { setConnector(0, 0); await browser?.close(); });

test('while the connector is off nothing answers', async () => {
  setConnector(0, 0);
  assert.equal((await rpc('initialize', {}, '')).status, 404);
  assert.equal((await fetch(BASE + '/oauth/resource')).status, 404);
  setConnector(1, 0);
});

test('without a token the MCP server points to its metadata, which points to the authorization server', async () => {
  const r = await rpc('initialize', {}, '');
  assert.equal(r.status, 401);
  const www = r.headers.get('www-authenticate');
  const url = www.match(/resource_metadata="([^"]+)"/)[1];
  const prm = await (await fetch(url)).json();
  assert.equal(prm.resource, MCP);
  const issuer = prm.authorization_servers[0];
  const as = await (await fetch(issuer + '/.well-known/openid-configuration')).json();
  assert.equal(as.issuer, issuer);
  assert.deepEqual(as.code_challenge_methods_supported, ['S256']);
  assert.equal(as.client_id_metadata_document_supported, true);
  const root = new URL(issuer);
  const rfc8414 = await fetch(`${root.origin}/.well-known/oauth-authorization-server${root.pathname}`);
  assert.equal(rfc8414.status, 200, 'RFC 8414 address at the site root');
  assert.equal((await rfc8414.json()).token_endpoint, BASE + '/oauth/token');
});

test('dynamic registration makes a public client', async () => {
  const res = await fetch(BASE + '/oauth/register', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ client_name: 'Claude', redirect_uris: [CALLBACK], token_endpoint_auth_method: 'none', grant_types: ['authorization_code', 'refresh_token'] }) });
  assert.equal(res.status, 201);
  client = await res.json();
  assert.match(client.client_id, /^sb_/);
});

test('a client may come with a metadata document instead of registering', async () => {
  const back = await consent('allow', 'https://client.example.test/oauth/metadata.json');
  assert.ok(back.searchParams.get('code'));
  await page.goto(BASE + '/oauth/authorize?' + new URLSearchParams({ response_type: 'code', client_id: 'https://client.example.test/oauth/metadata.json', redirect_uri: 'https://evil.test/cb', code_challenge: challenge, code_challenge_method: 'S256' }));
  assert.match(await page.textContent('body'), /cannot be accepted/, 'an address outside the document is refused on the site');
});

test('the owner can deny the connection', async () => {
  const back = await consent('deny');
  assert.equal(back.searchParams.get('error'), 'access_denied');
  assert.equal(back.searchParams.get('state'), 'xyz');
});

test('the owner allows it and the code with PKCE gives tokens', async () => {
  const back = await consent('allow');
  assert.equal(back.searchParams.get('state'), 'xyz');
  const code = back.searchParams.get('code');
  assert.ok(code);
  const wrong = await token({ grant_type: 'authorization_code', code, client_id: client.client_id, redirect_uri: CALLBACK, code_verifier: 'x'.repeat(43) });
  assert.equal(wrong.status, 400);
  assert.equal((await wrong.json()).error, 'invalid_grant');
  const back2 = await consent('allow');
  const res = await token({ grant_type: 'authorization_code', code: back2.searchParams.get('code'), client_id: client.client_id, redirect_uri: CALLBACK, code_verifier: verifier, resource: MCP });
  assert.equal(res.status, 200);
  tokens = await res.json();
  assert.equal(tokens.token_type, 'Bearer');
  assert.ok(tokens.refresh_token);
});

test('MCP: initialize, read tools only, and the tools read the CRM', async () => {
  const init = await rpc('initialize', { protocolVersion: '2025-11-25', capabilities: {}, clientInfo: { name: 'test', version: '1' } });
  assert.equal(init.status, 200);
  assert.equal(init.body.result.protocolVersion, '2025-11-25');
  const note = await fetch(MCP, { method: 'POST', headers: { 'Content-Type': 'application/json', Authorization: 'Bearer ' + tokens.access_token }, body: JSON.stringify({ jsonrpc: '2.0', method: 'notifications/initialized' }) });
  assert.equal(note.status, 202, 'a notification is accepted without an answer');
  const names = (await rpc('tools/list')).body.result.tools.map((t) => t.name);
  assert.ok(names.includes('list_requests') && names.includes('get_client'));
  assert.ok(!names.includes('add_task'), 'no changes unless allowed');
  assert.match((await call('studio_info')).content[0].text, /Today:/);
  const list = await call('list_requests', { status: 'pending' });
  assert.equal(list.structuredContent.requests[0].request_id, bid);
  assert.match((await call('get_request', { request_id: bid })).content[0].text, /Is the hall free\?/);
  const found = await call('find_clients', { query: 'Mcp' });
  assert.equal(found.structuredContent.clients[0].client_id, cid);
  assert.ok(Object.keys((await call('free_times', { days: 3 })).structuredContent.days).length === 3);
  const bad = await call('get_client', { client_id: 999999 });
  assert.equal(bad.isError, true);
  const p = (await rpc('prompts/get', { name: 'draft_reply', arguments: { request_id: String(bid) } })).body.result;
  assert.match(p.messages[0].content.text, /Mcp Client/);
});

test('with changes allowed Claude can add a task and set a stage', async () => {
  setConnector(1, 1);
  const names = (await rpc('tools/list')).body.result.tools.map((t) => t.name);
  assert.ok(names.includes('add_task') && names.includes('create_request'));
  assert.equal((await call('add_task', { client_id: cid, text: 'Call back', due: '2030-01-02' })).isError, false);
  assert.equal((await call('set_stage', { client_id: cid, stage: 'replied' })).isError, false);
  const ev = JSON.parse(wpEval(`echo wp_json_encode(bkb_crm_events(${cid}));`));
  assert.ok(ev.some((e) => e.type === 'task' && /Call back \(via Claude\)/.test(e.body)));
  assert.equal(wpEval(`echo bkb_crm_client(${cid})['stage'];`), 'replied');
  const made = await call('create_request', { name: 'Phone Person', phone: '+36 30 111 2222', message: 'Called about Saturday' });
  assert.equal(made.isError, false);
  assert.ok(made.structuredContent.client_id > 0);
  setConnector(1, 0);
});

test('refresh gives new tokens; removing the connection on the settings page stops them', async () => {
  const res = await token({ grant_type: 'refresh_token', refresh_token: tokens.refresh_token, client_id: client.client_id });
  assert.equal(res.status, 200);
  const fresh = await res.json();
  assert.notEqual(fresh.refresh_token, tokens.refresh_token);
  const again = await token({ grant_type: 'refresh_token', refresh_token: tokens.refresh_token });
  assert.equal((await again.json()).error, 'invalid_grant', 'an old refresh token works once');
  tokens = fresh;
  assert.equal((await rpc('ping')).status, 200);
  await page.goto(WP_URL + '/wp-admin/edit.php?post_type=bk_booking&page=bkb-ai');
  assert.match(await page.textContent('#bkb-mcp ~ table, h3 + table'), /Claude/);
  await Promise.all([page.waitForNavigation(), page.click('form:has(input[value=bkb_mcp_revoke]) button')]);
  assert.match(await page.textContent('.notice-success'), /removed/);
  assert.equal((await rpc('ping')).status, 401);
});
