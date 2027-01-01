<?php
/**
 * The CSS to start with in the "No styling" theme, shown in the guide.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<pre data-copy><code>.bkb[data-form="main"] {
	font: 16px/1.5 system-ui, sans-serif;
	color: var(--bkb-text);
}
.bkb[data-form="main"] .bkb-form {
	display: grid;
	gap: 32px;
}
.bkb[data-form="main"] .bkb-h {
	margin-bottom: 16px;
	font-size: 22px;
}
.bkb[data-form="main"] .bkb-row,
.bkb[data-form="main"] .bkb-f {
	margin-bottom: 16px;
}
.bkb[data-form="main"] .bkb-seg,
.bkb[data-form="main"] .bkb-tlist {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
}
.bkb[data-form="main"] button {
	min-height: 44px;
	padding: 8px 16px;
	font: inherit;
	color: inherit;
	background: none;
	border: 1px solid var(--bkb-control);
	cursor: pointer;
}
.bkb[data-form="main"] button[aria-pressed="true"],
.bkb[data-form="main"] .bkb-submit {
	color: var(--bkb-on-primary);
	background: var(--bkb-primary);
}
.bkb[data-form="main"] .bkb-day {
	padding: 10px 0;
}
.bkb[data-form="main"] .bkb-day.is-off {
	opacity: 0.4;
}
.bkb[data-form="main"] .bkb-input {
	width: 100%;
	padding: 10px;
	font: inherit;
	color: inherit;
	background: none;
	border: 1px solid var(--bkb-control);
}
.bkb[data-form="main"] .bkb-stub {
	padding: 24px;
	background: var(--bkb-surface);
}
.bkb[data-form="main"] .bkb-price {
	font-size: 32px;
}
.bkb[data-form="main"] .bkb-ferr,
.bkb[data-form="main"] .bkb-err {
	color: var(--bkb-error);
}</code></pre>
