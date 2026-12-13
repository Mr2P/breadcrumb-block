import { expect, test } from '@playwright/test';
import { proofGif, proofShot } from '../../helpers/proof';
import { wp } from '../../helpers/wp-cli';
import { openBreadcrumbPanel, openPostEditor, waitForPrimaryTermValue } from '../../helpers/editor';

test.describe('Editor sidebar Breadcrumb panel', () => {
	test.beforeEach(async ({ page }) => {
		// Seed the known fixture so hydration assertions are deterministic.
		wp(['post', 'meta', 'update', '1550', '_breadcrumb_primary_term', '55']);
		wp(['post', 'meta', 'update', '1550', '_breadcrumb_short_title', 'Big Release']);
		await openPostEditor(page, 1550);
	});

	test('shows the saved short title and primary term', async ({ page }, testInfo) => {
		const { shortTitle, primaryTerm } = await openBreadcrumbPanel(page);

		await waitForPrimaryTermValue(primaryTerm, '55'); // Tech, not the first category News.
		await expect(shortTitle).toHaveValue('Big Release');
		await expect(primaryTerm).toHaveValue('55');
		// The picker lists the terms assigned to the post.
		await expect(primaryTerm.locator('option')).toHaveText(['Default', 'News', 'Tech']);
		await expect(primaryTerm.locator('option:checked')).toHaveText('Tech');
		await proofGif(page, testInfo, 'editor-panel', { frames: 6, intervalMs: 400 });
		await proofShot(page, testInfo, 'editor-panel');
	});

	test('edit is local until saved', async ({ page }) => {
		const { shortTitle } = await openBreadcrumbPanel(page);

		await shortTitle.fill('E2E Draft');
		await expect(shortTitle).toHaveValue('E2E Draft');

		// Reload without saving: the stored meta wins.
		await openPostEditor(page, 1550);
		const panel = await openBreadcrumbPanel(page);
		await expect(panel.shortTitle).toHaveValue('Big Release');
	});

	test('panel is present on docs CPT too', async ({ page }) => {
		await openPostEditor(page, 1549);
		const panel = await openBreadcrumbPanel(page);

		// API Reference has no short title and no primary term meta.
		await expect(panel.shortTitle).toHaveValue('');
		await expect(panel.primaryTerm).toHaveValue('0');
	});

	test('separator presets expose an accessible name', async ({ page }) => {
		const canvas = page.frameLocator('iframe[name="editor-canvas"]');
		await canvas.locator('.wp-block-boldblocks-breadcrumb-block').first().click();

		const toggle = page.locator('.separator-toggle');
		await expect(toggle).toBeVisible({ timeout: 30_000 });

		for (const name of ['Triangle', 'Chevron', 'Arrow']) {
			await expect(toggle.getByRole('radio', { name })).toHaveCount(1);
		}
	});

	test('a custom SVG separator can be entered in the sidebar', async ({ page }) => {
		const canvas = page.frameLocator('iframe[name="editor-canvas"]');
		await canvas.locator('.wp-block-boldblocks-breadcrumb-block').first().click();

		const textarea = page.getByLabel('Separator value', { exact: true });
		await expect(textarea).toBeVisible({ timeout: 30_000 });

		await textarea.fill(
			'<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16" onload="alert(1)"><script>alert(1)</script><path style="fill:red" d="M2 2 L8 8" /></svg>'
		);

		// The preview draws the sanitized icon, without the dangerous parts.
		const icons = canvas.locator('.wp-block-boldblocks-breadcrumb-block .sep svg');
		await expect(icons).toHaveCount(2);
		await expect(canvas.locator('.sep svg[onload]')).toHaveCount(0);
		await expect(canvas.locator('.sep svg script')).toHaveCount(0);
		await expect(icons.first().locator('path')).toHaveAttribute('d', 'M2 2 L8 8');
		await expect(icons.first().locator('path[style]')).toHaveCount(0);
	});

	test('picking a preset fills the separator value field', async ({ page }) => {
		const canvas = page.frameLocator('iframe[name="editor-canvas"]');
		await canvas.locator('.wp-block-boldblocks-breadcrumb-block').first().click();

		const toggle = page.locator('.separator-toggle');
		await expect(toggle).toBeVisible({ timeout: 30_000 });

		const textarea = page.getByLabel('Separator value', { exact: true });
		await expect(textarea).toBeVisible({ timeout: 30_000 });

		await toggle.getByRole('radio', { name: 'Triangle' }).click();

		// The field is the source of truth: it shows the value of the preset.
		await expect(textarea).toHaveValue(/^<svg/);
		await expect(textarea).toHaveValue(/Triangle|12\.14/);
	});

	test('editing the separator value clears the preset selection', async ({ page }) => {
		const canvas = page.frameLocator('iframe[name="editor-canvas"]');
		await canvas.locator('.wp-block-boldblocks-breadcrumb-block').first().click();

		const toggle = page.locator('.separator-toggle');
		await expect(toggle).toBeVisible({ timeout: 30_000 });

		const textarea = page.getByLabel('Separator value', { exact: true });
		await expect(textarea).toBeVisible({ timeout: 30_000 });

		await toggle.getByRole('radio', { name: 'Triangle' }).click();
		await expect(toggle.getByRole('radio', { name: 'Triangle' })).toHaveAttribute('aria-checked', 'true');

		// A value that is not a preset leaves no preset selected.
		await textarea.click();
		await textarea.press('Control+a');
		await textarea.pressSequentially(
			'<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 16 16"><path d="M2 2 L8 8" /></svg>'
		);

		await expect(toggle.getByRole('radio', { name: 'Triangle' })).toHaveAttribute('aria-checked', 'false');
		await expect(toggle.getByRole('radio', { name: 'Chevron' })).toHaveAttribute('aria-checked', 'false');
		await expect(toggle.getByRole('radio', { name: 'Arrow' })).toHaveAttribute('aria-checked', 'false');
	});
});
