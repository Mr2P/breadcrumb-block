/**
 * External dependencies
 */
import clsx from "clsx";

/**
 * WordPress dependencies
 */
import { __, sprintf } from "@wordpress/i18n";
import { useBlockProps, InspectorControls } from "@wordpress/block-editor";
import {
  ToggleControl,
  TextControl,
  TextareaControl,
  __experimentalUnitControl as UnitControl,
  __experimentalToggleGroupControl as ToggleGroupControl,
  __experimentalToggleGroupControlOption as ToggleGroupControlOption,
  __experimentalToolsPanel as ToolsPanel,
  __experimentalToolsPanelItem as ToolsPanelItem,
  __experimentalVStack as VStack,
} from "@wordpress/components";
import { createElement, useEffect } from "@wordpress/element";

/**
 * Style
 */
import "./editor.scss";

/**
 * Internal dependencies
 */
import {
  SEPARATOR_MAX_LENGTH,
  SVG_SEPARATORS,
  TEXT_SEPARATORS,
  findSvgSeparator,
  isSeparatorTooLong,
  sanitizeSeparatorSvg,
} from "./separators";
import { sanitizeGap } from "./gap";

/**
 * @typedef {import('@wordpress/element').WPElement} WPElement
 */

/**
 * The separator presets offered in the sidebar. Text presets are stored as text;
 * SVG presets are stored as markup and drawn in the preview with createElement,
 * never with dangerouslySetInnerHTML.
 *
 * @type {{ key: string, label: string|WPElement, ariaLabel: string, value: string }[]}
 */
const separatorOptions = TEXT_SEPARATORS.map((value) => ({
  key: value,
  label: value,
  ariaLabel: value,
  value,
})).concat(
  SVG_SEPARATORS.map((preset) => ({
    key: preset.key,
    label: (
      <svg
        xmlns="http://www.w3.org/2000/svg"
        fill="currentColor"
        width="1em"
        height="1em"
        viewBox="0 0 16 16"
        aria-hidden="true"
        focusable="false"
      >
        <path fillRule={preset.fillRule} d={preset.path} />
      </svg>
    ),
    ariaLabel: preset.label,
    value: preset.value,
  }))
);

/**
 * Renders a sanitized SVG separator.
 *
 * The markup is parsed and filtered by sanitizeSeparatorSvg() first, so the
 * tree holds the allowed elements and attributes only. The elements are
 * rendered with React, never with dangerouslySetInnerHTML.
 *
 * @param {Object}        props      Component props.
 * @param {Object|string} props.node The node to render.
 *
 * @return {WPElement} The separator element.
 */
function SeparatorSvg({ node }) {
  if ("string" === typeof node) {
    return node;
  }

  const children = node.children.map((child, index) => (
    <SeparatorSvg key={index} node={child} />
  ));

  return createElement(node.name, node.attributes, ...children);
}

/**
 * Renders a separator inside the editor preview.
 *
 * The separator is a stored block attribute: the presets are drawn from their
 * drawing data, a custom SVG is drawn from its sanitized markup and every
 * other value is shown as text.
 *
 * @param {Object} props       Component props.
 * @param {string} props.value The separator attribute.
 *
 * @return {WPElement} The separator element.
 */
