import type { Page, Response } from '@playwright/test';
import { expect, test } from '@playwright/test';
import { proofTrail } from '../../helpers/proof';
import { expectTrail, getStructuredDataNames } from '../../helpers/trail';
import { wp } from '../../helpers/wp-cli';

/**
 * Attachment trails. The specs seed their own attachments so they do not
 * depend on a hand-made sandbox fixture.
 */
test.describe('Attachments', () => {
	test('attachment with a parent: Home / Parent / Attachment', async ({ page }, testInfo) => {
		const parent = seedParent();
		const attachment = seedAttachment(parent);

		try {
			await open(page, `/?attachment_id=${attachment}`);
			await expectTrail(page, ['Home', 'BB E2E Attachment Parent', 'BB E2E Attachment']);
			await proofTrail(page, testInfo, 'attachment-with-parent');
		} finally {
			cleanup(attachment, parent);
		}
	});

	test('attachment whose parent was deleted does not fatal', async ({ page }, testInfo) => {
		const parent = seedParent();
		const attachment = seedAttachment(parent);

		// Delete the parent row itself: the attachment keeps a dangling post_parent.
		deletePostRow(parent);

		try {
			const response = await open(page, `/?attachment_id=${attachment}`);
			expect(response?.status(), 'the attachment page must not fatal').toBe(200);
			// The missing parent is skipped: the attachment is the only crumb.
			await expectTrail(page, ['Home', 'BB E2E Attachment']);
			expect(await getStructuredDataNames(page)).toEqual(['Home', 'BB E2E Attachment']);
			await proofTrail(page, testInfo, 'attachment-orphan-parent');
		} finally {
			cleanup(attachment, parent);
		}
	});
});

/**
 * Open a URL, retrying while WordPress serves 503 from the maintenance file
 * an automatic update holds.
 */
async function open(page: Page, url: string): Promise<Response | null> {
	let response: Response | null = null;

	for (let attempt = 0; attempt < 3; attempt++) {
		response = await page.goto(url);

		if (response?.status() !== 503) {
			break;
		}

		await page.waitForTimeout(3000);
	}

	return response;
}

/** Create the parent page of the attachment fixtures. */
function seedParent(): string {
	return wp([
		'post',
		'create',
		'--post_type=page',
		'--post_title=BB E2E Attachment Parent',
		'--post_status=publish',
		'--porcelain',
	]).trim();
}

/** Create an attachment with the breadcrumb block in its content. */
function seedAttachment(parentId: string): string {
	return wp([
		'post',
		'create',
		'--post_type=attachment',
		'--post_status=inherit',
		`--post_parent=${parentId}`,
		'--post_title=BB E2E Attachment',
		'--post_content=<!-- wp:boldblocks/breadcrumb-block /-->',
		'--porcelain',
	]).trim();
}

/** Delete a post row directly, so the children keep a dangling post_parent. */
function deletePostRow(postId: string): void {
	const prefix = wp(['db', 'prefix']).trim();
	wp(['db', 'query', `DELETE FROM ${prefix}posts WHERE ID = ${postId}`]);
}

/** Remove the fixtures; rows that are already gone are skipped. */
function cleanup(attachmentId: string, parentId: string): void {
	for (const id of [attachmentId, parentId]) {
		if (!postExists(id)) {
			continue;
		}

		wp(['post', 'delete', id, '--force']);
	}
}

/** Whether a post row still exists. */
function postExists(postId: string): boolean {
	const prefix = wp(['db', 'prefix']).trim();

	return wp(['db', 'query', `SELECT ID FROM ${prefix}posts WHERE ID = ${postId}`]).includes(postId);
}
