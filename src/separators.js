/**
 * The separator presets offered in the block sidebar and preview.
 *
 * The separator is a stored block attribute, so the editor preview draws it
 * with React elements, never with dangerouslySetInnerHTML. A custom SVG is
 * parsed and filtered here first, with the same allowlist the PHP side uses
 * (Breadcrumbs::SEPARATOR_SVG_ALLOWED).
 */

/**
 * The longest separator value the editor previews, in characters.
 *
 * Keep this in sync with Breadcrumbs::SEPARATOR_MAX_LENGTH in
 * includes/breadcrumbs.php: the server ignores a value over the limit before
 * parsing it, so the field and the preview follow the same rule.
 *
 * @type {number}
 */
export const SEPARATOR_MAX_LENGTH = 4096;

/**
 * Whether a separator exceeds the limit the trail parses.
 *
 * @param {unknown} value The separator attribute.
 *
 * @return {boolean} True when the value is too long to render.
 */
export function isSeparatorTooLong(value) {
  return typeof value === "string" && value.length > SEPARATOR_MAX_LENGTH;
}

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
 * The SVG elements and attributes a separator may contain.
 *
 * The list mirrors the PHP allowlist: only drawing data is allowed, so a
 * custom separator can not navigate, run code, load anything or pick up the
 * styles of the site. The value is the React prop name of the attribute.
 *
 * @type {Object<string, Object<string, string>>}
 */
export const SEPARATOR_SVG_ALLOWED = {
  svg: {
    xmlns: "xmlns",
    width: "width",
    height: "height",
    viewbox: "viewBox",
    fill: "fill",
    "fill-rule": "fillRule",
    "clip-rule": "clipRule",
    stroke: "stroke",
    "stroke-width": "strokeWidth",
    "stroke-linecap": "strokeLinecap",
    "stroke-linejoin": "strokeLinejoin",
    role: "role",
    "aria-hidden": "aria-hidden",
    "aria-label": "aria-label",
    focusable: "focusable",
  },
  path: {
    d: "d",
    fill: "fill",
    "fill-rule": "fillRule",
    "clip-rule": "clipRule",
    stroke: "stroke",
    "stroke-width": "strokeWidth",
    "stroke-linecap": "strokeLinecap",
    "stroke-linejoin": "strokeLinejoin",
    opacity: "opacity",
  },
  title: {},
  g: {
    transform: "transform",
    opacity: "opacity",
    fill: "fill",
    stroke: "stroke",
  },
  rect: {
    x: "x",
    y: "y",
    width: "width",
    height: "height",
    rx: "rx",
    ry: "ry",
    fill: "fill",
    stroke: "stroke",
  },
  circle: {
    cx: "cx",
    cy: "cy",
    r: "r",
    fill: "fill",
    stroke: "stroke",
  },
  ellipse: {
    cx: "cx",
    cy: "cy",
    rx: "rx",
    ry: "ry",
    fill: "fill",
    stroke: "stroke",
  },
  line: {
    x1: "x1",
    y1: "y1",
    x2: "x2",
    y2: "y2",
    fill: "fill",
    stroke: "stroke",
  },
  polyline: {
    points: "points",
    fill: "fill",
    stroke: "stroke",
  },
  polygon: {
    points: "points",
    fill: "fill",
    stroke: "stroke",
  },
};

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

/**
 * Read a tag from the markup.
 *
 * @param {string} source The markup.
 * @param {number} start  The index of the opening angle bracket.
 *
 * @return {Object|null} The tag, or null when there is no tag to read.
 */
function readTag(source, start) {
  const isClosing = "/" === source[start + 1];
  const nameStart = start + (isClosing ? 2 : 1);
  const name = /^[a-z][a-z0-9-]*/i.exec(source.slice(nameStart));

  if (!name) {
    return null;
  }

  let index = nameStart + name[0].length;
  const attributes = {};
  let selfClosing = false;

  while (index < source.length) {
    while (index < source.length && /\s/.test(source[index])) {
      index++;
    }

    if (">" === source[index]) {
      index++;
      break;
    }

    if (source.startsWith("/>", index)) {
      selfClosing = true;
      index += 2;
      break;
    }

    if ("/" === source[index]) {
      index++;
      continue;
    }

    const attributeName = /^[^\s=/>]+/.exec(source.slice(index));

    if (!attributeName) {
      index++;
      continue;
    }

    index += attributeName[0].length;

    while (index < source.length && /\s/.test(source[index])) {
      index++;
    }

    let value = "";

    if ("=" === source[index]) {
      index++;

      while (index < source.length && /\s/.test(source[index])) {
        index++;
      }

      const quote = source[index];

      if ('"' === quote || "'" === quote) {
        const end = source.indexOf(quote, index + 1);
        value =
          -1 === end ? source.slice(index + 1) : source.slice(index + 1, end);
        index = -1 === end ? source.length : end + 1;
      } else {
        const unquoted = /^[^\s>]*/.exec(source.slice(index));
        value = unquoted[0];
        index += unquoted[0].length;
      }
    }

    attributes[attributeName[0].toLowerCase()] = value;
  }

  return {
    name: name[0].toLowerCase(),
    attributes,
    selfClosing,
    isClosing,
    end: index,
  };
}

