<?php
/**
 * Tests for the BreadcrumbList structured data.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use BreadcrumbBlock\Breadcrumbs;
use Brain\Monkey;

/**
 * Schema.org BreadcrumbList generation and output.
 */
class StructuredDataTest extends TestCase {

	/**
	 * Structured data maps items to positions, names and ids.
	 *
	 * @return void
	 */
	public function test_structured_data_builds_breadcrumblist() {
		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );
		$breadcrumbs->add_item( 'Home', 'http://example.org/', [ 'rel' => 'home' ], [ 'type' => 'front_page' ] );
		$breadcrumbs->add_item( 'Current', 'http://example.org/current/' );
		$breadcrumbs->generate_breadcrumb_structured_data( $breadcrumbs );

		$data = $this->get_property( $breadcrumbs, 'structured_data' );

		$this->assertSame( 'http://schema.org', $data['@context'] );
		$this->assertSame( 'BreadcrumbList', $data['@type'] );
		$this->assertCount( 2, $data['itemListElement'] );
		$this->assertSame( 1, $data['itemListElement'][0]['position'] );
		$this->assertSame( 'Home', $data['itemListElement'][0]['item']['name'] );
		$this->assertSame( 'http://example.org/', $data['itemListElement'][0]['item']['@id'] );
		$this->assertSame( 2, $data['itemListElement'][1]['position'] );
		$this->assertSame( 'Current', $data['itemListElement'][1]['item']['name'] );
		$this->assertSame( 'http://example.org/current/', $data['itemListElement'][1]['item']['@id'] );
	}

	/**
	 * Names are stored with HTML entities for safe output; the schema name
	 * must show the text the user sees, so entities are decoded.
	 *
	 * @return void
	 */
	public function test_structured_data_decodes_entities_in_names() {
		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );
		$breadcrumbs->add_item( 'Search results for &ldquo;travel&rdquo;', 'http://example.org/?s=travel' );
		$breadcrumbs->add_item( 'Are Apples & Yogurt Healthy?', 'http://example.org/apples/' );
		$breadcrumbs->generate_breadcrumb_structured_data( $breadcrumbs );

		$data = $this->get_property( $breadcrumbs, 'structured_data' );

		$this->assertSame( 'Search results for “travel”', $data['itemListElement'][0]['item']['name'] );
		$this->assertSame( 'Are Apples & Yogurt Healthy?', $data['itemListElement'][1]['item']['name'] );
	}

	/**
	 * Linkless items fall back to the current request URL.
	 *
	 * @return void
	 */
	public function test_structured_data_uses_current_url_for_linkless_items() {
		$_SERVER['HTTP_HOST']   = 'example.org';
		$_SERVER['REQUEST_URI'] = '/current/';
		$_SERVER['HTTPS']       = 'on';
		Monkey\Functions\when( 'home_url' )->justReturn( 'https://example.org' );

		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );
		$breadcrumbs->add_item( 'Current', '' );
		$breadcrumbs->generate_breadcrumb_structured_data( $breadcrumbs );

		$data = $this->get_property( $breadcrumbs, 'structured_data' );

		$this->assertSame( 'https://example.org/current/', $data['itemListElement'][0]['item']['@id'] );
	}

	/**
	 * The current URL keeps the request path and query, whatever shape
	 * wp_parse_url() returns (array on PHP 8, ArrayAccess with the polyfill).
	 *
	 * @return void
	 */
	public function test_current_url_follows_the_request_path_and_query() {
		$cases = [
			[ 'https://example.org', '/current/', 'https://example.org/current/' ],
			[ 'https://example.org', '/current/?a=1', 'https://example.org/current/?a=1' ],
			[ 'https://example.org/blog', '/blog/current/', 'https://example.org/blog/current/' ],
			[ 'https://example.org/', '/', 'https://example.org/' ],
			[ 'https://example.org', 'https://evil.example/x', 'https://example.org/x' ],
		];

		foreach ( [ 'array', 'object' ] as $shape ) {
			Monkey\Functions\when( 'wp_parse_url' )->alias(
				static function ( $url, $component = -1 ) use ( $shape ) {
					$parts = parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Mocking the wrapper itself.

					return 'object' === $shape && is_array( $parts ) ? new \ArrayObject( $parts ) : $parts;
				}
			);

			foreach ( $cases as $case ) {
				Monkey\Functions\when( 'home_url' )->justReturn( $case[0] );

				$breadcrumbs = Breadcrumbs::get_instance();
				$breadcrumbs->parse_args( [] );
				$_SERVER['REQUEST_URI'] = $case[1];

				$breadcrumbs->add_item( 'Current', '' );
				$breadcrumbs->generate_breadcrumb_structured_data( $breadcrumbs );

				$data = $this->get_property( $breadcrumbs, 'structured_data' );
				$this->assertSame( $case[2], $data['itemListElement'][0]['item']['@id'], 'shape: ' . $shape . ', uri: ' . $case[1] );
			}
		}

		unset( $_SERVER['REQUEST_URI'] );
	}

	/**
	 * The structured data shows the same text as the trail.
	 *
	 * A script block is raw text: HTML entities in it are never decoded, so
	 * the JSON must not be HTML escaped or a name like "Tips & Tricks" ends up
	 * in the structured data as "Tips & Tricks".
	 *
	 * @return void
	 */
	public function test_output_structured_data_keeps_the_text_the_visitor_sees() {
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );

		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );
		$breadcrumbs->add_item( 'Tips & Tricks' );
		$breadcrumbs->generate_breadcrumb_structured_data( $breadcrumbs );

		ob_start();
		$breadcrumbs->output_structured_data();
		$output = ob_get_clean();

		$this->assertStringContainsString( '"name":"Tips & Tricks"', $output );

		// The script holds JSON, not HTML: the name is the text itself.
		$json = substr( $output, strlen( '<script type="application/ld+json">' ), -strlen( '</script>' ) );
		$data = json_decode( $json, true );

		$this->assertSame( 'Tips & Tricks', $data['itemListElement'][0]['item']['name'] );
		$this->assertStringNotContainsString( htmlspecialchars( '&', ENT_NOQUOTES ), $output );
	}

	/**
	 * The structured data prints as a JSON-LD script in the footer.
	 *
	 * @return void
	 */
	public function test_output_structured_data_prints_jsonld() {
		$breadcrumbs = Breadcrumbs::get_instance();
		$breadcrumbs->parse_args( [] );
		$breadcrumbs->add_item( 'Home', 'http://example.org/' );
		$breadcrumbs->generate_breadcrumb_structured_data( $breadcrumbs );

		ob_start();
		$breadcrumbs->output_structured_data();
		$output = ob_get_clean();

		$this->assertStringContainsString( '<script type="application/ld+json">', $output );
		$this->assertStringContainsString( '"@type":"BreadcrumbList"', $output );
		$this->assertStringContainsString( '"position":1', $output );
	}
}
