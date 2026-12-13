<?php
/**
 * Tests for the label format handling.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use BreadcrumbBlock\Breadcrumbs;
use Brain\Monkey;

/**
 * Labels come from block attributes; a bad placeholder must not break the page.
 */
class LabelsTest extends TestCase {

	/**
	 * A label with an unknown placeholder prints it as text.
	 *
	 * @return void
	 */
	public function test_search_label_with_unknown_placeholder_does_not_fail() {
		$this->stub_query_conditionals( [ 'is_search' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_search_query' )->justReturn( 'blue' );
		Monkey\Functions\when( 'remove_query_arg' )->justReturn( 'http://example.org/?s=blue' );

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail(
			[
				'labels' => [ 'searchResult' => 'Results % 2 %s for %s' ],
			]
		);

		$this->assertStringContainsString( 'Results % 2 blue for %s', $markup );
	}

	/**
	 * The escaped quote entities in the default label survive interpolation.
	 *
	 * @return void
	 */
	public function test_default_search_label_keeps_entities() {
		$this->stub_query_conditionals( [ 'is_search' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_search_query' )->justReturn( 'blue' );
		Monkey\Functions\when( 'remove_query_arg' )->justReturn( 'http://example.org/?s=blue' );

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail( [ 'labels' => [] ] );

		$this->assertStringContainsString( 'Search results for “blue”', html_entity_decode( html_entity_decode( $markup, ENT_QUOTES, 'UTF-8' ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * A label that is not text falls back to its default.
	 *
	 * The block attributes and the `breadcrumb_block_get_args` filter can
	 * return anything, so an array must not reach the string parameter.
	 *
	 * @return void
	 */
	public function test_non_string_label_falls_back_to_the_default() {
		$this->stub_query_conditionals( [ 'is_search' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_search_query' )->justReturn( 'blue' );
		Monkey\Functions\when( 'remove_query_arg' )->justReturn( 'http://example.org/?s=blue' );

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail(
			[
				'labels' => [ 'searchResult' => [ 'nested' ] ],
			]
		);

		$this->assertStringContainsString( 'Search results for', html_entity_decode( $markup, ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * A label injected by the args filter is coerced the same way.
	 *
	 * @return void
	 */
	public function test_args_filter_can_not_inject_a_non_string_label() {
		$this->stub_query_conditionals( [ 'is_search' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_search_query' )->justReturn( 'blue' );
		Monkey\Functions\when( 'remove_query_arg' )->justReturn( 'http://example.org/?s=blue' );
		$this->override_apply_filters(
			static function ( $hook_name, $value ) {
				if ( 'breadcrumb_block_get_args' === $hook_name ) {
					$value['labels']['searchResult'] = [ 'nested' ];
				}

				return $value;
			}
		);

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail();

		$this->assertStringContainsString( 'Search results for', html_entity_decode( $markup, ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * The home text filter receives the same guard as the labels.
	 *
	 * @return void
	 */
	public function test_non_string_home_text_filter_falls_back_to_the_default() {
		$this->stub_query_conditionals( [ 'is_home' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'single_post_title' )->justReturn( 'Blog' );
		$this->override_apply_filters(
			static function ( $hook_name, $value ) {
				return 'breadcrumb_block_home_text' === $hook_name ? [ 'nested' ] : $value;
			}
		);

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail();

		$this->assertStringContainsString( '>Home<', $markup );
	}

	/**
	 * The author label never fatals, even with a malformed placeholder.
	 *
	 * @return void
	 */
	public function test_author_label_with_unknown_placeholder_does_not_fail() {
		$this->stub_query_conditionals( [ 'is_author' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_userdata' )->alias(
			static function () {
				$user               = new \stdClass();
				$user->display_name = 'Ada %s';
				return $user;
			}
		);
		$GLOBALS['author'] = 5; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulating the WordPress global for the author trail.

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail(
			[
				'labels' => [ 'author' => 'Written by %s %s' ],
			]
		);

		$this->assertStringContainsString( 'Written by Ada %s %s', $markup );

		unset( $GLOBALS['author'] );
	}
}
