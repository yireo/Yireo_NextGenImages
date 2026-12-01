import {Page} from '@playwright/test';
import {test, expect, configureNextGenImages, expectValidSourceAttributes, getRawHtmlOfHandles, hasConvertor, isThemeAvailable, themes} from './lib/next-gen-images';

/**
 * The browser DOM silently drops duplicate attributes, so the raw HTML is checked instead.
 * Requires a convertor like Yireo_Webp2.
 */
const handle = 'yireo_nextgenimages_test_loading_attribute';

const expectedWithLazyLoading: Record<string, string[]> = {
    'no-attr': ['lazy'],
    'lazy': ['lazy'],
    'lazy-self-closing': ['lazy'],
    'eager': ['eager'],
    'fetchpriority': [],
    'fetchpriority-lazy': ['lazy'],
    'all-attributes': ['eager'],
};

const expectedWithoutLazyLoading: Record<string, string[]> = {
    ...expectedWithLazyLoading,
    'no-attr': [],
};

async function warmupStaticImage(page: Page) {
    const html = await getRawHtmlOfHandles(page, [handle]);
    const imageUrl = html.match(/<img src="([^"]+test-loading-attribute\.jpg)"/);
    expect(imageUrl, 'Test image URL').toBeTruthy();

    const response = await page.request.get(imageUrl![1]);
    expect(response.status(), 'Test image response status').toBe(200);
}

async function getPictureImageTags(page: Page): Promise<Record<string, string>> {
    await warmupStaticImage(page);
    const html = await getRawHtmlOfHandles(page, [handle]);
    const container = html.match(/<div id="yireo-nextgenimages-test-loading-attribute">([\s\S]*?)<\/div>/);
    expect(container, 'Test container').toBeTruthy();
    expectValidSourceAttributes(container![1]);

    const pictures = [...container![1].matchAll(/<picture[^>]*>([\s\S]*?)<\/picture>/g)];
    expect(pictures.length, 'Number of pictures').toBe(Object.keys(expectedWithLazyLoading).length);

    const imageTags: Record<string, string> = {};
    for (const picture of pictures) {
        expect(picture[1], 'WebP source').toContain('type="image/webp"');
        const imageTag = picture[1].match(/<img [^>]+>/)![0];
        const alt = imageTag.match(/alt="([^"]+)"/)![1];
        imageTags[alt] = imageTag;

        if (alt === 'all-attributes') {
            for (const source of picture[1].matchAll(/<source [^>]+>/g)) {
                expect(source[0], 'sizes attribute of source').toContain('sizes="100vw"');
            }

            for (const attribute of ['decoding="async"', 'fetchpriority="high"', 'class="all-attributes"', 'sizes="100vw"']) {
                expect(imageTag, `Attribute ${attribute} of image`).toContain(attribute);
            }
        }
    }

    return imageTags;
}

function assertLoadingAttributes(imageTags: Record<string, string>, expected: Record<string, string[]>) {
    for (const [alt, expectedValues] of Object.entries(expected)) {
        expect(imageTags[alt], `Image "${alt}"`).toBeTruthy();
        const values = [...imageTags[alt].matchAll(/\sloading="([^"]*)"/g)].map(match => match[1]);
        expect(values, `Loading attributes of image "${alt}": ${imageTags[alt]}`).toEqual(expectedValues);
    }
}

for (const theme of themes) {
    test.describe(`NextGenImages loading attribute (${theme.name})`, function () {
        test.describe.configure({mode: 'serial'});
        test.skip(!isThemeAvailable(theme), `Theme ${theme.code} is not available`);
        test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

        test('adds a single loading attribute when lazy loading is enabled', async function ({page}) {
            await configureNextGenImages(page, {'yireo_nextgenimages/settings/lazy_loading': 1}, theme);
            assertLoadingAttributes(await getPictureImageTags(page), expectedWithLazyLoading);
        });

        test('keeps existing loading attributes when lazy loading is disabled', async function ({page}) {
            await configureNextGenImages(page, {'yireo_nextgenimages/settings/lazy_loading': 0}, theme);
            assertLoadingAttributes(await getPictureImageTags(page), expectedWithoutLazyLoading);
        });
    });
}
