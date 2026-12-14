# Breadcrumb Block - Business Logic Reference

Complete reference for `includes/breadcrumbs.php` (`BreadcrumbBlock\Breadcrumbs`). Verified against the code; update this file whenever the class changes.

## Class overview

`Breadcrumbs` is a singleton. Access it with `Breadcrumbs::get_instance()`. State:

| Property | Type | Purpose |
|----------|------|---------|
| `$items` | array | Crumb items for the current trail. Each item: `[ (string) name, (string) link, (array) attrs ]`. |
| `$args` | array | Parsed trail arguments (see `parse_args`). |
| `$structured_data` | array\|null | BreadcrumbList markup array generated during render (encoded to JSON in `wp_footer`). |

Constructor hooks:

- `breadcrumb_block_render_breadcrumb_trail` (action) -> `generate_breadcrumb_structured_data()` - builds the JSON-LD whenever a trail renders.
- `wp_footer` -> `output_structured_data()` - prints the JSON-LD once per page.

## Lifecycle

`get_breadcrumb_trail( $args = [] )` is the only entry point (called by the block render callback, or directly by themes). `get_instance()` builds via `new static()`, so a subclass can override the protected boundaries (`sanitize_separator()`, `kses_separator_svg()`) in tests and in site code.

1. The incoming `separator` argument (the stored block attribute when called by the block) goes through `sanitize_separator()`: a value longer than `SEPARATOR_MAX_LENGTH` (4096 bytes) is ignored before anything parses it, a value that starts with an SVG element keeps its safe drawing attributes, every other value is escaped text.
2. `parse_args( $args )` - merges with defaults, fills default labels, applies `breadcrumb_block_get_args`, then normalizes labels again (a non-scalar label falls back to its default). A filter can replace the already-sanitized separator.
3. When the filter changed the separator, the new value goes through `sanitize_separator()` again, so a filtered value can not widen what the trail renders. A value the filter left alone is not parsed twice.
4. `reset()` - clears old items (important: the instance is a singleton shared across renders).
5. `generate()` - builds `$items` from the current query.
6. Renders the trail HTML. Each item name goes through `encode_shortcode_brackets()` so no shortcode can be found in it. The separator is resolved once per trail and shared by every item.
7. Applies the deprecated `breadcrumb_block_strip_shortcodes` filter (default `false`; return `true` to run `strip_shortcodes()` on the markup). Item names and separators are always neutralised, so the hook is no longer needed for shortcode safety; it will be removed in 2.0.0.
8. Applies `breadcrumb_block_get_breadcrumb_trail` filter on the final HTML.
9. Fires `breadcrumb_block_render_breadcrumb_trail` action (triggers structured data generation).
10. Returns the string, or echoes it (and returns an empty string) when `$args['echo']` is `true`.

### Separator markup

There is one trust boundary and one rule, with no separator-specific public filters: the separator stored in block markup and the separator supplied by `breadcrumb_block_get_args` are treated the same way.

1. `sanitize_separator()` first rejects a value longer than `SEPARATOR_MAX_LENGTH` (4096 bytes) without parsing it: the block attribute is unbounded, and the markup scan is not linear, so the length check is the control that keeps a stored value from slowing every front-end render down. A value within the limit that starts with an SVG element keeps its safe drawing markup. The content of every element outside `SEPARATOR_SVG_CONTENT_ELEMENTS` is removed, then `kses_separator_svg()` runs `wp_kses()` with the static `SEPARATOR_SVG_ALLOWED` list. Scripts, event handlers, URLs, inline styles, class names, `<use>` sprites and text elements do not survive. A non-SVG value falls back to `escape_separator_text()`: `htmlspecialchars()` plus `encode_shortcode_brackets()`, so it is neither HTML nor a shortcode. Shortcode brackets in SVG text are encoded, and an icon with no drawable content falls back to escaped text rather than an empty `<svg>`.
2. The sanitizer runs before the filter and again after it when the filter changed the value, so the value a filter sees is already sanitized and the value it returns is sanitized too.

`SEPARATOR_SVG_ALLOWED` covers `svg`, `title`, `path`, `g`, `rect`, `circle`, `ellipse`, `line`, `polyline` and `polygon`, with geometry, fill, stroke, opacity, role and aria attributes. It is not filterable; `get_separator_svg_allowed()` simply returns it. The editor preset data, the allowlist and the client-side sanitizer live in `src/separators.js`: the preview parses a custom SVG with the same allowlist and renders it with React elements, never with `dangerouslySetInnerHTML`.

The block settings write the same `separator` attribute from two places: the preset toggle stores the markup of the preset, and the "Separator value" field stores whatever is typed there, up to `SEPARATOR_MAX_LENGTH` characters (`maxLength` on the textarea); the server limit is the same number of bytes. The field always shows the stored value, so picking a preset fills it and editing it clears the preset selection. The value in `src/separators.js` mirrors the server limit, and the preview renders nothing for a longer value, the same way the front end does.

