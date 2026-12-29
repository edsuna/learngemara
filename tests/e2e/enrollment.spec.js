import { test, expect } from '@playwright/test';
import { FIXTURE } from './support/helpers.js';

/**
 * docs/spec/enrollment.md and docs/spec/site-pages.md
 *
 * PHPUnit covers the rules. This file covers what only a browser can show: the
 * real journey, what a person can reach, and layout. Accounts registered here use
 * the e2e-enroll- address prefix, which `e2e:fixtures clean` removes. Signing in
 * on the course address enrolls (ENROLL-33), so the fixture user is enrolled once
 * any test here signs it in; the fixtures are made afresh for every run. Google is
 * not used: it can only be proven on the course address with the real Google.
 */
const COURSE = 'http://course.localhost:8000';
const ENROLL = COURSE + '/enroll';
const MY_COURSE = COURSE + '/my-course';
const ENROLL_BUTTON = 'main button[type="submit"]';
const DIALOG = 'dialog[data-signin-dialog]';
const ENROLL_DIALOG = 'dialog[data-enroll-dialog]';
const newEmail = () => `e2e-enroll-${Date.now()}-${Math.random().toString(36).slice(2)}@example.test`;

/** Fill in the sign-up boxes, on the enroll page or in the Enroll pop-up, as a stranger. */
async function fillSignUp(scope, email = newEmail()) {
    await scope.locator('input[name="name"]').fill('E2E Enrolling Student');
    await scope.locator('input[name="email"]').fill(email);
    await scope.locator('input[name="password"]').fill('e2e-enroll-password');
    await scope.locator('input[name="password_confirmation"]').fill('e2e-enroll-password');
}

/** The enroll page itself, filled in as a stranger. With a script, Enroll opens the pop-up instead. */
async function fillEnrollAsGuest(page) {
    await page.goto(ENROLL);
    await fillSignUp(page.locator('main'));
}

test.describe('Enrolling (spec)', () => {
    test('ENROLL-01 ENROLL-12 COURSE-13 one press from Enroll to my course', async ({ page }) => {
        await page.goto(COURSE + '/');
        await page.locator('main a[data-enroll-open]').first().click();
        const dialog = page.locator(ENROLL_DIALOG);
        await expect(dialog).toBeVisible();
        await fillSignUp(dialog);
        await dialog.locator('button[type="submit"]').click();
        await expect(page).toHaveURL(MY_COURSE);
        await expect(page.locator('h1')).toBeVisible();

        await page.goto(COURSE + '/');
        await expect(page.locator('main a[href$="/enroll"]')).toHaveCount(0);
        await expect(page.locator('main a[href$="/my-course"]').first()).toBeVisible();

        await page.goto(ENROLL);
        await expect(page).toHaveURL(MY_COURSE);
    });

    test('ENROLL-35 the enroll page holds only sign in and sign up', async ({ page }) => {
        await page.goto(ENROLL);
        await expect(page.locator('main a[href*="/sign-in/google"]')).toBeVisible();
        await expect(page.locator('main input[name="name"]')).toBeVisible();
        await expect(page.locator('main a[data-signin-open]')).toBeVisible();
        for (const gone of ['life_stage', 'pledge', 'goal', 'account_mode']) {
            await expect(page.locator(`[name="${gone}"]`)).toHaveCount(0);
        }
    });

    test('ENROLL-35 Sign in on the enroll page opens the pop-up, and signing in leads to my course', async ({ page }) => {
        await page.goto(ENROLL);
        await page.locator('main a[data-signin-open]').click();
        const dialog = page.locator(DIALOG);
        await expect(dialog).toBeVisible();
        await expect(page).toHaveURL(ENROLL);

        await dialog.locator('input[name="email"]').fill(FIXTURE.email);
        await dialog.locator('input[name="password"]').fill(FIXTURE.password);
        await dialog.locator('button[type="submit"]').click();
        await expect(page).toHaveURL(MY_COURSE);
    });

    test('ENROLL-20 a form the server refuses keeps what I typed, shows why and focuses the first problem', async ({ page }) => {
        // An email that already has an account: complete in the browser, refused by the
        // server. Gaps the browser can see are caught before sending (ENROLL-52).
        await page.goto(ENROLL);
        await fillSignUp(page.locator('main'), FIXTURE.email);
        await page.locator(ENROLL_BUTTON).click();

        await expect(page).toHaveURL(ENROLL);
        await expect(page.locator('main [role="alert"]:visible').first()).toBeVisible();
        await expect(page.locator('main input[name="email"]')).toBeFocused();
        await expect(page.locator('main input[name="email"]')).toBeInViewport();
        await expect(page.locator('main input[name="name"]')).toHaveValue('E2E Enrolling Student');
        await expect(page.locator('main input[name="password"]')).toHaveValue('');
    });

    test('ENROLL-16 the enroll page shows Sign in on top, then a usable Google choice', async ({ page }) => {
        await page.goto(ENROLL);
        const google = page.locator('main a[href*="/sign-in/google"]');
        await expect(google).toBeVisible();
        const signInTop = (await page.locator('main a[data-signin-open]').boundingBox()).y;
        const googleTop = (await google.boundingBox()).y;
        const nameTop = (await page.locator('main input[name="name"]').boundingBox()).y;
        expect(signInTop).toBeLessThan(googleTop);
        expect(googleTop).toBeLessThan(nameTop);
    });

    test('ENROLL-47 on the enroll page, "Enroll for free" in the sign-in pop-up closes it and puts the cursor in the name box', async ({ page }) => {
        await page.goto(ENROLL);
        await expect(page.locator(ENROLL_DIALOG)).toHaveCount(0);
        await page.locator('main a[data-signin-open]').click();
        await expect(page.locator(DIALOG)).toBeVisible();
        await page.locator(DIALOG + ' a[data-enroll-open]').click();
        await expect(page.locator(DIALOG)).toBeHidden();
        await expect(page).toHaveURL(ENROLL);
        await expect(page.locator('main input[name="name"]')).toBeFocused();
    });
});

