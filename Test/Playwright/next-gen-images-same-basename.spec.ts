import {Page} from '@playwright/test';
import {test, expect, configureNextGenImages, getRawHtmlOfHandles, hasConvertor, isThemeAvailable, themes} from './lib/next-gen-images';

/**
 * A JPG and a PNG with the same basename in the same folder should get their own WebP image (#94).
 * Requires a convertor like Yireo_Webp2.
 */
const handle = 'yireo_nextgenimages_test_same_basename';

async function getWebpUrls(page: Page): Promise<Record<string, string>> {
    let html = await getRawHtmlOfHandles(page, [handle]);
    const imageUrls = [...html.matchAll(/(https?:\/\/[^"\s,]+test-same-basename\.(?:jpg|png))/g)].map(match => match[1]);
    expect(new Set(imageUrls).size, 'Test image URLs').toBe(2);

    for (const imageUrl of new Set(imageUrls)) {
        const response = await page.request.get(imageUrl);
        expect(response.status(), `Response status of ${imageUrl}`).toBe(200);
    }

    html = await getRawHtmlOfHandles(page, [handle]);
    const container = html.match(/<div id="yireo-nextgenimages-test-same-basename">([\s\S]*?)<\/div>/);
    expect(container, 'Test container').toBeTruthy();

    const webpUrls: Record<string, string> = {};
    for (const picture of container![1].matchAll(/<picture[^>]*>([\s\S]*?)<\/picture>/g)) {
        const source = picture[1].match(/<source[^>]+type="image\/webp"[^>]*\ssrcset="([^"]+)"/);
        const image = picture[1].match(/<img [^>]*src="[^"]+test-same-basename\.(jpg|png)"/);
        expect(source, 'WebP source').toBeTruthy();
        expect(image, 'Original image').toBeTruthy();
        webpUrls[image![1]] = source![1].trim();
    }

    expect(Object.keys(webpUrls).sort(), 'Pictures').toEqual(['jpg', 'png']);

    return webpUrls;
}

async function getWebpBody(page: Page, url: string): Promise<Buffer> {
    const response = await page.request.get(url);
    expect(response.status(), `Response status of ${url}`).toBe(200);
    expect(response.headers()['content-type']).toContain('image/webp');

    return response.body();
}

for (const theme of themes) {
    test.describe(`NextGenImages with same basename (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

        for (const hash of [0, 1]) {
            test(`gives a JPG and a PNG with the same basename their own WebP image (hash ${hash})`, async function ({page}) {
                await configureNextGenImages(page, {'yireo_nextgenimages/settings/hash': hash}, theme);
                const webpUrls = await getWebpUrls(page);

                expect(webpUrls.jpg).not.toBe(webpUrls.png);
                if (hash === 0) {
                    expect(webpUrls.jpg).toMatch(/test-same-basename\.jpg\.webp$/);
                    expect(webpUrls.png).toMatch(/test-same-basename\.png\.webp$/);
                } else {
                    expect(webpUrls.jpg).toMatch(/test-same-basename-[0-9a-f]{8}\.webp$/);
                    expect(webpUrls.png).toMatch(/test-same-basename-[0-9a-f]{8}\.webp$/);
                }

                const jpgBody = await getWebpBody(page, webpUrls.jpg);
                const pngBody = await getWebpBody(page, webpUrls.png);
                expect(jpgBody.equals(pngBody), 'WebP images of JPG and PNG are identical').toBe(false);
            });
        }
    });
}