/**
 * Skip an element and everything it contains.
 *
 * @param {string} source The markup.
 * @param {number} index  The index after the opening tag.
 * @param {string} name   The name of the element.
 *
 * @return {number} The index after the closing tag.
 */
function skipElement(source, index, name) {
  const pattern = new RegExp(`<(/?)${name}\\b[^>]*>`, "gi");
  pattern.lastIndex = index;

  let depth = 1;
  let match = pattern.exec(source);

  while (match) {
    if ("/" === match[1]) {
      depth--;

      if (0 === depth) {
        return pattern.lastIndex;
      }
    } else if (!match[0].endsWith("/>")) {
      depth++;
    }

    match = pattern.exec(source);
  }

  return source.length;
}

/**
 * Keep only the allowed attributes of an element.
 *
 * @param {Object<string, string>} attributes The parsed attributes.
 * @param {Object<string, string>} allowed    The allowed attributes.
 *
 * @return {Object<string, string>} The attributes to render.
 */
function filterAttributes(attributes, allowed) {
  const filtered = {};

  Object.keys(attributes).forEach((name) => {
    if (!Object.hasOwn(allowed, name)) {
      return;
    }

    filtered[allowed[name]] = attributes[name];
  });

  return filtered;
}

/**
 * Whether a node still draws something.
 *
 * @param {Object} node The parsed node.
 *
 * @return {boolean} True when there is drawing data left.
 */
function hasDrawableContent(node) {
  return node.children.some((child) => {
    if ("string" === typeof child) {
      return "" !== child.trim();
    }

    if ("title" === child.name) {
      return false;
    }

    if ("g" === child.name) {
      return hasDrawableContent(child);
    }

    return true;
  });
}

/**
 * Parse SVG markup into a tree of nodes with the allowed elements only.
 *
 * The markup is parsed here instead of with the browser parser, so the result
 * can be rendered with React elements: no markup is ever injected as HTML.
 *
 * @param {unknown} markup The separator markup.
 *
 * @return {Object|null} The root node, or null when there is no icon to draw.
 */
export function sanitizeSeparatorSvg(markup) {
  if (typeof markup !== "string" || isSeparatorTooLong(markup)) {
    return null;
  }

  const source = markup.trim();

  if (!/^<svg[\s>]/i.test(source)) {
    return null;
  }

  let root = null;
  let current = null;
  const stack = [];
  let index = 0;

  while (index < source.length) {
    const next = source.indexOf("<", index);

    if (-1 === next) {
      break;
    }

    if (next > index) {
      const text = source.slice(index, next).trim();

      if ("" !== text && current) {
        current.children.push(text);
      }
    }

    // Comments, doctypes and CDATA carry no drawing data.
    if (source.startsWith("<!--", next)) {
      const end = source.indexOf("-->", next);
      index = -1 === end ? source.length : end + 3;
      continue;
    }

    if (source.startsWith("<![CDATA[", next)) {
      const end = source.indexOf("]]>", next);
      index = -1 === end ? source.length : end + 3;
      continue;
    }

    if (source.startsWith("<!", next) || source.startsWith("<?", next)) {
      const end = source.indexOf(">", next);
      index = -1 === end ? source.length : end + 1;
      continue;
    }

    const tag = readTag(source, next);

    if (!tag) {
      index = next + 1;
      continue;
    }

    index = tag.end;

    if (tag.isClosing) {
      for (let depth = stack.length - 1; depth >= 0; depth--) {
        if (stack[depth].name === tag.name) {
          stack.length = depth;
          break;
        }
      }

      current = stack.length ? stack[stack.length - 1] : null;
      continue;
    }

    const allowed = Object.hasOwn(SEPARATOR_SVG_ALLOWED, tag.name)
      ? SEPARATOR_SVG_ALLOWED[tag.name]
      : undefined;

    if (!allowed) {
      // A self-closing element is only the tag itself, anything else takes
      // its content with it.
      index = tag.selfClosing ? index : skipElement(source, index, tag.name);
      continue;
    }

    const node = {
      name: tag.name,
      attributes: filterAttributes(tag.attributes, allowed),
      children: [],
    };

    if (!root) {
      root = node;
    } else if (current) {
      current.children.push(node);
    }

    if (!tag.selfClosing) {
      stack.push(node);
      current = node;
    }
  }

  return root && hasDrawableContent(root) ? root : null;
}