function Separator({ value }) {
  // The trail ignores a value over the limit, so the preview shows nothing
  // there either.
  if (isSeparatorTooLong(value)) {
    return null;
  }

  const preset = findSvgSeparator(value);

  if (preset) {
    return (
      <span className="sep">
        <svg
          xmlns="http://www.w3.org/2000/svg"
          fill="currentColor"
          width="1em"
          height="1em"
          viewBox="0 0 16 16"
        >
          <path fillRule={preset.fillRule} d={preset.path} />
        </svg>
      </span>
    );
  }

  const custom = sanitizeSeparatorSvg(value);

  if (custom) {
    return (
      <span className="sep">
        <SeparatorSvg node={custom} />
      </span>
    );
  }

  return <span className="sep">{value}</span>;
}

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 *
 * @see https://developer.wordpress.org/block-editor/developers/block-api/block-edit-save/#edit
 *
 * @param {Object}                         root0                            Props.
 * @param {Object}                         root0.attributes                 Block attributes.
 * @param {string}                         root0.attributes.gap             Gap between breadcrumb items.
 * @param {string}                         root0.attributes.separator       Separator between breadcrumb items.
 * @param {boolean}                        root0.attributes.hideHomePage    Whether to hide the home page item.
 * @param {boolean}                        root0.attributes.hideCurrentPage Whether to hide the current page item.
 * @param {string}                         root0.attributes.homeText        Legacy home label, migrated to labels.home.
 * @param {Object}                         root0.attributes.labels          Custom labels.
 * @param {( attributes: Object ) => void} root0.setAttributes              Update block attributes.
 * @param {boolean}                        root0.isSelected                 Whether the block is selected.
 *
 * @return {WPElement} Element to render.
 */
