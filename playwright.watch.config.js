import base from './playwright.config.js';

/**
 * The first three browser tests of the course screens test plan, in a browser you
 * can see, slowed down so each step can be followed (docs/spec/course-screens.md).
 *
 *   npx playwright test --config playwright.watch.config.js
 *
 * The tests are the ones tagged @watch in tests/e2e/course-screens.spec.js.
 */
export default {
    ...base,
    grep: /@watch/,
    workers: 1,
    use: {
        ...base.use,
        headless: false,
        launchOptions: { slowMo: 700 },
    },
};
