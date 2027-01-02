=== Shootbook ===
Contributors: rem700
Tags: booking, appointments, calendar, photo studio, crm
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 2.13.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Booking requests with a live calendar and a simple client list, made for photo studios, photographers and hourly rentals.

== Description ==

Visitors pick a service, a location and a free start time, leave their contacts and send a request. You confirm or decline it in WP admin, and the client gets an e-mail in their language.

Free times are worked out from your opening hours, the time you need to prepare, the requests already received and any number of iCal feeds, such as Google Calendar.

= Booking form =

* Any services, locations and options, set in Requests → Settings, no code needed
* Opening hours per weekday, with separate hours for each location
* Several halls booked at the same time, each with its own capacity
* Session lengths, preparation time, start time step, how many days ahead and how soon a booking can start
* Busy times from one or more iCal feeds (Google Calendar, Outlook, Apple)
* Form fields you can switch on, off and reorder, own fields of 12 kinds, fields only for some services or locations
* The order of the steps, buttons, cards with pictures or drop-down lists, a page to open after sending
* Form texts in English, German, Hungarian, Russian and Ukrainian, each one editable
* Prices per hour for services and extra prices for options
* Light and dark looks with your own colours, fonts and sizes, and an editor for your own CSS with ready examples
* A guide to the form in the admin: Requests → Form guide
* Works with Polylang and WPML: the form and the e-mails follow the page language
* E-mails: receipt to the client, confirmation, decline, reminder the day before, notice to you
* Google Calendar sync: confirmed bookings go to your calendar, move with a new time and disappear when declined; the calendar's events are busy time on the site at once
* A private calendar address with the confirmed bookings for Apple Calendar, Outlook or a phone
* A calendar file in the client's confirmation e-mail, and "Add to Google Calendar" link
* Old requests are removed after the number of days you choose
* Settings export and import as JSON

= Clients =

Requests → Clients keeps one card per client, made from the requests:

* stages from a new request to a delivered shoot and a review, or lost with a reason
* history: every request, reply, stage change, note, message and task with a due date
* source: where the visitor first came from (UTM tags or the referring site)
* requests that came by Instagram, phone or in person can be added by hand
* a report of requests and confirmations by source, clients by stage and reasons for lost requests
* a morning e-mail with new requests, requests waiting for a reply, today's and tomorrow's sessions and tasks
* Instagram Direct: a person who writes to your Instagram becomes a client, every message goes to the history, and you can answer from the card

= Reply templates =

Under every request and in each client card there are message templates already filled with the date, service, location and price. They are shown in the client's language with a translation into yours. One click copies the text, opens the Instagram chat or sends it by e-mail from the site.

= AI assistant =

Requests → AI assistant connects Claude by Anthropic with the studio's own API key from Claude Console. The studio pays Anthropic for what it uses. The assistant:

* writes a draft reply to a request or a client in the client's language, with a translation
* fills in a new request from a pasted message or chat
* sums up a client's history, says who is waiting for whom and suggests the next step; a stage or a task is applied only when the owner presses the button

The same page can also turn on a connector for the Claude app: the owner adds the site under Customize → Connectors in claude.ai, the desktop or the phone app, allows it on the site, and then works with requests and clients in Claude on their own Claude plan, without an API key. Claude reads requests, clients, tasks, free times and prices there, and, only if the owner allows changes, adds notes, tasks and requests and changes stages.

The assistant never sends anything by itself. The key is kept encrypted, or can be set in wp-config.php as `SHOOTBOOK_ANTHROPIC_KEY`. A hard monthly token limit and a monthly cost limit stop it before it goes over. E-mail addresses and phone numbers can be kept from Claude. The page keeps a journal of every call with tokens and cost.

= For developers =

The plugin has PHP filters and actions, a small JavaScript API for showing a price in the form, and a REST API for free times. See the README on GitHub: https://github.com/rem700/booking-calendar

== Installation ==

