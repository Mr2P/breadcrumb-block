<?php
/**
 * Minimal stubs of WordPress data objects for pure unit tests.
 *
 * phpcs:ignoreFile Generic.Files.OneObjectStructurePerFile.MultipleFound -- Test stubs live together in one file.
 *
 * @package BreadcrumbBlock\Tests
 */

/**
 * A Breadcrumbs instance whose KSES boundary is stubbed.
 *
 * The base implementation calls wp_kses(); this stand-in performs the same job
 * for the separator allowlist so the tests stay pure unit tests.
 */
class Stubbed_Breadcrumbs extends \BreadcrumbBlock\Breadcrumbs {
	/**
	 * Keep only the allowlisted elements and attributes.
	 *
	 * @param string $svg The SVG markup to filter.
	 * @return string
	 */
	protected function kses_separator_svg( string $svg ): string {
		// Uses the same allowlist builder as production, extension included.
		$allowed = $this->get_separator_svg_allowed();

		return (string) preg_replace_callback(
			'#<(/?)([a-z][a-z0-9-]*)([^>]*)>#i',
			static function ( $tag ) use ( $allowed ) {
				$name = strtolower( $tag[2] );

				if ( ! array_key_exists( $name, $allowed ) ) {
					return '';
				}

				if ( '/' === $tag[1] ) {
					return '</' . $name . '>';
				}

				$attributes = '';
				preg_match_all( '/([a-z][a-z0-9-]*)="([^"]*)"/i', $tag[3], $matches, PREG_SET_ORDER );

				foreach ( $matches as $attribute ) {
					$attribute_name = strtolower( $attribute[1] );

					if ( array_key_exists( $attribute_name, $allowed[ $name ] ) ) {
						$attributes .= ' ' . $attribute_name . '="' . $attribute[2] . '"';
					}
				}

				return '<' . $name . $attributes . '>';
			},
			$svg
		);
	}
}

/**
 * Minimal WP_Post stub.
 */
class WP_Post {

	/**
	 * Post ID.
	 *
	 * @var int
	 */
	public $ID = 0;

	/**
	 * Post type.
	 *
	 * @var string
	 */
	public $post_type = 'post';

	/**
	 * Post title.
	 *
	 * @var string
	 */
	public $post_title = '';

	/**
	 * Parent post ID.
	 *
	 * @var int
	 */
	public $post_parent = 0;

	/**
	 * Constructor.
	 *
	 * @param int    $id          Post ID.
	 * @param string $post_type   Post type.
	 * @param int    $post_parent Parent post ID.
	 * @param string $post_title  Post title.
	 */
	public function __construct( $id = 0, $post_type = 'post', $post_parent = 0, $post_title = '' ) {
		$this->ID          = (int) $id;
		$this->post_type   = (string) $post_type;
		$this->post_parent = (int) $post_parent;
		$this->post_title  = (string) $post_title;
	}
}

/**
 * Minimal WP_Post_Type stub.
 */
class WP_Post_Type {

	/**
	 * Post type slug.
	 *
	 * @var string
	 */
	public $name = '';

	/**
	 * Labels.
	 *
	 * @var object
	 */
	public $labels;

	/**
	 * Whether the post type has an archive.
	 *
	 * @var string
	 */
	public $has_archive = '';

	/**
	 * Constructor.
	 *
	 * @param string $name     Post type slug.
	 * @param string $singular Singular label.
	 */
	public function __construct( $name = '', $singular = '' ) {
		$this->name   = (string) $name;
		$this->labels = (object) [
			'name'          => (string) $name,
			'singular_name' => (string) ( $singular ?: $name ),
		];
	}
}

/**
 * Minimal WP_Term stub.
 */
class WP_Term {

	/**
	 * Term ID.
	 *
	 * @var int
	 */
	public $term_id = 0;

	/**
	 * Term name.
	 *
	 * @var string
	 */
	public $name = '';

	/**
	 * Term taxonomy.
	 *
	 * @var string
	 */
	public $taxonomy = '';

	/**
	 * Parent term ID.
	 *
	 * @var int
	 */
	public $parent = 0;

	/**
	 * Constructor.
	 *
	 * @param int    $id       Term ID.
	 * @param string $name     Term name.
	 * @param string $taxonomy Term taxonomy.
	 */
	public function __construct( $id = 0, $name = '', $taxonomy = '' ) {
		$this->term_id  = (int) $id;
		$this->name     = (string) $name;
		$this->taxonomy = (string) $taxonomy;
	}
}

/**
 * Minimal WP_Block stub.
 */
class WP_Block {

	/**
	 * Constructor.
	 */
	public function __construct() {}
}

/**
 * Minimal WP_Taxonomy stub.
 */
class WP_Taxonomy {

	/**
	 * Taxonomy slug.
	 *
	 * @var string
	 */
	public $name = '';

	/**
	 * Whether the taxonomy is hierarchical.
	 *
	 * @var bool
	 */
	public $hierarchical = false;

	/**
	 * Whether the taxonomy is public.
	 *
	 * @var bool
	 */
	public $public = true;

	/**
	 * Post types the taxonomy is attached to.
	 *
	 * @var array
	 */
	public $object_type = [];

	/**
	 * Constructor.
	 *
	 * @param string $name        Taxonomy slug.
	 * @param bool   $hierarchical Whether the taxonomy is hierarchical.
	 * @param array  $object_type Post types the taxonomy is attached to.
	 */
	public function __construct( $name = '', $hierarchical = true, $object_type = [] ) {
		$this->name         = (string) $name;
		$this->hierarchical = (bool) $hierarchical;
		$this->object_type  = (array) $object_type;
		$this->public       = true;
	}
}
