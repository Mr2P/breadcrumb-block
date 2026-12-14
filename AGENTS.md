# Breadcrumb Block - Agent Guide

Single-block WordPress breadcrumb plugin. Renders a breadcrumb trail server-side, adds optional JSON-LD `BreadcrumbList` structured data, and integrates with WooCommerce. Block name: `boldblocks/breadcrumb-block`.

- Repository: https://github.com/mr2p/breadcrumb-block
- Plugin site: https://boldblocks.net
- License: GPL-2.0-or-later

This file is the single source of instructions for contributors and AI agents. `CLAUDE.md` points here.

## What this plugin does

Adds a Gutenberg block that outputs a breadcrumb navigation trail on the front end. The block is configurable from the editor (separator, gap, hide home/current page, custom labels, short title, primary term, taxonomy for single items). The breadcrumb logic runs in PHP and adapts to the current query: home, single post, page, archive, category, tag, date, author, search, 404, attachment, and WooCommerce shop/product/tag/category pages.

## Requirements

- WordPress 7.1 or newer (tested up to 7.2)
- PHP 8.0 or newer
- Node.js 22.22.2+, 24.15+, or 26+ (see the `@wordpress/scripts` `engines` field)
- Yarn 1.x and Composer 2
- WP-CLI on `PATH` for the E2E suite
- WooCommerce is optional: the WooCommerce trails load only when the plugin is active

## Setup

```bash
composer install
yarn install
yarn build
```

`build/` is committed to git because compiled assets ship with the plugin. Never edit it by hand: change `src/`, run `yarn build`, and commit the rebuilt files with the source change. `vendor/` and `node_modules/` are ignored; install them from the lock files.

## Repository layout

| File                                 | Role                                                                                                                            |
| ------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------- |
| `breadcrumb-block.php`               | Plugin entry. Namespace `BreadcrumbBlock`. Registers the block on `init` with the server render callback.                       |
| `includes/breadcrumbs.php`           | Core business logic: `BreadcrumbBlock\Breadcrumbs` singleton class.                                                             |
| `includes/settings.php`              | Settings screen for the per-post-type taxonomy mapping (option `breadcrumb_block_taxonomies`).                                  |
| `includes/short-title.php`           | Short title meta registration, term form UI.                                                                                    |
| `includes/primary-term.php`          | Primary term meta registration.                                                                                                 |
| `src/block.json`                     | Block metadata, attributes, supports (source of truth; copied to `build/` by `yarn build`).                                     |
| `src/index.js`                       | Block registration (`registerBlockType`, no `save` - server-rendered only).                                                     |
| `src/edit.js`                        | Editor UI (InspectorControls: block settings + labels).                                                                         |
| `src/separators.js`                  | Separator presets, the SVG allowlist and the client-side sanitizer that parses a custom separator for the preview.            |
| `src/breadcrumb-panel.js`            | Post editor sidebar panel: short title and primary term fields.                                                                 |
| `src/gap.js`                         | Editor mirror of the server gap sanitizer (CSS length allowlist).                                                               |
| `src/style.scss` / `src/editor.scss` | Front-end / editor styles.                                                                                                      |
| `build/`                             | Compiled assets, committed to git. Regenerate with `yarn build`.                                                                |
| `context/business-logic.md`          | Full business-logic reference (class methods, item shape, hooks, render flow). Read before changing `includes/breadcrumbs.php`. |
| `readme.txt`                         | WordPress.org readme, changelog and customization examples.                                                                     |
| `composer.json` / `package.json`     | PHP / JS dependency manifests and scripts.                                                                                      |
| `phpcs.xml`                          | PHPCS ruleset (WordPress + PHPCompatibilityWP).                                                                                 |
| `phpunit.xml.dist` + `tests/php/`    | PHPUnit 9 unit tests (Brain Monkey mocks, no WordPress boot).                                                                   |
| `tests/e2e/`                         | Playwright E2E specs, helpers and GIF proof generation.                                                                         |

## Commands

