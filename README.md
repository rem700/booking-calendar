# Shootbook

Formerly Booking Calendar.

A WordPress plugin for booking requests with a live calendar. Visitors pick a service, a place and a free start time, leave their contacts and send a request. You confirm or decline it in WP admin, and the client gets an email in their language.

Free times are worked out from your working hours, the time you need to prepare, the requests already received and any number of Google Calendar (iCal) feeds.

## Features

- Any services, locations and options, all set in **Requests → Settings**, no code needed
- Working hours per weekday, with separate hours for each location
- Locations booked separately if you like, so two halls can take the same hour; each location can take several bookings at once
- Session lengths, preparation time, start time step, how many days ahead and how soon a booking can start
- Busy times from one or more iCal feeds (Google Calendar, Outlook, Apple)
- Form fields you can switch on or off, a field for extra details, a session language choice
- Texts in English, German, Hungarian, Russian and Ukrainian, each one editable
- Colours and fonts to match your theme
- Works with Polylang and WPML: the form and the emails follow the page language
- Emails: receipt to the client, confirmation, decline, reminder the day before, notice to you (to one or several addresses)
- Google Calendar sync: confirmed bookings go to your calendar by themselves, move with a new time and disappear when declined or deleted; the calendar's events are busy time on the site at once
- A private calendar address with the confirmed bookings for Apple Calendar, Outlook or a phone, and a calendar file in the client's confirmation e-mail
- "Add to Google Calendar" link for the client
- Old requests are removed after the number of days you choose
- Settings export and import as JSON, so the same setup moves to another site in one step
- Prices: a price per hour for each service and extra prices for options, shown in the form and saved with the request. A site script can still set its own price (see below)
- Packages: a set number of hours at their own price (for example 5 or 10 hours), offered in the form next to the durations and limited to the locations you choose. The client books all the hours in one go; options are added to the package price
- The form on a site made in Framer, Webflow, Tilda or Wix, with a code to paste (see below)

## Clients (CRM)

**Requests → Clients** keeps one card per client, made automatically from the requests:

- stages: new request, replied, confirmed, prepaid, done, photos delivered, review asked, lost (with a reason)
- history: every request, answers, stage changes, your notes, messages and tasks with due dates
- source: where the visitor first came from (UTM tags or the referring site: Instagram, Google…)
- requests from Instagram, phone or in person: **Clients → Add a request from Instagram or by hand** (Instagram handle, contacts, date; can hold the time in the calendar)
- **Requests → Report**: requests and confirmations by source, clients by stage, why requests are lost
- a morning e-mail summary: new requests, requests waiting for an answer, sessions today and tomorrow, tasks, clients to follow up
- the same summary as JSON at `GET /wp-json/bk-booking/v1/crm/digest` (admin login or an application password)

The history is kept in its own tables, so it stays after old requests are removed.

## Instagram Direct

Requests → Instagram connects a professional Instagram account (Business or Creator) through the Instagram API with Instagram Login. You make an app on developers.facebook.com, paste its Instagram app secret and an access token, and give Meta the webhook address and verify token shown on the page.

- A person who writes for the first time becomes a client with the source Instagram. If a client with the same @name is already in the list, the message goes to that card.
- Every message, in both directions, goes to the client's history. Answers written in the Instagram app are saved too.
- New messages come by webhook (`POST /wp-json/bk-booking/v1/instagram`, signed with the app secret). Every hour the site also reads recent conversations, so nothing is lost while the site was down.
- You can answer from the client card or send a ready-made reply to Direct within 24 hours after the client's last message, as Instagram allows.
- The token is renewed automatically. It and the app secret are kept in the `bkb_instagram` option and never go into the settings export.

## Ready-made replies