test.describe('The Enroll pop-up (spec)', () => {
    const opener = (page) => page.locator('main a[data-enroll-open]').first();
    const where = (page) => page.evaluate(() => {
        const active = document.activeElement;
        if (active.closest('dialog')) return 'dialog';
        return active === document.body ? 'browser' : 'page behind';
    });

    test('ENROLL-40 every Enroll button on the landing page opens the Enroll pop-up', async ({ page }) => {
        await page.goto(COURSE + '/');
        await opener(page).click();
        const dialog = page.locator(ENROLL_DIALOG);
        await expect(dialog).toBeVisible();
        await expect(page).toHaveURL(COURSE + '/');

        await dialog.locator('[data-dialog-close]').click();
        await expect(dialog).toBeHidden();
        await page.locator('[data-closing] a[data-enroll-open]').click();
        await expect(dialog).toBeVisible();
        await expect(page).toHaveURL(COURSE + '/');
    });

    test('ENROLL-42 switching between Enroll and sign in, with the keyboard', async ({ page }) => {
        await page.goto(COURSE + '/');
        await opener(page).focus();
        await page.keyboard.press('Enter');

        const enroll = page.getByRole('dialog');
        await expect(enroll).toHaveCount(1);
        await expect(page.locator(ENROLL_DIALOG)).toBeVisible();
        await expect(enroll).toHaveAccessibleName(/\S/);
        await expect(page.locator(ENROLL_DIALOG + ' input[name="name"]')).toBeFocused();

        // Tab never reaches the page behind.
        for (const key of ['Tab', 'Shift+Tab']) {
            for (let i = 0; i < 24; i++) {
                await page.keyboard.press(key);
                expect(await where(page), `${key} press ${i + 1}`).not.toBe('page behind');
            }
        }

        const enrollName = await page.locator(ENROLL_DIALOG).evaluate((d) => document.getElementById(d.getAttribute('aria-labelledby')).textContent.trim());
        await page.locator(ENROLL_DIALOG + ' a[data-signin-open]').click();
        await expect(page.locator(ENROLL_DIALOG)).toBeHidden();
        await expect(page.locator(DIALOG)).toBeVisible();
        await expect(page.getByRole('dialog')).toHaveCount(1);
        const signInName = await page.locator(DIALOG).evaluate((d) => document.getElementById(d.getAttribute('aria-labelledby')).textContent.trim());
        expect(signInName).not.toBe(enrollName);
        await expect(page.locator(DIALOG + ' input[name="email"]')).toBeFocused();
        await expect(page).toHaveURL(COURSE + '/');

        await page.locator(DIALOG + ' a[data-enroll-open]').click();
        await expect(page.locator(DIALOG)).toBeHidden();
        await expect(page.locator(ENROLL_DIALOG)).toBeVisible();
        await expect(page.locator(ENROLL_DIALOG + ' input[name="name"]')).toBeFocused();

        await page.keyboard.press('Escape');
        await expect(page.locator(ENROLL_DIALOG)).toBeHidden();
        await expect(opener(page)).toBeFocused();
    });

    test('ENROLL-43 signing in by way of Enroll leads to my course', async ({ page }) => {
        await page.goto(COURSE + '/');
        await opener(page).click();
        await page.locator(ENROLL_DIALOG + ' a[data-signin-open]').click();
        const dialog = page.locator(DIALOG);
        await dialog.locator('input[name="email"]').fill(FIXTURE.email);
        await dialog.locator('input[name="password"]').fill(FIXTURE.password);
        await dialog.locator('button[type="submit"]').click();
        await expect(page).toHaveURL(MY_COURSE);
    });

    test('ENROLL-43 a wrong password after switching from Enroll stays on the page, in the sign-in pop-up', async ({ page }) => {
        // A case found in review: signing in by way of Enroll leads to My course, but a
        // refusal must come back to the page the pop-up is on.
        await page.goto(COURSE + '/privacy');
        await page.locator('nav a[data-signin-open]').click();
        await page.locator(DIALOG + ' a[data-enroll-open]').click();
        await page.locator(ENROLL_DIALOG + ' a[data-signin-open]').click();
        const dialog = page.locator(DIALOG);
        await dialog.locator('input[name="email"]').fill(FIXTURE.email);
        await dialog.locator('input[name="password"]').fill('not-the-password');
        await dialog.locator('button[type="submit"]').click();

        await expect(page).toHaveURL(COURSE + '/privacy');
        await expect(dialog).toBeVisible();
        await expect(dialog.locator('[role="alert"]')).toBeVisible();
    });

    test('ENROLL-44 a refused sign-up keeps me in the pop-up, and closing it returns to Enroll', async ({ page }) => {
        await page.goto(COURSE + '/');
        await opener(page).click();
        const dialog = page.locator(ENROLL_DIALOG);
        // A sign-up the server refuses: the boxes are complete, but the email has an account.
        await fillSignUp(dialog, FIXTURE.email);
        await dialog.locator('button[type="submit"]').click();

        await expect(page).toHaveURL(COURSE + '/');
        await expect(dialog).toBeVisible();
        await expect(dialog.locator('[role="alert"]:visible')).toBeVisible();
        await expect(dialog.locator('input[name="email"]')).toBeFocused();
        await expect(dialog.locator('input[name="name"]')).toHaveValue('E2E Enrolling Student');
        await expect(dialog.locator('input[name="password"]')).toHaveValue('');

        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(opener(page)).toBeFocused();
    });

    test('ENROLL-44 on a page with no Enroll button, closing after a refusal returns to Sign in', async ({ page }) => {
        await page.goto(COURSE + '/privacy');
        await page.locator('nav a[data-signin-open]').click();
        await page.locator(DIALOG + ' a[data-enroll-open]').click();
        const dialog = page.locator(ENROLL_DIALOG);
        await expect(dialog).toBeVisible();
        // A sign-up the server refuses, so the page reloads with the pop-up open again.
        await fillSignUp(dialog, FIXTURE.email);
        await dialog.locator('button[type="submit"]').click();

        await expect(page).toHaveURL(COURSE + '/privacy');
        await expect(dialog).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(page.locator('nav a[data-signin-open]')).toBeFocused();
    });

    test('ENROLL-49 an email with an account: told to sign in, and Sign in carries the email over', async ({ page }) => {
        await page.goto(COURSE + '/');
        await opener(page).click();
        const dialog = page.locator(ENROLL_DIALOG);
        await fillSignUp(dialog, FIXTURE.email);
        await dialog.locator('button[type="submit"]').click();

        await expect(page).toHaveURL(COURSE + '/');
        await expect(dialog).toBeVisible();
        await expect(dialog.locator('[role="alert"]:visible')).toBeVisible();

        await dialog.locator('a[data-signin-open]').click();
        await expect(page.locator(DIALOG)).toBeVisible();
        await expect(page.locator(DIALOG + ' input[name="email"]')).toHaveValue(FIXTURE.email);
    });
});

