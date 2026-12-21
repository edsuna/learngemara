import { test, expect } from '@playwright/test';

/**
 * docs/spec/course-screens.md
 *
 * PHPUnit covers what the screens hold. This file covers what only a browser can
 * show: layout on a computer and a phone, choosing an answer, the direction of
 * typed text, keyboard reach and contrast.
 *
 * The click-through answers only with the setting course.screens on. The test
 * server started by playwright.config.js turns it on; a server already running on
 * port 8000 without it fails these tests with "not found".
 */
const COURSE = 'http://course.localhost:8000';
const PHONE = { width: 390, height: 844 };
const COMPUTER = { width: 1280, height: 900 };

const SCREENS = [
    '/screens',
    '/screens/my-course/not-started',
    '/screens/my-course/no-goal',
    '/screens/my-course/in-progress',
    '/screens/lesson/intro',
    '/screens/lesson/intro/exercise/1',
    '/screens/lesson/intro/exercise/2',
    '/screens/lesson/intro/feedback',
    '/screens/lesson/sample',
    '/screens/lesson/sample/exercise/1',
    '/screens/lesson/sample/exercise/2',
    '/screens/lesson/sample/exercise/3',
    '/screens/lesson/sample/feedback',
    '/screens/finished',
];

async function open(page, path) {
    const response = await page.goto(COURSE + path);
    expect(response.status(), response.status() === 404
        ? `${path} was not found. Is a server already running on port 8000 without COURSE_SCREENS=true? Stop it and run again, so Playwright starts its own with the click-through on.`
        : `${path} did not open`).toBe(200);
    // Styles are measured, so wait for the page to finish loading.
    await page.waitForLoadState('load');
}

const expectNoSidewaysScroll = async (page, what) => {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    expect(overflow, `${what} scrolls sideways`).toBeLessThanOrEqual(0);
};

/** Contrast between an element's text and what is behind it, as WCAG measures it. */
const contrastOf = (locator) => locator.first().evaluate((element) => {
    const parse = (color) => color.match(/[\d.]+/g).slice(0, 4).map(Number);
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

test.describe('The click-through (spec)', () => {
    test('SCREENS-01 every screen listed opens for a guest, visibly marked sample', async ({ page }) => {
        await open(page, '/screens');
        for (const path of SCREENS.slice(1)) {
            await expect(page.locator(`main a[href="${COURSE}${path}"]`), `the index has no link to ${path}`).toBeVisible();
        }
        for (const path of SCREENS) {
            await open(page, path);
            await expect(page.locator('[data-sample]'), `${path} is not marked sample`).toBeVisible();
            await expect(page).not.toHaveURL(/sign-in/);
        }
    });
});

test.describe('The course screens on a phone (spec)', () => {
    test.use({ viewport: PHONE });

    test('SCREENS-05 every course screen fits a phone and its main action can be reached', async ({ page }) => {
        for (const path of SCREENS) {
            await open(page, path);
            await expectNoSidewaysScroll(page, path);

            const action = page.locator('main [data-main-action]').first();
            await expect(action, `${path} has no main action`).toHaveCount(1);
            await action.scrollIntoViewIfNeeded();
            await expect(action, `${path}: the main action cannot be reached`).toBeInViewport();
        }
    });

    test('LESSON-01 on a phone the lesson text sits under the video', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        const slot = await page.locator('[data-video-slot]').boundingBox();
        const text = await page.locator('[data-lesson-text]').boundingBox();
        expect(text.y).toBeGreaterThanOrEqual(slot.y + slot.height - 1);
    });

    test('LESSON-05 on a phone my answer sits above the model answer', async ({ page }) => {
        await open(page, '/screens/lesson/sample/feedback');
        const item = page.locator('[data-feedback-item]').first();
        const mine = await item.locator('[data-your-answer]').boundingBox();
        const model = await item.locator('[data-model-answer]').boundingBox();
        expect(model.y).toBeGreaterThanOrEqual(mine.y + mine.height - 1);
    });
});

test.describe('The course screens on a computer (spec)', () => {
    test.use({ viewport: COMPUTER });

    test('LESSON-01 on a computer the lesson text sits beside the video', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        const slot = await page.locator('[data-video-slot]').boundingBox();
        const text = await page.locator('[data-lesson-text]').boundingBox();
        // Side by side: they share height on the page, and one starts where the other ends.
        expect(text.y).toBeLessThan(slot.y + slot.height);
        const apart = text.x >= slot.x + slot.width - 1 || slot.x >= text.x + text.width - 1;
        expect(apart, 'the text and the video overlap or stack').toBe(true);
    });

    test('LESSON-05 on a computer my answer and the model answer sit side by side', async ({ page }) => {
        await open(page, '/screens/lesson/sample/feedback');
        const item = page.locator('[data-feedback-item]').first();
        const mine = await item.locator('[data-your-answer]').boundingBox();
        const model = await item.locator('[data-model-answer]').boundingBox();
        expect(model.y).toBeLessThan(mine.y + mine.height);
        expect(Math.abs(model.x - mine.x)).toBeGreaterThan(mine.width / 2);
    });
});

