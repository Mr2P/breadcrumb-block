import { describe, expect, it } from "vitest";

import { sanitizeGap } from "./gap";

describe("gap sanitizer", () => {
  it("keeps a CSS length", () => {
    [".4em", "0", "12.5px", "100%", "1rem", "2svh"].forEach((value) => {
      expect(sanitizeGap(value)).toBe(value);
    });
  });

  it("rejects a stored value that is not a single CSS length", () => {
    [
      "",
      "10",
      "-1em",
      "1e3px",
      "calc(1px + 1px)",
      "var(--gap)",
      "1em;position:fixed",
      "1em}body{display:none",
      "1em ",
      ["1em"],
      null,
      undefined,
      42,
    ].forEach((value) => {
      expect(sanitizeGap(value)).toBe("");
    });
  });
});
