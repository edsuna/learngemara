import { test, expect } from '@playwright/test';
import { FIXTURE } from './support/helpers.js';

/**
 * docs/spec/course-landing.md
 *
 * The course address is selected by the request's host, so these tests use full
 * URLs rather than the configured baseURL. Browsers resolve *.localhost to the
 * local machine. Copy is not quoted: lang/en/course.php can change without
 * breaking anything here. Colors and fonts are not quoted either: they are read
 * from the theme, so a change in resources/css/app.css cannot break a test.
 * PHPUnit covers the content; this file covers what only a browser can show,
 * namely layout, real colors, loaded fonts and real navigation.
 */
const COURSE = 'http://course.localhost:8000';
const PHONE = { width: 390, height: 844 };
const enrollLink = (page) => page.locator('main a[href$="/enroll"]').first();

/** A theme color as the browser computes it, for comparing with what an element shows. */
const themeColor = (page, name) => page.evaluate((colorName) => {
    const probe = document.createElement('div');
    probe.style.color = `var(--color-${colorName})`;
    document.body.append(probe);
    const color = getComputedStyle(probe).color;
    probe.remove();
    return color;
}, name);

/** The first family a theme font names, without quotes. */
const themeFont = (page, name) => page.evaluate((fontName) => getComputedStyle(document.documentElement)
    .getPropertyValue(`--font-${fontName}`).split(',')[0].trim().replace(/['"]/g, ''), name);

const styleOf = (locator, property) => locator.evaluate((element, p) => getComputedStyle(element)[p], property);
const firstFamily = async (locator) => (await styleOf(locator, 'fontFamily')).split(',')[0].trim().replace(/['"]/g, '');

test.describe('Course landing page (spec)', () => {
    test('COURSE-01 the course address serves the landing page, and the tool keeps its own', async ({ page }) => {
        await page.goto(COURSE + '/');
        await expect(page.locator('#about-the-method')).toBeAttached();

        await page.goto('/');
        await expect(page.locator('h1')).toHaveText('How to Learn Gemara');
        await expect(page.locator('#about-the-method')).toHaveCount(0);
    });

    test('COURSE-02 the page says what the course does for me, with a mark and a still badge', async ({ page }) => {
        await page.goto(COURSE + '/');
        await expect(page.locator('img[src*="logo"]')).toBeVisible();
        await expect(page.locator('h1')).toHaveCount(1);
        await expect(page.locator('h1')).toBeVisible();
        await expect(page.locator('h1 [data-mark]')).toBeVisible();

        const badge = page.locator('[data-badge]');
        await expect(badge).toBeVisible();
        const moving = await badge.evaluate((element) => [element, ...element.querySelectorAll('*')]
            .filter((node) => getComputedStyle(node).animationName !== 'none').length);
        expect(moving).toBe(0);
    });

    test('COURSE-03 Enroll leads to the enroll step', async ({ page }) => {
        await page.goto(COURSE + '/');
        await expect(enrollLink(page)).toBeVisible();
        await expect(enrollLink(page)).toHaveAttribute('href', COURSE + '/enroll');
    });

    test('COURSE-04 the tool link is in the menu, leaves the course address, and is not beside Enroll', async ({ page }) => {
        for (const path of ['/', '/privacy']) {
            await page.goto(COURSE + path);
            const link = page.locator('nav a[href$="/gemara_cases/create"]');
            await expect(link).toBeVisible();
            expect(new URL(await link.getAttribute('href')).hostname).not.toBe('course.localhost');
        }

        await page.goto(COURSE + '/');
        await expect(page.locator('main a[href$="/gemara_cases/create"]')).toHaveCount(0);
    });

    test('COURSE-05 an analyzed case is reachable without an account', async ({ page }) => {
        await page.goto(COURSE + '/');
        const href = await page.locator('main a[href*="/gemara_cases"]:not([href$="/create"])').first().getAttribute('href');
        expect(new URL(href).hostname).not.toBe('course.localhost');

        const response = await page.goto(href);
        expect(response.status()).toBe(200);
        await expect(page).not.toHaveURL(/\/login/);
    });

    test('COURSE-06 three numbered boxes sit side by side on a computer', async ({ page }) => {
        await page.goto(COURSE + '/');
        const boxes = page.locator('[data-box]');
        await expect(boxes).toHaveCount(3);

        const shapes = [];
        for (let i = 0; i < 3; i++) {
            await expect(boxes.nth(i).locator('[data-picture]')).toBeVisible();
            shapes.push(await boxes.nth(i).boundingBox());
        }
        expect(Math.abs(shapes[0].y - shapes[1].y)).toBeLessThanOrEqual(1);
        expect(Math.abs(shapes[1].y - shapes[2].y)).toBeLessThanOrEqual(1);
        expect(shapes[1].x).toBeGreaterThan(shapes[0].x + shapes[0].width - 1);
        expect(shapes[2].x).toBeGreaterThan(shapes[1].x + shapes[1].width - 1);
    });

    test('COURSE-07 and COURSE-08 the navigation link reaches the method section', async ({ page }) => {
        await page.goto(COURSE + '/');
        await page.locator('nav a[href="#about-the-method"]').click();
        await expect(page.locator('#about-the-method')).toBeInViewport();
    });

    test('COURSE-09 and COURSE-12 signing in from the course returns to the course, then signing out', async ({ page }) => {
        await page.goto(COURSE + '/');
        // Sign in opens the course's sign-in pop-up (docs/spec/course-signin.md).
        await page.locator('nav a[href*="/sign-in"]').click();
        const dialog = page.locator('dialog[data-signin-dialog]');
        await expect(dialog).toBeVisible();

        await dialog.locator('input[type="email"]').fill(FIXTURE.email);
        await dialog.locator('input[type="password"]').fill(FIXTURE.password);
        await dialog.locator('button[type="submit"]').click();

        await expect(page).toHaveURL(COURSE + '/');
        await expect(page.locator('nav')).toContainText('E2E Fixture User');

        await page.locator('nav form[action$="/logout"] button').click();
        await expect(page).toHaveURL(COURSE + '/');
        await expect(page.locator('nav a[href*="/sign-in"]')).toBeVisible();
    });

    test('COURSE-11 the slideshow slot is a dark panel, 16 to 9 on a computer', async ({ page }) => {
        await page.goto(COURSE + '/');
        const slot = page.locator('[data-slot]');
        test.skip(await slot.count() === 0, 'This server has no landing video address configured.');

        const frame = await slot.locator('iframe').boundingBox();
        expect(frame.width / frame.height).toBeCloseTo(16 / 9, 1);
        expect(await styleOf(slot, 'backgroundColor')).toBe(await themeColor(page, 'ink'));
    });

    test('COURSE-14 the site colors, fonts and logo are used', async ({ page }) => {
        await page.goto(COURSE + '/');
        await expect(page.locator('nav img[src*="course-logo"]')).toBeVisible();
        expect(await page.locator('nav img').evaluate((img) => img.naturalWidth > 0)).toBe(true);

        expect(await styleOf(page.locator('[data-course]'), 'backgroundColor')).toBe(await themeColor(page, 'paper'));
        expect(await styleOf(page.locator('h1'), 'color')).toBe(await themeColor(page, 'ink'));

        expect(await styleOf(enrollLink(page), 'backgroundColor')).toBe(await themeColor(page, 'ink'));
        expect(await styleOf(enrollLink(page), 'color')).toBe(await themeColor(page, 'card'));

        const boxes = page.locator('[data-box]');
        for (const [i, name] of ['act', 'conditions', 'ruling'].entries()) {
            expect(await styleOf(boxes.nth(i), 'backgroundColor')).toBe(await themeColor(page, name));
        }

        await page.evaluate(() => document.fonts.ready);
        expect(await firstFamily(page.locator('h1'))).toBe(await themeFont(page, 'display'));
        expect(await firstFamily(page.locator('h2').first())).toBe(await themeFont(page, 'display'));
        expect(await firstFamily(page.locator('main p').first())).toBe(await themeFont(page, 'body'));
        expect(await themeFont(page, 'display')).not.toBe(await themeFont(page, 'body'));
    });

    test('COURSE-16 every course page ends with a footer that holds the three links', async ({ page }) => {
        for (const path of ['/', '/privacy', '/contact', '/accessibility']) {
            await page.goto(COURSE + path);
            const footer = page.locator('footer');
            await expect(footer).toHaveCount(1);

            for (const end of ['/contact', '/privacy', '/accessibility']) {
                await expect(footer.locator(`a[href$="${end}"]`)).toBeVisible();
                await expect(page.locator(`nav a[href$="${end}"]`)).toHaveCount(0);
            }

            const below = await page.evaluate(() => {
                const bottom = document.querySelector('footer').getBoundingClientRect().bottom;
                return document.querySelector('main').getBoundingClientRect().bottom <= bottom;
            });
            expect(below).toBe(true);
        }
    });

    test('COURSE-17 questions open and close, by mouse and by keyboard', async ({ page }) => {
        await page.goto(COURSE + '/');
        const questions = page.locator('main details');
        const total = await questions.count();
        expect(total).toBeGreaterThan(1);

        const answer = (i) => questions.nth(i).locator('[data-answer]');
        await expect(answer(0)).toBeVisible();
        for (let i = 1; i < total; i++) {
            await expect(answer(i)).toBeHidden();
        }

        await questions.nth(1).locator('summary').click();
        await expect(answer(1)).toBeVisible();
        await questions.nth(1).locator('summary').click();
        await expect(answer(1)).toBeHidden();

        await questions.nth(total - 1).locator('summary').focus();
        await page.keyboard.press('Enter');
        await expect(answer(total - 1)).toBeVisible();
        await page.keyboard.press('Space');
        await expect(answer(total - 1)).toBeHidden();
    });

    test('COURSE-18 one named color changes every course page', async ({ page }) => {
        const pages = ['/', '/privacy', '/contact', '/accessibility', '/enroll'];
        const repaint = () => page.evaluate(() => document.documentElement.style.setProperty('--color-paper', 'rgb(1, 2, 3)'));

        for (const path of pages) {
            await page.goto(COURSE + path);
            await repaint();
            expect(await styleOf(page.locator('[data-course]'), 'backgroundColor')).toBe('rgb(1, 2, 3)');
        }

        // Signed in on the course means enrolled (ENROLL-33), so My course is reachable now.
        await page.goto(COURSE + '/sign-in');
        await page.fill('main input[type="email"]', FIXTURE.email);
        await page.fill('main input[type="password"]', FIXTURE.password);
        await page.locator('main button[type="submit"]').click();
        await expect(page).toHaveURL(COURSE + '/');

        await page.goto(COURSE + '/my-course');
        await repaint();
        expect(await styleOf(page.locator('[data-course]'), 'backgroundColor')).toBe('rgb(1, 2, 3)');
    });

    test('COURSE-19 fonts load, and only from the site itself', async ({ page }) => {
        const fontRequests = [];
        const allHosts = new Set();
        page.on('request', (request) => {
            allHosts.add(new URL(request.url()).hostname);
            if (request.resourceType() === 'font') fontRequests.push(request.url());
        });

        await page.goto(COURSE + '/');
        await page.evaluate(() => document.fonts.ready);

        const display = await themeFont(page, 'display');
        const body = await themeFont(page, 'body');
        expect(await page.evaluate((family) => document.fonts.check(`800 20px "${family}"`), display)).toBe(true);
        expect(await page.evaluate((family) => document.fonts.check(`400 20px "${family}"`), body)).toBe(true);

        const loaded = await page.evaluate(() => [...document.fonts].filter((face) => face.status === 'loaded').map((face) => face.family.replace(/['"]/g, '')));
        expect(loaded).toContain(display);
        expect(loaded).toContain(body);

        expect(fontRequests.length).toBeGreaterThan(0);
        for (const url of fontRequests) {
            expect(new URL(url).hostname).toBe('course.localhost');
        }
        for (const host of allHosts) {
            expect(host).not.toMatch(/googleapis|gstatic|typekit|fontawesome/);
        }
    });

    test('COURSE-20 the closing panel is dark, carries a mark, and offers Enroll', async ({ page }) => {
        await page.goto(COURSE + '/');
        const closing = page.locator('[data-closing]');

        await expect(closing.locator('[data-mark]')).toBeVisible();
        await expect(closing.locator('a[href$="/enroll"]')).toBeVisible();
        expect(await styleOf(closing.locator('[data-panel]'), 'backgroundColor')).toBe(await themeColor(page, 'ink'));
        await expect(page.locator('#about-the-method [data-mark]')).toHaveCount(0);
    });

    test('COURSE-21 buttons have the same fully rounded ends on every course page', async ({ page }) => {
        const isPill = async (locator) => {
            const box = await locator.boundingBox();
            expect(parseFloat(await styleOf(locator, 'borderTopLeftRadius'))).toBeGreaterThanOrEqual(box.height / 2);
        };

        await page.goto(COURSE + '/');
        await isPill(enrollLink(page));
        await isPill(page.locator('[data-closing] a[href$="/enroll"]'));
        await isPill(page.locator('nav a[href*="/sign-in"]'));

        await page.goto(COURSE + '/enroll');
        await isPill(page.locator('main button[type="submit"]'));

        await page.locator('nav a[href*="/sign-in"]').click();
        const dialog = page.locator('dialog[data-signin-dialog]');
        await isPill(dialog.locator('button[type="submit"]'));
        await dialog.locator('input[type="email"]').fill(FIXTURE.email);
        await dialog.locator('input[type="password"]').fill(FIXTURE.password);
        await dialog.locator('button[type="submit"]').click();
        await expect(page).toHaveURL(COURSE + '/my-course');
        // The address changes before the stylesheet loads; measure the page as it is shown.
        await page.waitForLoadState('load');

        await isPill(page.locator('nav form[action$="/logout"] button'));
    });
});

test.describe('Course landing page on a phone (spec)', () => {
    test.use({ viewport: PHONE });

    test('COURSE-10 the page fits a phone', async ({ page }) => {
        await page.goto(COURSE + '/');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow).toBeLessThanOrEqual(0);
        await expect(enrollLink(page)).toBeInViewport();
    });

    test('COURSE-06 the numbered boxes sit one under another on a phone', async ({ page }) => {
        await page.goto(COURSE + '/');
        const boxes = page.locator('[data-box]');
        const shapes = [];
        for (let i = 0; i < 3; i++) {
            shapes.push(await boxes.nth(i).boundingBox());
        }
        expect(shapes[1].y).toBeGreaterThan(shapes[0].y + shapes[0].height - 1);
        expect(shapes[2].y).toBeGreaterThan(shapes[1].y + shapes[1].height - 1);
    });

    test('COURSE-11 the slideshow slot is 4 to 5 on a phone', async ({ page }) => {
        await page.goto(COURSE + '/');
        const slot = page.locator('[data-slot]');
        test.skip(await slot.count() === 0, 'This server has no landing video address configured.');

        const frame = await slot.locator('iframe').boundingBox();
        expect(frame.width / frame.height).toBeCloseTo(4 / 5, 1);
    });
});
