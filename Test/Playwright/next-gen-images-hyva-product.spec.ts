import {readFileSync} from 'fs';
import {join} from 'path';
import {test, expect, configureNextGenImages, gotoOrSkip, hasConvertor, isThemeAvailable, themes} from './lib/next-gen-images';

/**
 * Hyva renders the gallery with Alpine.js. The module wraps initGallery() and initConfigurableOptions() to dispatch
 * events, which a convertor module (like Yireo_Webp2) uses to swap images.
 * Requires a convertor like Yireo_Webp2, Hyva and the Luma sample data.
 */
const hyva = themes.find(theme => theme.name === 'Hyva')!;
const simpleProductUrl = '/joust-duffle-bag.html';
const configurableProductUrl = '/chaz-kangeroo-hoodie.html';

test.describe('NextGenImages on Hyva product pages', function () {
    test.describe.configure({mode: 'serial'});
    test.skip(!isThemeAvailable(hyva), `Theme ${hyva.code} is not available`);
    test.skip(!hasConvertor(), 'No convertor module (like Yireo_Webp2) is enabled');

    test.beforeEach(async function ({page}) {
        await page.addInitScript(() => {
            (window as any).ngiEvents = [];
            for (const eventName of ['gallery-init', 'configurable-options-init']) {
                document.addEventListener(eventName, event => {
                    (window as any).ngiEvents.push({name: eventName, detail: JSON.stringify((event as CustomEvent).detail ?? null)});
                });
            }
        });
    });

    test('dispatches gallery-init with WebP images', async function ({page}) {
        const errors: string[] = [];
        page.on('pageerror', error => errors.push(error.message));

        await configureNextGenImages(page, {}, hyva);
        await gotoOrSkip(page, simpleProductUrl, 'Product not found (Luma sample data is not installed)');

        await expect.poll(() => page.evaluate(() => (window as any).ngiEvents.map((event: any) => event.name)))
            .toContain('gallery-init');
        const detail = await page.evaluate(() => (window as any).ngiEvents.find((event: any) => event.name === 'gallery-init').detail);
        expect(detail, 'Gallery data').toMatch(/"img_webp":"[^"]+\.webp"/);
        expect(errors, 'Page errors').toEqual([]);
    });

    test('renders inline scripts with a CSP nonce', async function ({page}) {
        const inlineScripts = 'csp/policies/storefront/scripts/inline';
        try {
            await configureNextGenImages(page, {[inlineScripts]: 0}, hyva);
            const response = await gotoOrSkip(page, simpleProductUrl, 'Product not found (Luma sample data is not installed)');
            const nonces = await page.locator('script').evaluateAll(scripts => scripts
                .filter(script => script.textContent?.includes('originalInitGallery'))
                .map(script => (script as HTMLScriptElement).nonce)
            );
            expect(nonces).toEqual([expect.stringMatching(/\S/)]);
            const headers = await response!.allHeaders();
            expect([headers['content-security-policy'], headers['content-security-policy-report-only']].join(';'))
                .toContain(`'nonce-${nonces[0]}'`);
        } finally {
            await configureNextGenImages(page, {[inlineScripts]: 1}, hyva);
        }
    });

    test('dispatches configurable-options-init on configurable products', async function ({page}) {
        const errors: string[] = [];
        page.on('pageerror', error => errors.push(error.message));

        await configureNextGenImages(page, {}, hyva);
        await gotoOrSkip(page, configurableProductUrl, 'Product not found (Luma sample data is not installed)');

        await expect.poll(() => page.evaluate(() => (window as any).ngiEvents.map((event: any) => event.name)))
            .toContain('configurable-options-init');
        expect(errors, 'Page errors').toEqual([]);
    });
});

/**
 * Custom gallery templates (Yireo/Yireo_Webp2#183) might not define a global initGallery() function, in which case
 * the gallery wrapper should not throw a ReferenceError
 */
test.describe('NextGenImages gallery wrapper without initGallery', function () {
    test('does not fail when initGallery does not exist', async function ({page}) {
        const template = readFileSync(
            join(__dirname, '../../view/frontend/templates/hyva/gallery-additions.phtml'),
            'utf8'
        );
        const scriptContent = template.match(/<<<SCRIPT\n([\s\S]*?)\nSCRIPT;/)?.[1];
        expect(scriptContent, 'Script of gallery-additions.phtml').toBeTruthy();

        await page.goto('/');
        expect(await page.evaluate('typeof initGallery')).toBe('undefined');

        const result = await page.evaluate(`(() => { try { ${scriptContent}; return 'ok'; } catch (error) { return error.message; } })()`);
        expect(result).toBe('ok');
        expect(await page.evaluate('typeof initGallery')).toBe('undefined');
    });
});

test('configurable wrapper does nothing without a Hyva initializer', async function ({page}) {
    const template = readFileSync(
        join(__dirname, '../../view/frontend/templates/hyva/configurable-additions.phtml'),
        'utf8'
    );
    const scriptContent = template.match(/<<<SCRIPT\n([\s\S]*?)\nSCRIPT;/)?.[1];
    expect(scriptContent, 'Script of configurable-additions.phtml').toBeTruthy();

    await page.goto('about:blank');
    expect(await page.evaluate('typeof initConfigurableOptions')).toBe('undefined');
    await page.evaluate(scriptContent!);
    expect(await page.evaluate('typeof initConfigurableOptions')).toBe('undefined');
});