test.describe('The Enroll pop-up on a laptop (spec)', () => {
    const top = async (locator) => Math.round((await locator.boundingBox()).y);

    for (const width of [1366, 1280]) {
        test(`ENROLL-50 the whole pop-up fits a ${width} by 650 window, two boxes to a row`, async ({ page }) => {
            await page.setViewportSize({ width, height: 650 });
            await page.goto(COURSE + '/');
            await page.locator('main a[data-enroll-open]').first().click();
            const dialog = page.locator(ENROLL_DIALOG);
            await expect(dialog).toBeVisible();

            const scrolls = await dialog.evaluate((d) => d.scrollHeight > d.clientHeight);
            expect(scrolls, 'the pop-up scrolls inside itself').toBe(false);
            for (const part of ['[data-dialog-close]', 'a[data-signin-open]', 'button[type="submit"]', 'a[href$="/privacy"]']) {
                await expect(dialog.locator(part)).toBeInViewport({ ratio: 1 });
            }
            expect(await top(dialog.locator('input[name="email"]'))).toBe(await top(dialog.locator('input[name="name"]')));
            expect(await top(dialog.locator('input[name="password_confirmation"]'))).toBe(await top(dialog.locator('input[name="password"]')));
        });
    }

    test('ENROLL-51 the Show switch shows the password and its confirmation, and hides them again', async ({ page }) => {
        for (const where of ['pop-up', 'page']) {
            let scope;
            if (where === 'pop-up') {
                await page.goto(COURSE + '/');
                await page.locator('main a[data-enroll-open]').first().click();
                scope = page.locator(ENROLL_DIALOG);
            } else {
                await page.goto(ENROLL);
                scope = page.locator('main');
            }
            const toggle = scope.locator('button[data-password-toggle]');
            const password = scope.locator('input[name="password"]');
            const confirm = scope.locator('input[name="password_confirmation"]');
            await password.fill('e2e-enroll-password');
            await confirm.fill('e2e-enroll-password');

            await expect(toggle).toBeVisible();
            const showText = (await toggle.textContent()).trim();
            await expect(toggle).toHaveAttribute('aria-pressed', 'false');

            await toggle.click();
            await expect(password).toHaveAttribute('type', 'text');
            await expect(confirm).toHaveAttribute('type', 'text');
            await expect(toggle).toHaveAttribute('aria-pressed', 'true');
            expect((await toggle.textContent()).trim(), `${where}: the switch still reads the same`).not.toBe(showText);

            await toggle.click();
            await expect(password).toHaveAttribute('type', 'password');
            await expect(confirm).toHaveAttribute('type', 'password');
            await expect(toggle).toHaveAttribute('aria-pressed', 'false');
            expect((await toggle.textContent()).trim()).toBe(showText);
        }
    });
});

