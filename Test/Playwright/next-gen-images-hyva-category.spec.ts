import {Page} from '@playwright/test';
import {test, expect, configureNextGenImages, gotoOrSkip, hasConvertor, isThemeAvailable, themes} from './lib/next-gen-images';

/**
 * On Hyva product listings, the module wraps initProductItemImage() to dispatch the events
 * `yireo-nextgenimages-product-item-image-update` (with element and image data) and
 * `after-product-item-image-update` (with the element) when a swatch changes the product image.
 * Requires a convertor like Yireo_Webp2, Hyva and the Luma sample data.
 */
const hyva = themes.find(theme => theme.name === 'Hyva')!;
const listings = [
    {name: 'category page', url: '/men/tops-men/hoodies-and-sweatshirts-men.html'},
    {name: 'search results', url: '/catalogsearch/result/?q=hoodie'},
];
function countListingWrappers(page: Page) {
    return page.locator('script').evaluateAll(scripts =>
        scripts.filter(script => script.textContent?.includes('const wrapInitProductItemImage')).length
    );
}

const recordImageUpdates = async function (page: Page) {
    await page.addInitScript(() => {
        const win = window as any;
        win.ngiImageUpdates = [];
        win.ngiLegacyImageUpdates = 0;
        document.addEventListener('yireo-nextgenimages-product-item-image-update', (event: any) => {
            const {element, image} = event.detail;
            win.ngiImageUpdates.push({
                medium: image.medium,
                mediumWebp: image.medium_webp,
                src: element.getAttribute('src'),
                inPicture: !!element.closest('picture'),
            });
        });
        document.addEventListener('after-product-item-image-update', (event: any) => {
            if (event.detail instanceof HTMLElement) {
                win.ngiLegacyImageUpdates++;
            }
        });
    });
};

const clickFirstSwatch = async function (page: Page) {
    const swatch = page.locator('.product-item .swatch-attribute.color [role="radio"], .product-item .swatch-attribute.color input').first();
    test.skip(await swatch.count() === 0, 'No color swatches on this page');
    await swatch.click({force: true});
};

test.describe('NextGenImages on Hyva product listings', function () {
    test.describe.configure({mode: 'serial'});
    test.skip(!isThemeAvailable(hyva), `Theme ${hyva.code} is not available`);
    test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

    for (const listing of listings) {
        test(`renders product images as pictures without page errors on ${listing.name}`, async function ({page}) {
            const errors: string[] = [];
            page.on('pageerror', error => errors.push(error.message));

            await configureNextGenImages(page, {}, hyva);
            await gotoOrSkip(page, listing.url, `${listing.name} not found (Luma sample data is not installed)`);
            await page.reload();

            const webpSources = page.locator('.product-item picture source[type="image/webp"]');
            expect(await webpSources.count(), 'WebP sources of product items').toBeGreaterThan(0);
            expect(await countListingWrappers(page)).toBe(1);
            expect(errors, 'Page errors').toEqual([]);
        });

        test(`dispatches image update events when selecting a swatch on ${listing.name}`, async function ({page}) {
            await recordImageUpdates(page);
            await configureNextGenImages(page, {}, hyva);
            await gotoOrSkip(page, listing.url, `${listing.name} not found (Luma sample data is not installed)`);
            await clickFirstSwatch(page);

            await expect.poll(() => page.evaluate(() => (window as any).ngiImageUpdates.length)).toBeGreaterThan(0);
            await page.waitForTimeout(500);
            const updates = await page.evaluate(() => (window as any).ngiImageUpdates);
            expect(updates, 'One event per swatch click (initProductItemImage is wrapped once)').toHaveLength(1);
            expect(updates[0].medium).toBeTruthy();
            expect(updates[0].src).toBe(updates[0].medium);
            expect(updates[0].inPicture).toBe(true);
            expect(updates[0].mediumWebp).toMatch(/\.webp(\?|$)/);
            expect(await page.evaluate(() => (window as any).ngiLegacyImageUpdates)).toBe(1);
        });
    }

    test('does not cause page errors on pages without product listings', async function ({page}) {
        const errors: string[] = [];
        page.on('pageerror', error => errors.push(error.message));

        await configureNextGenImages(page, {}, hyva);
        await page.goto('/customer/account/login/');

        expect(await countListingWrappers(page)).toBe(1);
        expect(errors, 'Page errors').toEqual([]);
    });
});
