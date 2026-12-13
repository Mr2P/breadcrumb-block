<?php
/**
 * Tests for the meta authorization callbacks.
 *
 * @package BreadcrumbBlock\Tests
 */

namespace BreadcrumbBlock\Tests;

use Brain\Monkey;

/**
 * The auth callbacks must check the specific object being edited.
 */
class MetaAuthTest extends TestCase {

	/**
	 * Register the meta for one post type and return the stored auth callback.
	 *
	 * @param class-string $meta_class The registering class name.
	 * @return callable
	 */
	private function registered_post_meta_auth_callback( string $meta_class ): callable {
		$captured = [];

		Monkey\Functions\when( 'get_post_types' )->justReturn( [ 'post' ] );
		Monkey\Functions\when( 'get_post_type_object' )->justReturn(
			(object) array(
				'cap' => (object) array(
					'edit_posts'        => 'edit_posts',
					'edit_others_posts' => 'edit_others_posts',
				),
			)
		);
		Monkey\Functions\when( 'get_taxonomies' )->justReturn( [] );
		Monkey\Functions\when( 'register_post_meta' )->alias(
			static function ( $post_type, $key, $args ) use ( &$captured ) {
				$captured = $args;
				return true;
			}
		);
		Monkey\Functions\when( 'add_action' )->justReturn( true );

		$meta_class::init();

		return $captured['auth_callback'];
	}

	/**
	 * An author is refused another user's post.
	 *
	 * @return void
	 */
	public function test_short_title_auth_callback_checks_the_post() {
		$auth_callback = $this->registered_post_meta_auth_callback( \BreadcrumbBlock\Short_Title::class );

		Monkey\Functions\when( 'current_user_can' )->alias(
			static fn ( $cap, $object_id = 0 ) => 'edit_post' === $cap && 42 === $object_id
		);

		$this->assertTrue( $auth_callback( false, '_breadcrumb_short_title', 42 ) );
		$this->assertFalse( $auth_callback( false, '_breadcrumb_short_title', 7 ) );
	}

	/**
	 * The primary term meta gets the same per-object check.
	 *
	 * @return void
	 */
	public function test_primary_term_auth_callback_checks_the_post() {
		$auth_callback = $this->registered_post_meta_auth_callback( \BreadcrumbBlock\Primary_Term::class );

		Monkey\Functions\when( 'current_user_can' )->alias(
			static fn ( $cap, $object_id = 0 ) => 'edit_post' === $cap && 42 === $object_id
		);

		$this->assertTrue( $auth_callback( false, '_breadcrumb_primary_term', 42 ) );
		$this->assertFalse( $auth_callback( false, '_breadcrumb_primary_term', 7 ) );
	}

	/**
	 * Term meta is checked against the specific term.
	 *
	 * @return void
	 */
	public function test_short_title_term_auth_callback_checks_the_term() {
		$captured = [];

		Monkey\Functions\when( 'get_post_types' )->justReturn( [] );
		Monkey\Functions\when( 'get_taxonomies' )->justReturn( [ 'category' ] );
		Monkey\Functions\when( 'get_taxonomy' )->justReturn(
			(object) [
				'cap' => (object) [ 'manage_terms' => 'manage_categories' ],
			]
		);
		Monkey\Functions\when( 'register_term_meta' )->alias(
			static function ( $taxonomy, $key, $args ) use ( &$captured ) {
				$captured = $args;
				return true;
			}
		);
		Monkey\Functions\when( 'add_action' )->justReturn( true );

		\BreadcrumbBlock\Short_Title::init();

		Monkey\Functions\when( 'current_user_can' )->alias(
			static fn ( $cap, $object_id = 0 ) => 'edit_term' === $cap && 9 === $object_id
		);

		$this->assertTrue( $captured['auth_callback']( false, '_breadcrumb_short_title', 9 ) );
		$this->assertFalse( $captured['auth_callback']( false, '_breadcrumb_short_title', 3 ) );
	}
}
