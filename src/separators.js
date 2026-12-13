/**
 * The separator presets offered in the block sidebar and preview.
 *
 * The separator is a stored block attribute, so the editor preview only renders
 * the values listed here as markup; anything else is shown as text. The PHP side
 * allowlists the same markup (Breadcrumbs::is_allowed_separator_svg).
 */

/**
 * SVG presets. `value` is what the block stores (a single-line string); `label`
 * describes the shape and `viewBox`/`path`/`fillRule` draw it in the sidebar.
 *
 * @type {{ key: string, label: string, value: string, path: string, fillRule?: string }[]}
 */
export const SVG_SEPARATORS = [
  {
    key: "play",
    label: "Triangle",
    value:
      '<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" width="1em" height="1em" viewBox="0 0 16 16"><path d="m12.14 8.753-5.482 4.796c-.646.566-1.658.106-1.658-.753V3.204a1 1 0 0 1 1.659-.753l5.48 4.796a1 1 0 0 1 0 1.506z"/></svg>',
    path: "m12.14 8.753-5.482 4.796c-.646.566-1.658.106-1.658-.753V3.204a1 1 0 0 1 1.659-.753l5.48 4.796a1 1 0 0 1 0 1.506z",
  },
  {
    key: "chevron",
    label: "Chevron",
    value:
      '<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" width="1em" height="1em" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/></svg>',
    path: "M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z",
    fillRule: "evenodd",
  },
  {
    key: "arrow",
    label: "Arrow",
    value:
      '<svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" width="1em" height="1em" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z"/></svg>',
    path: "M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z",
    fillRule: "evenodd",
  },
];

/**
 * The text presets.
 *
 * @type {string[]}
 */
export const TEXT_SEPARATORS = ["/", "•", "→", "‣"];

/**
 * Normalize stored separator markup for comparison.
 *
 * The previous editor saved the same presets with whitespace between the tags,
 * so the preview compares the tags, not the formatting.
 *
 * @param {string} markup The stored separator markup.
 *
 * @return {string} The normalized markup.
 */
function normalizeSeparatorMarkup(markup) {
  return markup.replace(/>\s+</g, "><").trim();
}

/**
 * Find the SVG preset for a stored separator.
 *
 * @param {unknown} value The separator attribute.
 *
 * @return {Object|undefined} The preset, when the value is one of them.
 */
export function findSvgSeparator(value) {
  if (typeof value !== "string") {
    return undefined;
  }

  const normalized = normalizeSeparatorMarkup(value);

  return SVG_SEPARATORS.find(
    (preset) => normalizeSeparatorMarkup(preset.value) === normalized
  );
}
