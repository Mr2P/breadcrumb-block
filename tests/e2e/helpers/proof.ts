/**
 * Proof helpers: every spec captures a labelled screenshot and a frame
 * sequence at the key moment of the flow. `node tests/e2e/make-gifs.mjs` encodes
 * the frame sequences into GIFs after a run. All artifacts land under the
 * git-ignored tests/e2e-proof/ directory.
 */
import fs from 'node:fs';
import path from 'node:path';
import type { Page, TestInfo } from '@playwright/test';

/** Slug for a test title, stable enough to be reused as a file name. */
export function slugify(value: string): string {
	return value
		.toLowerCase()
		.replace(/[^a-z0-9]+/g, '-')
		.replace(/^-+|-+$/g, '')
		.slice(0, 80);
}

/** Capture a labelled screenshot into this test's artifact directory. */
export async function proofShot(page: Page, testInfo: TestInfo, label: string): Promise<string> {
	const file = path.join(testInfo.outputDir, `proof-${slugify(label)}.png`);
	await page.screenshot({ path: file, fullPage: false });
	return file;
}

/** Capture the trail region only - the tightest proof of what rendered. */
export async function proofTrail(page: Page, testInfo: TestInfo, label: string): Promise<string> {
	const file = path.join(testInfo.outputDir, `trail-${slugify(label)}.png`);
	await page.locator('nav.breadcrumb').first().screenshot({ path: file });
	return file;
}

/**
 * Capture a frame sequence of the live flow; make-gifs.mjs encodes it into a
 * GIF proof. Uses screenshots, so it works without a system ffmpeg.
 *
 * Frames can be captured while the app navigates (a classic form POST, for
 * example). Chrome refuses to capture a document that is being replaced, so a
 * refused frame is retried on the new document; a frame that can never be
 * captured is skipped. A proof is evidence, not an assertion - it must never
 * fail the test that proved the behavior.
 */
export async function proofGif(
	page: Page,
	testInfo: TestInfo,
	label: string,
	options: { frames?: number; intervalMs?: number } = {}
): Promise<string> {
	const { frames = 12, intervalMs = 250 } = options;
	const dir = path.join(testInfo.outputDir, `gif-frames-${slugify(label)}`);
	fs.mkdirSync(dir, { recursive: true });

	for (let frame = 0; frame < frames; frame++) {
		if (page.isClosed()) {
			break;
		}

		const file = path.join(dir, `frame-${String(frame).padStart(3, '0')}.png`);
		await captureFrame(page, file);

		if (frame < frames - 1) {
			await page.waitForTimeout(intervalMs);
		}
	}
	return dir;
}

/** Attempts per frame: a navigation can refuse the first one or two. */
const CAPTURE_ATTEMPTS = 5;

/** Wait between attempts - long enough for the new document to commit. */
const CAPTURE_RETRY_DELAY_MS = 200;

/** Capture one frame, retrying a refusal and skipping an impossible one. */
async function captureFrame(page: Page, file: string): Promise<boolean> {
	for (let attempt = 1; attempt <= CAPTURE_ATTEMPTS; attempt++) {
		try {
			await page.screenshot({ path: file });
			return true;
		} catch (error) {
			if (attempt === CAPTURE_ATTEMPTS) {
				console.warn(
					`proofGif: skipped ${path.basename(file)}: ${(error as Error).message}`
				);
				return false;
			}

			try {
				await page.waitForTimeout(CAPTURE_RETRY_DELAY_MS);
			} catch {
				return false; // The page closed while waiting for the retry.
			}
		}
	}

	return false;
}