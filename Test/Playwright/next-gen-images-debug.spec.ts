import {Page} from '@playwright/test';
import {
    test, expect, configureNextGenImages, getContainer, getRawHtmlOfHandles, hasConvertor, isThemeAvailable, themes,
    warmupImage, Theme,
} from './lib/next-gen-images';

/**
 * With debugging enabled, every picture should contain an HTML comment with the original attributes.
 * Requires a convertor like Yireo_Webp2.
 */
const handle = 'yireo_nextgenimages_test_srcset';
const containerId = 'yireo-nextgenimages-test-srcset';

async function getPicture(page: Page, debug: number, theme: Theme): Promise<string> {
    await configureNextGenImages(page, {'yireo_nextgenimages/settings/debug': debug}, theme);
    await warmupImage(page, await getRawHtmlOfHandles(page, [handle]), /<img src="([^"]+test-loading-attribute\.jpg)"/);

    const html = getContainer(await getRawHtmlOfHandles(page, [handle]), containerId);
    const picture = html.match(/<picture[^>]*>([\s\S]*?)<\/picture>/);
    expect(picture, 'Picture').toBeTruthy();

    return picture![1];
}

for (const theme of themes) {
    test.describe(`NextGenImages debugging (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

        test('renders a debug comment when debugging is enabled', async function ({page}) {
            const picture = await getPicture(page, 1, theme);
            expect(picture).toMatch(/^\s*<!-- [^>]*alt=&quot;srcset&quot;[^>]* -->/);
        });

        test('does not render a debug comment when debugging is disabled', async function ({page}) {
            const picture = await getPicture(page, 0, theme);
            expect(picture).not.toContain('<!--');
        });
    });
}