| Command                          | Purpose                                                                                                |
| -------------------------------- | ------------------------------------------------------------------------------------------------------ |
| `yarn lint`                      | All lint: JS, CSS, PHP syntax (parallel-lint), WPCS.                                                   |
| `yarn test`                      | All unit tests: JS (Vitest) + PHP (PHPUnit).                                                           |
| `yarn test:js`                   | JS unit tests only (Vitest via `wp-scripts`; `src/**/*.test.js` and `tests/e2e/helpers/**/*.test.ts`). |
| `yarn test:php`                  | PHP unit tests only (`tests/php/`, pure unit - no WordPress boot).                                     |
| `yarn verify`                    | Full gate: `lint` + `test` + `build`. Run before opening a pull request.                               |
| `yarn test:e2e`                  | Playwright E2E suite against an existing WordPress site (see E2E testing).                             |
| `yarn test:e2e:gifs`             | Encode GIF proofs from the last E2E run (`tests/e2e-proof/gifs/` + `index.html`).                      |
| `yarn e2e:proofs`                | `test:e2e` + `test:e2e:gifs` in one go.                                                                |
| `yarn build`                     | Build block assets (`wp-scripts build`). Required after changing `src/`.                               |
| `yarn start`                     | Dev mode with watch (`wp-scripts start`).                                                              |
| `yarn format`                    | Format code (`wp-scripts format`).                                                                     |
| `yarn lint:js` / `yarn lint:css` | Lint JS / CSS only.                                                                                    |
| `composer run lint:wpcs`         | PHPCS on PHP files (WordPress + PHPCompatibilityWP).                                                   |
| `composer run lint:php`          | PHP parallel-lint.                                                                                     |
| `yarn bump:patch\|minor\|major`  | Bump version in `package.json` and all `*.php` files. Supports `--dry`, `--verbose`.                   |
| `yarn git-tag`                   | Commit, create annotated tag `v{version}` and push the tag to origin (maintainers only).               |
| `yarn plugin-zip`                | Build a distributable plugin zip.                                                                      |

PHP unit tests run with PHPUnit 9 + Brain Monkey: pure unit tests, with no WordPress boot or database. The bootstrap is `tests/php/bootstrap.php`; the base test case (`tests/php/TestCase.php`) stubs query conditionals (`stub_query_conditionals`) and filters (`override_apply_filters`). Verify PHP changes with `yarn test:php` plus `composer run lint:wpcs`.

## E2E testing (Playwright)

The E2E suite is optional and is not run in CI. It drives an existing WordPress installation where this plugin is active - typically a symlink from `wp-content/plugins/breadcrumb-block` to this repository, so `yarn build` immediately changes what the specs see.

Create a git-ignored `.env.e2e` in the project root with the values for your test site:

```dotenv
E2E_BASE_URL=https://example.test
E2E_SITE_PATH=/absolute/path/to/wordpress
E2E_ADMIN_USER=admin
E2E_ADMIN_PASSWORD=your-password
```

`E2E_ADMIN_PASSWORD` is required. Never commit `.env.e2e`.

- The specs expect seeded demo content and site options; the repository does not ship a fixture installer. `tests/e2e/specs/frontend/fixtures.spec.ts` is the fixture contract and fails fast when a site does not match. If you do not have access to the project's sandbox, seed equivalent fixtures and adapt the specs to your own site before running the suite.
- Run everything with `yarn e2e:proofs`, or `yarn test:e2e` for the suite alone and `yarn test:e2e:gifs` for proofs only.
- Layout: `tests/e2e/specs/frontend/*` (public trails + JSON-LD) and `tests/e2e/specs/admin/*` (settings screen + editor sidebar panel); config: `tests/playwright.config.ts`. `tests/e2e/auth.setup.ts` logs in once and stores state in `tests/e2e-proof/.auth/`.
- Proofs: each spec captures step screenshots and frame sequences (`tests/e2e/helpers/proof.ts`); `tests/e2e/make-gifs.mjs` encodes the frames into GIFs (pure JS - the Playwright-bundled ffmpeg cannot encode GIFs). Everything lands in the git-ignored `tests/e2e-proof/` (see `tests/e2e-proof/gifs/index.html` for an index; the HTML report is in `tests/playwright-report/`).
- Run the suite when changing front-end rendering, JSON-LD output, the settings screen or the editor sidebar. `yarn verify` does not include E2E.

## Block render flow

