import {Page} from '@playwright/test';
import {test, expect, configureNextGenImages, getContainer, getRawHtmlOfHandles, getTestPageUrl, hasConvertor, isThemeAvailable, themes, warmupImage} from './lib/next-gen-images';

/**
 * Images with the attribute `data-nextgenimages-skip`, images inside a textarea and image HTML inside
 * a script (issue #133) should be left alone, while other images are still converted.
 * Requires a convertor like Yireo_Webp2.
 */
const handle = 'yireo_nextgenimages_test_skip_images';
const containerId = 'yireo-nextgenimages-test-skip-images';

async function getRawHtml(page: Page): Promise<string> {
    await warmupImage(page, await getRawHtmlOfHandles(page, [handle]), /<img src="([^"]+test-loading-attribute\.jpg)"/);

    return await getRawHtmlOfHandles(page, [handle]);
}

for (const theme of themes) {
    test.describe(`NextGenImages skipped images (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

        test('converts only images that are not skipped', async function ({page}) {
            await configureNextGenImages(page, {}, theme);
            const html = await getRawHtml(page);
            const container = getContainer(html, containerId);

            const pictures = [...container.matchAll(/<picture[^>]*>([\s\S]*?)<\/picture>/g)];
            expect(pictures.length, 'Number of pictures').toBe(1);
            expect(pictures[0][1], 'Converted image').toContain('alt="converted"');
            expect(pictures[0][1], 'WebP source').toContain('type="image/webp"');

            expect(container, 'Skipped image').toMatch(/<img src="[^"]+" alt="skipped" data-nextgenimages-skip>/);
            expect(container, 'Image inside textarea').toMatch(/<textarea><img src="[^"]+" alt="textarea"><\/textarea>/);
            expect(html, 'Image inside script').toMatch(/'<span><\/span><img src="[^"]+" alt="script">';/);
            expect(html).not.toContain('data-yireo-ngi-marker');
        });

        test('executes the script and shows the textarea content as text', async function ({page}) {
            await configureNextGenImages(page, {}, theme);
            await getRawHtml(page);

            const errors: string[] = [];
            page.on('pageerror', error => errors.push(error.message));

            await page.goto(getTestPageUrl([handle]));
            const container = page.locator('#' + containerId);
            await expect(container.locator('picture'), 'Pictures').toHaveCount(1);
            await expect(container.locator('img[data-nextgenimages-skip]'), 'Skipped image').toHaveCount(1);
            await expect(container.locator('textarea'), 'Textarea').toHaveValue(/^<img src="[^"]+" alt="textarea">$/);

            const scriptValue = await page.evaluate(() => (window as any).yireoNextGenImagesSkipTest);
            expect(scriptValue, 'Script value').toMatch(/^<span><\/span><img src="[^"]+" alt="script">$/);
            expect(errors, 'Page errors').toEqual([]);
        });
    });
}