test.describe('Doing a lesson (spec)', () => {
    test('LESSON-02 back and next move one exercise at a time', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        await page.locator('main [data-main-action]').click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/sample/exercise/1');
        await expect(page.locator('[data-exercise]')).toHaveCount(1);

        await page.locator('main a[rel="next"]').click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/sample/exercise/2');
        await page.locator('main a[rel="prev"]').click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/sample/exercise/1');
    });

    test('LESSON-03 picking an option shows at once whether it is right, in words as well as color', async ({ page }) => {
        await open(page, '/screens/lesson/sample/exercise/1');
        const verdicts = page.locator('[data-verdict]');
        for (let i = 0; i < await verdicts.count(); i++) {
            await expect(verdicts.nth(i), 'a verdict shows before anything is picked').toBeHidden();
        }

        const options = page.locator('main label:has(input[type="radio"])');
        const wrongOption = options.filter({ has: page.locator('[data-verdict="wrong"]') }).first();
        const rightOption = options.filter({ has: page.locator('[data-verdict="right"]') }).first();

        await wrongOption.click();
        const wrong = wrongOption.locator('[data-verdict="wrong"]');
        await expect(wrong).toBeVisible();
        await expect(rightOption.locator('[data-verdict="right"]')).toBeHidden();

        await rightOption.click();
        const right = rightOption.locator('[data-verdict="right"]');
        await expect(right).toBeVisible();
        await expect(wrong).toBeHidden();

        // More than color: the two verdicts read differently.
        const rightWords = (await right.innerText()).trim();
        const wrongWords = (await wrong.innerText()).trim();
        expect(rightWords.length).toBeGreaterThan(0);
        expect(rightWords).not.toBe(wrongWords);
    });

    test('LESSON-03 an option can be picked with the keyboard', async ({ page }) => {
        await open(page, '/screens/lesson/sample/exercise/1');
        await page.locator('main input[type="radio"]').first().focus();
        await page.keyboard.press('Space');
        await expect(page.locator('main input[type="radio"]').first()).toBeChecked();
        await expect(page.locator('main label:has(input[type="radio"]) [data-verdict]').first()).toBeVisible();
    });

    test('LESSON-04 the answer fields follow the direction of what is typed', async ({ page }) => {
        for (const [path, field] of [
            ['/screens/lesson/sample/exercise/2', 'main input[type="text"]'],
            ['/screens/lesson/sample/exercise/3', 'main textarea'],
        ]) {
            await open(page, path);
            const box = page.locator(field);
            await box.fill('הלכה למשה מסיני');
            expect(await box.evaluate((el) => el.matches(':dir(rtl)')), `${path}: Hebrew is not right to left`).toBe(true);
            await box.fill('A case and its din');
            expect(await box.evaluate((el) => el.matches(':dir(ltr)')), `${path}: English is not left to right`).toBe(true);
        }
    });

    test('LESSON-05 submitting the last exercise leads to the feedback screen', async ({ page }) => {
        await open(page, '/screens/lesson/sample/exercise/3');
        await page.locator('main textarea').fill('My own words');
        await page.locator('main form button[type="submit"]').click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/sample/feedback');
        await expect(page.locator('[data-lesson-done]')).toBeVisible();
    });
});

