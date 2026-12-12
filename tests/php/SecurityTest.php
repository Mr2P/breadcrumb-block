<?php
/**
 * Tests for the trail output hardening.
 *
 * Covers the sinks where a stored attribute or visitor input reaches HTML
 * that WordPress later hands to do_shortcode() or to the browser.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use BreadcrumbBlock\Breadcrumbs;
use Brain\Monkey;

/**
 * Item name containment, and host header handling.
 */
class SecurityTest extends TestCase {

	/**
	 * Run the trail generation with only the search context enabled.
	 *
	 * @param string $search_term The search term as get_search_query() returns it.
	 * @return string
	 */
	private function search_trail_html( string $search_term ): string {
		$this->stub_query_conditionals( [ 'is_search' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_search_query' )->justReturn( $search_term );
		Monkey\Functions\when( 'remove_query_arg' )->justReturn( 'http://example.org/?s=' . rawurlencode( $search_term ) );

		return Breadcrumbs::get_instance()->get_breadcrumb_trail( [ 'separator' => '/' ] );
	}

	/**
	 * The text a browser shows inside the item name spans.
	 *
	 * @param string $markup The trail markup.
	 * @return string
	 */
	private function item_names_text( string $markup ): string {
		preg_match_all( '#<span class="breadcrumb-item-name">(.*?)</span>#s', $markup, $matches );

		return html_entity_decode( html_entity_decode( implode( ' ', $matches[1] ), ENT_QUOTES, 'UTF-8' ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * A shortcode written in the search term must not survive into the trail:
	 * the block output runs through do_shortcode() inside the_content.
	 *
	 * @return void
	 */
	public function test_shortcode_in_search_term_is_not_rendered() {
		$markup = $this->search_trail_html( '-[gallery ids=1,2,3]' );

		$this->assertStringNotContainsString( '[gallery', $markup );
		$this->assertStringNotContainsString( '[', $markup );
		$this->assertStringContainsString( 'Search results for “-[gallery ids=1,2,3]”', $this->item_names_text( $markup ) );
	}

	/**
	 * The name a shortcode filter puts on an item is contained the same way.
	 *
	 * @return void
	 */
	public function test_shortcode_in_item_name_from_filter_is_not_rendered() {
		$this->override_apply_filters(
			static function ( $hook_name, $value ) {
				if ( 'breadcrumb_block_get_item' === $hook_name ) {
					return [ '[products limit=3]', $value[1], $value[2] ];
				}

				return $value;
			}
		);

		$markup = $this->search_trail_html( 'plain' );

		$this->assertStringNotContainsString( '[', $markup );
		$this->assertStringContainsString( '[products limit=3]', $this->item_names_text( $markup ) );
	}

	/**
	 * Item names stay readable: only the brackets are encoded.
	 *
	 * @return void
	 */
	public function test_search_term_text_stays_readable() {
		$markup = $this->search_trail_html( 'blue shoes' );

		$this->assertStringContainsString( 'Search results for “blue shoes”', $this->item_names_text( $markup ) );
	}

	/**
	 * Linkless items must not take their id from a spoofed Host header.
	 *
	 * @return void
	 */
	public function test_structured_data_ignores_spoofed_host_header() {
		$_SERVER['HTTP_HOST']   = 'evil.example';
		$_SERVER['REQUEST_URI'] = '/current/';
		Monkey\Functions\when( 'home_url' )->justReturn( 'https://example.org' );

		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );
		$breadcrumbs->add_item( 'Current', '' );
		$breadcrumbs->generate_breadcrumb_structured_data( $breadcrumbs );

		$data = $this->get_property( $breadcrumbs, 'structured_data' );

		$this->assertSame( 'https://example.org/current/', $data['itemListElement'][0]['item']['@id'] );

		unset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] );
	}

	/**
	 * A configured site url is honoured for linkless items.
	 *
	 * @return void
	 */
	public function test_structured_data_uses_home_url_for_linkless_items() {
		unset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'https://example.org/blog' );

		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );
		$breadcrumbs->add_item( 'Current', '' );
		$breadcrumbs->generate_breadcrumb_structured_data( $breadcrumbs );

		$data = $this->get_property( $breadcrumbs, 'structured_data' );

		$this->assertSame( 'https://example.org/blog', $data['itemListElement'][0]['item']['@id'] );
	}

	/**
	 * Item attribute names are allowlisted so no markup can be smuggled in.
	 *
	 * @return void
	 */
	public function test_item_attribute_names_are_allowlisted() {
		$this->stub_query_conditionals( [ 'is_home' ] );
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'single_post_title' )->justReturn( 'Blog' );
		$this->override_apply_filters(
			static function ( $hook_name, $value ) {
				if ( 'breadcrumb_block_get_item' === $hook_name ) {
					return [
						$value[0],
						$value[1],
						[
							'onclick' => 'alert(1)',
							'data-x'  => 'ok',
							'rel'     => $value[2]['rel'] ?? '',
						],
					];
				}

				return $value;
			}
		);

		$markup = Breadcrumbs::get_instance()->get_breadcrumb_trail( [] );

		$this->assertStringNotContainsString( 'onclick', $markup );
		$this->assertStringContainsString( 'data-x="ok"', $markup );
		$this->assertStringContainsString( 'breadcrumb-item--home', $markup );
	}
}
