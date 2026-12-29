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
 *
 * The three tests tagged @watch are the first three of the test plan, for running
 * in a visible browser: npx playwright test --config playwright.watch.config.js
 */
const COURSE = 'http://course.localhost:8000';
const PHONE = { width: 390, height: 844 };
const COMPUTER = { width: 1280, height: 900 };

const SCREENS = [
    '/screens',
    '/screens/my-course/not-started',
    '/screens/my-course/in-progress',
    '/screens/my-course/watched',
    '/screens/lesson/sample',
    '/screens/lesson/sample/ended',
    '/screens/lesson/intro/exercise/1',
    '/screens/lesson/intro/exercise/2',
    '/screens/lesson/intro/exercise/3',
    '/screens/lesson/intro/exercise/4',
    '/screens/lesson/intro/exercise/5',
    '/screens/lesson/intro/feedback',
    '/screens/lesson/sample/exercise/1',
    '/screens/lesson/sample/exercise/1?picked=1',
    '/screens/lesson/sample/exercise/1?picked=0',
    '/screens/lesson/sample/exercise/2',
    '/screens/lesson/sample/exercise/3',
    '/screens/lesson/sample/feedback',
    '/screens/finished',
    '/screens/finished/no-goal',
];
const LAPTOP = { width: 1366, height: 650 };
/** The sample course page in progress: lesson 8 is current, lesson 6's exercises are not done. */
const CURRENT = 8;

/** A theme color as the browser computes it, for comparing with what an element shows. */
const themeColor = (page, name) => page.evaluate((colorName) => {
    const probe = document.createElement('div');
    probe.style.backgroundColor = `var(--color-${colorName})`;
    document.body.appendChild(probe);
    const color = getComputedStyle(probe).backgroundColor;
    probe.remove();
    return color;
}, name);
const styleOf = (locator, property) => locator.first().evaluate((el, prop) => getComputedStyle(el)[prop], property);

/**
 * No test here reaches YouTube. Its addresses are answered by a stand-in that follows
 * YouTube's documented player contract: the script calls onYouTubeIframeAPIReady, and
 * new YT.Player(frame, { events: { onStateChange } }) is told of each state, 0 for
 * ended and 1 for playing. So the tests prove the page's own script, not YouTube.
 * The stand-in keeps what the page gave it in window.__player, and fire(state) plays
 * the part of YouTube.
 */
const PLAYER_SCRIPT = `
    window.YT = {
        PlayerState: { ENDED: 0, PLAYING: 1 },
        Player: function (frame, options) {
            window.__player = { frame: frame, fire: function (state) { options.events.onStateChange({ data: state }); } };
        },
    };
    if (window.onYouTubeIframeAPIReady) window.onYouTubeIframeAPIReady();
`;
const standInForYouTube = async (context) => {
    await context.route(/^https?:\/\/([\w-]+\.)*(youtube(-nocookie)?\.com|ytimg\.com|googlevideo\.com|doubleclick\.net|ggpht\.com|google\.com)\//, (route) => {
        const url = route.request().url();
        if (url.includes('/iframe_api')) {
            return route.fulfill({ contentType: 'text/javascript', body: PLAYER_SCRIPT });
        }
        if (url.includes('/embed/')) {
            return route.fulfill({ contentType: 'text/html', body: '<!DOCTYPE html><title>Stand-in player</title><button>Play</button>' });
        }
        return route.abort();
    });
};
test.beforeEach(async ({ context }) => {
    await standInForYouTube(context);
});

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

