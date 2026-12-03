import { test, expect } from '@playwright/test';
import { FIXTURE } from './support/helpers.js';

/**
 * docs/spec/enrollment.md and docs/spec/site-pages.md
 *
 * PHPUnit covers the rules. This file covers what only a browser can show: the
 * real journey, what a person can reach, and layout. Accounts registered here use
 * the e2e-enroll- address prefix, which `e2e:fixtures clean` removes. The fixture
 * user is never enrolled, so other tests can rely on that. Google is not used:
 * it can only be proven on the live course address.
 */
const COURSE = 'http://course.localhost:8000';
const INTAKE = COURSE + '/enroll/about-you';
const MY_COURSE = COURSE + '/my-course';

async function signInAsFixture(page) {
    await page.goto(COURSE + '/sign-in');
    await page.waitForLoadState('networkidle');
    await page.fill('input[type="email"]', FIXTURE.email);
    await page.fill('input[type="password"]', FIXTURE.password);
    await page.locator('button[type="submit"]').first().click();
    await expect(page).toHaveURL(COURSE + '/');
}

async function registerThroughEnroll(page) {
    await page.goto(COURSE + '/');
    await page.locator('main a[href$="/enroll"]').first().click();
    await expect(page).toHaveURL(COURSE + '/register');
    await page.waitForLoadState('networkidle');

    await page.fill('#name', 'E2E Enrolling Student');
    await page.fill('#email', `e2e-enroll-${Date.now()}-${Math.random().toString(36).slice(2)}@example.test`);
    await page.fill('#password', 'e2e-enroll-password');
    await page.fill('#password_confirmation', 'e2e-enroll-password');
    await page.locator('button[type="submit"]').first().click();
}

