<?php
/**
 * Base test case.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use BreadcrumbBlock\Breadcrumbs;
use Brain\Monkey;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

/**
 * Wires Brain Monkey and resets the Breadcrumbs singleton between tests.
 */
abstract class TestCase extends PHPUnitTestCase {

	/**
	 * Optional override for apply_filters calls in the current test.
	 *
	 * @var callable|null
	 */
	private $apply_filters_override;

	/**
	 * Set up Brain Monkey and the common WordPress stubs.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		// Hook registration used by the Breadcrumbs constructor.
		Monkey\Functions\when( 'add_action' )->justReturn( true );
		Monkey\Functions\when( 'add_filter' )->justReturn( true );
		Monkey\Functions\when( 'do_action' )->justReturn( null );

		// Filters pass values through unless a test overrides them.
		$override = function ( $hook_name, $value = null ) {
			if ( $this->apply_filters_override ) {
				return call_user_func( $this->apply_filters_override, $hook_name, $value );
			}

			return $value;
		};
		Monkey\Functions\when( 'apply_filters' )->alias( $override );

		// Small WordPress helpers used by the class under test.
		Monkey\Functions\when( 'wp_parse_args' )->alias(
			static function ( $args, $defaults = [] ) {
				return array_merge( $defaults, (array) $args );
			}
		);
		Monkey\Functions\when( 'wp_strip_all_tags' )->alias(
			static function ( $text ) {
				// This mock implements wp_strip_all_tags(), so strip_tags is the point.
				return trim( strip_tags( $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Mocking the wrapper itself.
			}
		);
		Monkey\Functions\when( 'tag_escape' )->returnArg();
		Monkey\Functions\when( 'user_trailingslashit' )->returnArg();
		Monkey\Functions\when( 'wp_unslash' )->returnArg();
		Monkey\Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
		// Mirrors WordPress: the characters are escaped, the entities are not
		// decoded again, and the quotes are left alone for ENT_NOQUOTES.
		Monkey\Functions\when( '_wp_specialchars' )->alias(
			static function ( $text, $quote_style = ENT_NOQUOTES, $charset = false, $double_encode = false ) {
				$text = (string) $text;

				if ( '' === $text ) {
					return '';
				}

				if ( ! is_string( $charset ) ) {
					$charset = 'UTF-8';
				}

				if ( ! preg_match( '/[&<>"\']/', $text ) ) {
					return $text;
				}

				return htmlspecialchars( $text, $quote_style, $charset, $double_encode );
			}
		);
		Monkey\Functions\when( 'sanitize_text_field' )->alias(
			static function ( $text ) {
				return trim( strip_tags( (string) $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Mocking the wrapper itself.
			}
		);
		Monkey\Functions\when( 'wp_kses' )->alias( 'BreadcrumbBlock\Tests\kses_stub' );
		Monkey\Functions\when( 'wp_parse_url' )->alias(
			static function ( $url, $component = -1 ) {
				return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- Mocking the wrapper itself.
			}
		);

		Monkey\Functions\stubTranslationFunctions();
		Monkey\Functions\stubEscapeFunctions();

		// Mirrors WordPress: the characters that are not allowed in a URL are
		// dropped and a URL without a scheme is left as it is. The Brain
		// Monkey stub adds a scheme, which would hide a link that takes its
		// host from the request.
		Monkey\Functions\when( 'esc_url_raw' )->alias(
			static function ( $url ) {
				$url = str_replace( ' ', '%20', ltrim( (string) $url ) );

				return (string) preg_replace( '|[^a-z0-9-~+_.?#=!&;,/:%@$\|*\'()\[\]\\x80-\\xff]|i', '', $url );
			}
		);

		$this->reset_singleton();
	}

	/**
	 * Reset Brain Monkey and the singleton.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		$this->apply_filters_override = null;
		$this->reset_singleton();
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Stub every query conditional the plugin reads, with the given ones true.
	 *
	 * @param array $enabled Conditionals that should return true.
	 * @return void
	 */
	protected function stub_query_conditionals( array $enabled = [] ) {
		$conditionals = [
			'is_front_page',
			'is_paged',
			'is_home',
			'is_404',
			'is_attachment',
			'is_single',
			'is_page',
			'is_post_type_archive',
			'is_category',
			'is_tag',
			'is_author',
			'is_date',
			'is_tax',
			'is_search',
			'is_year',
			'is_month',
			'is_day',
			'get_query_var',
		];

		foreach ( $conditionals as $conditional ) {
			if ( in_array( $conditional, $enabled, true ) ) {
				Monkey\Functions\when( $conditional )->justReturn( true );
			} else {
				Monkey\Functions\when( $conditional )->justReturn( false );
			}
		}
	}

	/**
	 * Override the behavior of apply_filters for the current test.
	 *
	 * @param callable $callback Receives ( $hook_name, $value ) and returns the filtered value.
	 * @return void
	 */
	protected function override_apply_filters( callable $callback ) {
		$this->apply_filters_override = $callback;
	}

	/**
	 * Read a protected or private property from a Breadcrumbs instance.
	 *
	 * @param Breadcrumbs $breadcrumbs Breadcrumbs instance.
	 * @param string      $name        Property name.
	 * @return mixed
	 */
	protected function get_property( Breadcrumbs $breadcrumbs, $name ) {
		$property = new \ReflectionProperty( Breadcrumbs::class, $name );
		$property->setAccessible( true );

		return $property->getValue( $breadcrumbs );
	}

