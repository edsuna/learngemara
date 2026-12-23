import { test, expect } from '@playwright/test';
import { FIXTURE } from './support/helpers.js';

/**
 * docs/spec/course-signin.md and docs/spec/course-reset.md
 *
 * PHPUnit covers the rules. This file covers what only a browser can show: the
 * pop-up opening over the page, the keyboard, a page without a script, and
 * layout. Copy is not quoted. Google is not used: it can only be proven on the
 * course address with the real Google. No email is sent.
 */
const COURSE = 'http://course.localhost:8000';
const SIGN_IN = COURSE + '/sign-in';
const DIALOG = 'dialog[data-signin-dialog]';
const OPENER = 'nav a[data-signin-open]';

async function fillAndSubmit(scope, password = FIXTURE.password) {
    await scope.locator('input[name="email"]').fill(FIXTURE.email);
    await scope.locator('input[name="password"]').fill(password);
    await scope.locator('button[type="submit"]').click();
}

const signedIn = (page) => expect(page.locator('nav form[action$="/logout"] button')).toBeVisible();

test.describe('Signing in on the course (spec)', () => {
    test('SIGNIN-02 the top bar Sign in opens the pop-up and returns to the page it was pressed on', async ({ page }) => {
        await page.goto(COURSE + '/privacy');
        await page.locator(OPENER).click();
        const dialog = page.locator(DIALOG);
        await expect(dialog).toBeVisible();
        await expect(page).toHaveURL(COURSE + '/privacy');

        await fillAndSubmit(dialog);
        await expect(page).toHaveURL(COURSE + '/privacy');
        await signedIn(page);
        await expect(page.locator(DIALOG)).toHaveCount(0);
    });

    test('SIGNIN-18 the pop-up works with the keyboard and a screen reader', async ({ page }) => {
        await page.goto(COURSE + '/contact');
        await page.locator(OPENER).focus();
        await page.keyboard.press('Enter');

        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible();
        await expect(dialog).toHaveAccessibleName(/\S/);
        // The heading names it.
        expect(await dialog.evaluate((d) => document.getElementById(d.getAttribute('aria-labelledby'))?.tagName)).toMatch(/^H[1-6]$/);

        // The cursor is in its first box, the email box.
        await expect(dialog.locator('input[name="email"]')).toBeFocused();

        // Tab never reaches the page behind: after the last control the browser takes the
        // cursor to its own controls (the document body, seen from the page) and back.
        // More than one full round, forwards and backwards.
        const controls = await dialog.locator('a[href], button, input:not([type="hidden"])').count();
        const where = () => page.evaluate(() => {
            const active = document.activeElement;
            if (active.closest('dialog[data-signin-dialog]')) return 'dialog';
            return active === document.body ? 'browser' : 'page behind';
        });
        const seen = new Set();
        for (const key of ['Tab', 'Shift+Tab']) {
            for (let i = 0; i < controls * 2 + 2; i++) {
                await page.keyboard.press(key);
                const at = await where();
                seen.add(at);
                expect(at, `${key} press ${i + 1}`).not.toBe('page behind');
            }
        }
        expect(seen.has('dialog')).toBe(true);

        // The page behind cannot be clicked: a click on the footer does not follow it.
        await page.locator('footer a[href$="/privacy"]').click({ force: true, timeout: 2000 }).catch(() => {});
        await expect(page).toHaveURL(COURSE + '/contact');

        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(page.locator(OPENER)).toBeFocused();

        await page.locator(OPENER).click();
        await expect(dialog).toBeVisible();
        await dialog.locator('[data-dialog-close]').click();
        await expect(dialog).toBeHidden();
        await expect(page.locator(OPENER)).toBeFocused();
    });

    test('SIGNIN-19 a wrong password keeps me in the pop-up, with the message in it', async ({ page }) => {
        await page.goto(COURSE + '/accessibility');
        await page.locator(OPENER).click();
        await fillAndSubmit(page.locator(DIALOG), 'not-the-password');

        await expect(page).toHaveURL(COURSE + '/accessibility');
        const dialog = page.locator(DIALOG);
        await expect(dialog).toBeVisible();
        await expect(dialog.locator('[role="alert"]')).toBeVisible();
        await expect(dialog.locator('input[name="email"]')).toHaveValue(FIXTURE.email);
        await expect(dialog.locator('input[name="password"]')).toHaveValue('');
        await expect(dialog.locator('input[name="email"]')).toBeFocused();
        await expect(page.locator('nav form[action$="/logout"]')).toHaveCount(0);

        await dialog.locator('input[name="password"]').fill(FIXTURE.password);
        await dialog.locator('button[type="submit"]').click();
        await expect(page).toHaveURL(COURSE + '/accessibility');
        await signedIn(page);
    });

    test('SIGNIN-21 no pop-up on the sign-in page itself', async ({ page }) => {
        await page.goto(SIGN_IN);
        await expect(page.locator(DIALOG)).toHaveCount(0);
        await expect(page.locator('nav a[href*="/sign-in"]')).toHaveCount(0);
    });

    test('SIGNIN-12 RESET-01 forgot password, from the pop-up, reaches the course reset screen', async ({ page }) => {
        await page.goto(COURSE + '/privacy');
        await page.locator(OPENER).click();
        await page.locator(DIALOG + ' a[href$="/password/reset"]').click();
        await expect(page).toHaveURL(COURSE + '/password/reset');
        await expect(page.locator('[data-course] h1')).toBeVisible();
        await expect(page.locator('main input[name="email"]')).toBeVisible();
    });
});