test.describe('The Enroll button (spec)', () => {
    const opacityOf = (locator) => locator.evaluate((el) => Number(getComputedStyle(el).opacity));
    const posts = (page) => {
        const sent = [];
        page.on('request', (request) => { if (request.method() === 'POST') sent.push(request.url()); });
        return sent;
    };

    test('ENROLL-52 dimmed until the form is complete; pressed early it shows the first problem', async ({ page }) => {
        await page.goto(COURSE + '/');
        await page.locator('main a[data-enroll-open]').first().click();
        const dialog = page.locator(ENROLL_DIALOG);
        const submit = dialog.locator('button[type="submit"]');
        expect(await opacityOf(submit)).toBeLessThan(1);

        await fillSignUp(dialog, 'dani@gmail');
        expect(await opacityOf(submit), 'an email with no dot still counts as complete').toBeLessThan(1);

        const sent = posts(page);
        await submit.click();
        await expect(dialog.locator('input[name="email"]')).toBeFocused();
        await expect(dialog.locator('[data-client-error="email"]')).toBeVisible();
        await expect(page).toHaveURL(COURSE + '/');
        expect(sent, 'the form was sent').toEqual([]);

        await dialog.locator('input[name="email"]').fill(newEmail());
        await expect(dialog.locator('[data-client-error="email"]')).toBeHidden();
        // Off the button: hovering it has its own look (the shared button's hover).
        await page.mouse.move(0, 0);
        await expect.poll(() => opacityOf(submit)).toBe(1);

        await submit.click();
        await expect(page).toHaveURL(MY_COURSE);
    });

    test('ENROLL-52 each problem takes the cursor to its box, with its message', async ({ page }) => {
        await page.goto(ENROLL);
        const main = page.locator('main');
        const submit = main.locator('button[type="submit"]');
        const sent = posts(page);

        await submit.click();
        await expect(main.locator('input[name="name"]')).toBeFocused();
        await expect(main.locator('[data-client-error="name"]')).toBeVisible();

        await fillSignUp(main);
        await main.locator('input[name="password"]').fill('short');
        await main.locator('input[name="password_confirmation"]').fill('short');
        await submit.click();
        await expect(main.locator('input[name="password"]')).toBeFocused();
        await expect(main.locator('[data-client-error="password"]')).toBeVisible();

        await main.locator('input[name="password"]').fill('e2e-enroll-password');
        await main.locator('input[name="password_confirmation"]').fill('e2e-enroll-passwordX');
        await submit.click();
        await expect(main.locator('input[name="password"]')).toBeFocused();
        await expect(main.locator('[data-client-error="confirm"]')).toBeVisible();
        await expect(main.locator('[data-client-error="password"]')).toBeHidden();

        expect(sent, 'the form was sent').toEqual([]);
        await expect(page).toHaveURL(ENROLL);
    });
});