### Default args (`parse_args`)

| Key | Default | Notes |
|-----|---------|-------|
| `container` | `nav` | Wrapping element. |
| `before` / `after` | `''` | Raw markup around the list. |
| `list_tag` | `ol` | List element. |
| `item_tag` | `li` | Item element. |
| `item_before` / `item_after` | `''` | Raw markup inside each item (currently unused by the block). |
| `separator` | `''` | Sanitized on input and again after `breadcrumb_block_get_args` when the filter changed it: a value over 4096 bytes is ignored, a custom SVG keeps its safe drawing attributes, anything else is escaped text. |
| `aria_label` | `Breadcrumbs` (translatable) | `aria-label` on the container. |
| `labels` | `[]` | See labels below. |
| `echo` | `false` | Echo instead of return. |

### Default labels (`parse_labels`)

Empty or non-scalar label keys are filled with these defaults (all translatable, textdomain `breadcrumb-block`). Scalars are cast to strings, so a label from block attributes or `breadcrumb_block_get_args` can never reach a string parameter as an array:

| Key | Default | Used on |
|-----|---------|---------|
| `home` | `Home` | Front page item. |
| `error404` | `Page not found` | 404 trail. |
| `searchResult` | `Search results for “%s”` | Search trail. |
| `postsTagged` | `Posts tagged “%s”` | Tag trail. |
| `author` | `Author: %s` | Author trail. |
| `page` | `Page %d` | Paged trail. |
| `productsTagged` | `Products tagged “%s”` | Product tag trail. |

## `add_item( string $name, string $link = '', array $attrs = [], array $context = [] ): void`

1. Runs `wp_strip_all_tags( $name )`.
2. Replaces the name with the item's short title when set (see Short title below).
3. Applies the `breadcrumb_block_get_item` filter with `[ $name, $link, $attrs ]`, the `$context`, and the instance.
4. If the filtered value is truthy, appends it to `$items`; a `false` return removes the item.

Note: internal call sites pass `[]` for attrs (an older version passed `false`; both are falsy, so markup is identical - only the value filter callbacks see changed).

## Short title

Each public post type and public taxonomy has a `_breadcrumb_short_title` meta (key: `Short_Title::META_KEY`, registered in `includes/short-title.php`). When it is set on an item's object, `Breadcrumbs::apply_short_title()` swaps the item name before the `breadcrumb_block_get_item` filter runs, so the trail and the JSON-LD both show the short title.

- UI: the "Breadcrumb" panel in the block editor sidebar (public post types, `src/breadcrumb-panel.js`) and fields on the add/edit term forms (public taxonomies).
- Filter `breadcrumb_block_get_short_title` ( string $short_title, \WP_Post|\WP_Term|null $object ): string - override or disable per item; return `''` to keep the real title. The readme documents a Yoast migration snippet using this filter.

## Primary term

Two-level selection of which term path leads to a single item:

- **Site level** (Settings > Breadcrumb Block, option `breadcrumb_block_taxonomies` = post type => taxonomy slug, `Settings::OPTION_KEY`): which taxonomy feeds single-item trails per post type. The screen lists public post types whose singles can show a term path (pages and attachments excluded - their trails never include a term) with their public taxonomies - flat ones like `post_tag` included; a flat term shows without ancestors. Unmapped types use the Auto default: `category` for posts, `product_cat` for products, no term path for others. A mapped taxonomy without assigned terms for an item falls back to the type default. Registered with `show_in_rest` so the editor panel can read it.
- **Per item** (meta `_breadcrumb_primary_term`, integer term id, `Primary_Term::META_KEY`, registered in `includes/primary-term.php`): when set, the term is assigned to the post, **and** the term belongs to the taxonomy mapped for its post type, the trail and the JSON-LD lead through that term and its ancestors. Otherwise the primary term is ignored and the site-level mapping applies.

The panel (`src/breadcrumb-panel.js`) reads the site mapping and lists the post's assigned terms of the mapped taxonomy. `breadcrumb_block_main_term` applies to the default pick only; filter the primary term via `breadcrumb_block_get_primary_term`. The resolution lives in `Breadcrumbs::single_taxonomy_for()` (mapping + type default) and `primary_term_for()`.

Item context (3rd arg to filters, `$context`): `[ 'type' => string, 'object' => WP_Post|WP_Term|WP_Post_Type|null ]`.

Context `type` values produced by the class: `front_page`, `home`, `404`, `attachment`, `single`, `page`, `post` (non-page parent pages), `term`, `taxonomy`, `post_type_archive`, `shop`, `date_year`, `date_month`, `date_day`, `author`, `search`, `paged`.