1. `init` -> `breadcrumb_block_block_init()` -> `register_block_type( __DIR__ . '/build', [ 'render_callback' => 'BreadcrumbBlock\breadcrumb_block_render_block' ] )`.
2. `breadcrumb_block_render_block( $attributes, $content, $block )`:
   - Sanitizes the block attributes: the gap is matched against a CSS length allowlist, a non-string separator becomes an empty string, and non-array labels become an empty array. `get_breadcrumb_trail()` (not the callback) drops a separator longer than `Breadcrumbs::SEPARATOR_MAX_LENGTH` (4096 bytes) before parsing it.
   - Merges `homeText` into `labels.home`.
   - Calls `Breadcrumbs::get_instance()->get_breadcrumb_trail( [ 'separator', 'labels' ] )`.
   - Sets CSS var `--bb--crumb-gap` from the sanitized gap.
   - Adds classes `hide-home-page` / `hide-current-page` when enabled.
   - Returns `<div {wrapper}>{trail}</div>`.
3. Trail markup: `<nav class="breadcrumb" role="navigation">` > `<ol class="breadcrumb-items">` > `<li class="breadcrumb-item breadcrumb-item--current|--parent|--home">` with `<a><span class="breadcrumb-item-name">` and `<span class="sep" aria-hidden="true">` between items. The separator is decorative, so assistive technology skips it. A separator that starts with an SVG element renders as an icon after the safe-SVG cleanup; every other value is escaped as text.
4. JSON-LD `BreadcrumbList` is generated during rendering and printed once in `wp_footer` as `application/ld+json`.

## Block attributes

| Attribute         | Type    | Default                                                                                            |
| ----------------- | ------- | -------------------------------------------------------------------------------------------------- |
| `gap`             | string  | `.4em`                                                                                             |
| `separator`       | string  | `/`                                                                                                |
| `hideHomePage`    | boolean | `false`                                                                                            |
| `hideCurrentPage` | boolean | `false`                                                                                            |
| `homeText`        | string  | `""` (legacy, migrated to `labels.home` in the editor)                                             |
| `labels`          | object  | `{}` - keys: `home`, `error404`, `searchResult`, `postsTagged`, `author`, `page`, `productsTagged` |

## Public hooks

| Hook                                                              | Type   | Params                               | Purpose                                                                                                                      |
| ----------------------------------------------------------------- | ------ | ------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------- |
| `breadcrumb_block_get_item`                                       | filter | `$item_args, $context, $breadcrumbs` | Modify/remove one item (`return false` to remove).                                                                           |
| `breadcrumb_block_get_items`                                      | filter | `$items, $breadcrumbs`               | Modify the full items array.                                                                                                 |
| `breadcrumb_block_get_args`                                       | filter | `$args`                              | Modify trail arguments, including a custom separator (reduced to safe SVG drawing markup or escaped text).                  |
| `breadcrumb_block_get_breadcrumb_trail`                           | filter | `$markup, $args, $breadcrumbs`       | Modify the final HTML.                                                                                                       |
| `breadcrumb_block_strip_shortcodes`                               | filter | `false, $breadcrumbs`                | **Deprecated 1.2.3, removed in 2.0.0.** Return `true` to strip shortcodes; item names and separators are always neutralised. |
| `breadcrumb_block_structured_data`                                | filter | `$markup, $breadcrumbs`              | Modify JSON-LD.                                                                                                              |
| `breadcrumb_block_product_terms_args`                             | filter | `$args`                              | Args for `wc_get_product_terms` on product singles.                                                                          |
| `breadcrumb_block_main_term`                                      | filter | `$term, $terms, $taxonomy`           | Pick the primary category / product category.                                                                                |
| `breadcrumb_block_get_short_title`                                | filter | `$short_title, $object`              | Replace the item name with the short title from item meta.                                                                   |
| `breadcrumb_block_get_primary_term`                               | filter | `$primary_term, $post`               | Replace or disable the per-item primary term.                                                                                |
| `breadcrumb_block_render_breadcrumb_trail`                        | action | `$breadcrumbs`                       | Fired during generation (triggers structured data).                                                                          |
| `breadcrumb_block_home_text` / `breadcrumb_block_home_url`        | filter | value                                | Filter the home label/URL.                                                                                                   |
| `breadcrumb_block_add_post_type_name`                             | filter | `true, $post, $breadcrumbs`          | Return `false` to hide the CPT archive name.                                                                                 |
| `breadcrumb_block_single_prepend`                                 | action | `$post, $breadcrumbs`                | Prepend items before the single-post trail.                                                                                  |
| `breadcrumb_block_single` / `breadcrumb_block_single_{post_type}` | action | `$post, $breadcrumbs`                | Single-post hooks.                                                                                                           |

