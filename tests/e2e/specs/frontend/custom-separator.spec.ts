import { expect, test } from '@playwright/test';
import { proofGif, proofShot } from '../../helpers/proof';
import { wp } from '../../helpers/wp-cli';

/**
 * A custom SVG stored in the block markup: the separator is sanitized on the
 * server, so the dangerous parts never reach the page.
 */
test.describe('Custom separator', () => {
	const separator =
		'<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" onload="alert(1)"><script>alert(1)</script><a href="https://example.com"><path d="M8 8" /></a><path style="fill:red" d="M2 2 L8 8" /></svg>';
	let postId = '';
	let postUrl = '';

	test.beforeAll(() => {
		const content = `<!-- wp:boldblocks/breadcrumb-block ${JSON.stringify({ separator })} /-->`;

		postId = wp([
			'post',
			'create',
			'--post_type=page',
			'--post_title=Breadcrumb custom separator',
			'--post_status=publish',
			`--post_content=${content}`,
			'--porcelain',
		]).trim();
		postUrl = wp(['eval', `echo get_permalink( ${postId} );`]).trim();
	});

	test.afterAll(() => {
		if (postId) {
			wp(['post', 'delete', postId, '--force']);
		}
	});

	test('a custom SVG in the markup renders as a sanitized icon', async ({ page }, testInfo) => {
		await page.goto(postUrl);

		const sep = page.locator('nav.breadcrumb').first().locator('span.sep').first();
		await expect(sep).toHaveAttribute('aria-hidden', 'true');
		await expect(sep.locator('svg')).toHaveCount(1);
		await expect(sep.locator('svg[onload]')).toHaveCount(0);
		await expect(sep.locator('svg script')).toHaveCount(0);
		await expect(sep.locator('svg a')).toHaveCount(0);
		await expect(sep.locator('path')).toHaveAttribute('d', 'M2 2 L8 8');
		await expect(sep.locator('path[style]')).toHaveCount(0);
		await proofShot(page, testInfo, 'custom-separator-markup');
		await proofGif(page, testInfo, 'custom-separator-markup');
	});
});
