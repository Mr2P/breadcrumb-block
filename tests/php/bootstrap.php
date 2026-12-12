<?php
/**
 * PHPUnit bootstrap for pure unit tests (no WordPress boot).
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

// Marker for WordPress code that exits without WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', 'wp/' );
}

require_once __DIR__ . '/../../vendor/autoload.php';

// The entry file registers hooks at load, so it needs stubbed hook functions.
\Brain\Monkey\setUp();
\Brain\Monkey\Functions\when( 'add_action' )->justReturn( true );
\Brain\Monkey\Functions\when( 'add_filter' )->justReturn( true );
require_once __DIR__ . '/../../breadcrumb-block.php';
\Brain\Monkey\tearDown();

// WordPress data object stubs, including the Breadcrumbs stub subclass, so this
// runs after the classes it extends are defined.
require_once __DIR__ . '/wp-stubs.php';