1. Install the plugin from Plugins → Add New, or upload the folder to `wp-content/plugins/`.
2. Activate it.
3. Open Requests → Settings and fill in the tabs.
4. Add the "Booking form" block to a page, or put the shortcode `[booking_calendar]` on it. To show the form in a fixed language, use `[booking_calendar lang="de"]`. To show another form from Settings → Forms, use its code: `[booking_calendar form="props"]`.

== Frequently Asked Questions ==

= What language is the admin in? =

The admin follows the language in your WordPress profile. English and Russian are included.

= Can it show a price? =

Yes. Set a price per hour for a service and extra prices for options in the settings. The form shows the price, and the same price is worked out again on the server and saved with the request. For other rules, a few lines of JavaScript can set the price instead. The README on GitHub has an example.

= Can two halls be booked at the same time? =

Yes. Turn on "Locations are booked separately" on the Locations tab. Then a request takes up time only in its own location, and each location can take several bookings at once if you set that.

== External services ==

The plugin connects to outside services only in these cases.

* iCal feeds. If you add iCal addresses in Settings → General, the site downloads those feeds to find busy times. Only a plain request for the feed is sent, without any visitor data. The feed belongs to the calendar service you use, for example Google Calendar: https://policies.google.com/terms and https://policies.google.com/privacy
* Google Calendar API. Only if you connect a Google account in Requests → Google Calendar. The site then sends the confirmed bookings (and, if you tick it, the requests waiting for an answer) to the chosen calendar: the time, the service, the location, the client's name, contacts and message, and a link to the request. It also reads the times of the calendar's events to find busy time. The keys stay on your site. Service by Google: https://policies.google.com/terms and https://policies.google.com/privacy
* Google Calendar links. Request pages and e-mails contain an "Add to Google Calendar" link. Nothing is sent until someone opens it.
* Instagram API. Only if you connect your Instagram account in Requests → Instagram. Instagram then sends new Direct messages to your site, and the site asks Instagram every hour for recent conversations and for the name of a person who wrote. When you answer from a client card, the text goes to Instagram. The access token and app secret stay on your site. Service by Meta: https://developers.facebook.com/terms/ and https://privacycenter.instagram.com/policy
* Claude API by Anthropic. Only if you add an API key in Requests → AI assistant, and only when the owner presses a button of the assistant. The site then sends to Anthropic the text needed for that task: the studio's services, prices, hours and free times, the request or the client's history and messages, and the owner's wish for the reply. With the "Do not send e-mail addresses and phone numbers" setting on (the default), those are replaced with marks before sending. The key check sends only the word "Hello" to count tokens. Service by Anthropic: https://www.anthropic.com/legal/commercial-terms and https://www.anthropic.com/legal/privacy
* Claude app connector. Only if you turn it on in Requests → AI assistant and allow a connection. Then the Claude app of the person who connected (claude.ai, Claude Desktop, Claude mobile or Claude Code) calls the site and gets the requests, clients with their history and messages, tasks, free times, services and prices that Claude asks for in that person's chats. That data goes to Anthropic under that person's own Claude account. The site may also read the public client description of the app from the address the app gives as its id. Service by Anthropic: https://www.anthropic.com/legal/consumer-terms, https://www.anthropic.com/legal/commercial-terms and https://www.anthropic.com/legal/privacy
* Instagram links. A client card can contain a link to the client's Instagram profile or chat. Nothing is sent until you open it.

== Changelog ==

= 2.13.0 =

* A "Booking form" block for the WordPress editor: pick the form and the language from a list. The shortcode works as before.
* Checked on WordPress 7.2 and PHP 8.5.
* For developers: the code behind the `bkb_*` functions is now in classes in `src/`. The functions, the hooks and the saved settings are the same.

= 2.12.0 =