## `generate()` - which trail runs

Conditional checks, in order (first match wins):

1. Without WooCommerce: `is_home`, `is_404`, `is_attachment`, `is_single`, `is_page`, `is_post_type_archive`, `is_category`, `is_tag`, `is_author`, `is_date`, `is_tax`.
2. With WooCommerce (`class_exists( 'woocommerce' )`), `is_product_category`, `is_product_tag`, `is_shop` are spliced in before `is_page`.
3. `add_crumbs_single()` handles attachment and single posts; `add_crumbs_attachment()` calls it for the parent first.

Guard: the whole trail is skipped on the front page, except when the query is paged. It also runs when WooCommerce is inactive or the shop is not the front page. After the matched trail, `search_trail()` and `paged_trail()` append search/pagination items.

Finally applies the `breadcrumb_block_get_items` filter to the whole array.

## Trail builders

| Method | Trail | Item links | Context types |
|--------|-------|------------|---------------|
| `add_crumbs_front_page` | Home label + URL. Filters: `breadcrumb_block_home_text`, `breadcrumb_block_home_url`. Attrs `rel="home"` (converted to the `--home` class in markup). | yes | `front_page` |
| `add_crumbs_home` | Blog posts page title (when home is a static page). Falls back to the posts page title (`page_for_posts`), then the site title, when `single_post_title()` is empty (paged home, or the block rendered before the loop). `aria-current="page"`. | no | `home` |
| `add_crumbs_404` | `error404` label. `aria-current="page"`. | no | `404` |
| `add_crumbs_attachment` | Parent trail via `add_crumbs_single( parent )` (only when the parent post still exists), then the attachment title. | yes | `attachment` |
| `add_crumbs_single` | See breakdown below. | yes | `single` |
| `add_crumbs_page` | Parent pages via `add_parent_crumbs`, then the page title. | yes | `page` |
| `add_crumbs_post_type_archive` | Post type plural label + archive link. | yes | `post_type_archive` |
| `add_crumbs_category` | Category ancestors (`term_ancestors`) when parented, then the category name. | yes | `term` |
| `add_crumbs_tag` | `postsTagged` label. | yes | `term` |
| `add_crumbs_date` | Year, month, then day (day has no link). | year/month | `date_year`, `date_month`, `date_day` |
| `add_crumbs_tax` | Taxonomy plural label (no link), term ancestors, then the term. | term only | `taxonomy`, `term` |
| `add_crumbs_author` | `author` label with display name, no link. | no | `author` |
| `search_trail` | `searchResult` label, link is the search URL without `paged`. The link is rooted at `home_url()`: the request only contributes its path and query (`get_site_relative_uri()`), so a forged request can not turn the crumb into a link to another host. | yes | `search` |
| `paged_trail` | `page` label with the page number, no link. | no | `paged` |

### `add_crumbs_single( $post_id = 0, $permalink = '' )` breakdown

The post is resolved first: `$post_id`, or the global `$post` when the ID is empty. When the post no longer exists (e.g. the parent of an attachment was deleted) the method returns without adding items - it never fatals on a missing post.

1. Fires `breadcrumb_block_single_prepend` action (add items before everything).
2. **Products** (`product` post type, WooCommerce only): `prepend_shop_page()` - adds the shop page when the product permalink base contains the shop slug and the shop is not the front page.
3. **Main term** (`get_single_main_term()`): the per-item **primary term** (meta `_breadcrumb_primary_term`, when set and assigned to the post; filtered by `breadcrumb_block_get_primary_term`) wins - its taxonomy path (term + ancestors via `term_ancestors`) is used, overriding both defaults. Otherwise the **site-level mapping** (`single_taxonomy_for()`: the `breadcrumb_block_taxonomies` option, per post type) when set: the item's assigned terms of that taxonomy, main term pickable through the `breadcrumb_block_main_term` filter. Otherwise the **type default**: `product_cat` via `wc_get_product_terms` (args filtered by `breadcrumb_block_product_terms_args`) for products, first `category` for posts. A configured taxonomy without assigned terms falls back to the type default - the trail is never emptied.
4. **When no main term resolves**: other post types get the post type archive item (when `has_archive`, skippable via `breadcrumb_block_add_post_type_name`) and the parent chain via `add_parent_crumbs`; posts and products get no term path.
5. Fires `breadcrumb_block_single` and `breadcrumb_block_single_{post_type}` actions.
6. Adds the post title as the current item (`aria-current="page"`).

### Helpers