test.describe('The click-through meets the accessibility checks (spec)', () => {
    test('SCREENS-07 one main heading and headings in order on every screen', async ({ page }) => {
        for (const path of SCREENS) {
            await open(page, path);
            await expect(page.locator('h1'), path).toHaveCount(1);
            const levels = await page.locator('h1, h2, h3, h4, h5, h6')
                .evaluateAll((headings) => headings.map((h) => Number(h.tagName[1])));
            levels.forEach((level, i) => {
                if (i > 0) expect(level - levels[i - 1], `${path}: a heading level is skipped`).toBeLessThanOrEqual(1);
            });
            const missingAlt = await page.locator('img').evaluateAll((images) => images.filter((i) => !i.alt).length);
            expect(missingAlt, path).toBe(0);
        }
    });

    test('SCREENS-07 every link, button, question and form box can be reached with the keyboard', async ({ page }) => {
        for (const path of SCREENS) {
            await open(page, path);
            const controls = page.locator('a[href]:visible, button:visible, summary:visible, input:visible, textarea:visible, select:visible');
            const total = await controls.count();
            expect(total).toBeGreaterThan(0);

            const unreachable = await controls.evaluateAll((elements) => elements.filter((el) => el.tabIndex < 0).length);
            expect(unreachable, path).toBe(0);

            await page.evaluate(() => {
                window.__reached = new Set();
                document.addEventListener('focusin', (event) => {
                    if (event.target.matches('a[href], button, summary, input, textarea, select')) window.__reached.add(event.target);
                });
                document.querySelectorAll('iframe').forEach((frame) => frame.setAttribute('tabindex', '-1'));
            });
            // A group of radio buttons is one Tab stop; its options are reached with the arrow keys.
            const radios = await page.locator('input[type="radio"]:visible').count();
            const groups = await page.locator('input[type="radio"]:visible').evaluateAll((els) => new Set(els.map((e) => e.name)).size);
            for (let i = 0; i < total + 2; i++) {
                await page.keyboard.press('Tab');
            }
            expect(await page.evaluate(() => window.__reached.size), path).toBe(total - radios + groups);
        }
    });

    test('SCREENS-07 text meets 4.5 to 1 contrast on every screen, its boxes and panels', async ({ page }) => {
        const samples = [
            'h1', 'main p', 'main a[href]', 'main button', '[data-sample]', '[data-lesson-place]', '[data-step]',
            '[data-goal]', '[data-unit]', '[data-unit-state]', '[data-your-answer]', '[data-model-answer]',
            '[data-lesson-done]', '[data-streak]', 'main label', 'footer a',
        ];
        for (const path of SCREENS) {
            await open(page, path);
            for (const selector of samples) {
                const found = page.locator(`${selector}:visible`);
                for (let i = 0; i < await found.count(); i++) {
                    expect(await contrastOf(found.nth(i)), `${path} ${selector} #${i + 1}`).toBeGreaterThanOrEqual(4.5);
                }
            }
        }

        // The verdicts show only once an option is picked.
        await open(page, '/screens/lesson/sample/exercise/1');
        const options = page.locator('main label:has(input[type="radio"])');
        for (let i = 0; i < await options.count(); i++) {
            await options.nth(i).click();
            const verdict = options.nth(i).locator('[data-verdict]');
            expect(await contrastOf(verdict), `verdict on option ${i + 1}`).toBeGreaterThanOrEqual(4.5);
        }
    });
});
