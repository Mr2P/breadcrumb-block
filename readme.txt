=== Breadcrumb Block ===
Contributors:      Mr2P
Tags:              breadcrumb, block, SEO, navigation, WooCommerce
Requires PHP:      8.0
Requires at least: 7.1
Tested up to:      7.2
Stable tag:        1.2.3
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html
Donate link:       https://boldblocks.net?utm_source=wp.org&utm_campaign=readme&utm_medium=link&utm_content=Breadcrumb+Block+Donate

A lightweight breadcrumb block with multiple separators, primary taxonomy and terms, short titles, SEO-friendly, and WooCommerce support.

== Description ==

Add a breadcrumb trail to your WordPress site with more control and useful features than the default Breadcrumb block, while keeping things simple and lightweight.

Breadcrumb Block is a single-block plugin designed to do one thing well: display flexible, SEO-friendly breadcrumb navigation without unnecessary complexity or overhead.

**Why choose Breadcrumb Block?**

- **Multiple separator icons:** Choose from a collection of built-in separator icons to match your site's design.
- **Primary taxonomy selection:** Choose which taxonomy appears in breadcrumb trails for each post type, instead of relying on the default taxonomy.
- **Primary term selection:** Set a primary term for individual posts to control which term and parent hierarchy appear in the breadcrumb trail.
- **Short titles:** Use shorter labels for posts and taxonomy terms without changing their actual titles.
- **SEO-friendly:** Automatically generates JSON-LD structured data for search engines.
- **WooCommerce compatible:** Supports breadcrumb trails for WooCommerce products and product categories.
- **Easy customization:** Customize labels, separators, markup, and breadcrumb items through block settings and developer-friendly hooks.
- **Works everywhere:** Use it in the Block Editor, Site Editor, and template files.

No complicated setup, no bloated features. Just a lightweight breadcrumb block with the extra controls you actually need.

=== How to customize the breadcrumb ===

1. How to change/remove an item?

        add_filter( 'breadcrumb_block_get_item', function ( $item_args, $context, $breadcrumbs_instance ) {
          // Ignore items without context.
          if ( ! $context || ! ( $context['object'] ?? false ) ) {
            return $item_args;
          }

          // Eg: remove a term.
          if ( 'term' === ( $context['type'] ?? '' ) && 'term-slug' === $context['object']->slug ) {
            return false;
          }

          // Eg: Change the title of a page.
          if ( 'page' === ( $context['type'] ?? '' ) && page_id_to_change === $context['object']->ID ) {
            $item_args[0] = 'Make it shorter';
          }

          return $item_args;
        }, 10, 3 );

    $item_args is a 3-item array: `[$item_label, $item_link, $item_attrs]`
    $context is an associative array: `['type' => 'item type', 'object' => 'item object']`. `type` can be one of the following values: `front_page`, `home`, `shop`, `page`, `post`, `single`, `term`, `taxonomy`, `post_type_archive`, `search`, `404`, `paged`, `author`, `date_year`, `date_month`, `date_day`, `attachment`.

2. How to change the markup of the block?

        add_filter( 'breadcrumb_block_get_breadcrumb_trail', function ( $markup, $args, $breadcrumbs_instance ) {
          return $markup;
        }, 10, 3 );

3. How to add or remove the items from the breadcrumb trail?

        add_filter( 'breadcrumb_block_get_items', function ( $items, $breadcrumbs_instance ) {
          return $items;
        }, 10, 2 );

4. How to use a custom separator for the breadcrumb trail?

    Select the block in the editor and paste your own SVG markup (or any text) into the "Separator value" field in the block settings. The field shows the value that is stored: picking one of the presets above fills it, and the separator is sanitized when the block renders, so only safe drawing elements and attributes survive and everything else is removed.

    To set the separator for every trail, use the hook:

        add_filter( 'breadcrumb_block_get_args', function ( $args ) {
          // For example, change separator.
          $args['separator'] = '<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor"	width="1em"	height="1em" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M3.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L9.293 8 3.646 2.354a.5.5 0 0 1 0-.708z"/><path fill-rule="evenodd" d="M7.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L13.293 8 7.646 2.354a.5.5 0 0 1 0-.708z"/></svg>';
          return $args;
        } );

    The custom separator should be an inline SVG. To make sure it displays properly, it should have three attributes: width, height, and fill. The values of these attributes should be as follows: `fill="currentColor" width="1em" height="1em"`.
    Using this hook, you can customize other attributes such as container, before, after, list_tag, item_tag, item_before, item_after, separator.