test.describe('The test plan\'s first three, to watch (spec)', () => {
    test.use({ viewport: COMPUTER });

    test('MYCOURSE-08 the lesson list scrolls in its own box and opens where I am', { tag: '@watch' }, async ({ page }) => {
        await open(page, '/screens/my-course/in-progress');
        const box = page.locator('[data-lessons]');
        const current = page.locator(`[data-lesson="${CURRENT}"]`);

        // The box scrolls, and it opened with the lesson I am at on top.
        const sizes = await box.evaluate((el) => ({ scroll: el.scrollHeight, client: el.clientHeight, top: el.scrollTop, overflow: getComputedStyle(el).overflowY }));
        expect(sizes.scroll, 'the list does not scroll inside its own box').toBeGreaterThan(sizes.client);
        expect(['auto', 'scroll']).toContain(sizes.overflow);
        expect(sizes.top, 'the box did not scroll to where I am').toBeGreaterThan(0);
        const boxTop = (await box.boundingBox()).y;
        const currentTop = (await current.boundingBox()).y;
        expect(Math.abs(currentTop - boxTop), 'the lesson I am at is not at the top of the box').toBeLessThanOrEqual(16);
        await expect(current.locator('[data-lesson-label]')).toBeVisible();

        // The watched lessons are above it, by scrolling up.
        await expect(page.locator('[data-lesson="1"]')).not.toBeInViewport();
        await box.evaluate((el) => el.scrollTo(0, 0));
        await expect(page.locator('[data-lesson="1"]')).toBeInViewport();

        // Opening the page scrolled the box, never the page.
        await open(page, '/screens/my-course/in-progress');
        expect(await page.evaluate(() => window.scrollY), 'the page itself scrolled').toBe(0);

        // The keyboard reaches the box and scrolls it.
        const before = await box.evaluate((el) => el.scrollTop);
        await box.focus();
        await expect(box).toBeFocused();
        await page.keyboard.press('PageDown');
        await expect.poll(() => box.evaluate((el) => el.scrollTop), 'the keyboard does not scroll the box').toBeGreaterThan(before);
    });

    test('MYCOURSE-09 a lesson watched with its exercises not done keeps You are here', { tag: '@watch' }, async ({ page }) => {
        await open(page, '/screens/my-course/watched');
        const current = page.locator(`[data-lesson="${CURRENT}"]`);
        await current.scrollIntoViewIfNeeded();
        await expect(current.locator('[data-lesson-label]')).toHaveText('You are here');
        await expect(current.locator('a[data-review]')).toHaveText('Review');
        await expect(current.locator('a[data-exercises]')).toHaveText('Do the exercises');

        const next = page.locator(`[data-lesson="${CURRENT + 1}"]`);
        await expect(next.locator('a[data-open]')).toHaveText(/Open/);
        await expect(page.locator(`[data-lesson="${CURRENT + 2}"] a`)).toHaveCount(0);

        await page.locator('main a[data-start]').click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/sample/exercise/1');
    });

    test('LESSON-13 at the end of the video, Go to the exercises shows under it', { tag: '@watch' }, async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        const panel = page.locator('[data-video-end]');
        const go = page.locator('a[data-go-exercises]');
        await expect(panel).toBeHidden();
        await expect(page.locator('[data-rewatch]')).toHaveCount(0);
        await page.waitForFunction(() => window.__player);
        expect(await page.evaluate(() => window.__player.frame.matches('[data-video-slot] iframe[data-youtube-player]')), 'the script did not attach to the frame in the page').toBe(true);

        // The video ends.
        await page.evaluate(() => window.__player.fire(0));
        await expect(panel).toBeVisible();
        await expect(panel).toHaveAttribute('role', 'status');
        await expect(go).toHaveText('Go to the exercises');
        expect(await page.evaluate(() => document.activeElement === document.body), 'the cursor was moved').toBe(true);

        // Directly under the video, above the first Start the exercises; nothing on the video.
        const slot = await page.locator('[data-video-slot]').boundingBox();
        const shown = await panel.boundingBox();
        const first = await page.locator('main a[data-start-exercises]').first().boundingBox();
        expect(shown.y, 'the panel is not under the video').toBeGreaterThanOrEqual(slot.y + slot.height - 1);
        expect(shown.y - (slot.y + slot.height), 'the panel is not directly under the video').toBeLessThanOrEqual(32);
        expect(first.y, 'the panel is not above Start the exercises').toBeGreaterThanOrEqual(shown.y + shown.height - 1);
        expect(await page.locator('[data-video-slot] > *').count(), 'something is in the slot besides the player').toBe(1);

        // The keyboard reaches it after the player: it is next in the page, and takes focus.
        expect(await page.evaluate(() => {
            const frame = document.querySelector('[data-video-slot] iframe');
            const link = document.querySelector('a[data-go-exercises]');
            return Boolean(frame.compareDocumentPosition(link) & Node.DOCUMENT_POSITION_FOLLOWING);
        })).toBe(true);
        // Tab goes through the player's own controls first (the stand-in has one), then to it.
        await page.locator('[data-video-slot] iframe').focus();
        await page.keyboard.press('Tab');
        await page.keyboard.press('Tab');
        await expect(go).toBeFocused();

        // Playing again hides it; ending again shows it.
        await page.evaluate(() => window.__player.fire(1));
        await expect(panel).toBeHidden();
        await page.evaluate(() => window.__player.fire(0));
        await expect(panel).toBeVisible();

        await go.click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/sample/exercise/1');
        await expect(page.locator('[data-step]')).toHaveText('Question 1 of 3');

        // The click-through's end state: the panel shows from the start.
        await open(page, '/screens/lesson/sample/ended');
        await expect(page.locator('[data-video-end]')).toBeVisible();
        await expect(page.locator('main a[data-start-exercises]')).toHaveCount(2);
        await expect(page.locator('[data-rewatch]')).toHaveCount(0);
    });

    test('LESSON-13 and LESSON-01 with no script the video is in the page, and the Start buttons are there', async ({ browser }) => {
        const context = await browser.newContext({ javaScriptEnabled: false, viewport: COMPUTER });
        await standInForYouTube(context);
        const page = await context.newPage();
        await page.goto(COURSE + '/screens/lesson/sample');

        const frame = page.locator('[data-video-slot] iframe');
        await expect(frame).toBeVisible();
        expect(await frame.getAttribute('src')).toContain('https://www.youtube-nocookie.com/embed/');
        await expect(page.locator('[data-video-end]')).toBeHidden();
        await expect(page.locator('main a[data-start-exercises]')).toHaveCount(2);
        await expect(page.locator('main a[data-start-exercises]').first()).toBeVisible();
        await context.close();
    });
});

