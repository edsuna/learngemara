import { test, expect } from '@playwright/test';
import { FIXTURE } from './support/helpers.js';

/**
 * docs/spec/course-signin.md
 *
 * PHPUnit covers the rules. This file covers what only a browser can show: the
 * real clicks through the course's doors, and layout. Copy is not quoted. Google
 * is not used: it can only be proven on the course address with the real Google.
 */
const COURSE = 'http://course.localhost:8000';
const SIGN_IN = COURSE + '/sign-in';

async function fillAndSubmit(page) {
    await page.fill('main input[name="email"]', FIXTURE.email);
    await page.fill('main input[name="password"]', FIXTURE.password);
    await page.locator('main button[type="submit"]').click();
}

test.describe('Signing in on the course (spec)', () => {
    test('SIGNIN-02 the top bar Sign in returns to the page it was pressed on', async ({ page }) => {
        await page.goto(COURSE + '/privacy');
        await page.locator('nav a[href*="/sign-in"]').click();
        await expect(page).toHaveURL(new RegExp('^' + SIGN_IN));
        await expect(page.locator('[data-course] h1')).toBeVisible();

        await fillAndSubmit(page);
        await expect(page).toHaveURL(COURSE + '/privacy');
        await expect(page.locator('nav form[action$="/logout"] button')).toBeVisible();
    });

    test('SIGNIN-03 the enroll page sign-in link leads to the course page and back', async ({ page }) => {
        await page.goto(COURSE + '/enroll');
        await page.locator('main a[href*="/sign-in"]').click();
        await expect(page).toHaveURL(new RegExp('^' + SIGN_IN));
        await expect(page.locator('[data-course] h1')).toBeVisible();

        await fillAndSubmit(page);
        await expect(page).toHaveURL(COURSE + '/enroll');
        await expect(page.locator('input[name="password"]')).toHaveCount(0);
    });
});

test.describe('Signing in on a phone (spec)', () => {
    test.use({ viewport: { width: 390, height: 844 } });

    test('SIGNIN-15 the sign-in page fits a phone', async ({ page }) => {
        await page.goto(SIGN_IN);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(0);

        const submit = page.locator('main button[type="submit"]');
        await submit.scrollIntoViewIfNeeded();
        await expect(submit).toBeInViewport();
    });
});
