<?php
/**
 * The guide to the booking form in English.
 *
 * @package Shootbook
 *
 * @var array{settings: string, preview: string, palettes: array<string, array<string, string>>, recipes: array<string, array{title: string, css: string}>, view: Shootbook\Admin\View} $v
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section id="start">
<h2>Quick start</h2>
<ol>
	<li>Open <a href="<?php echo esc_url( $v['settings'] ); ?>">Requests → Settings</a>. Add what can be booked on the Services and Locations tabs, and set the opening hours on the Schedule tab.</li>
	<li>On the Appearance tab choose the Neutral theme, light or dark. Change the colours if you like.</li>
	<li>On the Form fields tab switch on the fields you need and put them in order.</li>
	<li>Look at the preview below the settings and press “Save settings”.</li>
	<li>Add the “Booking form” block to a page, or put the shortcode <code>[booking_calendar]</code> on it.</li>
</ol>
<p>The preview shows the changes before they are saved. “Phone” makes the form as narrow as on a phone, “After sending” shows the message the client will see. Nothing is sent from the preview.</p>
</section>
<section id="forms">
<h2>Forms and pages</h2>
<p>There is always one form, called “Main”. Add others on the Forms tab: for example, one for each hall, for props to rent, or for a shoot with a photographer.</p>
<table>
	<tbody>
		<tr><td>The main form</td><td><code>[booking_calendar]</code></td></tr>
		<tr><td>The form with the code <code>props</code></td><td><code>[booking_calendar form="props"]</code></td></tr>
		<tr><td>A form always in one language</td><td><code>[booking_calendar lang="de"]</code></td></tr>
	</tbody>
</table>
<p>Each form has its own structure, fields, texts, look and CSS. Services, prices, the schedule and e-mails are shared. For an added form you can tick which services, locations, packages and options it shows.</p>
<p>The Form structure, Form fields, Texts, Appearance and Own CSS tabs have a “Form” list at the top. It sets which form you are changing.</p>
<p class="bkb-guide-note">One form works on one page. If you need two, put them on different pages.</p>
</section>
<section id="structure">
<h2>Form structure</h2>
<h3>Layout</h3>
<ul>
	<li><strong>All steps at once.</strong> The client sees the whole form. Good for a wide page.</li>
	<li><strong>One step at a time.</strong> With “Next” and “Back”. Good on a phone and in a narrow column.</li>
	<li><strong>Request without a calendar.</strong> The client gives a preferred date and you agree on the time.</li>
</ul>
<h3>Order</h3>
<p>The arrows change the order of the steps and the order of the choices inside “What is booked”. For example: the date first, then the hall, then the contacts. When the date comes before the services, the chosen time stays after the client changes the duration, as long as it is still free.</p>
<h3>Buttons, cards or lists</h3>
<p>Cards show a picture, a description and the price per hour. Add pictures and descriptions on the Services and Locations tabs, under “Picture and description for a card”. Landscape 3:2 pictures at least 800 pixels wide work best. With many services or halls, choose drop-down lists.</p>
<p>When price rules can change the price of a service, its card says “from”.</p>
<h3>Summary and price</h3>
<p>The summary can be at the bottom or at the side. At the side it stays in view while the client scrolls. The price can be hidden from the client; it is still saved with the request.</p>
<h3>Page after sending</h3>
<p>With an address here, the client goes to that page after sending, which helps to count requests in advertising. Without one, a message takes the place of the form.</p>
</section>
<section id="fields">
<h2>Form fields</h2>
<p>Click a field to open its settings. Every field can have a label in each language, a placeholder, help below it and a width. Two neighbours of half width share a row. Name and e-mail are always needed; other fields can be switched off or made required.</p>
<h3>Kinds of own fields</h3>
<table>
	<thead><tr><th>Kind</th><th>When to use it</th></tr></thead>
	<tbody>
		<tr><td>Line</td><td>A short answer: a link to references, the name of a model</td></tr>
		<tr><td>Text of several lines</td><td>The idea of the shoot, wishes</td></tr>
		<tr><td>List to choose from</td><td>Many choices in a drop-down list</td></tr>
		<tr><td>One of several</td><td>Two to four choices, all in view</td></tr>
		<tr><td>Several ticks</td><td>Which equipment to prepare</td></tr>
		<tr><td>Tick box</td><td>A “yes”: “I will bring a dog”</td></tr>
		<tr><td>Number</td><td>How many people</td></tr>
		<tr><td>Phone number, Link</td><td>A phone opens the right keyboard</td></tr>
		<tr><td>Date, Time</td><td>For example the date of an event. The booking calendar does not depend on it</td></tr>
		<tr><td>Text between the fields</td><td>House rules or an explanation. Asks for nothing</td></tr>
	</tbody>
</table>
<h3>A field only for some services or locations</h3>
<p>Tick the services or locations in the settings of your own field. It appears only when the client chooses one of them. If both services and locations are ticked, both have to match. A hidden required field does not stop the form from being sent.</p>
<h3>The code of a field</h3>
<p>The code connects an answer with its field. Change it before the first requests: answers in older requests stay under the old code and are no longer shown.</p>
</section>
<section id="texts">
<h2>Texts</h2>
<p>The Texts tab changes any text of the form in each language. The default text is shown in grey and is used while the field is empty. The first two fields add a heading and a text above the form.</p>
<p>For an added form, grey shows the text of the main form. Fill in only what has to differ.</p>
</section>
<section id="look">
<h2>Appearance</h2>
<h3>Three themes</h3>
<ul>
	<li><strong>Neutral.</strong> A calm look without decoration, light or dark. It suits most sites, and everything in it can be changed.</li>
	<li><strong>Classic.</strong> The look from before version 2.12: a ticket with dotted lines and three colours. Forms made earlier keep it until you choose another one.</li>
	<li><strong>No styling.</strong> Only what the form needs to work. You write the whole look in CSS.</li>
</ul>
<h3>Light and dark</h3>
<p>“As on the visitor’s device” shows the dark version to people who have dark mode on. Choose it only if your site turns dark as well. Otherwise a dark form appears on a light page.</p>
<h3>Colours</h3>
<p>Light and dark have separate colours. You can paste a colour code next to the square. Usually two are enough: “‘Send’ button and what is chosen” and “Text on that button”.</p>
<p>If a text is hard to read on its background, a warning appears below the colours. A contrast of 4.5 or more is comfortable to read.</p>
<h3>Fonts</h3>
<p>The form uses the font of the site. You can name another font the site already loads, for example <code>Unbounded, sans-serif</code>. The form does not load fonts itself.</p>
</section>
<section id="css">
<h2>Own CSS: first steps</h2>
<p>CSS is the language that describes how pages look. A rule has two parts: what to change and how.</p>
<pre data-copy><code>.bkb[data-form="main"] .bkb-submit {
	text-transform: uppercase;
}</code></pre>
<p>Here <code>.bkb[data-form="main"]</code> means “in the main form”, <code>.bkb-submit</code> means “the send button”, and the line inside the brackets makes the letters capital.</p>
<h3>Your first rule in a minute</h3>
<ol>
	<li>Open <a href="<?php echo esc_url( $v['settings'] ); ?>">Settings</a>, the Own CSS tab.</li>
	<li>Press “Pick an element in the preview” and click what you want to change in the preview.</li>
	<li>Buttons appear above the editor: change all such elements, only the one in this field, or only chosen ones. Press the one you need, and an empty rule appears in the editor.</li>
	<li>Write what to change between the brackets, for example <code>font-size: 20px;</code>. The preview follows.</li>
	<li>Press “Save settings”.</li>
</ol>
<p>The “Examples” list next to it adds ready pieces. Change and combine them as you like.</p>
<h3>Why a rule starts with .bkb[data-form="…"]</h3>
<p>When several rules change the same thing, the more exact one wins. The theme of the site and the form have their own rules. Starting with the selector of the form makes yours more exact than both. It also leaves other forms and the rest of the site alone.</p>
<h3>What is changed most often</h3>
<table>
	<thead><tr><th>Property</th><th>What it does</th><th>Example</th></tr></thead>
	<tbody>
		<tr><td><code>color</code></td><td>Colour of the text</td><td><code>color: #8a4b2a;</code></td></tr>
		<tr><td><code>background</code></td><td>Background</td><td><code>background: #f6f1ea;</code></td></tr>
		<tr><td><code>font-size</code></td><td>Size of the letters</td><td><code>font-size: 20px;</code></td></tr>
		<tr><td><code>font-weight</code></td><td>Weight of the letters, 300 to 800</td><td><code>font-weight: 700;</code></td></tr>
		<tr><td><code>border</code></td><td>Border</td><td><code>border: 2px solid #333333;</code></td></tr>
		<tr><td><code>border-radius</code></td><td>Rounded corners</td><td><code>border-radius: 20px;</code></td></tr>
		<tr><td><code>padding</code></td><td>Space inside</td><td><code>padding: 12px 24px;</code></td></tr>
		<tr><td><code>margin</code></td><td>Space outside</td><td><code>margin-top: 30px;</code></td></tr>
		<tr><td><code>display</code></td><td>Hide an element</td><td><code>display: none;</code></td></tr>
	</tbody>
</table>
<p class="bkb-guide-note">Do not hide required fields or the consent with CSS: the form will not be sent, and the client will not know why. Switch an optional field off on the Form fields tab instead.</p>
</section>
<section id="map">
<h2>Map of the form</h2>
<p>Move the pointer over a part of the form to see its name, and click to get its selectors. This is your main form as it is saved.</p>
<iframe src="<?php echo esc_url( $v['preview'] ); ?>" title="Main form"></iframe>
<div class="bkb-guide-picked" role="status"></div>
<h3>What is inside what</h3>
<pre><code>.bkb                         the whole form
└ .bkb-form                  what is in the form
	├ .bkb-intro               heading and text above the form
	├ .bkb-bar                 the row of steps
	├ .bkb-top                 the first two steps side by side
	│ ├ .bkb-step.bkb-session  the “What is booked” step
	│ │ ├ .bkb-h               heading of a step, its number is .bkb-n
	│ │ └ .bkb-row             one choice: service, location, duration
	│ │   ├ .bkb-lbl           label
	│ │   └ .bkb-seg           a row of buttons, cards also have .bkb-cards
	│ │     └ .bkb-card        a card: .bkb-card-img, -title, -desc, -price
	│ └ .bkb-step.bkb-slot     the “Date and time” step
	│   ├ .bkb-cal             calendar
	│   │ ├ .bkb-month .bkb-nav  the month and the arrows
	│   │ └ .bkb-day           a day, the weekdays are .bkb-wd
	│   ├ .bkb-times .bkb-time start time
	│   └ .bkb-tz              note about the time zone
	├ .bkb-step.bkb-details    the step with the client’s details
	│ ├ .bkb-f                 one field with its label
	│ │ ├ .bkb-input           the field itself or a list
	│ │ ├ .bkb-help            help below a field
	│ │ └ .bkb-ferr            error below a field
	│ ├ .bkb-check .bkb-box    a tick with its text, and its square
	│ └ .bkb-consent           consent to process data
	├ .bkb-stepnav             the buttons below a step
	│ └ .bkb-back .bkb-next    “Back” and “Next”
	├ .bkb-stub                the summary
	│ ├ .bkb-recap             what is chosen
	│ ├ .bkb-price             price
	│ └ .bkb-submit            the send button
	├ .bkb-err                 error of the whole form
	└ .bkb-note                note below the button
.bkb-ok                      the message after sending</code></pre>
</section>
<section id="variables">
<h2>Variables</h2>
<p>A variable is a value used in many places. Change it once, and the whole form follows. Colours are easier to change on the Appearance tab; in CSS, variables help when a colour depends on something.</p>
<pre data-copy><code>.bkb[data-form="main"] {
	--bkb-primary: #8a4b2a;
	--bkb-on-primary: #ffffff;
}</code></pre>
<?php
$v['view']->render(
	'admin/guide/variables',
	array(
		'palettes' => $v['palettes'],
		'heads'    => array( 'Variable', 'What it colours', 'Light', 'Dark' ),
		'names'    => array(
			'bg'         => 'Background of the form',
			'surface'    => 'Background of the summary, free days and notes',
			'text'       => 'Text',
			'muted'      => 'Secondary text',
			'line'       => 'Dividing lines',
			'control'    => 'Borders of buttons and fields',
			'primary'    => 'The send button and everything chosen',
			'on-primary' => 'Text on that button',
			'error'      => 'Errors',
		),
	)
);
?>
<h3>Sizes and fonts</h3>
<table>
	<thead><tr><th>Variable</th><th>What it changes</th><th>Usual value</th></tr></thead>
	<tbody>
		<tr><td><code>--bkb-size</code></td><td>Size of the text; other sizes depend on it</td><td><code>16px</code></td></tr>
		<tr><td><code>--bkb-width</code></td><td>Largest width of the form</td><td><code>1100px</code></td></tr>
		<tr><td><code>--bkb-radius</code></td><td>Rounded corners</td><td><code>10px</code></td></tr>
		<tr><td><code>--bkb-font</code></td><td>Font of the text</td><td>as on the site</td></tr>
		<tr><td><code>--bkb-font-head</code></td><td>Font of the headings and the price</td><td>as on the site</td></tr>
	</tbody>
</table>
<p>You can use variables in your own rules: <code>border-color: var(--bkb-primary);</code>. Then the border changes together with the main colour.</p>
<h3>Classic theme</h3>
<p>It has other variables: <code>--ink</code> (text), <code>--cream</code> (background), <code>--gold</code> (accent), <code>--bkb-r</code> (corners). They are written in the form itself, so your CSS needs <code>!important</code> after the value. The examples below are made for the neutral theme.</p>
</section>
<section id="classes">
<h2>Classes and states</h2>
<p>Buttons, days and fields change when they are chosen or filled in wrongly. Add the state to the name.</p>
<table>
	<thead><tr><th>State</th><th>When</th></tr></thead>
	<tbody>
		<tr><td><code>[aria-pressed="true"]</code></td><td>A chosen button, card, day or time</td></tr>
		<tr><td><code>:hover</code></td><td>Under the pointer</td></tr>
		<tr><td><code>:focus-visible</code></td><td>Reached with the keyboard. Do not remove the outline completely: without it the form cannot be filled in without a mouse</td></tr>
		<tr><td><code>.bkb-day.is-off</code></td><td>A day without free times</td></tr>
		<tr><td><code>.bkb-f.is-bad</code></td><td>A field with an error</td></tr>
		<tr><td><code>:disabled</code></td><td>A button that cannot be pressed yet</td></tr>
		<tr><td><code>.bkb-bar [aria-current="step"]</code></td><td>The current step</td></tr>
		<tr><td><code>.bkb-bar .is-done</code></td><td>A finished step</td></tr>
		<tr><td><code>.bkb-recap-when.is-empty</code></td><td>No date chosen yet</td></tr>
	</tbody>
</table>
<pre data-copy><code>.bkb[data-form="main"] .bkb-day[aria-pressed="true"] {
	background: #8a4b2a;
}</code></pre>
<h3>One field, one service, one hall</h3>
<table>
	<thead><tr><th>Selector</th><th>What it is</th></tr></thead>
	<tbody>
		<tr><td><code>[data-f="email"]</code></td><td>The e-mail field. Other names: <code>name</code>, <code>phone</code>, <code>slang</code>, <code>details</code>, <code>msg</code>, <code>consent</code></td></tr>
		<tr><td><code>[data-f="x-models"]</code></td><td>Your own field with the code <code>models</code></td></tr>
		<tr><td><code>[data-row="service"]</code></td><td>The choice of a service. Other names: <code>location</code>, <code>hours</code>, <code>o:code</code> for an option</td></tr>
		<tr><td><code>[data-v="hall-a"]</code></td><td>The button or card with the code <code>hall-a</code></td></tr>
	</tbody>
</table>
<h3>Classes of the settings</h3>
<p>The form itself has classes of the chosen settings: <code>bkb-theme-neutral</code>, <code>bkb-density-compact</code>, <code>bkb-frame-shadow</code>, <code>bkb-inputs-fill</code>, <code>bkb-summary-side</code>, <code>bkb-onecol</code>, <code>bkb-nonum</code>. They help when several forms share the same CSS.</p>
</section>
<section id="recipes">
<h2>Ready examples</h2>
<p>The examples are written for the main form. For another form, put its code in place of <code>main</code>. The “Examples” list on the Own CSS tab does this by itself.</p>
<?php $v['view']->render( 'admin/guide/recipes', $v ); ?>
</section>
<section id="width">
<h2>Phones and narrow places</h2>
<p>The form looks at its own width, not at the width of the screen. In a narrow column on a computer it looks the same as on a phone. Check it with “Phone” in the preview.</p>
<table>
	<thead><tr><th>Width of the form</th><th>What changes</th></tr></thead>
	<tbody>
		<tr><td>up to 559 pixels</td><td>Fields and steps in one column, less space</td></tr>
		<tr><td>from 560</td><td>Fields of half width stand two in a row</td></tr>
		<tr><td>from 760</td><td>The choices and the calendar stand side by side</td></tr>
		<tr><td>from 900</td><td>The summary is at the side, if set so</td></tr>
	</tbody>
</table>
<pre data-copy><code>@container bkb (min-width: 760px) {
	.bkb[data-form="main"] .bkb-h {
		font-size: 1.6em;
	}
}</code></pre>
<p>In the classic theme write <code>@media</code> in place of <code>@container bkb</code>: it depends on the width of the screen.</p>
</section>
<section id="dark">
<h2>Dark colours</h2>
<p>A rule only for the dark version starts like this:</p>
<pre data-copy><code>.bkb[data-form="main"][data-scheme="dark"] .bkb-stub {
	border: 1px solid var(--bkb-line);
}</code></pre>
<p>With “As on the visitor’s device”, wrap the rule:</p>
<pre data-copy><code>@media (prefers-color-scheme: dark) {
	.bkb[data-form="main"] .bkb-stub {
		border: 1px solid var(--bkb-line);
	}
}</code></pre>
<h3>The site has its own dark mode switch</h3>
<p>Such a switch usually adds a class to the page, for example <code>dark</code>. Take the example “Dark colours when the site has the ‘dark’ class on the page” and put the class of your theme in place of <code>.dark</code>. Another way: the script of the theme can set the <code>data-scheme</code> attribute of the form to <code>light</code> or <code>dark</code>.</p>
</section>
<section id="bare">
<h2>A look from scratch</h2>
<p>Choose the “No styling” theme on the Appearance tab. Only the working parts stay: the grid of the calendar, the steps, hiding what is not needed. The colours from the Appearance tab are there as variables but colour nothing by themselves.</p>
<p>Here is a good start. It sets the spacing, buttons, calendar, fields and summary.</p>
<?php $v['view']->render( 'admin/guide/bare-css' ); ?>
<p>Check more than the first view: the errors (press “Send” with empty fields), the message after sending and the width of a phone.</p>
</section>
<section id="help">
<h2>If something does not work</h2>
<h3>A rule has no effect</h3>
<ul>
	<li>Check that it starts with <code>.bkb[data-form="code"]</code> and that the code is the one on the Forms tab.</li>
	<li>Check the brackets and semicolons. One missing bracket switches off everything below it.</li>
	<li>If the preview is right but the site is not, clear the cache: the caching plugin, the hosting cache, then reload the page with Ctrl+F5 (Cmd+Shift+R on a Mac).</li>
	<li>If the theme of the site is still stronger, add <code>!important</code> before the semicolon. Use it as a last resort.</li>
</ul>
<h3>The “less than” sign is gone from the CSS</h3>
<p>The <code>&lt;</code> sign is removed for safety. In place of <code>(width &lt; 600px)</code> write <code>(max-width: 599px)</code>.</p>
<h3>The form is broken and it is not clear why</h3>
<p>Copy your CSS into a note, empty the editor and look at the preview. Nothing changes on the site until you press “Save settings”. Then put the rules back one by one. Before big changes save a copy: the Import and export tab, “Download settings”.</p>
<h3>Pictures on the cards load slowly</h3>
<p>Upload the pictures through the media library: the form takes a smaller copy, up to 1024 pixels wide.</p>
</section>
<section id="dev">
<h2>For developers</h2>
<ul>
	<li>The <code>bkb_style</code> filter changes the look before it is printed, arguments <code>$style, $form</code>.</li>
	<li>The <code>bkb_front_config</code> filter changes everything the script of the form gets, arguments <code>$config, $lang, $form</code>.</li>
	<li>The <code>bkb_enqueue</code> action runs when the form is put on a page. Use it to add your own CSS file or script.</li>
	<li>Stylesheets: <code>assets/booking-base.css</code> and <code>assets/booking-neutral.css</code>; the classic theme has <code>assets/booking.css</code>.</li>
	<li>Events <code>bkb:change</code> and <code>bkb:submitted</code> on <code>document</code>, the current choice in <code>window.bkb.state</code>.</li>
</ul>
<pre data-copy><code>document.addEventListener( 'bkb:submitted', function ( e ) {
	console.log( e.detail.state.service, e.detail.state.date );
} );</code></pre>
<p>The names of classes and variables on this page do not change in new versions without a note in the changelog.</p>
</section>