test.describe('Enrolling (spec)', () => {
    test('ENROLL-01 ENROLL-03 ENROLL-12 COURSE-13 the whole journey from Enroll to my course', async ({ page }) => {
        await registerThroughEnroll(page);
        await expect(page).toHaveURL(INTAKE);

        await page.locator('textarea[name="goal"]').fill('To read a sugya with confidence');
        await page.locator('input[name="pledge"]').check();
        await page.locator('main button[type="submit"]').click();
        await expect(page).toHaveURL(MY_COURSE);
        await expect(page.locator('h1')).toBeVisible();

        await page.goto(COURSE + '/');
        await expect(page.locator('main a[href$="/enroll"]')).toHaveCount(0);
        await expect(page.locator('main a[href$="/my-course"]').first()).toBeVisible();

        await page.goto(COURSE + '/enroll');
        await expect(page).toHaveURL(MY_COURSE);
    });

    test('ENROLL-02 signed in and not enrolled goes straight to the intake', async ({ page }) => {
        await signInAsFixture(page);
        await page.locator('main a[href$="/enroll"]').first().click();
        await expect(page).toHaveURL(INTAKE);
    });

    test('ENROLL-06 a refused form keeps my answers and shows why', async ({ page }) => {
        await signInAsFixture(page);
        await page.goto(INTAKE);
        await page.locator('input[name="life_stage"]').fill('Gap year');
        // The browser's own required check would stop this before the server sees it.
        await page.locator('main form').evaluate((form) => { form.noValidate = true; });
        await page.locator('main button[type="submit"]').click();

        await expect(page).toHaveURL(INTAKE);
        await expect(page.locator('[role="alert"]').first()).toBeVisible();
        await expect(page.locator('input[name="life_stage"]')).toHaveValue('Gap year');
    });

    test('ENROLL-16 the register page shows a usable Google choice', async ({ page }) => {
        await page.goto(COURSE + '/register');
        await expect(page.locator('a[href$="/auth/google"]')).toBeVisible();
    });

    test('PRIVACY-07 the notice is visible beside the form', async ({ page }) => {
        await signInAsFixture(page);
        await page.goto(INTAKE);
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
});

test.describe('Enrolling on a phone (spec)', () => {
    test.use({ viewport: { width: 390, height: 844 } });

    const expectNoSidewaysScroll = async (page) => {
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(0);
    };

    test('ENROLL-18 the intake and my course page fit a phone', async ({ page }) => {
        await registerThroughEnroll(page);
        await expect(page).toHaveURL(INTAKE);
        await expectNoSidewaysScroll(page);

        await page.locator('textarea[name="goal"]').fill('A goal');
        await page.locator('input[name="pledge"]').check();
        const submit = page.locator('main button[type="submit"]');
        await submit.scrollIntoViewIfNeeded();
        await expect(submit).toBeInViewport();
        await submit.click();

        await expect(page).toHaveURL(MY_COURSE);
        await expectNoSidewaysScroll(page);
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
    const menuLinks = ['#about-the-method', '/contact', '/privacy', '/accessibility'];
    const menuLink = (page, end) => page.locator(`nav a[href$="${end}"]`);

    test('COURSE-10 every top bar link can be reached on a phone, with the menu open', async ({ page }) => {
        await page.goto(COURSE + '/');
        await menuButton(page).click();
        const links = page.locator('nav a');
        const count = await links.count();
        expect(count).toBeGreaterThanOrEqual(5);
        for (let i = 0; i < count; i++) {
            await expect(links.nth(i)).toBeInViewport();
        }
        await expectNoSidewaysScroll(page);
    });

    test('COURSE-15 closed, only Sign in and the menu icon show next to the logo', async ({ page }) => {
        for (const path of ['/', '/privacy']) {
            await page.goto(COURSE + path);
            await expect(page.locator('nav a[href$="/sign-in"]')).toBeVisible();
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
            await expect(menuLink(page, '/privacy')).toBeHidden();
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

    test('COURSE-15 signed in, Sign out stays out and my name is in the menu', async ({ page }) => {
        await page.goto(COURSE + '/sign-in');
        await page.waitForLoadState('networkidle');
        await page.fill('input[type="email"]', FIXTURE.email);
        await page.fill('input[type="password"]', FIXTURE.password);
        await page.locator('button[type="submit"]').first().click();
        await expect(page).toHaveURL(COURSE + '/');

        const name = page.locator('nav').getByText('E2E Fixture User');
        await expect(page.locator('nav form[action$="/logout"] button')).toBeVisible();
        await expect(name).toBeHidden();

        await menuButton(page).click();
        await expect(name).toBeVisible();
    });
});

test.describe('Top bar on a computer (spec)', () => {
    test('COURSE-15 no menu icon, and all the links show', async ({ page }) => {
        await page.goto(COURSE + '/');
        await expect(page.locator('nav button[aria-controls="course-menu"]')).toBeHidden();
        for (const end of ['#about-the-method', '/contact', '/privacy', '/accessibility', '/sign-in']) {
            await expect(page.locator(`nav a[href$="${end}"]`)).toBeVisible();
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
    const PAGES = ['/', '/privacy', '/contact', '/accessibility'];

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

    test('ACCESS-03 every link and button can be reached with the keyboard', async ({ page }) => {
        for (const path of PAGES) {
            await page.goto(COURSE + path);
            // The menu icon is hidden at this width, so it is not expected to take focus.
            const links = page.locator('a[href]:visible, button:visible');
            const total = await links.count();
            expect(total).toBeGreaterThan(0);

            const focusedCount = await page.evaluate(() => { window.__reached = new Set(); return 0; });
            expect(focusedCount).toBe(0);
            await page.evaluate(() => {
                document.addEventListener('focusin', (event) => window.__reached.add(event.target));
            });
            for (let i = 0; i < total + 2; i++) {
                await page.keyboard.press('Tab');
            }
            expect(await page.evaluate(() => window.__reached.size)).toBe(total);
        }
    });

    test('ACCESS-03 main text and buttons meet 4.5 to 1 contrast', async ({ page }) => {
        await page.goto(COURSE + '/');
        const samples = [
            page.locator('h1'),
            page.locator('main p').first(),
            page.locator('main a[href$="/enroll"]').first(),
            page.locator('main a[href$="/gemara_cases/create"]').first(),
            page.locator('nav a[href$="/privacy"]'),
        ];
        for (const sample of samples) {
            expect(await contrastOf(sample)).toBeGreaterThanOrEqual(4.5);
        }
    });

    test('COURSE-14 the page uses the site colors and the course logo', async ({ page }) => {
        await page.goto(COURSE + '/');
        await expect(page.locator('nav img[src*="course-logo"]')).toBeVisible();
        const logoLoaded = await page.locator('nav img').evaluate((img) => img.naturalWidth > 0);
        expect(logoLoaded).toBe(true);

        const colorOf = (locator, property) => locator.evaluate((el, p) => getComputedStyle(el)[p], property);
        expect(await colorOf(page.locator('main').locator('..'), 'backgroundColor')).toBe('rgb(250, 247, 240)');
        expect(await colorOf(page.locator('main a[href$="/enroll"]').first(), 'backgroundColor')).toBe('rgb(112, 59, 66)');
        expect(await colorOf(page.locator('h1'), 'color')).toBe('rgb(48, 41, 37)');
    });
});
