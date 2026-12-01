import {Page} from '@playwright/test';
import {test, expect, configureNextGenImages, getRawHtmlOfHandles, getTestPageUrl, hasConvertor, isThemeAvailable, themes, warmupImage} from './lib/next-gen-images';

/**
 * Inline CSS background images get an additional image-set() with the next-gen images, while the
 * original url() stays as fallback (issue #5). Requires a convertor like Yireo_Webp2 or Yireo_Avif.
 */
const handle = 'yireo_nextgenimages_test_css_background';
const imagePattern = /<img src="([^"]+test-loading-attribute\.jpg)"/;

async function getRawHtml(page: Page): Promise<{html: string, imageUrl: string}> {
    await warmupImage(page, await getRawHtmlOfHandles(page, [handle]), imagePattern);

    const html = await getRawHtmlOfHandles(page, [handle]);
    expect(html, 'Test container').toContain('id="yireo-nextgenimages-test-css-background"');

    return {html, imageUrl: html.match(imagePattern)![1]};
}

for (const theme of themes) {
    test.describe(`NextGenImages with CSS backgrounds (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2 or Yireo_Avif) is enabled');

        test('adds an image-set() with fallback to inline background images', async function ({page}) {
            await configureNextGenImages(page, {'yireo_nextgenimages/settings/convert_css_backgrounds': 1}, theme);
            const {html, imageUrl} = await getRawHtml(page);

            const style = html.match(/id="yireo-nextgenimages-test-css-background-element"\s+style="([^"]*)"/);
            expect(style, 'Style attribute').toBeTruthy();
            expect(style![1], 'Original background').toContain(`background-image: url(${imageUrl});`);
            expect(style![1], 'Image set').toMatch(/background-image: image-set\(url\('[^']+\.(webp|avif)'\) type\('image\/(webp|avif)'\)/);
            expect(style![1], 'Image set fallback').toContain(`url('${imageUrl}') type('image/jpeg'))`);

            expect(html, 'Other attributes').toContain(`<span data-background="${imageUrl}"></span>`);
            expect(html, 'Script').toContain(`window.yireoNextGenImagesCssBackgroundTest = 'background: url(${imageUrl})';`);
            expect(html, 'Image with same URL').toMatch(/<picture[^>]*>[\s\S]*?<source[^>]+type="image\/(webp|avif)"[\s\S]*?alt="same-url"/);
        });

        test('loads the next-gen background image in the browser', async function ({page}) {
            await configureNextGenImages(page, {'yireo_nextgenimages/settings/convert_css_backgrounds': 1}, theme);
            const {imageUrl} = await getRawHtml(page);

            const errors: string[] = [];
            page.on('pageerror', error => errors.push(error.message));

            await page.goto(getTestPageUrl([handle]));
            const element = page.locator('#yireo-nextgenimages-test-css-background-element');
            await expect(element).toBeVisible();
            await expect(element).toHaveCSS('background-image', /image-set\(/);

            const getLoadedImages = () => page.evaluate(() => performance.getEntriesByType('resource')
                .map(entry => entry.name)
                .filter(name => name.includes('test-loading-attribute')));
            await expect.poll(getLoadedImages, 'Next-gen images loaded')
                .toContainEqual(expect.stringMatching(/test-loading-attribute\.jpg\.(webp|avif)$/));
            expect(await getLoadedImages(), 'Original image not loaded')
                .not.toContainEqual(expect.stringMatching(/test-loading-attribute\.jpg$/));

            expect(await page.evaluate(() => (window as any).yireoNextGenImagesCssBackgroundTest), 'Script value')
                .toBe(`background: url(${imageUrl})`);
            expect(errors, 'Page errors').toEqual([]);
        });

        test('leaves inline background images untouched when disabled', async function ({page}) {
            await configureNextGenImages(page, {'yireo_nextgenimages/settings/convert_css_backgrounds': 0}, theme);
            const {html} = await getRawHtml(page);

            expect(html, 'Image set').not.toContain('image-set(');
        });
    });
}
