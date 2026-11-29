import {
    test,
    expect,
    configureTheme,
    openPage,
    expectNoPhpErrors,
    getStylesheetUrls,
    getScriptUrls,
    HYVA_THEME,
} from './hyva-auto-registration';

const pages = {
    homepage: '/',
    search: '/catalogsearch/result/?q=bag',
};

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineHyvaAutoRegistrationTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configureTheme(page, theme);
    });

    for (const [name, path] of Object.entries(pages)) {
        test(`renders the ${name} without PHP or JavaScript errors`, async function ({page, pageErrors}) {
            const response = await openPage(page, path);

            await expectNoPhpErrors(response);
            await expect(page.locator('body')).toBeVisible();
            expect(pageErrors, 'JavaScript page errors').toEqual([]);
        });
    }

    test('loads the static assets of the configured theme', async function ({page}) {
        await openPage(page, pages.homepage);

        const stylesheetUrls = await getStylesheetUrls(page);
        const themePath = '/frontend/' + theme + '/';
        expect(stylesheetUrls.some(url => url.includes(themePath)), stylesheetUrls.join('\n')).toBe(true);

        const scriptUrls = await getScriptUrls(page);
        if (theme === HYVA_THEME) {
            expect(stylesheetUrls.some(url => url.endsWith('/css/styles.css')), 'Hyva styles.css').toBe(true);
            expect(scriptUrls.some(url => url.includes('requirejs/require')), 'No RequireJS in Hyva').toBe(false);
        } else {
            expect(scriptUrls.some(url => url.includes('requirejs/require')), 'RequireJS in Luma').toBe(true);
        }
    });
}
