import {Page} from '@playwright/test';
import {test, expect, configureNextGenImages, gotoOrSkip, hasConvertor, themes} from './lib/next-gen-images';

/**
 * The Luma gallery, configurable options and swatches get their image URLs from JSON, which should contain WebP URLs.
 * Requires a convertor like Yireo_Webp2 and the Luma sample data.
 */
const luma = themes.find(theme => theme.name === 'Luma')!;
const simpleProductUrl = '/joust-duffle-bag.html';
const configurableProductUrl = '/chaz-kangeroo-hoodie.html';

async function expectWebpResponse(page: Page, url: string) {
    const response = await page.request.get(url);
    expect(response.status(), `Response status of ${url}`).toBe(200);
    expect(response.headers()['content-type']).toContain('image/webp');
}

async function getRawHtml(page: Page, url: string): Promise<string> {
    await gotoOrSkip(page, url, 'Product not found (Luma sample data is not installed)');
    const response = await page.reload();
    expect(response?.ok(), 'Product page response').toBe(true);

    return response!.text();
}

test.describe('NextGenImages on Luma product pages', function () {
    test.describe.configure({mode: 'serial'});
    test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

    test('gallery JSON contains WebP images', async function ({page}) {
        await configureNextGenImages(page, {}, luma);
        const html = await getRawHtml(page, simpleProductUrl);

        const urls = [...html.matchAll(/"(?:img|full|thumb)_webp":"([^"]+)"/g)].map(match => match[1].replace(/\\\//g, '/'));
        expect(urls.length, 'WebP URLs in gallery JSON').toBeGreaterThan(0);
        await expectWebpResponse(page, urls[0]);
    });

    test('configurable JSON contains WebP images', async function ({page}) {
        await configureNextGenImages(page, {}, luma);
        const html = await getRawHtml(page, configurableProductUrl);

        const jsonConfig = await page.evaluate(html => {
            const storefront = new DOMParser().parseFromString(html, 'text/html');
            for (const script of storefront.querySelectorAll('script[type="text/x-magento-init"]')) {
                const data = JSON.parse(script.textContent ?? '{}');
                for (const components of Object.values(data) as Record<string, any>[]) {
                    const options = components['Magento_Swatches/js/swatch-renderer']
                        ?? components['Magento_ConfigurableProduct/js/configurable'];
                    if (options?.jsonConfig) {
                        return options.jsonConfig;
                    }

                    if (options?.spConfig) {
                        return options.spConfig;
                    }
                }
            }

            return null;
        }, html);
        expect(jsonConfig, 'Swatch renderer jsonConfig').toBeTruthy();

        const images = Object.values(jsonConfig.images ?? {}).flat() as Record<string, string>[];
        expect(images.length, 'Images of configurable children').toBeGreaterThan(0);

        const webpUrls = images.map(image => image.img_webp).filter(Boolean);
        expect(webpUrls.length, 'WebP URLs in configurable JSON').toBeGreaterThan(0);
        await expectWebpResponse(page, webpUrls[0]);
    });

    test('product images are not converted when disabled', async function ({page}) {
        await configureNextGenImages(page, {'yireo_nextgenimages/settings/enabled': 0}, luma);
        const html = await getRawHtml(page, simpleProductUrl);

        expect(html).not.toMatch(/"(?:img|full|thumb)_webp"/);
    });
});
