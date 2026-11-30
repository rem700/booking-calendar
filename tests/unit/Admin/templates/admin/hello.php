<?php
/**
 * A test template.
 *
 * @var array{name: string} $v
 *
 * @package Shootbook
 */

echo 'Hi, ' . htmlspecialchars( (string) $v['name'] ) . '!'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a test template.
