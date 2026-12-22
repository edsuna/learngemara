import { test, expect } from '@playwright/test';
import { FIXTURE } from './support/helpers.js';

/**
 * docs/spec/enrollment.md and docs/spec/site-pages.md
 *
 * PHPUnit covers the rules. This file covers what only a browser can show: the
 * real journey, what a person can reach, and layout. Accounts registered here use
 * the e2e-enroll- address prefix, which `e2e:fixtures clean` removes. The fixture
 * user is never enrolled, so other tests can rely on that. Google is not used:
 * it can only be proven on the course address with the real Google.
 */
const COURSE = 'http://course.localhost:8000';
const ENROLL = COURSE + '/enroll';
const MY_COURSE = COURSE + '/my-course';
// The Enroll button. The Google button is a submit button of the same form, with its own address.
const ENROLL_BUTTON = 'main button[type="submit"]:not([formaction])';

async function signInAsFixture(page) {
    await page.goto(COURSE + '/sign-in');
    await page.waitForLoadState('networkidle');
    await page.fill('input[type="email"]', FIXTURE.email);
    await page.fill('input[type="password"]', FIXTURE.password);
    await page.locator('button[type="submit"]').first().click();
    await expect(page).toHaveURL(COURSE + '/');
}

/** From the landing page's Enroll button, fill in the one enroll page as a stranger. */
async function fillEnrollAsGuest(page) {
    await page.goto(COURSE + '/');
    await page.locator('main a[href$="/enroll"]').first().click();
    await expect(page).toHaveURL(ENROLL);

    await page.fill('input[name="name"]', 'E2E Enrolling Student');
    await page.fill('input[name="email"]', `e2e-enroll-${Date.now()}-${Math.random().toString(36).slice(2)}@example.test`);
    await page.fill('input[name="password"]', 'e2e-enroll-password');
    await page.fill('input[name="password_confirmation"]', 'e2e-enroll-password');
    await page.locator('input[name="life_stage"][value="working"]').check();
    await page.locator('input[name="pledge"]').check();
}