Item shape: `[ (string) name, (string) link, (array) attrs ]`; context is `[ 'type' => ..., 'object' => ... ]`. See `context/business-logic.md` for details.

## WooCommerce behavior

Active when `class_exists( 'woocommerce' )`. Adds shop/product category/product tag trails; product singles prepend the shop page and list the main product category with ancestors. The shop trail is skipped if the front page is the shop.

## Coding standards

- PHP: WordPress Coding Standards + PHPCompatibilityWP. Tabs for PHP, spaces 2 for JS and CSS/SCSS. PHPCS `testVersion` is `8.0-`; the plugin header says `Requires PHP: 8.0`, so PHP 8.x syntax is available (typed properties, constructor promotion, `match`, null-safe operator).
- Max cyclomatic complexity 10, max nesting level 3 (enforced by `phpcs.xml`).
- Textdomain: `breadcrumb-block`. All user-facing strings must be translatable.
- JS: `@wordpress/scripts` ESLint/Prettier config; CSS: stylelint.
- `.editorconfig`: UTF-8, LF, final newline, trim trailing whitespace (except in `.md`).
- WPCS is installed by Composer.

## Security and accessibility

- Escape all output (`esc_html`, `esc_attr`, `esc_url`), sanitize input, and check capabilities on writes.
- The block output can be rendered inside post content or a widget and then pass through `do_shortcode()`. Crumb names are therefore bracket-encoded centrally in `get_breadcrumb_item()`; do not remove that step, and add tests for any new crumb name source.
- The separator is not trusted as HTML, wherever it comes from: the value stored in the block markup and a value supplied by `breadcrumb_block_get_args` both go through the same sanitizer. A value that starts with an SVG element keeps its safe drawing and accessibility attributes; scripts, event handlers, URLs, inline styles, class names and text elements are removed. Every other value is escaped as text. Shortcode brackets are encoded in both paths; there are no separator-specific filters.
- Item attribute names are allowlisted before output; `data-*` names are allowed for integrations.
- Linkless JSON-LD item URLs take the host from `home_url()`; only the path and query come from the request.
- Prefer `WP_HTML_Tag_Processor` for HTML manipulation; never use regex on HTML.
- Accessibility: WCAG 2.1 AA for the editor UI. The front-end trail keeps `role="navigation"`, `aria-label` and `aria-current="page"`; icon-only controls need accessible names.

## Before you commit

- Read `context/business-logic.md` before changing `includes/breadcrumbs.php`.
- Add or update tests for behavior changes; write the failing test first where practical.
- Run `yarn verify` (lint + unit tests + build) and, for rendering/editor changes, `yarn e2e:proofs`.
- After changing `src/`, run `yarn build` and commit `build/` with the source change.
- Update `readme.txt` (changelog and user-facing docs) and `context/business-logic.md` when behavior or public hooks change.
- Keep commits focused. Do not commit `.env.e2e`, `tests/e2e-proof/` or `tests/playwright-report/`.
- Pull requests: describe the behavior change and the tests that cover it. Keep `yarn verify` green.

## How to release (maintainers)

1. `yarn bump:patch` (or `minor`/`major`) - updates the version in `package.json` and all `*.php` files.
2. Update `readme.txt`: `Stable tag` and a changelog entry.
3. Run `yarn verify` and `yarn e2e:proofs`.
4. Run `yarn build`.
5. `yarn git-tag` - commits, creates annotated tag `vX.Y.Z`, and pushes the tag to origin.

`yarn git-tag` pushes to the remote, so only maintainers should run it.

## License

GPL-2.0-or-later. Author: Phi Phan. Report issues at https://github.com/mr2p/breadcrumb-block/issues.
