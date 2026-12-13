/**
 * The gap values the block accepts: a CSS length only, never a free declaration.
 *
 * Keep this pattern in sync with BREADCRUMB_BLOCK_GAP_PATTERN in
 * breadcrumb-block.php: the server sanitizes the rendered style, the editor
 * sanitizes the preview.
 *
 * @type {RegExp}
 */
const GAP_PATTERN =
  /^(?:0|(?:\d+(?:\.\d+)?|\.\d+)(?:px|em|rem|%|vw|vh|vmin|vmax|ch|ex|pt|pc|cm|mm|in|svh|lvh|dvh))$/;

/**
 * Return the gap when it is one CSS length, or an empty string.
 *
 * @param {unknown} value The stored gap attribute.
 *
 * @return {string} The safe CSS length.
 */
export function sanitizeGap(value) {
  return typeof value === "string" && GAP_PATTERN.test(value) ? value : "";
}