test.describe('The click-through (spec)', () => {
    test('SCREENS-01 every screen listed opens for a guest, visibly marked sample', async ({ page }) => {
        // 23 screens at about 1.5s each run past the 30s default (as SCREENS-07, round 2).
        test.setTimeout(120000);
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

    test('SCREENS-08 the click-through top bar looks signed in: Sign out does nothing, My course stays in the click-through', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        const nav = page.locator('nav');
        await expect(nav.locator('[data-preview-student]')).toBeVisible();
        await expect(nav.locator('[data-preview-tag]')).toBeVisible();
        await expect(nav.getByText('Sign in', { exact: true })).toHaveCount(0);

        await nav.locator('button[data-preview-sign-out]').click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/sample');

        await nav.locator('a[data-preview-my-course]').click();
        await expect(page).toHaveURL(COURSE + '/screens/my-course/in-progress');

        await open(page, '/');
        await expect(page.locator('nav [data-preview-student]')).toHaveCount(0);
        await expect(page.locator('nav').getByText('Sign in', { exact: true })).toBeVisible();
    });
});

test.describe('The course screens on a phone (spec)', () => {
    test.use({ viewport: PHONE });

    test('SCREENS-05 every course screen fits a phone and its main action can be reached', async ({ page }) => {
        // 23 screens at about 1.5s each run past the 30s default (as SCREENS-07, round 2).
        test.setTimeout(120000);
        for (const path of SCREENS) {
            await open(page, path);
            await expectNoSidewaysScroll(page, path);

            const action = page.locator('main [data-main-action]').first();
            await expect(action, `${path} has no main action`).toHaveCount(1);
            await action.scrollIntoViewIfNeeded();
            await expect(action, `${path}: the main action cannot be reached`).toBeInViewport();
        }
    });

    test('SCREENS-08 and COURSE-15 on a phone My course is next to the logo and Sign out is in the menu', async ({ page }) => {
        for (const width of [390, 360]) {
            await page.setViewportSize({ width, height: 800 });
            await open(page, '/screens/lesson/sample');
            const nav = page.locator('nav');
            const mine = nav.locator('a[data-my-course-phone]');
            const out = nav.locator('button[data-preview-sign-out]');
            await expect(mine).toBeInViewport({ ratio: 1 });
            await expect(mine).toHaveText('My course');
            await expect(out).toBeHidden();
            await expect(nav.locator('a[data-preview-my-course]')).toBeHidden();
            await expectNoSidewaysScroll(page, `at ${width} px`);

            await nav.locator('button[aria-controls="course-menu"]').click();
            await expect(out).toBeVisible();
            await expect(out).toHaveText('Sign out');
            await expect(nav.locator('[data-preview-student]')).toBeVisible();
            // In the menu, My course is not repeated.
            await expect(nav.locator('a[data-preview-my-course]')).toBeHidden();
        }

        await page.locator('nav a[data-my-course-phone]').click();
        await expect(page).toHaveURL(COURSE + '/screens/my-course/in-progress');
    });

    test('MYCOURSE-03 on a phone the completed line shows above the lesson list', async ({ page }) => {
        await open(page, '/screens/my-course/in-progress');
        const line = page.locator('[data-lessons-completed]');
        await expect(line).toHaveText('7 of 25 completed');
        const lineBox = await line.boundingBox();
        const list = await page.locator('[data-lessons]').boundingBox();
        expect(list.y).toBeGreaterThanOrEqual(lineBox.y + lineBox.height - 1);
    });

    test('LESSON-01 on a phone the lesson text sits under the video', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        const slot = await page.locator('[data-video-slot]').boundingBox();
        const text = await page.locator('[data-lesson-text]').boundingBox();
        expect(text.y).toBeGreaterThanOrEqual(slot.y + slot.height - 1);
    });

    test('LESSON-05 on a phone my answer sits above the model answer', async ({ page }) => {
        await open(page, '/screens/lesson/sample/feedback');
        const item = page.locator('[data-feedback-item][data-result="answered"]').first();
        const mine = await item.locator('[data-your-answer]').boundingBox();
        const model = await item.locator('[data-model-answer]').boundingBox();
        expect(model.y).toBeGreaterThanOrEqual(mine.y + mine.height - 1);
    });

    test('MYCOURSE-08 on a phone the lesson box and the page do not fight', async ({ page }) => {
        await open(page, '/screens/my-course/in-progress');
        const box = page.locator('[data-lessons]');
        const height = (await box.boundingBox()).height;
        expect(height, 'the lesson box is taller than two thirds of the window').toBeLessThanOrEqual(PHONE.height * 2 / 3);
        expect(await styleOf(box, 'overscrollBehaviorY'), 'scrolling cannot carry on to the page').toBe('auto');

        // Scroll the box to its end, then keep scrolling over it: the page scrolls on.
        await box.scrollIntoViewIfNeeded();
        await box.evaluate((el) => el.scrollTo(0, el.scrollHeight));
        const pageBefore = await page.evaluate(() => window.scrollY);
        const where = await box.boundingBox();
        await page.mouse.move(where.x + where.width / 2, where.y + where.height / 2);
        await page.mouse.wheel(0, 300);
        await expect.poll(() => page.evaluate(() => window.scrollY), 'scrolling stops at the end of the box').toBeGreaterThan(pageBefore);
    });
});