export default function Edit({
  attributes: {
    gap = ".4em",
    separator = "",
    hideHomePage,
    hideCurrentPage,
    homeText,
    labels = {},
  },
  setAttributes,
  isSelected,
}) {
  // Migrate homeText to labels.home. Runs once on mount: re-running on
  // labels changes would rewrite attributes on every render.
  useEffect(() => {
    if (homeText && !labels?.home) {
      setAttributes({
        homeText: "",
        labels: { ...labels, home: homeText },
      });
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const gapLabel = __("Gap", "breadcrumb-block");
  const safeGap = sanitizeGap(gap);
  const separatorLabel = __("Separator", "breadcrumb-block");
  const separatorValueLabel = __("Separator value", "breadcrumb-block");
  const separatorValueHelp = sprintf(
    /* translators: %d: maximum number of characters. */
    __(
      "The text or SVG markup used between the items, %d characters at most. Picking a preset above fills this field. Scripts, links, styles and class names are removed when the block renders.",
      "breadcrumb-block"
    ),
    SEPARATOR_MAX_LENGTH
  );
  const separatorValuePlaceholder = __(
    "SVG markup or text",
    "breadcrumb-block"
  );
  // The field is the source of truth for the stored value: the presets write
  // into it, and it writes back into the same attribute.
  const separatorValue = typeof separator === "string" ? separator : "";
  // The toggle only shows a selection when the stored value is a preset, so
  // a value that is not mapped leaves every preset unselected.
  const selectedSeparator = separatorOptions.some(
    ({ value }) => value === separatorValue
  )
    ? separatorValue
    : undefined;
  const hideHomePageLabel = __("Hide home page link", "breadcrumb-block");
  const currentPageLabel = __("Hide current page link", "breadcrumb-block");
  const homeLabel = __("Home", "breadcrumb-block");
  const error404Label = __("Page not found", "breadcrumb-block");
  const searchResultLabel = __("Search results", "breadcrumb-block");
  const postsTaggedLabel = __("Posts tagged", "breadcrumb-block");
  const authorLabel = __("Author", "breadcrumb-block");
  const pageLabel = __("Page", "breadcrumb-block");
  const productsTaggedLabel = __("Products tagged", "breadcrumb-block");
  return (
    <>
      {isSelected && (
        <>
          <InspectorControls>
            <ToolsPanel
              label={__("Block settings", "breadcrumb-block")}
              resetAll={() => {
                setAttributes({
                  gap: ".4em",
                  separator: "/",
                  hideHomePage: false,
                  hideCurrentPage: false,
                  homeText: "",
                });
              }}
            >
              <ToolsPanelItem
                label={gapLabel}
                hasValue={() => gap !== ".4em"}
                onDeselect={() =>
                  setAttributes({
                    gap: ".4em",
                  })
                }
                isShownByDefault={true}
              >
                <UnitControl
                  label={gapLabel}
                  value={gap}
                  onChange={(value) => setAttributes({ gap: value })}
                  __next40pxDefaultSize
                />
              </ToolsPanelItem>
              <ToolsPanelItem
                label={separatorLabel}
                hasValue={() => separatorValue !== "/"}
                onDeselect={() =>
                  setAttributes({
                    separator: "/",
                  })
                }
                isShownByDefault={true}
              >
                <VStack spacing={4}>
                  <ToggleGroupControl
                    label={separatorLabel}
                    value={selectedSeparator}
                    onChange={(value) => setAttributes({ separator: value })}
                    isBlock
                    className="separator-toggle"
                    __next40pxDefaultSize
                  >
                    {separatorOptions.map(
                      ({ key, label, ariaLabel, value }) => (
                        <ToggleGroupControlOption
                          key={key}
                          value={value}
                          label={label}
                          aria-label={ariaLabel}
                          __next40pxDefaultSize
                        />
                      )
                    )}
                  </ToggleGroupControl>
                  <TextareaControl
                    label={separatorValueLabel}
                    value={separatorValue}
                    onChange={(value) => setAttributes({ separator: value })}
                    placeholder={separatorValuePlaceholder}
                    help={separatorValueHelp}
                    maxLength={SEPARATOR_MAX_LENGTH}
                    rows={3}
                    __nextHasNoMarginBottom
                  />
                </VStack>
              </ToolsPanelItem>
              <ToolsPanelItem
                label={hideHomePageLabel}
                hasValue={() => !!hideHomePage}
                onDeselect={() =>
                  setAttributes({
                    hideHomePage: false,
                  })
                }
                isShownByDefault={true}
              >
                <ToggleControl
                  label={hideHomePageLabel}
                  checked={hideHomePage}
                  onChange={(value) =>
                    setAttributes({
                      hideHomePage: value,
                    })
                  }
                />
              </ToolsPanelItem>
              <ToolsPanelItem
                label={currentPageLabel}
                hasValue={() => !!hideCurrentPage}
                onDeselect={() =>
                  setAttributes({
                    hideCurrentPage: false,
                  })
                }
                isShownByDefault={true}
              >
                <ToggleControl
                  label={currentPageLabel}
                  checked={hideCurrentPage}
                  onChange={(value) =>
                    setAttributes({
                      hideCurrentPage: value,
                    })
                  }
                />
              </ToolsPanelItem>
            </ToolsPanel>
            <ToolsPanel
              label={__("Labels", "breadcrumb-block")}
              resetAll={() => {
                setAttributes({
                  labels: {
                    home: "",
                    error404: "",
                    searchResult: "",
                  },
                });
              }}
            >
              <ToolsPanelItem
                label={homeLabel}
                hasValue={() => !!labels?.home}
                onDeselect={() =>
                  setAttributes({
                    labels: { ...labels, home: "" },
                  })
                }
              >
                <TextControl
                  label={homeLabel}
                  value={labels?.home || ""}
                  onChange={(home) =>
                    setAttributes({
                      labels: { ...labels, home },
                    })
                  }
                  placeholder={homeLabel}
                  autoComplete="off"
                  __next40pxDefaultSize
                />
              </ToolsPanelItem>
              <ToolsPanelItem
                label={error404Label}
                hasValue={() => !!labels?.error404}
                onDeselect={() =>
                  setAttributes({
                    labels: { ...labels, error404: "" },
                  })
                }
              >
                <TextControl
                  label={error404Label}
                  value={labels?.error404 || ""}
                  onChange={(error404) =>
                    setAttributes({
                      labels: { ...labels, error404 },
                    })
                  }
                  placeholder={error404Label}
                  autoComplete="off"
                  __next40pxDefaultSize
                />
              </ToolsPanelItem>
              <ToolsPanelItem
                label={searchResultLabel}
                hasValue={() => !!labels?.searchResult}
                onDeselect={() =>
                  setAttributes({
                    labels: { ...labels, searchResult: "" },
                  })
                }
              >
                <TextControl
                  label={searchResultLabel}
                  value={labels?.searchResult || ""}
                  onChange={(searchResult) =>
                    setAttributes({
                      labels: { ...labels, searchResult },
                    })
                  }
                  placeholder={
                    // translators: %s: search term.
                    __('Search results for "%s"', "breadcrumb-block")
                  }
                  autoComplete="off"
                  __next40pxDefaultSize
                />
              </ToolsPanelItem>
              <ToolsPanelItem
                label={postsTaggedLabel}
                hasValue={() => !!labels?.postsTagged}
                onDeselect={() =>
                  setAttributes({
                    labels: { ...labels, postsTagged: "" },
                  })
                }
              >
                <TextControl
                  label={postsTaggedLabel}
                  value={labels?.postsTagged || ""}
                  onChange={(postsTagged) =>
                    setAttributes({
                      labels: { ...labels, postsTagged },
                    })
                  }
                  placeholder={
                    // translators: %s: tag name.
                    __('Posts tagged "%s"', "breadcrumb-block")
                  }
                  autoComplete="off"
                  __next40pxDefaultSize
                />
              </ToolsPanelItem>
              <ToolsPanelItem
                label={authorLabel}
                hasValue={() => !!labels?.author}
                onDeselect={() =>
                  setAttributes({
                    labels: { ...labels, author: "" },
                  })
                }
              >
                <TextControl
                  label={authorLabel}
                  value={labels?.author || ""}
                  onChange={(author) =>
                    setAttributes({
                      labels: { ...labels, author },
                    })
                  }
                  placeholder={
                    // translators: %s: author name.
                    __('Author: "%s"', "breadcrumb-block")
                  }
                  autoComplete="off"
                  __next40pxDefaultSize
                />
              </ToolsPanelItem>
              <ToolsPanelItem
                label={pageLabel}
                hasValue={() => !!labels?.page}
                onDeselect={() =>
                  setAttributes({
                    labels: { ...labels, page: "" },
                  })
                }
              >
                <TextControl
                  label={pageLabel}
                  value={labels?.page || ""}
                  onChange={(page) =>
                    setAttributes({
                      labels: { ...labels, page },
                    })
                  }
                  placeholder={
                    // translators: %d: page number.
                    __("Page %d", "breadcrumb-block")
                  }
                  autoComplete="off"
                  __next40pxDefaultSize
                />
              </ToolsPanelItem>
              <ToolsPanelItem
                label={productsTaggedLabel}
                hasValue={() => !!labels?.productsTagged}
                onDeselect={() =>
                  setAttributes({
                    labels: {
                      ...labels,
                      productsTagged: "",
                    },
                  })
                }
              >
                <TextControl
                  label={productsTaggedLabel}
                  value={labels?.productsTagged || ""}
                  onChange={(productsTagged) =>
                    setAttributes({
                      labels: {
                        ...labels,
                        productsTagged,
                      },
                    })
                  }
                  placeholder={
                    // translators: %s: product tag.
                    __('Products tagged "%s"', "breadcrumb-block")
                  }
                  autoComplete="off"
                  __next40pxDefaultSize
                />
              </ToolsPanelItem>
            </ToolsPanel>
          </InspectorControls>
        </>
      )}
      <div
        {...useBlockProps({
          style: safeGap ? { "--bb--crumb-gap": safeGap } : {},
          className: clsx({
            "hide-current-page": hideCurrentPage,
            "hide-home-page": hideHomePage,
          }),
        })}
      >
        <nav role="navigation" aria-label="breadcrumb" className="breadcrumb">
          <ol className="breadcrumb-items">
            <li className="breadcrumb-item breadcrumb-item--home">
              <a href="#breadcrumb-home">
                <span className="breadcrumb-item-name">
                  {labels?.home ? labels.home : __("Home", "breadcrumb-block")}
                </span>
              </a>
              <Separator value={separator} />
            </li>
            <li className="breadcrumb-item breadcrumb-item--parent">
              <a href="#breadcrumb-parent-page">
                <span className="breadcrumb-item-name">
                  {__("Parent page", "breadcrumb-block")}
                </span>
              </a>
              <Separator value={separator} />
            </li>
            <li className="breadcrumb-item breadcrumb-item--current">
              <span className="breadcrumb-item-name">
                {__("Current page", "breadcrumb-block")}
              </span>
            </li>
          </ol>
        </nav>
      </div>
    </>
  );
}
