import {Page} from '@playwright/test';
import {test, expect, configureNextGenImages, getRawHtmlOfHandles, hasConvertor, isThemeAvailable, themes} from './lib/next-gen-images';

/**
 * Escaped payloads in srcset descriptors, sizes and media attributes should never end up as raw HTML.
 * Requires a convertor like Yireo_Webp2 or Yireo_Avif.
 */
const handle = 'yireo_nextgenimages_test_xss';
const containerSelector = '#yireo-nextgenimages-test-xss';

async function getContainerHtml(page: Page): Promise<string> {
    let html = await getRawHtmlOfHandles(page, [handle]);
    const imageUrl = html.match(/<img src="([^"]+test-loading-attribute\.jpg)"/);
    expect(imageUrl, 'Test image URL').toBeTruthy();

    const response = await page.request.get(imageUrl![1]);
    expect(response.status(), 'Test image response status').toBe(200);

    html = await getRawHtmlOfHandles(page, [handle]);
    const container = html.match(/<div id="yireo-nextgenimages-test-xss">([\s\S]*?)<\/div>/);
    expect(container, 'Test container').toBeTruthy();

    return container![1];
}

for (const theme of themes) {
    test.describe(`NextGenImages with XSS payloads (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2 or Yireo_Avif) is enabled');

        test('does not render payloads as raw HTML', async function ({page}) {
            await configureNextGenImages(page, {'yireo_nextgenimages/settings/convert_css_backgrounds': 1}, theme);
            const html = await getContainerHtml(page);

            expect(html, 'Raw HTML of container').not.toContain('<svg');
            expect(html, 'Converted images').toMatch(/<picture[^>]*>[\s\S]*?<source[^>]+type="image\/(webp|avif)"/);
            expect(html, 'Escaped sizes of source').toMatch(/<source[^>]+sizes="100vw&quot;&gt;&lt;svg\/onload=alert\(1\)&gt;"/);
            expect(html, 'Escaped media of source').toMatch(/<source[^>]+media="all&quot;&gt;&lt;svg\/onload=alert\(1\)&gt;"/);
            expect(html, 'CSS background with payload in URL').toMatch(/<span style="background-image: url\([^)"]+&quot;&gt;&lt;svg\/onload=alert\(1\)&gt;\)">xss-css-url/);
            expect(html, 'CSS background next to payload').toMatch(/<span title="&quot;&gt;&lt;svg\/onload=alert\(1\)&gt;" style="background-image: url\([^)"]+\); background-image: image-set\([^"]+\)">xss-css-title/);

            const dialogs: string[] = [];
            page.on('dialog', async dialog => {
                dialogs.push(dialog.message());
                await dialog.dismiss();
            });

            await page.goto('/loki_functional_tests/index/page?handles=' + handle + '&token=' + process.env.TEST_TOKEN);
            const container = page.locator(containerSelector);
            await expect(container).toBeAttached();
            await expect(container.locator('svg'), 'SVG elements').toHaveCount(0);
            await expect(container.locator('[onload]'), 'Elements with onload').toHaveCount(0);
            expect(dialogs, 'Dialogs').toEqual([]);
        });
    });
}
