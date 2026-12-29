<?php
/**
 * Script dependencies for the icon editor (no build step).
 *
 * @package KheroaCore
 */

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => '0.1.0-' . substr( (string) md5_file( __DIR__ . '/editor.js' ), 0, 8 ),
);