5. How to prepend the blog page to all single posts?

        add_action( 'breadcrumb_block_single_prepend', function ( $post, $breadcrumbs_instance ) {
          if ( 'post' === $post->post_type ) {
            $blog_id = get_option( 'page_for_posts');
            if ( $blog_id ) {
              $breadcrumbs_instance->add_item( get_the_title( $blog_id ), get_permalink( $blog_id ) );
            }
          }
        }, 10, 2 );

6. How to show a shorter title for an item?

    Each public post type and taxonomy has a `Breadcrumb short title` field: a panel in the block editor sidebar for posts, and a field on the term edit screens. When it is set, the trail and the JSON-LD structured data show the short title, while the item keeps its real title everywhere else.

    To migrate short titles from other SEO plugins, or to override the value per item, use the `breadcrumb_block_get_short_title` filter. For example, to fall back to the Yoast SEO breadcrumb title:

        add_filter( 'breadcrumb_block_get_short_title', function ( $short_title, $object ) {
          if ( '' === $short_title && $object instanceof WP_Post ) {
            return get_post_meta( $object->ID, '_yoast_wpseo_bctitle', true );
          }
          return $short_title;
        }, 10, 2 );

7. How to show a different taxonomy or term for a single item?

    Settings > Breadcrumb Block maps each post type to the taxonomy shown in its single-item trails (Auto by default - `category` for posts, `product_cat` for products). Pick a public taxonomy - flat ones like tags work too; their terms simply show without a parent path.

    To pin a specific term per post, use the `Primary term` dropdown in the `Breadcrumb` sidebar panel: it lists the terms assigned to the post from the taxonomy selected in the block settings, and the selected term (with its parent terms) replaces the default one in the trail and the JSON-LD. When nothing is selected, the default applies.

    To migrate primary terms from Yoast SEO, or to override the value per item, use the `breadcrumb_block_get_primary_term` filter. For example, to fall back to the Yoast primary category:

        add_filter( 'breadcrumb_block_get_primary_term', function ( $primary_term, $post ) {
          if ( ! $primary_term && class_exists( 'WPSEO_Primary_Term' ) ) {
            $yoast_primary = new WPSEO_Primary_Term( 'category', $post->ID );
            $term_id = $yoast_primary->get_primary_term();
            if ( $term_id ) {
              return get_term( $term_id );
            }
          }
          return $primary_term;
        }, 10, 2 );

