import {test, expect, configureNextGenImages, gotoOrSkip, hasConvertor, isThemeAvailable, themes} from './lib/next-gen-images';

/**
 * On Hyva category pages, the module wraps initProductItemImage() to dispatch the event
 * `after-product-item-image-update` when a swatch changes the product image.
 * Requires a convertor like Yireo_Webp2, Hyva and the Luma sample data.
 */
const hyva = themes.find(theme => theme.name === 'Hyva')!;
const categoryUrl = '/men/tops-men/hoodies-and-sweatshirts-men.html';

test.describe('NextGenImages on Hyva category pages', function () {
    test.describe.configure({mode: 'serial'});
    test.skip(!isThemeAvailable(hyva), `Theme ${hyva.code} is not available`);
    test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

    test('renders product images as pictures without page errors', async function ({page}) {
        const errors: string[] = [];
        page.on('pageerror', error => errors.push(error.message));

        await configureNextGenImages(page, {}, hyva);
        await gotoOrSkip(page, categoryUrl, 'Category not found (Luma sample data is not installed)');
        await page.reload();

        const webpSources = page.locator('.product-item picture source[type="image/webp"]');
        expect(await webpSources.count(), 'WebP sources of product items').toBeGreaterThan(0);
        expect(await page.locator('script', {hasText: 'originalInitProductItemImage'}).count()).toBe(1);
        expect(errors, 'Page errors').toEqual([]);
    });

    test('dispatches after-product-item-image-update when selecting a swatch', async function ({page}) {
        await page.addInitScript(() => {
            (window as any).ngiImageUpdates = 0;
            document.addEventListener('after-product-item-image-update', () => (window as any).ngiImageUpdates++);
        });

        await configureNextGenImages(page, {}, hyva);
        await gotoOrSkip(page, categoryUrl, 'Category not found (Luma sample data is not installed)');

        const swatch = page.locator('.product-item .swatch-attribute.color [role="radio"], .product-item .swatch-attribute.color input').first();
        test.skip(await swatch.count() === 0, 'No color swatches on the category page');
        await swatch.click({force: true});

        await expect.poll(() => page.evaluate(() => (window as any).ngiImageUpdates)).toBeGreaterThan(0);
    });
});