test.describe('The course screens on a computer (spec)', () => {
    test.use({ viewport: COMPUTER });

    test('LESSON-01 on a computer the video is large and the lesson text sits under it', async ({ page }) => {
        for (const path of ['/screens/lesson/sample', '/screens/lesson/sample/ended']) {
            await open(page, path);
            const main = await page.locator('main').boundingBox();
            const slot = await page.locator('[data-video-slot]').boundingBox();
            const text = await page.locator('[data-lesson-text]').boundingBox();
            expect(text.y, `${path}: the text is not under the video`).toBeGreaterThanOrEqual(slot.y + slot.height - 1);
            expect(slot.width, `${path}: the video is not large`).toBeGreaterThan(main.width * 0.6);
        }
    });

    test('MYCOURSE-03 watched, You are here and later lessons each look different', async ({ page }) => {
        await open(page, '/screens/my-course/in-progress');
        const backgroundOf = (state) => styleOf(page.locator(`[data-lesson-state="${state}"]`), 'backgroundColor');
        const looks = new Set([await backgroundOf('watched'), await backgroundOf('current'), await backgroundOf('later')]);
        expect(looks.size, 'two lesson states share a color').toBe(3);
        // More than color: You are here is said in words.
        await expect(page.locator('[data-lesson-state="current"] [data-lesson-label]')).toHaveText('You are here');
    });

    test('MYCOURSE-06 the lesson list is compact, its text at its size, no button on a row of its own', async ({ page }) => {
        await open(page, '/screens/my-course/in-progress');
        const lessons = page.locator('[data-lesson]');
        const count = await lessons.count();
        expect(count).toBe(25);
        for (let i = 0; i < count; i++) {
            const lesson = lessons.nth(i);
            expect(parseFloat(await styleOf(lesson, 'paddingTop')), `lesson ${i + 1} padding above`).toBeLessThanOrEqual(16);
            expect(parseFloat(await styleOf(lesson, 'paddingBottom')), `lesson ${i + 1} padding below`).toBeLessThanOrEqual(16);
            expect(parseFloat(await styleOf(lesson.locator('h3'), 'fontSize')), `lesson ${i + 1} title size`).toBeGreaterThanOrEqual(18);
            if (i > 0) {
                const before = await lessons.nth(i - 1).boundingBox();
                const box = await lesson.boundingBox();
                expect(box.y - (before.y + before.height), `space above lesson ${i + 1}`).toBeLessThanOrEqual(8);
            }
            // Every button sits on the title's line.
            const title = await lesson.locator('h3').boundingBox();
            const buttons = lesson.locator('a');
            for (let b = 0; b < await buttons.count(); b++) {
                const button = await buttons.nth(b).boundingBox();
                const overlap = Math.min(title.y + title.height, button.y + button.height) - Math.max(title.y, button.y);
                expect(overlap, `lesson ${i + 1}: a button sits on a row of its own`).toBeGreaterThan(0);
            }
        }
        const about = page.locator('[data-lesson-state="later"] [data-lesson-about]').first();
        expect(parseFloat(await styleOf(about, 'fontSize')), 'the lesson text shrank').toBeGreaterThanOrEqual(16);

        const watched = await page.locator('[data-lesson-state="watched"]').first().boundingBox();
        const later = await page.locator('[data-lesson-state="later"]').first().boundingBox();
        expect(watched.height, 'a watched lesson is not shorter than a later one').toBeLessThan(later.height);
    });

    test('MYCOURSE-03 the completed line shows above the lesson list', async ({ page }) => {
        await open(page, '/screens/my-course/in-progress');
        const line = page.locator('[data-lessons-completed]');
        await expect(line).toBeVisible();
        await expect(line).toHaveText('7 of 25 completed');
        const lineBox = await line.boundingBox();
        const list = await page.locator('[data-lessons]').boundingBox();
        expect(list.y).toBeGreaterThanOrEqual(lineBox.y + lineBox.height - 1);
        expect(parseFloat(await styleOf(line, 'fontSize'))).toBeGreaterThanOrEqual(16);
    });

    test('SCREENS-08 on a computer the top bar is as it was: My course once, Sign out showing', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        const nav = page.locator('nav');
        await expect(nav.locator('a[data-my-course-phone]')).toBeHidden();
        await expect(nav.locator('a[data-preview-my-course]')).toBeVisible();
        const out = await nav.locator('button[data-preview-sign-out]').boundingBox();
        const name = await nav.locator('[data-preview-student]').boundingBox();
        expect(out.x, 'Sign out is not after the name').toBeGreaterThanOrEqual(name.x + name.width);
    });

    test('LESSON-06 the first question follows the sentence that introduces the questions', async ({ page }) => {
        await open(page, '/screens/lesson/intro/exercise/1');
        const lead = page.locator('[data-intro-lead]');
        await expect(lead).toBeVisible();
        const leadBox = await lead.boundingBox();
        const question = await page.locator('[data-exercise]').boundingBox();
        expect(question.y).toBeGreaterThanOrEqual(leadBox.y + leadBox.height - 1);
    });

    test('LESSON-05 on a computer my answer and the model answer sit side by side', async ({ page }) => {
        await open(page, '/screens/lesson/sample/feedback');
        const item = page.locator('[data-feedback-item][data-result="answered"]').first();
        const mine = await item.locator('[data-your-answer]').boundingBox();
        const model = await item.locator('[data-model-answer]').boundingBox();
        expect(model.y).toBeLessThan(mine.y + mine.height);
        expect(Math.abs(model.x - mine.x)).toBeGreaterThan(mine.width / 2);
    });

    test('LESSON-05 the example answer is not in a correct color, and my answer is no box to type in', async ({ page }) => {
        await open(page, '/screens/lesson/sample/exercise/1?picked=1');
        const correct = await styleOf(page.locator('[data-verdict="right"]'), 'backgroundColor');

        await open(page, '/screens/lesson/sample/feedback');
        const model = page.locator('[data-model-answer]').first();
        const background = await styleOf(model, 'backgroundColor');
        for (const [what, color] of [['the Correct tag', correct], ['wash', await themeColor(page, 'wash')], ['conditions', await themeColor(page, 'conditions')]]) {
            expect(background, `the example answer is in the color of ${what}`).not.toBe(color);
        }

        const mine = page.locator('[data-your-answer]').first();
        for (const side of ['borderTopWidth', 'borderBottomWidth']) {
            expect(parseFloat(await styleOf(mine, side)), `my answer has a ${side}`).toBe(0);
        }
    });

    test('LESSON-05 the review uses smaller words than a lesson; a choice shows its mark and my answer, a written answer no mark', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        const lessonText = parseFloat(await styleOf(page.locator('[data-lesson-text] p'), 'fontSize'));
        const lessonTitle = parseFloat(await styleOf(page.locator('main h1'), 'fontSize'));

        await open(page, '/screens/lesson/sample/feedback');
        expect(parseFloat(await styleOf(page.locator('[data-your-answer]'), 'fontSize')), 'my answer is not smaller than a lesson text').toBeLessThan(lessonText);
        expect(parseFloat(await styleOf(page.locator('[data-model-answer]'), 'fontSize')), 'the example answer is not smaller than a lesson text').toBeLessThan(lessonText);
        expect(parseFloat(await styleOf(page.locator('main h1'), 'fontSize')), 'the review heading is not smaller than a lesson title').toBeLessThan(lessonTitle);

        const lead = page.locator('[data-feedback-lead]');
        await expect(lead).toBeVisible();
        expect((await lead.boundingBox()).y).toBeGreaterThan((await page.locator('main h1').boundingBox()).y);

        // A right choice: its mark, its word, and under the question the answer I picked.
        const right = page.locator('[data-result="right"]');
        await expect(right.locator('[data-sign="check"]')).toBeVisible();
        const picked = right.locator('[data-picked-answer]');
        await expect(picked).toBeVisible();
        await expect(picked).toContainText('Your answer:');
        expect((await picked.boundingBox()).y).toBeGreaterThan((await right.locator('h2').boundingBox()).y);

        // A written answer: no mark and no word.
        const answered = page.locator('[data-result="answered"]').first();
        await expect(answered.locator('[data-sign]')).toHaveCount(0);
        await expect(answered.locator('[data-result-word]')).toHaveCount(0);
        await expect(page.locator('main').getByText('Answered', { exact: true })).toHaveCount(0);
        await expect(page.locator('[data-lesson-done] [data-sign="check"]')).toBeVisible();
    });
});