If this plugin is useful for you, please do a quick review and [rate it](https://wordpress.org/support/plugin/breadcrumb-block/reviews/#new-post) on WordPress.org to help us spread the word. I would very much appreciate it.

Please check out my other plugins if you're interested:

- **[Content Blocks Builder](https://wordpress.org/plugins/content-blocks-builder)** - Build custom layouts and blocks visually in the Block Editor without needing a code editor, using only core blocks and native Gutenberg features.
- **[Meta Field Block](https://wordpress.org/plugins/display-a-meta-field-as-block)** - A single block to display custom fields in the Block Editor without coding. It supports ACF, MetaBox, WooCommerce, meta, rest field, shortcode and more. Works everywhere: in the Site Editor (FSE), the Block Editor, inside Query Loop, WooCommerce Product Collection, Term Query blocks, and even in template files.
- **[SVG Block](https://wordpress.org/plugins/svg-block)** - A block to display SVG images as blocks. Useful for images, icons, dividers, and buttons. It allows you to upload SVG images and load them into the icon library.
- **[Icon separator](https://wordpress.org/plugins/icon-separator)** - A tiny block just like the core/separator block but with the ability to add an icon.
- **[Block Enhancements](https://wordpress.org/plugins/block-enhancements)** - Adds practical features to blocks like icons, box shadows, transforms, etc.
- **[Counting Number Block](https://wordpress.org/plugins/counting-number-block)** - A block to display numbers with a counting effect
- **[Better YouTube Embed Block](https://wordpress.org/plugins/better-youtube-embed-block)** - A block to solve the performance issue with embedded YouTube videos. It can also embed multiple videos and playlists.

The plugin is developed using @wordpress/create-block.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins` directory, or install the plugin through the WordPress plugins screen directly.
1. Activate the plugin through the 'Plugins' screen in WordPress


== Frequently Asked Questions ==

= How is this different from the default Breadcrumb block? =

Breadcrumb Block builds on the simplicity of the default breadcrumb experience with additional practical features. You can choose from multiple separator icons, select the taxonomy and primary term used in breadcrumb trails, set shorter titles for posts and terms, and customize the output. It also supports JSON-LD structured data and WooCommerce, all while remaining lightweight and easy to use.

= What problem does this plugin solve? =

It provides a simple way to add SEO-friendly breadcrumb navigation to your WordPress site, with more control over how breadcrumb items are displayed and organized.

= Can I choose which taxonomy appears in the breadcrumb trail? =

Yes. You can select a taxonomy for each post type in the Breadcrumb Block settings. You can also choose a primary term for individual posts.

= Can I use shorter titles in breadcrumb trails? =

Yes. Posts and taxonomy terms have a Breadcrumb short title field. When set, the shorter title appears in the breadcrumb trail and its JSON-LD structured data without changing the original title.

= Does it support WooCommerce? =

Yes. Breadcrumb Block supports WooCommerce products and product categories.

= Where can I use this block? =

You can use it in the Block Editor, Site Editor, and template files.

== Screenshots ==

1. Block settings

== Changelog ==

= 1.2.3 =
*Release Date - 13 December 2026*

* Added    - Custom SVG separators through `breadcrumb_block_get_args`, limited to safe drawing elements and attributes
* Added    - A "Separator value" field in the block settings: it holds the text or SVG markup between the items, and picking a preset fills it
* Improved - Separator presets are shared between the sidebar and editor preview, and values saved with whitespace between tags keep working
* Improved - A custom SVG separator in the block markup renders as an icon, so it no longer needs a PHP filter
* Security - Encode shortcode brackets in breadcrumb names, so a search term or filter value can not execute a shortcode in the block output
* Security - Check the edited object in the protected meta authorization callbacks
* Security - Sanitize the gap attribute and reject non-string separators or non-array labels before rendering
* Security - Allowlist item attribute names and derive linkless JSON-LD item URLs from `home_url()`, so stored or visitor input cannot inject attributes or a host domain
* Security - Sanitize the separator the same way wherever it comes from: the value stored in the block markup and a value supplied by `breadcrumb_block_get_args` both keep safe drawing attributes only, and everything else is escaped text
* Security - The editor preview parses a custom separator with the same allowlist and renders it with React elements, instead of injecting stored SVG markup
* Fixed    - A non-text label or home text value no longer causes a fatal error
* Fixed    - Separator icon options expose an accessible name in the editor
* Deprecated - `breadcrumb_block_strip_shortcodes`: item names and separators are always neutralised, so the hook is no longer needed for shortcode safety and will be removed in 2.0.0

= 1.2.2 =
*Release Date - 02 December 2026*

* Fixed    - Fatal error on attachment pages whose parent post no longer exists
* Fixed    - Attachment trail showed the attachment title twice when the attachment had no parent
* Fixed    - Page trail repeated the current page when a parent page no longer exists

= 1.2.1 =
*Release Date - 25 November 2026*

* Added    - Primary term selection: choose the taxonomy shown for single-item trails in the block settings, and a per-post primary term in the Breadcrumb sidebar panel
* Added    - Breadcrumb short title: a per-post and per-term field to show a shorter label in the trail and the JSON-LD structured data
* Fixed    - JSON-LD `name` showed raw HTML entities (e.g. `&ldquo;`) instead of the text the visitor sees

= 1.1.1 =
*Release Date - 07 May 2026*

* Improved - Updated instpector control style

= 1.1.0 =
*Release Date - 24 November 2025*

* Improved - Revamped inspector settings and added more sepaprator icons
* Added    - UI for inputting labels
* Added    - Support for shadow

= 1.0.16 =
*Release Date - 16 January 2025*

* Changed - Updated placeholder texts to be more meaningful (props [rafaelvolpi](https://github.com/rafaelvolpi)).

= 1.0.15 =
*Release Date - 28 October 2024*

* Added   - Support clientNavigation interactivity
* Updated - Replace classnames with clsx
* Updated - Tested up to WP 6.7

= 1.0.14 =
*Release Date - 07 May 2024*

* Added    - Add the breadcrumbs instance to the `breadcrumb_block_get_item` hook
* Added    - Add the new hook `breadcrumb_block_single_prepend`
* Improved - Add the commented text to remove the output not escaped warning

= 1.0.13 =
*Release Date - 30 April 2024*

* Added - A new hook `breadcrumb_block_get_item` for customizing/removing each item of the breadcrumbs

= 1.0.12 =
*Release Date - 22 September 2023*

* Added - A new hook `breadcrumb_block_get_args` for customizing the output of the breadcrumb.

= 1.0.11 =
*Release Date - 12 August 2023*

* DEV - Refactor block metadata and upgrade to apiVerion 3
* DEV - Add a hook `apply_filters( 'breadcrumb_block_strip_shortcodes', false, $breadcrumb_instance )` to allow opt-in/opt-out shortcodes in the post title. Thanks to Steven A. Zahm (https://github.com/shazahm1)
* DEV - Add parent crumbs to other hierarchical post types. Thanks to Steven A. Zahm (https://github.com/shazahm1)
* DEV - Add a hook `apply_filters( 'breadcrumb_block_add_post_type_name', true, $post, $breadcrumb_instance )` to allow opt-in/opt-out post type name for custom post types
* Fix - Conflict style with Bootstrap's breadcrumb

= 1.0.10 =
*Release Date - 13 Apr 2023*

* DEV - Add a setting to input a custom home text

= 1.0.9 =
*Release Date - 24 Mar 2023*

* FIX - Error converting WP_Post_Type to string. Thanks to @tnchuntic for reporting it.

= 1.0.8 =
*Release Date - 20 Mar 2023*

* DEV - Make the block compatible with woocommerce

= 1.0.7 =
*Release Date - 11 Mar 2023*

* FIX - Add namespace to class_exists check

= 1.0.6 =
*Release Date - 12 Feb 2023*

* Add new hooks `breadcrumb_block_home_text`, `breadcrumb_block_home_url`

= 1.0.5 =
*Release Date - 05 Feb 2023*

* DEV - Add a setting to hide the home page link

= 1.0.4 =
*Release Date - 19 Jan 2023*

* FIX - Gap issue: adding the semicolon to the CSS variable
* FIX - Could not modify breadcrumb data via the `breadcrumb_block_get_items` filter
* DEV - Add a new arrow icon as a separator

= 1.0.3 =
*Release Date - 13 Dec 2022*

* DEV - Use post_type->labels->name instead of post_type->labels->singular_name for custom post type archive name
* DEV - Add http://schema.org as @context for structured data
* Note: Big thanks to [Yannick](https://wordpress.org/support/users/ja4st3r) for this release

= 1.0.2 =
*Release Date - 08 Dec 2022*

* DEV - Add a setting to hide the current page title

= 1.0.1 =
*Release Date - 01 Dec 2022*

* FIX - Syntax error on PHP version 7.0.0

= 1.0.0 =
*Release Date - 22 Oct 2022*


