import { test, expect } from '@playwright/test';

/**
 * Smoke tests — no authentication or DB seeding required.
 * Confirms the app boots and the public + auth entry pages render.
 */

test('welcome page loads', async ({ page }) => {
    const response = await page.goto('/');
    expect(response?.ok()).toBeTruthy();
});

test('login page renders the login form', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('input[name="email"]')).toBeVisible();
    await expect(page.locator('input[name="password"]')).toBeVisible();
});

test('unauthenticated dashboard access redirects to login', async ({ page }) => {
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login$/);
});
