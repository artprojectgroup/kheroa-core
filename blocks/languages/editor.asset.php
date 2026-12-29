<?php
/** Editor-only dependencies; no build runtime is shipped to visitors. */
return array( 'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-i18n' ), 'version' => '0.1.0-' . substr( (string) md5_file( __DIR__ . '/editor.js' ), 0, 8 ) );