test.describe('Enrolling (spec)', () => {
    test('ENROLL-01 ENROLL-03 ENROLL-12 COURSE-13 one page from Enroll to my course', async ({ page }) => {
        await fillEnrollAsGuest(page);
        await page.locator(ENROLL_BUTTON).click();
        await expect(page).toHaveURL(MY_COURSE);
        await expect(page.locator('h1')).toBeVisible();

        await page.goto(COURSE + '/');
        await expect(page.locator('main a[href$="/enroll"]')).toHaveCount(0);
        await expect(page.locator('main a[href$="/my-course"]').first()).toBeVisible();

        await page.goto(ENROLL);
        await expect(page).toHaveURL(MY_COURSE);
    });

    test('ENROLL-02 signed in and not enrolled sees only the questions', async ({ page }) => {
        await signInAsFixture(page);
        await page.locator('main a[href$="/enroll"]').first().click();
        await expect(page).toHaveURL(ENROLL);
        await expect(page.locator('input[name="life_stage"]').first()).toBeVisible();
        await expect(page.locator('[name="goal"]')).toHaveCount(0);
        await expect(page.locator('input[name="email"]')).toHaveCount(0);
        await expect(page.locator('input[name="password"]')).toHaveCount(0);
    });

    test('ENROLL-06 ENROLL-20 a refused form keeps my answers, shows why and focuses the first problem', async ({ page }) => {
        await fillEnrollAsGuest(page);
        await page.locator('input[name="life_stage"][value="other"]').check();
        await page.locator('input[name="life_stage_other"]').fill('Gap year');
        await page.locator('input[name="pledge"]').uncheck();
        // The browser's own required check would stop this before the server sees it.
        await page.locator('main form').evaluate((form) => { form.noValidate = true; });
        await page.locator(ENROLL_BUTTON).click();

        await expect(page).toHaveURL(ENROLL);
        await expect(page.locator('[role="alert"]').first()).toBeVisible();
        await expect(page.locator('input[name="pledge"]')).toBeFocused();
        await expect(page.locator('input[name="pledge"]')).toBeInViewport();
        await expect(page.locator('input[name="life_stage"][value="other"]')).toBeChecked();
        await expect(page.locator('input[name="life_stage_other"]')).toHaveValue('Gap year');
        await expect(page.locator('input[name="name"]')).toHaveValue('E2E Enrolling Student');
        await expect(page.locator('input[name="password"]')).toHaveValue('');
    });

    test('ENROLL-16 the enroll page shows a usable Google choice to a guest', async ({ page }) => {
        await page.goto(ENROLL);
        await expect(page.locator('main button[formaction$="/enroll/google"]')).toBeVisible();
    });

    test('ENROLL-27 the two modes switch in place with the keyboard', async ({ page }) => {
        await page.goto(ENROLL);
        await page.evaluate(() => { window.__samePage = true; });
        await expect(page.locator('input[name="name"]')).toBeVisible();
        await expect(page.locator('input[name="signin_email"]')).toBeHidden();

        await page.locator('input[name="account_mode"][value="new"]').focus();
        await page.keyboard.press('ArrowDown');

        await expect(page.locator('input[name="account_mode"][value="existing"]')).toBeChecked();
        await expect(page.locator('input[name="signin_email"]')).toBeVisible();
        await expect(page.locator('input[name="signin_password"]')).toBeVisible();
        await expect(page.locator('main a[href$="/password/reset"]')).toBeVisible();
        await expect(page.locator('input[name="name"]')).toBeHidden();
        await expect(page.locator('input[name="password_confirmation"]')).toBeHidden();
        expect(await page.evaluate(() => window.__samePage)).toBe(true);
    });

    test('ENROLL-27 something unfinished in "I\'m new" does not stop "I have an account"', async ({ page }) => {
        await page.goto(ENROLL);
        await page.fill('input[name="email"]', 'avigail@');
        await page.fill('input[name="password"]', 'abc');
        await page.locator('input[name="account_mode"][value="existing"]').check();
        await page.fill('input[name="signin_email"]', FIXTURE.email);
        // A wrong password on purpose: the fixture user is never enrolled. The server's
        // own message proves the form reached it.
        await page.fill('input[name="signin_password"]', 'not-the-password');
        await page.locator('input[name="pledge"]').check();
        await page.locator(ENROLL_BUTTON).click();

        await expect(page.locator('[role="alert"]').first()).toBeVisible();
        await expect(page.locator('input[name="account_mode"][value="existing"]')).toBeChecked();
    });

    test('ENROLL-27 something unfinished in "I have an account" does not stop "I\'m new"', async ({ page }) => {
        await page.goto(ENROLL);
        await page.locator('input[name="account_mode"][value="existing"]').check();
        await page.fill('input[name="signin_email"]', 'avigail@');
        await page.locator('input[name="account_mode"][value="new"]').check();
        await page.fill('input[name="name"]', 'E2E Enrolling Student');
        await page.fill('input[name="email"]', `e2e-enroll-${Date.now()}-${Math.random().toString(36).slice(2)}@example.test`);
        await page.fill('input[name="password"]', 'e2e-enroll-password');
        await page.fill('input[name="password_confirmation"]', 'e2e-enroll-password');
        await page.locator('input[name="pledge"]').check();
        await page.locator(ENROLL_BUTTON).click();

        await expect(page).toHaveURL(MY_COURSE);
    });

    test('PRIVACY-07 the notice is visible beside the form', async ({ page }) => {
        await signInAsFixture(page);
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

    test('ENROLL-31 the Google button and the first account box show without scrolling', async ({ page }) => {
        await page.goto(ENROLL);
        await expect(page.locator('main button[formaction$="/enroll/google"]')).toBeInViewport({ ratio: 1 });
        await expect(page.locator('input[name="name"]')).toBeInViewport({ ratio: 1 });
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
