import {test, expect, configureNextGenImages, getContainer, getRawHtmlOfHandles, hasConvertor, isThemeAvailable, themes, warmupImage} from './lib/next-gen-images';

/**
 * Pages with the layout handle `nextgenimages_skip` (or `webp_skip`) should be left alone.
 * Requires a convertor like Yireo_Webp2.
 */
const handle = 'yireo_nextgenimages_test_multiple_images';
const containerId = 'yireo-nextgenimages-test-multiple-images';

for (const theme of themes) {
    test.describe(`NextGenImages skip handles (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

        test('converts images without skip handle', async function ({page}) {
            await configureNextGenImages(page, {}, theme);
            await warmupImage(page, await getRawHtmlOfHandles(page, [handle]), /<img src="([^"]+test-loading-attribute\.jpg)"/);

            const html = getContainer(await getRawHtmlOfHandles(page, [handle]), containerId);
            expect(html).toContain('type="image/webp"');
        });

        for (const skipHandle of ['nextgenimages_skip', 'webp_skip']) {
            test(`does not convert images with handle ${skipHandle}`, async function ({page}) {
                await configureNextGenImages(page, {}, theme);

                const html = getContainer(await getRawHtmlOfHandles(page, [handle, skipHandle]), containerId);
                expect(html).not.toContain('<source');
                expect(html.match(/<picture/g)?.length, 'Only the existing picture').toBe(1);
            });
        }
    });
}