Under every request and in each client card there are message templates (time is free, booking confirmed, time taken, ask for details, follow-up, thanks and review) already filled with the date, service, place and price. They are shown in the client's language with the admin's language underneath as a translation; one click copies the text, opens the Instagram chat, or sends it by e-mail from the site (the e-mail is saved in the client's history). The sender address is set in **Settings → General → Sender address**. Edit or add templates in **Settings → Reply templates**. A line whose placeholder has no value is left out.

## AI assistant

Requests → AI assistant connects Claude by Anthropic with the studio's own API key from Claude Console (platform.claude.com → API keys). Each studio pays Anthropic for its own use. A Claude Pro or Max subscription cannot be used inside a site: Anthropic does not allow third-party products to sign in with it.

- **Draft reply** under a request and in a client card: in the client's language, with a translation into the admin's language, following the owner's wish ("offer Saturday at 14:00"). Copy it, open the Instagram chat or send it by e-mail from the site.
- **Request from a message** on the new request page: paste a message or a chat, and the form is filled in (name, contacts, service, location, date, time, hours, a task).
- **Summary and next step** in a client card: what happened, who is waiting for whom, the next step, and a stage or a task that the owner applies with a button.

The assistant never sends, deletes or changes anything by itself. The key is kept in the `bkb_ai` option encrypted with the site's salts (libsodium), or set as the `SHOOTBOOK_ANTHROPIC_KEY` constant in wp-config.php. Limits per calendar month:

- **Token limit** (hard): before each call the site counts the tokens with the free token counting endpoint and sets `max_tokens` to what is left, so the month cannot go over it. Under a token limit the call goes without a fallback model.
- **Cost limit**: an estimate at list prices from the token usage of each answer. For a limit kept by Anthropic itself, give the key its own workspace in Claude Console and set a spend limit there.
- At 80% of either limit the notification address gets one e-mail.

E-mail addresses and phone numbers are replaced with marks like `[EMAIL_1]` before sending and put back into the answer (on by default). The page keeps a journal of the last 100 calls with tokens, cost and result. Calls go straight from PHP to the Messages API (`POST https://api.anthropic.com/v1/messages`) through `Shootbook\Core\Http\HttpClient`, with structured outputs, so the plugin needs no extra libraries.

### Connector for the Claude app

The same page can turn the site into a remote MCP server, so the owner adds it under **Customize → Connectors → Add custom connector** in the Claude app (claude.ai, desktop, phone, also Claude Code) and works with requests and clients there on their own Claude plan, with no API key. The site needs https and pretty permalinks.

- **MCP server**: `POST /wp-json/bk-booking/v1/mcp`, Streamable HTTP with JSON answers and no sessions (protocol versions 2025-11-25, 2025-06-18, 2025-03-26).
- **Tools that read**: `studio_info`, `list_requests`, `get_request`, `find_clients`, `get_client`, `free_times`, `open_tasks`. **Tools that change** (only with "Changes" ticked): `add_note`, `add_task`, `set_stage`, `create_request`; what they add is marked "via Claude". Nothing sends a message, deletes, or touches prices and settings. **Prompts**: `draft_reply`, `client_review`, `request_from_message`.
- **OAuth 2.1** on the site itself: protected resource metadata at `/wp-json/bk-booking/v1/oauth/resource` (linked from the `401` answer), authorization server metadata at `/.well-known/oauth-authorization-server/wp-json/bk-booking/v1/oauth` and `/wp-json/bk-booking/v1/oauth/.well-known/openid-configuration`, authorization code with PKCE S256, public clients only, Client ID Metadata Documents and Dynamic Client Registration, refresh tokens that change on every use. Access tokens live an hour, refresh tokens 60 days.
- The owner allows a connection on a consent page in the admin (sign-in and the `manage_options` right needed). Connections are listed on the page and can be removed. Codes and tokens are stored only as SHA-256 hashes in the `bkb_mcp_oauth` option.
- Apache with CGI/FastCGI sometimes drops the `Authorization` header; the plugin also reads `REDIRECT_HTTP_AUTHORIZATION`, which WordPress's own `.htaccess` sets.

## Installation

1. Download this repository as a ZIP and install it in **Plugins → Add New → Upload Plugin**, or put the folder in `wp-content/plugins/`.
2. Activate **Shootbook**.
3. Open **Requests → Settings** and fill in the tabs: General, Schedule, Services, Packages, Locations, Options, Form fields, Texts, Reply templates, Appearance.
4. Put the shortcode on a page:

```
[booking_calendar]
```

`[bk_booking]` works as well. To show the form in a fixed language: `[booking_calendar lang="de"]`.

The admin follows the language in your WordPress profile. English and Russian are included, the translation files are in `languages/`.

## Prefilling the form

The form reads its starting choice from the page address:

```
/book/?service=Standard&location=studio&hours=2&video=1
```

`service`, `location`, `hours`, `pack` (a package id) and any option id. Another plugin or theme can set `window.BKB_PREFILL` to the same kind of query string before the form loads.

## The form on Framer, Webflow, Tilda or Wix

**Requests → Site widget** gives a short code for a site that is not on WordPress:

```html
<div data-shootbook="https://studio.example/?bkb_embed=1" data-lang="ru"></div>
<script src="https://studio.example/wp-content/plugins/bk-booking/assets/embed.js" async></script>
```

`embed.js` puts the form page of this site (`/?bkb_embed=1`, the form without the theme) into an iframe and makes the frame as tall as the form. The form talks only to this site, so requests, e-mails and clients work as on a WordPress page, and no CORS is needed. The spam traps of the form work the same way.

- Language: `data-lang`, otherwise the language of the page.
- Colours: `data-theme="inherit"` takes the text colour, background and font of the place where the code is pasted; or `data-ink`, `data-paper`, `data-accent`; otherwise the colours from the settings. Fonts: `data-font`, `data-head-font`, and `data-google-font="1"` to load them from Google Fonts.
- `data-mode="button"` with `data-label` shows a button that opens the form over the page.
- `data-service`, `data-location`, `data-hours`, `data-pack` preselect choices, as in the page address.
- The page address and the visit source (UTM tags, the site the visitor came from) go with the request, so the client card shows where the client came from.
- The block gets the event `shootbook:submitted` when a request is sent.

The same page keeps the list of sites that may show the form: the form page sends `Content-Security-Policy: frame-ancestors` with them. On these sites the link to book again in the client's e-mails leads to the page with the form; for any other address the site's own address is used. An empty list lets any site show the form.

## Google Calendar

**Requests → Google Calendar** connects a Google account through the Google Calendar API. Each site uses its own OAuth client from Google Cloud: the page lists the steps and the redirect address to give Google (`/wp-admin/admin-post.php`). Publish the app in Google Auth Platform → Audience, otherwise Google ends the access after 7 days.

- A confirmed booking becomes an event in the chosen calendar. A new time (the request page has **Change the time**) moves the event; declining, deleting or moving the request to the bin removes it. With a tick, requests waiting for an answer go there too, with "?" before the title.
- The other events of that calendar are busy time on the site, read from Google with a two-minute cache, so the calendar's iCal address is no longer needed. The site's own events are left out, so with separate locations a booking in one hall does not block the others. The same is done for the site's events that come back through any iCal address.
- If Google cannot be reached, the change is kept and sent again every hour; the request page and the Google page show what waits.
- The keys are kept in the `bkb_gcal` option and never go into the settings export. Events made by the site carry `extendedProperties.private.shootbook` with the request ID.

The same page shows a private calendar address (`GET /wp-json/bk-booking/v1/feed?key=…`) with the confirmed bookings for any calendar app, and a button to make a new one. The client's confirmation e-mail has a `booking.ics` file; if a confirmed booking is declined later, the e-mail has a file that cancels it.

## Extending

### PHP

| Hook | Type | What it does |
|---|---|---|
| `bkb_front_config` | filter | Change the settings sent to the form. Args: `$config, $lang` |
| `bkb_busy` | filter | Add or remove busy intervals. Args: `$busy, $from, $to` |
| `bkb_price` | filter | Change the price worked out from the settings, or return `null` for no price. Args: `$amount, $service, $hours, $opts, $pack` (`$pack` is the package id or empty) |
| `bkb_request_data` | filter | Change a request before it is saved. Args: `$data, $params` |
| `bkb_summary_lines` | filter | Change the summary lines used in emails and admin. Args: `$lines, $booking, $lang, $with_contact` |
| `bkb_request_saved` | action | Runs after a request is saved. Args: `$id, $booking` |
| `bkb_status_changed` | action | Runs when you confirm or decline. Args: `$id, $status` |
| `bkb_booking_moved` | action | Runs when a request gets another time. Args: `$id, $old_booking, $note` |
| `bkb_gcal_event` | filter | Change the Google Calendar event before it is sent. Args: `$event, $booking` |
| `bkb_client_ics` | filter | Return `false` to send the client's e-mail without a calendar file. Args: `$send, $booking, $type` |
| `bkb_enqueue` | action | Runs when the form assets load. Use it to add your own script. Args: `$lang` |
| `bkb_ai_studio` | filter | Change the text about the studio that the AI assistant gets (services, prices, hours, locations). Args: `$text` |
| `bkb_service_providers` | filter | The modules (`Shootbook\Core\ServiceProvider`) the plugin starts. A module added at the end can replace a service, for example `Shootbook\Core\Mail\Mailer` to send the e-mails another way, or `Shootbook\Core\Http\HttpClient` for the requests to Google, Instagram and calendar links, `Shootbook\Core\Tasks\TaskScheduler` for the scheduled tasks, or `Shootbook\Core\Api\Routes` for the API addresses. Args: `$providers` |

### JavaScript

The form exposes `window.bkb`:

```js
bkb.state            // current choice: service, location, hours, pack (package id or ''), opts, date, time…
bkb.config           // settings for this page
bkb.setPrice(fn)     // fn(state) returns the price text, or '' to hide the price block
bkb.refresh()        // redraw after you change state
```

Events on `document`: `bkb:change` and `bkb:submitted`, with `detail.state`.

Example of a simple price:

```js
document.addEventListener('DOMContentLoaded', function () {
  if (!window.bkb) return;
  bkb.setPrice(function (s) {
    var perHour = { 'Standard': 50, 'Premium': 80 }[s.service];
    return perHour ? '€' + perHour * s.hours : '';
  });
});
```

### REST API

- `GET /wp-json/bk-booking/v1/slots?month=2026-12&h=2&loc=studio`: free start times for a month; add `&pack=<id>` for a package
- `POST /wp-json/bk-booking/v1/request`: send a request (used by the form)
- `GET /wp-json/bk-booking/v1/feed?key=…`: the confirmed bookings as iCal (the key is on the Google Calendar page)

## Requirements

WordPress 6.0 or newer, PHP 8.1 or newer.

## Development

The code from 3.0 on lives in `src/` under the `Shootbook` namespace (PSR-4). The older code in `includes/` moves there step by step; its `bkb_*` functions and hooks stay as they are.

- `bk-booking.php` loads `src/autoload.php` and starts `Shootbook\Plugin`. The plugin needs no Composer on the site.
- `Shootbook\Core\Container` keeps the services; each module is a `ServiceProvider` that adds its services in `register()` and its WordPress hooks in `boot()`.

Tools for development come from Composer:

```sh
composer install
composer lint      # WordPress Coding Standards and PHP 8.1 compatibility (phpcs.xml.dist)
composer analyse   # PHPStan level 8; phpstan-baseline.neon lists what the code in includes/ has today
composer test      # unit tests in tests/unit, no WordPress needed
```

The scripts are TypeScript in `js/` and are built with `@wordpress/scripts` into `assets/` under the same file names, so the translations in `languages/` and the widget address on other sites stay the same. The built files are in the repository and in the plugin ZIP, so a site needs no Node.js. After a change in `js/`:

```sh
npm ci
npm run build        # js/ into assets/*.js and assets/*.asset.php (the WordPress scripts each file needs)
npm run check-types  # TypeScript
npm run lint         # WordPress rules for JavaScript
npm test             # tests of the scripts in tests/js (Vitest)
```

Browser tests: see [tests/README.md](tests/README.md). GitHub Actions runs all of them on every pull request and checks that `assets/` matches `js/`.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
