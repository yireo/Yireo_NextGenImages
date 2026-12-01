import {existsSync, readFileSync} from 'fs';
import {expect, Page, test} from '@playwright/test';

export const defaultConfig = {
    'yireo_nextgenimages/settings/enabled': 1,
    'yireo_nextgenimages/settings/convert_images': 1,
    'yireo_nextgenimages/settings/target_directory': 'same_as_source',
    'yireo_nextgenimages/settings/hash': 0,
    'yireo_webp2/settings/enabled': 1,
};

export type Theme = {name: string, code: string};

export const themes: Theme[] = [
    {name: 'Luma', code: 'Magento/luma'},
    {name: 'Hyva', code: 'Hyva/default-csp'},
];

const token = () => process.env.TEST_TOKEN;

/**
 * Configure the store via the Loki_FunctionalTests endpoint, with `defaultConfig` merged underneath `config`
 */
export async function configureNextGenImages(page: Page, config: Record<string, any> = {}, theme?: Theme) {
    const requestData: Record<string, any> = {config: {...defaultConfig, ...config}};
    if (theme) {
        requestData.theme = theme.code;
    }

    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify(requestData),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeUndefined();
}

/**
 * Return whether a Magento module is enabled, according to app/etc/config.php
 */
export function isModuleEnabled(moduleName: string): boolean {
    const configFile = (process.env.MAGENTO_ROOT ?? '/tmp/magento') + '/app/etc/config.php';
    if (!existsSync(configFile)) {
        return false;
    }

    return new RegExp(`'${moduleName}'\\s*=>\\s*1`).test(readFileSync(configFile, 'utf8'));
}

/**
 * Return whether the given theme can be tested, because Hyva needs the Hyva_Theme module
 */
export function isThemeAvailable(theme: Theme): boolean {
    if (theme.code.startsWith('Hyva/')) {
        return isModuleEnabled('Hyva_Theme');
    }

    return true;
}

/**
 * NextGenImages itself does not convert images, so a convertor module is needed
 */
export function hasConvertor(): boolean {
    return isModuleEnabled('Yireo_Webp2') || isModuleEnabled('Yireo_Avif');
}

/**
 * Return the first URL of a srcset attribute
 */
export function getFirstSrcSetUrl(srcSet: string | null): string {
    expect(srcSet, 'srcset attribute').toBeTruthy();
    return srcSet!.split(',')[0].trim().split(' ')[0];
}

/**
 * Return the raw HTML of a page rendering the given layout handles via the Loki_FunctionalTests endpoint
 */
export async function getRawHtmlOfHandles(page: Page, handles: string[], headers: Record<string, string> = {}): Promise<string> {
    const response = await page.request.get(getTestPageUrl(handles), {headers});
    expect(response.status(), 'Test page response status').toBe(200);

    return response.text();
}

/**
 * Return the URL of the Loki_FunctionalTests page rendering the given layout handles
 */
export function getTestPageUrl(handles: string[]): string {
    return '/loki_functional_tests/index/page?handles=' + handles.join(',') + '&token=' + token();
}

/**
 * Request the first image matching the pattern in the HTML, so that static files are deployed before converting them
 */
export async function warmupImage(page: Page, html: string, pattern: RegExp) {
    const imageUrl = html.match(pattern);
    expect(imageUrl, 'Test image URL').toBeTruthy();

    const response = await page.request.get(imageUrl![1]);
    expect(response.status(), 'Test image response status').toBe(200);
}

/**
 * Return the inner HTML of the element with the given ID
 */
export function getContainer(html: string, id: string): string {
    const container = html.match(new RegExp(`<div id="${id}">([\\s\\S]*?)<\\/div>`));
    expect(container, `Container #${id}`).toBeTruthy();

    return container![1];
}

/**
 * Assert that all source tags within the HTML only carry attributes that are valid for a source tag
 */
export function expectValidSourceAttributes(html: string) {
    const allowedAttributes = ['type', 'srcset', 'data-srcset', 'sizes', 'media'];
    const sources = [...html.matchAll(/<source\s([^>]*)>/g)];
    expect(sources.length, 'Number of source tags').toBeGreaterThan(0);

    for (const source of sources) {
        const attributes = [...source[1].matchAll(/([^\s=]+)\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/g)].map(match => match[1].toLowerCase());
        expect(attributes.filter(attribute => !allowedAttributes.includes(attribute)), `Invalid attributes in ${source[0]}`).toEqual([]);
    }
}

/**
 * Open a storefront URL, skipping the test when it does not exist (like when sample data is not installed)
 */
export async function gotoOrSkip(page: Page, url: string, reason: string) {
    const response = await page.goto(url);
    test.skip(!response || response.status() === 404, reason);

    return response;
}

export {test, expect} from '@playwright/test';
