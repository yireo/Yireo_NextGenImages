import {test, expect, configureNextGenImages, getContainer, getRawHtmlOfHandles, hasConvertor, isThemeAvailable, themes, warmupImage} from './lib/next-gen-images';

/**
 * With a header `X-Alpine-Request` (used by Hyva and Loki Components), both the block observer and the layout plugin
 * process the HTML, but every image should still be wrapped exactly once.
 * Requires a convertor like Yireo_Webp2.
 */
const handle = 'yireo_nextgenimages_test_multiple_images';
const containerId = 'yireo-nextgenimages-test-multiple-images';
const imageCount = 100;

for (const theme of themes) {
    test.describe(`NextGenImages with Alpine request (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

        test('wraps every image exactly once', async function ({page}) {
            await configureNextGenImages(page, {}, theme);
            await warmupImage(page, await getRawHtmlOfHandles(page, [handle]), /<img src="([^"]+test-loading-attribute\.jpg)"/);

            const html = getContainer(await getRawHtmlOfHandles(page, [handle], {'X-Alpine-Request': 'true'}), containerId);

            expect(html).not.toContain('data-yireo-ngi-marker');
            expect(html).not.toContain('yireo_nextgenimages');
            expect(html, 'Nested picture').not.toMatch(/<picture[^>]*>(?:(?!<\/picture>)[\s\S])*<picture/);
            expect(html.match(/<picture/g)?.length, 'Number of pictures').toBe(imageCount + 1);
            expect(html.match(/type="image\/webp"/g)?.length, 'Number of WebP sources').toBe(imageCount);
        });
    });
}