- `single_taxonomy_for( \WP_Post $post ): string` - resolves the taxonomy for single-item trails: reads the `breadcrumb_block_taxonomies` option per post type, falls back to `category` for posts and `product_cat` for products, `''` for unmapped CPTs.
- `get_single_main_term( \WP_Post $post ): ?\WP_Term` - resolves the main term: primary term meta first, then `default_main_term()`.
- `default_main_term( \WP_Post $post, string $taxonomy ): ?\WP_Term` - picks the default main term from the configured or default taxonomy.
- `main_term_from_terms( $terms, string $taxonomy ): ?\WP_Term` - picks the first term via `breadcrumb_block_main_term`; returns `null` on error or empty.
- `primary_term_for( \WP_Post $post, string $taxonomy ): ?\WP_Term` - reads the `_breadcrumb_primary_term` meta, validates the term exists, matches the taxonomy, and is assigned to the post; filtered by `breadcrumb_block_get_primary_term`.
- `add_parent_crumbs( $parent_id )` - walks the `post_parent` chain, stops at the front page or at a parent post that no longer exists, collects then reverses so the topmost ancestor comes first. Context `page` for pages, `post` otherwise.
- `term_ancestors( $term_id, $taxonomy )` - `get_ancestors()` reversed, each ancestor added with context `term`.
- `prepend_shop_page()` - see products above. Context `shop`.
- `add_crumbs_shop` - shop page title (or product post type label) + product archive link; returns early when the shop is the front page.

## Trail markup

Built in `get_breadcrumb_trail` (only when there is at least one item); the separator is resolved once and the markup of each `<li>` is produced by the `get_breadcrumb_item( $crumb, $key, $item_count, $args, $separator_markup )` helper:

```
<nav role="navigation" aria-label="{aria_label}" class="breadcrumb">
  {before}
  <ol class="breadcrumb-items">
    <li class="breadcrumb-item [--current|--parent|--home]" {attrs}>
      <a href="{link}"><span class="breadcrumb-item-name">{name}</span></a>
      <span class="sep" aria-hidden="true">{separator}</span>   <!-- non-last items only, when separator is set; decorative for assistive technology -->
    </li>
    ...
  </ol>
  {after}
</nav>
```

Rules:

- The last item (`--current`) is never a link; the second-to-last gets `--parent`.
- An item attr `rel="home"` becomes the `breadcrumb-item--home` class and is removed from the output attributes.
- Custom attrs are printed as `key="value"` with `htmlspecialchars` (note for maintainers: not `esc_attr`; values come from trusted code/filter authors).
- Item names are escaped with `esc_html`, links with `esc_url`.

## Structured data

`generate_breadcrumb_structured_data( $breadcrumbs )` builds:

```
{
  "@context": "http://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    { "@type": "ListItem", "position": 1, "item": { "name": "...", "@id": "https://..." } }
  ]
}
```

- `position` is the 1-based array index.
- `name` is the item name with HTML entities decoded (e.g. `Search results for “%s”`), so the schema matches the text the visitor sees - item names are stored entity-encoded for safe markup output.
- `@id` is the crumb link; for linkless crumbs it falls back to the current URL. The host always comes from `home_url()`; only the path and query come from the request, then the result is passed through `esc_url_raw`.
- Filtered by `breadcrumb_block_structured_data( $markup, $breadcrumbs )`.
- `output_structured_data()` prints it in `wp_footer` as `<script type="application/ld+json">` with `wp_json_encode( ..., JSON_HEX_TAG )`. The JSON is printed as it is: a script block is raw text, so HTML entities in it are never decoded and the schema would show the escaped text instead of the text the visitor sees. `JSON_HEX_TAG` encodes the angle brackets, so no name can close the script tag.

## Block render callback (`breadcrumb-block.php`)

`breadcrumb_block_render_block( $attributes, $content, $block )`:

1. Legacy merge: `attributes.homeText` becomes `labels.home` when no custom home label is set. Labels are passed through `breadcrumb_block_get_labels()`, which keeps the array shape; `parse_labels()` then drops non-scalar values back to their default.
2. Calls `get_breadcrumb_trail( [ 'separator' => attributes.separator, 'labels' => attributes.labels ] )`. The separator attribute is sanitized before `breadcrumb_block_get_args` runs and again after it; see Separator markup above.
3. Inline style `--bb--crumb-gap:{gap}` when `gap` is a CSS length (`breadcrumb_block_sanitize_gap()`: unitless `0` or a number with a supported unit, never a free declaration); the editor preview mirrors the same check in `src/gap.js`. Classes `hide-home-page` / `hide-current-page` from the boolean attributes (CSS hides those items on the front end).
4. Wraps everything: `sprintf( '<div %1$s>%2$s</div>', get_block_wrapper_attributes( ... ), $trail )`.

Note: hiding home/current page is CSS-based (`hide-home-page` / `hide-current-page` classes), while the JSON-LD still contains all items.
