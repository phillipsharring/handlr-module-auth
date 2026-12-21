/**
 * Auth module for handlr apps: the login, signup, forgot-password,
 * reset-password, verify-email and profile pages, and the auth-links and
 * login-modal components.
 *
 * Build-time: pagesDir/componentsDir for handlr-build to discover. The pages
 * use the app's `base` layout and its global toast template, and talk to the
 * module's backend routes (handlr-module-auth on Packagist).
 *
 * No `node:` imports: this file also loads in the browser.
 */

const root = new URL('..', import.meta.url).pathname;

export const auth = {
    name: 'auth',
    pagesDir: root + 'pages',
    componentsDir: root + 'components',

    defaults: {},

    config: {},

    // The pages wire themselves (HTMX attributes and small inline scripts),
    // so there's nothing to start. Kept for the module contract.
    init() {},
};
