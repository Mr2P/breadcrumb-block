import { describe, expect, it } from "vitest";

import {
  SVG_SEPARATORS,
  TEXT_SEPARATORS,
  findSvgSeparator,
  sanitizeSeparatorSvg,
} from "./separators";

describe("separator presets", () => {
  it("offers the text and SVG presets", () => {
    expect(TEXT_SEPARATORS).toEqual(["/", "•", "→", "‣"]);
    expect(SVG_SEPARATORS).toHaveLength(3);
  });

  it("keeps the stored SVG presets single-line markup", () => {
    SVG_SEPARATORS.forEach((preset) => {
      expect(preset.value).toMatch(/^<svg [^]*<\/svg>$/);
      expect(preset.value).not.toContain("\n");
    });
  });

  it("never treats a stored attribute as a preset", () => {
    const payload = "<img src=x onerror=alert(1)>";

    expect(findSvgSeparator(payload)).toBeUndefined();
    expect(
      findSvgSeparator(`${SVG_SEPARATORS[0].value}<script>alert(1)</script>`)
    ).toBeUndefined();
    expect(
      findSvgSeparator("</span><script>alert(1)</script>")
    ).toBeUndefined();
    expect(findSvgSeparator(undefined)).toBeUndefined();
  });

  it("resolves each SVG preset back to its drawing data", () => {
    SVG_SEPARATORS.forEach((preset) => {
      expect(findSvgSeparator(preset.value)).toBe(preset);
    });
  });

  it("resolves a preset saved with whitespace between its tags", () => {
    SVG_SEPARATORS.forEach((preset) => {
      const legacy = preset.value.replace(/></g, ">    <");
      expect(findSvgSeparator(legacy)).toBe(preset);
    });
  });

  it("gives every SVG preset a human-readable name", () => {
    SVG_SEPARATORS.forEach((preset) => {
      expect(typeof preset.label).toBe("string");
      expect(preset.label.length).toBeGreaterThan(0);
    });
  });
});

describe("separator sanitizing", () => {
  it("keeps the drawing data of a custom SVG", () => {
    const tree = sanitizeSeparatorSvg(
      '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" role="img" aria-label="Next"><path fill="none" stroke="currentColor" d="M1 1 L7 7" /></svg>'
    );

    expect(tree.name).toBe("svg");
    expect(tree.attributes.viewBox).toBe("0 0 16 16");
    expect(tree.attributes.role).toBe("img");
    expect(tree.attributes["aria-label"]).toBe("Next");
    expect(tree.children).toHaveLength(1);
    expect(tree.children[0].name).toBe("path");
    expect(tree.children[0].attributes.d).toBe("M1 1 L7 7");
    expect(tree.children[0].attributes.stroke).toBe("currentColor");
  });

  it("removes scripts, event handlers, links, styles and class names", () => {
    const tree = sanitizeSeparatorSvg(
      '<svg xmlns="http://www.w3.org/2000/svg" class="site-logo" onload="alert(1)" width="1em" height="1em" viewBox="0 0 16 16"><script>alert(1)</script><a href="https://example.com"><path d="M8 8" /></a><path style="fill:red" d="M1 1 L7 7" /></svg>'
    );

    expect(tree.attributes.onload).toBeUndefined();
    expect(tree.attributes.class).toBeUndefined();
    expect(tree.children).toHaveLength(1);
    expect(tree.children[0].name).toBe("path");
    expect(tree.children[0].attributes.d).toBe("M1 1 L7 7");
    expect(tree.children[0].attributes.style).toBeUndefined();
  });

  it("removes elements that are not drawing markup", () => {
    const tree = sanitizeSeparatorSvg(
      '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16"><text x="1" y="2">Hello</text><path d="M1 1 L7 7" /></svg>'
    );

    expect(tree.children).toHaveLength(1);
    expect(tree.children[0].name).toBe("path");
  });

  it("keeps the drawing data that follows a removed element", () => {
    const tree = sanitizeSeparatorSvg(
      '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16"><use href="#sprite" /><path d="M1 1 L7 7" /></svg>'
    );

    expect(tree.children).toHaveLength(1);
    expect(tree.children[0].name).toBe("path");
    expect(tree.children[0].attributes.d).toBe("M1 1 L7 7");
  });

  it("keeps the accessible title of an SVG", () => {
    const tree = sanitizeSeparatorSvg(
      '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16"><title>Next page</title><path d="M1 1 L7 7" /></svg>'
    );

    expect(tree.children[0].name).toBe("title");
    expect(tree.children[0].children).toEqual(["Next page"]);
  });

  it("keeps the drawing data of an SVG without attributes on the root", () => {
    const tree = sanitizeSeparatorSvg('<svg><path d="M2 2 L8 8"/></svg>');

    expect(tree).not.toBeNull();
    expect(tree.name).toBe("svg");
    expect(tree.children).toHaveLength(1);
    expect(tree.children[0].name).toBe("path");
    expect(tree.children[0].attributes.d).toBe("M2 2 L8 8");
  });

  it("keeps the drawing data of an SVG without attributes inside a group", () => {
    const tree = sanitizeSeparatorSvg(
      '<svg><g><path d="M2 2 L8 8"/></g></svg>'
    );

    expect(tree).not.toBeNull();
    expect(tree.children).toHaveLength(1);
    expect(tree.children[0].name).toBe("g");
    expect(tree.children[0].children[0].name).toBe("path");
  });

  it("returns null for an SVG that draws nothing", () => {
    expect(sanitizeSeparatorSvg("<svg><title>Next</title></svg>")).toBeNull();
    expect(sanitizeSeparatorSvg("<svg></svg>")).toBeNull();
  });

  it("returns null for a value that is not an SVG", () => {
    expect(sanitizeSeparatorSvg("/")).toBeNull();
    expect(sanitizeSeparatorSvg("<script>alert(1)</script>")).toBeNull();
    expect(sanitizeSeparatorSvg("")).toBeNull();
    expect(sanitizeSeparatorSvg(undefined)).toBeNull();
  });

  it("returns null when there is nothing left to draw", () => {
    expect(
      sanitizeSeparatorSvg(
        '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16"><title>Next page</title></svg>'
      )
    ).toBeNull();
  });

  it("does not parse a separator over the length limit", () => {
    const build = (length) => {
      const prefix = '<svg><path d="';
      const suffix = '"/></svg>';

      return (
        prefix + "M".repeat(length - prefix.length - suffix.length) + suffix
      );
    };

    expect(build(4096)).toHaveLength(4096);
    expect(sanitizeSeparatorSvg(build(4096))).not.toBeNull();
    expect(sanitizeSeparatorSvg(build(4097))).toBeNull();
  });

  it("does not treat inherited object properties as allowed markup", () => {
    expect(sanitizeSeparatorSvg("<svg><constructor/></svg>")).toBeNull();
    expect(
      sanitizeSeparatorSvg('<svg><constructor constructor="x"/></svg>')
    ).toBeNull();
  });
});