test.describe('Signing in without a script (spec)', () => {
    test.use({ javaScriptEnabled: false });

    test('SIGNIN-20 Sign in reaches the sign-in page and returns to the page', async ({ page }) => {
        await page.goto(COURSE + '/accessibility');
        await page.locator('nav a[href*="/sign-in"]').click();
        await expect(page).toHaveURL(new RegExp('^' + SIGN_IN));

        await fillAndSubmit(page.locator('main'));
        await expect(page).toHaveURL(COURSE + '/accessibility');
        await signedIn(page);
    });

    test('ENROLL-35 Sign in on the enroll page reaches the sign-in page and leads to my course', async ({ page }) => {
        await page.goto(COURSE + '/enroll');
        await page.locator('main a[data-signin-open]').click();
        await expect(page).toHaveURL(new RegExp('^' + SIGN_IN));

        await fillAndSubmit(page.locator('main'));
        await expect(page).toHaveURL(COURSE + '/my-course');
    });
});

test.describe('Signing in on a phone (spec)', () => {
    test.use({ viewport: { width: 390, height: 844 } });

    const overflowOf = (page) => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);

    test('SIGNIN-15 the sign-in page fits a phone', async ({ page }) => {
        await page.goto(SIGN_IN);
        expect(await overflowOf(page)).toBeLessThanOrEqual(0);

        const submit = page.locator('main button[type="submit"]');
        await submit.scrollIntoViewIfNeeded();
        await expect(submit).toBeInViewport();
    });

    test('SIGNIN-22 the pop-up fits a phone and scrolls inside itself', async ({ page }) => {
        await page.goto(COURSE + '/');
        await page.locator(OPENER).click();
        const dialog = page.locator(DIALOG);
        await expect(dialog).toBeVisible();

        const box = await dialog.boundingBox();
        expect(box.x).toBeGreaterThanOrEqual(0);
        expect(box.x + box.width).toBeLessThanOrEqual(390);
        expect(await overflowOf(page)).toBeLessThanOrEqual(0);
        await expect(dialog.locator('[data-dialog-close]')).toBeInViewport();
        const submit = dialog.locator('button[type="submit"]');
        await submit.scrollIntoViewIfNeeded();
        await expect(submit).toBeInViewport();

        // A screen too short for the whole pop-up, as when the keyboard covers half of it.
        await page.setViewportSize({ width: 390, height: 360 });
        await expect(dialog.locator('[data-dialog-close]')).toBeInViewport();
        const scrolls = await dialog.evaluate((d) => d.scrollHeight > d.clientHeight && ['auto', 'scroll'].includes(getComputedStyle(d).overflowY));
        expect(scrolls).toBe(true);
        await dialog.evaluate((d) => { d.scrollTop = d.scrollHeight; });
        await expect(submit).toBeInViewport();
        await dialog.evaluate((d) => { d.scrollTop = 0; });
        await expect(dialog.locator('[data-dialog-close]')).toBeInViewport();
    });

    test('RESET-09 both reset screens fit a phone', async ({ page }) => {
        for (const path of ['/password/reset', '/password/reset/a-token-for-layout?email=someone%40example.test']) {
            await page.goto(COURSE + path);
            expect(await overflowOf(page)).toBeLessThanOrEqual(0);
            const submit = page.locator('main button[type="submit"]');
            await submit.scrollIntoViewIfNeeded();
            await expect(submit).toBeInViewport();
        }
    });
});
