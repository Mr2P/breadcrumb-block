import { describe, expect, it } from "vitest";

import {
  SVG_SEPARATORS,
  TEXT_SEPARATORS,
  findSvgSeparator,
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
