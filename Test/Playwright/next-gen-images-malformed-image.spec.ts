import {Page} from '@playwright/test';
import {test, expect, configureNextGenImages, getRawHtmlOfHandles, getTestPageUrl, hasConvertor, isThemeAvailable, themes, warmupImage} from './lib/next-gen-images';

/**
 * Malformed image tags (a stray quote, an unquoted value with an apostrophe) should not make the
 * picture replacement swallow the HTML and JavaScript that follows them (issue #86).
 * Requires a convertor like Yireo_Webp2.
 */
const handle = 'yireo_nextgenimages_test_malformed_image';
const expectedScriptValue = {urlTemplate: '?price=<%- from %>-<%- to %>', single: '<%- count %> products'};

async function getRawHtml(page: Page): Promise<string> {
    await warmupImage(page, await getRawHtmlOfHandles(page, [handle]), /<img src="([^"]+test-loading-attribute\.jpg)"/);

    const html = await getRawHtmlOfHandles(page, [handle]);
    expect(html, 'Test container').toContain('id="yireo-nextgenimages-test-malformed-image"');

    return html;
}

for (const theme of themes) {
    test.describe(`NextGenImages with malformed image tags (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

        test('wraps only the image tag and leaves the following script intact', async function ({page}) {
            await configureNextGenImages(page, {'yireo_nextgenimages/settings/lazy_loading': 1}, theme);
            const html = await getRawHtml(page);

            const pictures = [...html.matchAll(/<picture[^>]*>([\s\S]*?)<\/picture>/g)]
                .filter(picture => picture[1].includes('test-loading-attribute'));
            expect(pictures.length, 'Number of pictures').toBe(2);
            for (const picture of pictures) {
                expect(picture[1], 'WebP source').toContain('type="image/webp"');
                expect(picture[1], 'Picture content').not.toContain('<script');
                expect(picture[1], 'Picture content').not.toContain('<%-');
            }

            expect(html, 'Price template').toContain('"urlTemplate":"?price=<%- from %>-<%- to %>"');
            expect(html, 'Price template').not.toMatch(/<%- (from|count) %? ?loading=/);
        });

        test('executes the following script without errors', async function ({page}) {
            await configureNextGenImages(page, {'yireo_nextgenimages/settings/lazy_loading': 1}, theme);
            await getRawHtml(page);

            const errors: string[] = [];
            page.on('pageerror', error => errors.push(error.message));

            await page.goto(getTestPageUrl([handle]));
            await expect(page.locator('#yireo-nextgenimages-test-malformed-image')).toBeAttached();
            await expect(page.locator('#yireo-nextgenimages-test-malformed-image picture'), 'Pictures').toHaveCount(2);
            await expect(page.locator('#yireo-nextgenimages-test-malformed-image picture img'), 'Images').toHaveCount(2);

            expect(await page.evaluate(() => (window as any).yireoNextGenImagesTest), 'Script value').toEqual(expectedScriptValue);
            expect(errors, 'Page errors').toEqual([]);
        });
    });
}