test.describe('A lesson on a laptop (spec)', () => {
    test.use({ viewport: LAPTOP });

    test('LESSON-12 a lesson shows the video, Start the exercises, the text, and Start the exercises again', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        await expect(page.locator('[data-video-end]')).toBeHidden();
        const buttons = page.locator('main a[data-start-exercises]');
        await expect(buttons).toHaveCount(2);
        await expect(buttons).toHaveText(['Start the exercises', 'Start the exercises']);

        await open(page, '/screens/lesson/intro');
        await expect(page.locator('main a[data-start-exercises]')).toHaveText(['Get started', 'Get started']);
        await open(page, '/screens/lesson/sample');

        const slot = await page.locator('[data-video-slot]').boundingBox();
        const first = await buttons.nth(0).boundingBox();
        const text = await page.locator('[data-lesson-text]').boundingBox();
        const second = await buttons.nth(1).boundingBox();
        expect(first.y, 'the first button is not under the video').toBeGreaterThanOrEqual(slot.y + slot.height - 1);
        expect(text.y, 'the text is not under the first button').toBeGreaterThanOrEqual(first.y + first.height - 1);
        expect(second.y, 'the second button is not under the text').toBeGreaterThanOrEqual(text.y + text.height - 1);

        // The reader's button, at the end of the text, opens the first exercise.
        await buttons.nth(1).click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/sample/exercise/1');
    });

    test('LESSON-08 the video is as wide as the content or as tall as the window, and fits it once scrolled to', async ({ page }) => {
        for (const path of ['/screens/lesson/sample', '/screens/lesson/sample/ended']) {
            await open(page, path);
            expect(await page.evaluate(() => window.scrollY)).toBe(0);
            const title = await page.locator('main h1').boundingBox();
            expect(title.y + title.height, `${path}: the title is not in view on opening`).toBeLessThanOrEqual(LAPTOP.height);

            // As wide as the page's content, unless the window's height stops it first.
            const content = await page.locator('main [data-lesson-page]').evaluate((el) => el.clientWidth);
            const video = page.locator('[data-video-slot]');
            const size = await video.boundingBox();
            expect(size.height, `${path}: the video is taller than the window`).toBeLessThanOrEqual(LAPTOP.height);
            expect(size.width >= content - 2 || size.height >= LAPTOP.height - 2, `${path}: the video is ${Math.round(size.width)} px wide in ${content} px of content`).toBe(true);

            // Scrolled to, the whole video is in the window.
            await video.scrollIntoViewIfNeeded();
            await expect(video, `${path}: the whole video does not fit the window`).toBeInViewport({ ratio: 1 });
            if (path.endsWith('ended')) {
                // Go to the exercises is directly under the video; it may need a scroll.
                const end = await page.locator('[data-video-end]').boundingBox();
                const slot = await video.boundingBox();
                expect(end.y, `${path}: the panel is not under the video`).toBeGreaterThanOrEqual(slot.y + slot.height - 1);
                expect(end.y - (slot.y + slot.height)).toBeLessThanOrEqual(32);
            }
        }
    });
});