* A neutral look for the form, light, dark or as on the visitor's device. Every colour, the text size, width, spacing, frame, kind of fields and corners can be changed. New sites start with it. Forms made before keep the classic look until you choose another one.
* A "No styling" theme for a look made from scratch with own CSS.
* Settings → Form structure: the order of the steps and choices, buttons, cards with a picture and a description or drop-down lists, the summary at the bottom or at the side, the price shown or hidden, a page to open after sending.
* Settings → Form fields: one list with all the fields in their order. Label, help and width for every field. New kinds of own fields: one of several, several ticks, phone, link, date, time and text between the fields. An own field can be shown only for some services or locations.
* Each added form can have its own texts.
* Settings → Own CSS: an editor with highlighting, ready examples, and a click on an element in the preview to get its selector.
* The preview shows the form at the width of a phone and the message after sending.
* Requests → Form guide: how to set the form up, all classes and variables, examples to copy. In English and Russian.
* For developers: the `bkb_style` filter, and `bkb_front_config` also gets the code of the form.

= 2.11.0 =

* AI assistant with the studio's own Claude API key: Requests → AI assistant. Draft replies under a request and in a client card, a new request filled in from a pasted message, a summary of a client with the next step.
* A stage or a task suggested by the assistant is applied only with the owner's button. The assistant never sends anything by itself.
* A hard monthly token limit: before each call the site counts the tokens and lets the answer use only what is left. Also a monthly cost limit, a warning e-mail at 80% and a journal of calls.
* The key is kept encrypted. E-mail addresses and phone numbers are replaced with marks before sending.
* Connector for the Claude app: the site is a remote MCP server with its own OAuth sign-in. Work with requests and clients in claude.ai, the desktop or phone app on your own Claude plan. Reading is on by default, changes (notes, tasks, stages, new requests) only when allowed. Connections are listed and can be removed.
* The plugin works only on WordPress sites: the widget for Framer, Webflow, Tilda and Wix and the Requests → Site widget page are gone. The form preview in the settings stays.
* Price rules: Settings → Price rules. A rule changes the price per hour of a service, or the extra price of an option or of one of its choices, on chosen days, at a time of day, on dates, in chosen locations or from some hours of length. It sets a price or changes it by a percent or a sum. The form shows the new price at once, and the same price is saved with the request.

= 2.10.0 =

* Several booking forms: Settings → Forms. Each form has its own fields, look, layout and own CSS, and shows the services, locations, packages and options ticked for it. The main form keeps the settings it had.
* Own fields of a form: a line, a longer text, a list, a tick box or a number, required or not. The answers are in the request and in the e-mail to the team.
* Three layouts: all steps at once, one step at a time, or a request without a calendar, where the client gives a preferred date and the owner sets the time before confirming.
* Look of a form: rounded corners, step numbers, one column, button text and own CSS, which also works in the widget on other sites.
* A preview of the form next to the Forms, Form fields and Appearance tabs shows the changes before saving.
* Shortcode `[booking_calendar form="code"]` and the form choice on the Site widget page.

= 2.9.2 =

* A request waiting for an answer no longer makes its time busy in the form. Only confirmed requests do.
* Requests → Check a day shows what takes the time of a day: requests, calendar events and working hours.

= 2.9.1 =

* A deleted or declined request no longer keeps its time busy when the Google Calendar it was sent to is also added as an iCal address.

= 2.9.0 =

* The admin is in English with a Russian translation and follows the profile language.
* Own request sources can be added in the settings.
* Locations can be booked separately, each with its own capacity.
* Prices per hour for services and extra prices for options.
* Two requests for the same time sent at the same moment can no longer both be saved.
* The calendar works on sites without pretty permalinks.
* Deactivating stops the scheduled tasks, and deleting the plugin removes its cached feeds.
* Messages from Instagram Direct come into the client list, and you can answer them from the client card.
* Packages: a set number of hours at their own price, chosen in the form next to the durations.
* Google Calendar sync through the Google Calendar API: bookings go to the calendar, move and are removed by themselves; busy time is read from the calendar at once.
* A request can be moved to another time from its page.
* A private calendar address with the confirmed bookings, and a calendar file in the client's confirmation e-mail.
* The form on sites made in Framer, Webflow, Tilda or Wix, with a code to copy, a preview and a list of the sites that may show it.
* The "Download settings (JSON)" button works again.
* Needs PHP 8.1 or newer.
