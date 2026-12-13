import fs from "node:fs";
import os from "node:os";
import path from "node:path";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { Page, TestInfo } from "@playwright/test";

import { proofGif } from "./proof";

/**
 * The proof helper captures frames while the app under test navigates (for
 * example a classic form POST). Chrome refuses to capture a document that is
 * being replaced, so a single refused frame must not fail the test that proved
 * the behavior.
 */
const tempDirs: string[] = [];

function fakeTestInfo(): TestInfo {
  const outputDir = fs.mkdtempSync(path.join(os.tmpdir(), "bb-proof-"));
  tempDirs.push(outputDir);
  return { outputDir } as unknown as TestInfo;
}

function fakePage(
  screenshot: (options: { path: string }) => Promise<void>,
): Page {
  return {
    screenshot: async (options: { path: string }) => {
      await screenshot(options);
      fs.writeFileSync(options.path, "");
    },
    waitForTimeout: vi.fn().mockResolvedValue(undefined),
    isClosed: () => false,
  } as unknown as Page;
}

function frames(outputDir: string, label: string): string[] {
  const dir = path.join(outputDir, `gif-frames-${label}`);
  if (!fs.existsSync(dir)) {
    return [];
  }
  return fs.readdirSync(dir).sort();
}

afterEach(() => {
  for (const dir of tempDirs.splice(0)) {
    fs.rmSync(dir, { recursive: true, force: true });
  }
});

describe("proofGif", () => {
  it("retries a frame the browser refuses during a navigation", async () => {
    const testInfo = fakeTestInfo();
    let refused = 0;
    const page = fakePage(async () => {
      // The second capture lands while the old document is being replaced.
      refused += 1;
      if (refused === 2) {
        throw new Error(
          "Protocol error (Page.captureScreenshot): Unable to capture screenshot",
        );
      }
    });

    await expect(
      proofGif(page, testInfo, "navigation", { frames: 3, intervalMs: 0 }),
    ).resolves.toBeTruthy();

    expect(refused).toBe(4); // frame 2 captured on a retry.
    expect(frames(testInfo.outputDir, "navigation")).toEqual([
      "frame-000.png",
      "frame-001.png",
      "frame-002.png",
    ]);
  });

  it("skips a frame that can never be captured instead of failing the proof", async () => {
    const testInfo = fakeTestInfo();
    const page = fakePage(async () => {
      throw new Error("Target page, context or browser has been closed");
    });

    await expect(
      proofGif(page, testInfo, "closed", { frames: 2, intervalMs: 0 }),
    ).resolves.toBeTruthy();
    expect(frames(testInfo.outputDir, "closed")).toEqual([]);
  });
});