test.describe('Doing a lesson (spec)', () => {
    test('LESSON-02 back and next move one exercise at a time', async ({ page }) => {
        await open(page, '/screens/lesson/sample');
        await page.locator('main a[data-start-exercises]').first().click();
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

        // More than color: the two verdicts read differently and carry different marks.
        const rightWords = (await right.innerText()).trim();
        const wrongWords = (await wrong.innerText()).trim();
        expect(rightWords.length).toBeGreaterThan(0);
        expect(rightWords).not.toBe(wrongWords);
        await expect(right.locator('[data-sign="check"]')).toBeVisible();
        await wrongOption.click();
        await expect(wrong.locator('[data-sign="cross"]')).toBeVisible();
    });

    test('LESSON-03 the click-through shows a correct and a wrong answer picked', async ({ page }) => {
        await open(page, '/screens/lesson/sample/exercise/1?picked=1');
        await expect(page.locator('[data-verdict="right"]')).toBeVisible();
        await expect(page.locator('[data-verdict="wrong"]:visible')).toHaveCount(0);

        await open(page, '/screens/lesson/sample/exercise/1?picked=0');
        await expect(page.locator('[data-verdict="wrong"]:visible')).toHaveCount(1);
        await expect(page.locator('[data-verdict="right"]')).toBeHidden();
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

    test('LESSON-06 the stage of life shows its Other box only when Other is picked', async ({ page }) => {
        await open(page, '/screens/lesson/intro/exercise/1');
        const other = page.locator('[data-life-stage] input[type="text"]');
        await expect(other).toBeHidden();
        await page.locator('[data-life-stage] input[value="other"]').check();
        await expect(other).toBeVisible();
        await other.fill('Kollel');
        await page.locator('[data-life-stage] input[value="student"]').check();
        await expect(other).toBeHidden();
    });

    test('LESSON-06 the first lesson cannot finish until the pledge is ticked', async ({ page }) => {
        await open(page, '/screens/lesson/intro/exercise/5');
        await page.locator('main form button[type="submit"]').click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/intro/exercise/5');
        await page.locator('main input[type="checkbox"]').check();
        await page.locator('main form button[type="submit"]').click();
        await expect(page).toHaveURL(COURSE + '/screens/lesson/intro/feedback');
        await expect(page.locator('[data-lesson-done]')).toBeVisible();
    });

    test('LESSON-11 the sugya example goes away when I type', async ({ page }) => {
        await open(page, '/screens/lesson/intro/exercise/3');
        const box = page.locator('main input[type="text"]');
        await expect(box).toHaveAttribute('placeholder', 'For example: Moed Katan, daf bet, amud alef');
        expect(await box.evaluate((el) => el.matches(':placeholder-shown'))).toBe(true);
        await expect(box).toHaveValue('');
        await box.fill('B');
        expect(await box.evaluate((el) => el.matches(':placeholder-shown')), 'the example still shows').toBe(false);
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
    // Each test opens all 22 screens; at one worker a page takes about 1.5s, so the
    // 30s default is too short. What the tests check is unchanged.
    test.setTimeout(120000);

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
            '[data-goal]', '[data-lesson]', '[data-lesson-label]', '[data-lesson-about]', '[data-your-answer]', '[data-model-answer]',
            '[data-result-word]', '[data-goal-note]', '[data-video-end] a', '[data-preview-student]', '[data-preview-tag]',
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