test.describe('Enrolling without a script (spec)', () => {
    test.use({ javaScriptEnabled: false });

    test('ENROLL-52 without a script the Enroll button looks as before', async ({ page }) => {
        await page.goto(ENROLL);
        const opacity = await page.locator('main button[type="submit"]').evaluate((el) => Number(getComputedStyle(el).opacity));
        expect(opacity).toBe(1);
    });

    test('ENROLL-51 without a script there is no Show switch', async ({ page }) => {
        await page.goto(ENROLL);
        await expect(page.locator('main input[name="password"]')).toBeVisible();
        await expect(page.locator('main button[data-password-toggle]')).toBeHidden();
    });

    test('ENROLL-46 Enroll reaches the enroll page, and signing up there leads to my course', async ({ page }) => {
        await page.goto(COURSE + '/');
        await page.locator('main a[href$="/enroll"]').first().click();
        await expect(page).toHaveURL(ENROLL);
        await fillSignUp(page.locator('main'));
        await page.locator(ENROLL_BUTTON).click();
        await expect(page).toHaveURL(MY_COURSE);
    });

    test('PRIVACY-07 the data line is visible under the form, and leads to the policy', async ({ page }) => {
        await page.goto(ENROLL);
        const link = page.locator('main a[href$="/privacy"]');
        await expect(link).toBeVisible();
        await link.click();
        await expect(page).toHaveURL(COURSE + '/privacy');
    });

    test('PRIVACY-08 the notice link on the tool register page reaches the course policy', async ({ page }) => {
        await page.goto('/register');
        await page.locator('a[href$="/privacy"]').click();
        await expect(page).toHaveURL(COURSE + '/privacy');
    });

    test('PRIVACY-06 CONTACT-03 ACCESS-02 the footer links reach their pages', async ({ page }) => {
        for (const end of ['/privacy', '/contact', '/accessibility']) {
            await page.goto(COURSE + '/');
            await page.locator(`footer a[href$="${end}"]`).click();
            await expect(page).toHaveURL(COURSE + end);
            await expect(page.locator('h1')).toBeVisible();
        }
    });
});

