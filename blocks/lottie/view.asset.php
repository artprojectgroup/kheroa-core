<?php
/**
 * Front-end script dependencies.
 *
 * @package KheroaCore
 */

return array(
	'dependencies' => array( 'kheroa-core-lottie' ),
	'version'      => '0.1.0-' . substr( (string) md5_file( __DIR__ . '/view.js' ), 0, 8 ),
);
