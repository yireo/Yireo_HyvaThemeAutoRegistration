import {test as baseTest, expect, Page, Response} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

const token = () => process.env.TEST_TOKEN;

export const test = baseTest.extend<{pageErrors: string[]}>({
    pageErrors: async ({page}, use) => {
        const pageErrors: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        await use(pageErrors);
    },
});

/**
 * The Loki_FunctionalTests configure endpoint resets the theme to Magento/luma when `theme` is missing,
 * so the theme is passed with every call.
 */
export async function configureTheme(page: Page, theme: string) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({theme, config: {}}),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function openPage(page: Page, path: string): Promise<Response> {
    const separator = path.includes('?') ? '&' : '?';
    const response = await page.goto(path + separator + 'hyva_auto_registration=' + Date.now(), {waitUntil: 'load'});
    expect(response, `Response of ${path}`).not.toBeNull();
    expect(response!.status(), `Status of ${path}`).toBe(200);

    return response!;
}

export async function expectNoPhpErrors(response: Response) {
    const html = await response.text();
    for (const pattern of [/Fatal error/i, /Parse error/i, /Uncaught (Error|Exception|TypeError)/i, /Exception #\d/]) {
        expect(html, `PHP error matching ${pattern}`).not.toMatch(pattern);
    }
}

export async function getStylesheetUrls(page: Page): Promise<string[]> {
    return page.locator('link[rel="stylesheet"]').evaluateAll(
        (links: HTMLLinkElement[]) => links.map(link => link.href)
    );
}

export async function getScriptUrls(page: Page): Promise<string[]> {
    return page.locator('script[src]').evaluateAll(
        (scripts: HTMLScriptElement[]) => scripts.map(script => script.src)
    );
}

export {expect};