test.describe('Enrolling on a phone (spec)', () => {
    test.use({ viewport: { width: 390, height: 844 } });

    const expectNoSidewaysScroll = async (page) => {
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(0);
    };

    test('ENROLL-18 the enroll page and my course page fit a phone', async ({ page }) => {
        await fillEnrollAsGuest(page);
        await expectNoSidewaysScroll(page);

        const submit = page.locator(ENROLL_BUTTON);
        await submit.scrollIntoViewIfNeeded();
        await expect(submit).toBeInViewport();
        await submit.click();

        await expect(page).toHaveURL(MY_COURSE);
        await expectNoSidewaysScroll(page);
    });

    test('ENROLL-31 Sign in, the Google button and the first sign-up box show without scrolling', async ({ page }) => {
        await page.goto(ENROLL);
        await expect(page.locator('main a[data-signin-open]')).toBeInViewport({ ratio: 1 });
        await expect(page.locator('main a[href*="/sign-in/google"]')).toBeInViewport({ ratio: 1 });
        await expect(page.locator('main input[name="name"]')).toBeInViewport({ ratio: 1 });
    });

    test('ENROLL-48 the Enroll pop-up fits a phone and scrolls inside itself', async ({ page }) => {
        await page.goto(COURSE + '/');
        await page.locator('main a[data-enroll-open]').first().click();
        const dialog = page.locator(ENROLL_DIALOG);
        await expect(dialog).toBeVisible();

        const box = await dialog.boundingBox();
        expect(box.x).toBeGreaterThanOrEqual(0);
        expect(box.x + box.width).toBeLessThanOrEqual(390);
        await expectNoSidewaysScroll(page);
        for (const part of ['[data-dialog-close]', 'a[data-signin-open]', 'a[href*="/sign-in/google"]']) {
            await expect(dialog.locator(part)).toBeInViewport();
        }

        // On a phone the boxes stay one to a row (ENROLL-50).
        const y = async (name) => (await dialog.locator(`input[name="${name}"]`).boundingBox()).y;
        expect(await y('email')).toBeGreaterThan(await y('name'));
        expect(await y('password_confirmation')).toBeGreaterThan(await y('password'));

        // A screen too short for the whole pop-up, as with the keyboard up.
        await page.setViewportSize({ width: 390, height: 360 });
        const close = dialog.locator('[data-dialog-close]');
        const scrolls = await dialog.evaluate((d) => d.scrollHeight > d.clientHeight && ['auto', 'scroll'].includes(getComputedStyle(d).overflowY));
        expect(scrolls).toBe(true);
        await dialog.evaluate((d) => { d.scrollTop = d.scrollHeight; });
        await expect(dialog.locator('button[type="submit"]')).toBeInViewport();
        await expect(close).toBeInViewport();
    });

    test('ACCESS-04 the privacy, contact and accessibility pages fit a phone', async ({ page }) => {
        for (const path of ['/privacy', '/contact', '/accessibility']) {
            const response = await page.goto(COURSE + path);
            expect(response.status()).toBe(200);
            await expect(page.locator('h1')).toBeVisible();
            await expectNoSidewaysScroll(page);
        }
    });

    const menuButton = (page) => page.locator('nav button[aria-controls="course-menu"]');
    // The menu holds About the method and Use the tool. Contact, Privacy and
    // Accessibility moved to the footer (COURSE-16).
    const menuLinks = ['#about-the-method', '/gemara_cases/create'];
    const menuLink = (page, end) => page.locator(`#course-menu a[href$="${end}"]`);

    test('COURSE-10 every menu link can be reached on a phone, with the menu open', async ({ page }) => {
        await page.goto(COURSE + '/');
        await menuButton(page).click();
        const links = page.locator('nav a');
        const count = await links.count();
        // The logo, Sign in, and the two menu links.
        expect(count).toBeGreaterThanOrEqual(4);
        for (let i = 0; i < count; i++) {
            await expect(links.nth(i)).toBeInViewport();
        }
        for (const end of menuLinks) {
            await expect(menuLink(page, end)).toBeInViewport();
        }
        await expectNoSidewaysScroll(page);
    });

    test('COURSE-15 closed, only Sign in and the menu icon show next to the logo', async ({ page }) => {
        for (const path of ['/', '/privacy']) {
            await page.goto(COURSE + path);
            await expect(page.locator('nav a[href*="/sign-in"]')).toBeVisible();
            await expect(menuButton(page)).toBeVisible();
            await expect(menuButton(page)).toHaveAttribute('aria-expanded', 'false');
            for (const end of menuLinks) {
                await expect(menuLink(page, end)).toBeHidden();
            }
        }
    });

    test('COURSE-15 opening shows the links, and each way of closing works', async ({ page }) => {
        await page.goto(COURSE + '/');
        const open = async () => {
            await menuButton(page).click();
            await expect(menuButton(page)).toHaveAttribute('aria-expanded', 'true');
            for (const end of menuLinks) {
                await expect(menuLink(page, end)).toBeVisible();
            }
        };
        const expectClosed = async () => {
            await expect(menuButton(page)).toHaveAttribute('aria-expanded', 'false');
            await expect(menuLink(page, '/gemara_cases/create')).toBeHidden();
        };

        await open();
        await menuButton(page).click();
        await expectClosed();

        await open();
        await page.keyboard.press('Escape');
        await expectClosed();
        await expect(menuButton(page)).toBeFocused();

        await open();
        // Bottom left of the screen: the open menu covers the heading on a phone.
        await page.mouse.click(5, 700);
        await expectClosed();

        await open();
        await menuLink(page, '#about-the-method').click();
        await expectClosed();
    });

    test('COURSE-15 the menu works with the keyboard', async ({ page }) => {
        await page.goto(COURSE + '/');
        await menuButton(page).focus();
        await page.keyboard.press('Enter');
        await expect(menuLink(page, '#about-the-method')).toBeVisible();
        await page.keyboard.press('Tab');
        await expect(menuLink(page, '#about-the-method')).toBeFocused();
    });

    test('COURSE-15 signed in, My course is next to the logo, and Sign out and my name are in the menu', async ({ page }) => {
        await page.goto(COURSE + '/sign-in');
        await page.fill('main input[type="email"]', FIXTURE.email);
        await page.fill('main input[type="password"]', FIXTURE.password);
        await page.locator('main button[type="submit"]').click();
        await expect(page).toHaveURL(COURSE + '/');

        const name = page.locator('nav').getByText('E2E Fixture User');
        const out = page.locator('nav form[action$="/logout"] button');
        const mine = page.locator('nav a[data-my-course-phone]');
        await expect(mine).toBeInViewport({ ratio: 1 });
        await expect(mine).toHaveText('My course');
        await expect(out).toBeHidden();
        await expect(name).toBeHidden();
        await expectNoSidewaysScroll(page);

        await menuButton(page).click();
        await expect(name).toBeVisible();
        await expect(out).toBeVisible();
        await expect(out).toHaveText('Sign out');

        await mine.click();
        await expect(page).toHaveURL(COURSE + '/my-course');
    });
});