	/**
	 * Stub a single-post context: terms by id, post meta, and the editor globals.
	 *
	 * @param array  $terms_by_id      Assigned WP_Term stubs keyed by term id.
	 * @param array  $meta             Post meta values keyed by meta key.
	 * @param string $post_type        The post type of the single post.
	 * @param array  $taxonomy_mapping Per-post-type taxonomy mapping (post type => taxonomy slug).
	 * @return void
	 */
	protected function stub_single_post(
		array $terms_by_id,
		array $meta = [],
		string $post_type = 'post',
		array $taxonomy_mapping = []
	): void {
		$this->stub_terms( $terms_by_id );
		$this->stub_post_meta( $meta );
		$this->stub_query_conditionals( [ 'is_single' ] );

		Monkey\Functions\when( 'get_option' )->alias(
			static function ( $name ) use ( $taxonomy_mapping ) {
				return 'breadcrumb_block_taxonomies' === $name ? $taxonomy_mapping : '';
			}
		);

		Monkey\Functions\when( 'get_post' )->alias(
			static fn () => new \WP_Post( 42, $post_type )
		);
		Monkey\Functions\when( 'home_url' )->justReturn( 'http://example.org/' );
		Monkey\Functions\when( 'get_post_type' )->justReturn( $post_type );
		Monkey\Functions\when( 'get_the_title' )->justReturn( 'Long Post Title' );
		Monkey\Functions\when( 'get_permalink' )->justReturn( 'http://example.org/long-post/' );
		Monkey\Functions\when( 'get_the_category' )->alias(
			static fn () => array_values( $terms_by_id )
		);
		Monkey\Functions\when( 'get_term_link' )->alias(
			static fn ( $term ) => 'http://example.org/term/' . (int) ( $term->term_id ?? 0 ) . '/'
		);
		Monkey\Functions\when( 'get_ancestors' )->justReturn( [] );
		Monkey\Functions\when( 'get_term_meta' )->justReturn( '' );
		Monkey\Functions\when( 'taxonomy_exists' )->justReturn( true );
	}

	/**
	 * Build the single-post trail.
	 *
	 * @param array  $args      Trail arguments.
	 * @param string $post_type The post type of the single post.
	 * @return string
	 */
	protected function single_trail( array $args = [], string $post_type = 'post' ): string {
		$GLOBALS['post'] = new \WP_Post( 42, $post_type ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Simulating the WordPress global for the single-post trail.

		$breadcrumbs = Breadcrumbs::get_instance();

		return $breadcrumbs->get_breadcrumb_trail( $args );
	}

	/**
	 * Resolve a post argument the way WordPress does: a post object, a post ID,
	 * or the current post when the ID is empty.
	 *
	 * @param mixed    $post    The post argument.
	 * @param array    $posts   The known posts, keyed by ID.
	 * @param \WP_Post $current The current post.
	 * @return \WP_Post|null
	 */
	protected function resolve_post( $post, array $posts, \WP_Post $current ): ?\WP_Post {
		if ( $post instanceof \WP_Post ) {
			return $post;
		}

		$id = (int) $post;

		if ( ! $id ) {
			return $current;
		}

		return $posts[ $id ] ?? null;
	}

	/**
	 * Stub the post lookups used by the single-item trails.
	 *
	 * @param array    $posts     The known posts, keyed by ID.
	 * @param array    $permalinks The permalinks, keyed by post ID.
	 * @param \WP_Post $current   The current post.
	 * @return void
	 */
	protected function stub_post_lookups( array $posts, array $permalinks, \WP_Post $current ): void {
		Monkey\Functions\when( 'get_post' )->alias(
			function ( $post = null ) use ( $posts, $current ) {
				return $this->resolve_post( $post, $posts, $current );
			}
		);

		Monkey\Functions\when( 'get_post_type' )->alias(
			function ( $post = null ) {
				return $post instanceof \WP_Post ? $post->post_type : '';
			}
		);

		Monkey\Functions\when( 'get_the_title' )->alias(
			function ( $post = 0 ) use ( $posts, $current ) {
				$post = $this->resolve_post( $post, $posts, $current );

				return $post ? $post->post_title : '';
			}
		);

		// Like WordPress: an unknown post has no permalink.
		Monkey\Functions\when( 'get_permalink' )->alias(
			function ( $post = 0 ) use ( $posts, $permalinks, $current ) {
				$post = $this->resolve_post( $post, $posts, $current );

				return $post ? ( $permalinks[ $post->ID ] ?? false ) : false;
			}
		);
	}

	/**
	 * Stub terms keyed by id, and has_term() against the assigned ids.
	 *
	 * @param array $terms_by_id WP_Term stubs keyed by term id.
	 * @return void
	 */
	protected function stub_terms( array $terms_by_id ): void {
		Monkey\Functions\when( 'get_term' )->alias(
			static function ( $id ) use ( $terms_by_id ) {
				return $terms_by_id[ (int) $id ] ?? null;
			}
		);
		Monkey\Functions\when( 'has_term' )->alias(
			static fn ( $term ) => array_key_exists( (int) $term, $terms_by_id )
		);
	}

	/**
	 * Stub post meta values keyed by meta key.
	 *
	 * @param array $meta Meta values keyed by meta key.
	 * @return void
	 */
	protected function stub_post_meta( array $meta ): void {
		Monkey\Functions\when( 'get_post_meta' )->alias(
			static function ( $id, $key = '' ) use ( $meta ) {
				return $meta[ $key ] ?? '';
			}
		);
	}

	/**
	 * Reset the Breadcrumbs singleton between tests.
	 *
	 * @return void
	 */
	private function reset_singleton() {
		$property = new \ReflectionProperty( Breadcrumbs::class, 'instance' );
		$property->setAccessible( true );
		$property->setValue( null, null );
	}
}
