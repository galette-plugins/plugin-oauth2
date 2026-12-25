/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

import { test, expect, type Page } from '@playwright/test';

/**
 * An application set up for version 3 of the plugin, left as it is
 *
 * Members sign in and agree on the pages of Galette, that the former addresses lead to.
 */
const baseUrl = process.env.E2E_BASE_URL || 'http://127.0.0.1:8090';
const clientId = 'galette_cli';
const redirectUri = `${baseUrl}/plugins/oauth2/test-callback`;
const login = 'leia.organa';

function getAuthorizationUrl(state: string, client = clientId): string {
  const params = new URLSearchParams({
    response_type: 'code',
    client_id: client,
    redirect_uri: redirectUri,
    scope: 'member member:localization',
    state,
  });
  return `${baseUrl}/plugins/oauth2/authorize?${params.toString()}`;
}

async function signIn(page: Page): Promise<void> {
  await expect(page).toHaveURL(/\/login$/);
  await page.locator('input#login').fill(login);
  await page.locator('input#password').fill('Biscuit-E2E-42!');
  await page.locator('input#password').press('Enter');
}

test.describe('OAuth2 Plugin', () => {

  test('Complete OAuth2 authorization code flow', async ({ page, playwright }) => {
    await page.goto(getAuthorizationUrl('first-state'));
    await signIn(page);

    await expect(page).toHaveURL(/\/oauth\/authorize/);
    await expect(page.getByText('CLI for testing').first()).toBeVisible();
    await page.locator('button[name="authorize"]').click();

    await page.waitForURL(/\/plugins\/oauth2\/test-callback/);
    const params = new URL(page.url()).searchParams;
    expect(params.get('state')).toBe('first-state');
    const code = params.get('code');
    expect(code).toBeTruthy();

    // the application is another computer: it does not share the session of the member
    const application = await playwright.request.newContext();
    const tokenResponse = await application.post(`${baseUrl}/plugins/oauth2/access_token`, {
      form: {
        grant_type: 'authorization_code',
        code: code!,
        redirect_uri: redirectUri,
        client_id: clientId,
        client_secret: 'cli-secret-for-tests',
      },
    });
    expect(tokenResponse.ok(), await tokenResponse.text()).toBeTruthy();
    const tokens = await tokenResponse.json();
    expect(tokens.token_type).toBe('Bearer');

    const userResponse = await application.get(`${baseUrl}/plugins/oauth2/user`, {
      headers: { 'Authorization': `Bearer ${tokens.access_token}` },
    });
    expect(userResponse.ok(), await userResponse.text()).toBeTruthy();
    const user = await userResponse.json();
    expect(user).toHaveProperty('id');
    expect(user).toHaveProperty('due_date');
    expect(user.username).toBe(login);
    await application.dispose();

    // the application did not tell who it is: Galette remembers, and asks before logging out
    await page.goto(`${baseUrl}/plugins/oauth2/logout`);
    await expect(page).toHaveURL(/\/oauth\/logout\?client_id=galette_cli/);
    // nothing answers there, and redirections cannot be mocked: only check that the member is sent back
    const back = page.waitForRequest('http://127.0.0.1/bye');
    await page.locator('form[action*="/oauth/logout"] button[type="submit"]').click();
    await back;

    // already agreed; in another tab, for the previous one may still be loading
    const tab = await page.context().newPage();
    await tab.goto(getAuthorizationUrl('second-state'));
    await signIn(tab);
    await tab.waitForURL(/\/plugins\/oauth2\/test-callback.*second-state/);
  });

  test('Shows error for an application that has not been imported', async ({ page }) => {
    const response = await page.goto(getAuthorizationUrl('test-invalid', 'invalid_client_does_not_exist'));

    expect(response?.status()).toBe(400);
    await expect(page.locator('.ui.red.message')).toContainText('Applications must be imported in Galette');
  });

});
