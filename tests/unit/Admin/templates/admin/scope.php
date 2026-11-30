<?php
/**
 * A test template that looks around.
 *
 * @package Shootbook
 */

echo implode( ',', array_keys( get_defined_vars() ) ) . ( isset( $this ) ? ',this' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a test template.