test.describe('Top bar on a computer (spec)', () => {
    test('COURSE-15 no menu icon, and all the links show', async ({ page }) => {
        await page.goto(COURSE + '/');
        await expect(page.locator('nav button[aria-controls="course-menu"]')).toBeHidden();
        for (const end of ['#about-the-method', '/gemara_cases/create', '/sign-in']) {
            // The Sign in link carries the page it is on, so its address only starts with /sign-in.
            await expect(page.locator(`nav a[href*="${end}"]`)).toBeVisible();
        }
    });
});

test.describe('What the accessibility statement claims (spec)', () => {
    /** WCAG contrast ratio between an element's text and the background behind it. */
    const contrastOf = (locator) => locator.evaluate((element) => {
        const parse = (color) => color.match(/[\d.]+/g).map(Number);
        const backgroundOf = (el) => {
            for (let node = el; node; node = node.parentElement) {
                const [r, g, b, a = 1] = parse(getComputedStyle(node).backgroundColor);
                if (a > 0) return [r, g, b];
            }
            return [255, 255, 255];
        };
        const luminance = ([r, g, b]) => {
            const channel = (c) => {
                const v = c / 255;
                return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
            };
            return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
        };
        const text = luminance(parse(getComputedStyle(element).color));
        const background = luminance(backgroundOf(element));
        return (Math.max(text, background) + 0.05) / (Math.min(text, background) + 0.05);
    });

    // The statement speaks for the course pages, so check every one a guest can open.
    const PAGES = ['/', '/enroll', '/sign-in', '/privacy', '/contact', '/accessibility'];

    test('ACCESS-03 one main heading, headings in order, images described', async ({ page }) => {
        for (const path of PAGES) {
            await page.goto(COURSE + path);
            await expect(page.locator('h1')).toHaveCount(1);

            const levels = await page.locator('h1, h2, h3, h4, h5, h6')
                .evaluateAll((headings) => headings.map((h) => Number(h.tagName[1])));
            levels.forEach((level, i) => {
                if (i > 0) expect(level - levels[i - 1]).toBeLessThanOrEqual(1);
            });

            const missingAlt = await page.locator('img').evaluateAll((images) => images.filter((i) => !i.alt).length);
            expect(missingAlt).toBe(0);
        }
    });

    test('ACCESS-03 every link, button, question and form box can be reached with the keyboard', async ({ page }) => {
        for (const path of PAGES) {
            await page.goto(COURSE + path);
            // The menu icon is hidden at this width, so it is not expected to take focus.
            // The slideshow is another document: what is inside it is not this page's claim.
            // Form boxes count too: they take a Tab stop, and the statement promises them as well.
            const controls = page.locator('a[href]:visible, button:visible, summary:visible, input:visible, textarea:visible, select:visible');
            const total = await controls.count();
            expect(total).toBeGreaterThan(0);

            const unreachable = await controls.evaluateAll((elements) => elements.filter((el) => el.tabIndex < 0).length);
            expect(unreachable).toBe(0);

            // Tab lands on one radio button of a group and the arrow keys move within it,
            // so a group of radio buttons is one stop.
            const stops = await controls.evaluateAll((elements) => {
                const groups = new Set();
                return elements.filter((el) => {
                    if (el.type !== 'radio') return true;
                    if (groups.has(el.name)) return false;
                    groups.add(el.name);
                    return true;
                }).length;
            });

            await page.evaluate(() => {
                window.__reached = new Set();
                document.addEventListener('focusin', (event) => {
                    if (event.target.matches('a[href], button, summary, input, textarea, select')) window.__reached.add(event.target);
                });
                // Tabbing into the slideshow would leave this document and never come back.
                document.querySelectorAll('iframe').forEach((frame) => frame.setAttribute('tabindex', '-1'));
            });
            for (let i = 0; i < stops + 2; i++) {
                await page.keyboard.press('Tab');
            }
            expect(await page.evaluate(() => window.__reached.size)).toBe(stops);
        }
    });

    test('ACCESS-03 text meets 4.5 to 1 contrast on the page, on every box and panel, and in the footer', async ({ page }) => {
        await page.goto(COURSE + '/');
        const samples = {
            'main heading': page.locator('h1'),
            'marked words in the heading': page.locator('h1 [data-mark]'),
            'supporting line': page.locator('main p').first(),
            'Enroll button': page.locator('main a[href$="/enroll"]').first(),
            'example link': page.locator('main a[href*="/gemara_cases"]').first(),
            'menu tool link': page.locator('nav a[href$="/gemara_cases/create"]'),
            'Sign in': page.locator('nav a[href*="/sign-in"]'),
            'About the method text': page.locator('#about-the-method p'),
            'first question': page.locator('main summary').first(),
            'first answer': page.locator('main [data-answer]').first(),
            'closing line': page.locator('[data-closing] h2'),
            'marked words in the closing line': page.locator('[data-closing] [data-mark]'),
            'closing Enroll button': page.locator('[data-closing] a[href$="/enroll"]'),
            'footer name': page.locator('footer [data-footer-name]'),
            'footer link': page.locator('footer a[href$="/privacy"]'),
        };
        for (const [what, sample] of Object.entries(samples)) {
            expect(await contrastOf(sample), what).toBeGreaterThanOrEqual(4.5);
        }

        const boxes = page.locator('[data-box]');
        for (let i = 0; i < 3; i++) {
            expect(await contrastOf(boxes.nth(i).locator('[data-number]')), `number in box ${i + 1}`).toBeGreaterThanOrEqual(4.5);
            const lines = boxes.nth(i).locator('p');
            for (let j = 0; j < await lines.count(); j++) {
                expect(await contrastOf(lines.nth(j)), `text in box ${i + 1}`).toBeGreaterThanOrEqual(4.5);
            }
        }

        // The other pages: body text, links inside it, and the footer.
        for (const path of ['/privacy', '/contact', '/accessibility']) {
            await page.goto(COURSE + path);
            for (const sample of [page.locator('h1'), page.locator('main p').first(), page.locator('main a').first(), page.locator('footer a').first()]) {
                // The contact page has no link in its body when no address is configured (CONTACT-02).
                if (await sample.count() === 0) continue;
                expect(await contrastOf(sample), path).toBeGreaterThanOrEqual(4.5);
            }
        }
    });
});
