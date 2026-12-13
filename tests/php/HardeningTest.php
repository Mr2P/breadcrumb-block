<?php
/**
 * Tests for the hardening fixes found in the 1.2.3 security audit.
 *
 * The proofs here cover the audit findings: a link never takes its host from
 * the request, and broken data can not take the front end down.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use BreadcrumbBlock\Breadcrumbs;
use Brain\Monkey;

/**
 * Proofs for the audit findings.
 */
class HardeningTest extends TestCase {

	/**
	 * A stand-in for remove_query_arg() that mirrors WordPress: without a URL
	 * it reads the request URI and keeps its path exactly as it is.
	 *
	 * @return callable
	 */
	private function remove_query_arg_stub() {
		return static function ( $key, $query = false ) {
			if ( false === $query ) {
				$query = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			}

			$parts = explode( '?', $query, 2 );
			$base  = $parts[0] . '?';
			$args  = [];

			if ( isset( $parts[1] ) ) {
				parse_str( $parts[1], $args );
			}

			unset( $args[ $key ] );

			return $base . http_build_query( $args );
		};
	}

	/**
	 * A search trail with a paged item, so the search crumb is linked.
	 *
	 * @return void
	 */
	private function stub_search_context() {
		$this->stub_query_conditionals( [ 'is_search' ] );
		// Mirrors WordPress: the path is added to the site URL.
		Monkey\Functions\when( 'home_url' )->alias(
			static function ( $path = '' ) {
				return 'http://example.org' . ( '' !== $path ? '/' . ltrim( $path, '/' ) : '/' );
			}
		);
		Monkey\Functions\when( 'get_search_query' )->justReturn( 'travel' );
		Monkey\Functions\when( 'get_query_var' )->justReturn( 2 );
		Monkey\Functions\when( 'remove_query_arg' )->alias( $this->remove_query_arg_stub() );
	}

	/**
	 * The search crumb links to the site, never to a host taken from the
	 * request: a request path that starts with // would otherwise turn the
	 * link into a protocol relative URL pointing at another host.
	 *
	 * @return void
	 */
	public function test_search_trail_link_is_rooted_at_the_site_url() {
		$_SERVER['REQUEST_URI'] = '//evil.example.com/?s=travel';

		$this->stub_search_context();

		$breadcrumbs = Breadcrumbs::get_instance();
		$markup      = $breadcrumbs->get_breadcrumb_trail( [] );
		$items       = $breadcrumbs->get_items();

		$this->assertSame( 'http://example.org/?s=travel', $items[1][1] );
		$this->assertStringNotContainsString( 'evil.example.com', $markup );
	}

	/**
	 * The same holds for a request that carries an absolute URL, the way a
	 * proxy sends it.
	 *
	 * @return void
	 */
	public function test_search_trail_link_ignores_a_host_in_the_request() {
		$_SERVER['REQUEST_URI'] = 'https://evil.example.com/?s=travel';

		$this->stub_search_context();

		$breadcrumbs = Breadcrumbs::get_instance();
		$markup      = $breadcrumbs->get_breadcrumb_trail( [] );
		$items       = $breadcrumbs->get_items();

		$this->assertSame( 'http://example.org/?s=travel', $items[1][1] );
		$this->assertStringNotContainsString( 'evil.example.com', $markup );
	}

	/**
	 * A site in a subdirectory does not get the path twice in the search
	 * link.
	 *
	 * @return void
	 */
	public function test_search_trail_link_on_a_site_in_a_subdirectory() {
		$_SERVER['REQUEST_URI'] = '/blog/?s=travel';

		$this->stub_query_conditionals( [ 'is_search' ] );
		Monkey\Functions\when( 'home_url' )->alias(
			static function ( $path = '' ) {
				return 'http://example.org/blog' . ( '' !== $path ? '/' . ltrim( $path, '/' ) : '/' );
			}
		);
		Monkey\Functions\when( 'get_search_query' )->justReturn( 'travel' );
		Monkey\Functions\when( 'get_query_var' )->justReturn( 2 );
		Monkey\Functions\when( 'remove_query_arg' )->alias( $this->remove_query_arg_stub() );

		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->get_breadcrumb_trail( [] );
		$items = $breadcrumbs->get_items();

		$this->assertSame( 'http://example.org/blog/?s=travel', $items[1][1] );
	}

	/**
	 * A filter that returns a broken item must not take the front end down.
	 *
	 * @return void
	 */
	public function test_malformed_item_from_a_filter_does_not_break_the_trail() {
		$this->override_apply_filters(
			static function ( $hook_name, $value ) {
				if ( 'breadcrumb_block_get_item' === $hook_name ) {
					return [ 'Name', 'http://example.org/', 'not-an-array' ];
				}

				return $value;
			}
		);

		$this->stub_query_conditionals( [ 'is_home' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'single_post_title' )->justReturn( 'Blog' );

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail( [] );

		$this->assertStringContainsString( 'Name', $markup );
	}

	/**
	 * A filter that returns something that is not an item at all must not take
	 * the front end down either.
	 *
	 * @return void
	 */
	public function test_non_array_item_from_a_filter_does_not_break_the_trail() {
		$this->override_apply_filters(
			static function ( $hook_name, $value ) {
				if ( 'breadcrumb_block_get_item' === $hook_name && 'Blog' === $value[0] ) {
					return 'not-an-item';
				}

				return $value;
			}
		);

		$this->stub_query_conditionals( [ 'is_home' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'single_post_title' )->justReturn( 'Blog' );

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail( [] );

		// The broken item is dropped, the rest of the trail is rendered.
		$this->assertStringContainsString( 'Home', $markup );
		$this->assertStringNotContainsString( 'Blog', $markup );
	}

	/**
	 * A filter that replaces the whole items array with a broken item must
	 * not take the front end down either.
	 *
	 * @return void
	 */
	public function test_non_array_item_from_the_items_filter_does_not_break_the_trail() {
		$this->override_apply_filters(
			static function ( $hook_name, $value ) {
				if ( 'breadcrumb_block_get_items' === $hook_name ) {
					return [ 'not-an-item', [ 'Home', 'http://example.org/', [] ] ];
				}

				return $value;
			}
		);

		$this->stub_query_conditionals( [ 'is_home' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'single_post_title' )->justReturn( 'Blog' );

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail( [] );

		// The broken item is dropped, the rest of the trail is rendered.
		$this->assertStringContainsString( 'Home', $markup );
		$this->assertStringNotContainsString( 'not-an-item', $markup );
	}

	/**
	 * An author that does not exist must not raise an error.
	 *
	 * @return void
	 */
	public function test_author_trail_survives_an_unknown_author() {
		$this->stub_query_conditionals( [ 'is_author' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_userdata' )->justReturn( false );

		$GLOBALS['author'] = 999;

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail( [] );

		$this->assertStringContainsString( 'Author', $markup );
	}
}
