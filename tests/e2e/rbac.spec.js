import { test, expect } from '@playwright/test';

/**
 * RBAC end-to-end coverage.
 *
 * Relies on the seeded default users:
 *   - Admin: admin@admin.com / admin123!
 *   - HR:    hr@hr.com / hr123!
 * and self-registration (which assigns the Employee role).
 *
 * HTTP status is asserted via page.request.get() (which shares the logged-in
 * browser cookies) rather than page.goto(), whose return value is null for
 * some same-origin navigations.
 */

async function login(page, email, password) {
    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', password);
    await page.click('button[type="submit"]');
    await page.waitForURL(/\/dashboard$/);
}

async function expectStatus(page, path, status) {
    const res = await page.request.get(path);
    expect(res.status(), `GET ${path}`).toBe(status);
}

test.describe('Admin', () => {
    test('can reach access-control screens and sees the Access Control nav', async ({ page }) => {
        await login(page, 'admin@admin.com', 'admin123!');

        for (const path of ['/roles', '/permissions', '/user-roles', '/employees', '/payroll']) {
            await expectStatus(page, path, 200);
        }

        // Access-control nav links are present.
        await page.goto('/dashboard');
        await expect(page.locator('a[href$="/roles"]')).toHaveCount(1);
        await expect(page.locator('a[href$="/user-roles"]')).toHaveCount(1);
    });
});

test.describe('HR', () => {
    test('can reach HR screens but is blocked from access-control screens', async ({ page }) => {
        await login(page, 'hr@hr.com', 'hr123!');

        for (const path of ['/employees', '/payroll', '/employee-loans', '/holidays']) {
            await expectStatus(page, path, 200);
        }
        for (const path of ['/roles', '/permissions', '/user-roles']) {
            await expectStatus(page, path, 403);
        }

        // Access-control nav is hidden for HR.
        await page.goto('/dashboard');
        await expect(page.locator('a[href$="/roles"]')).toHaveCount(0);
        await expect(page.locator('a[href$="/permissions"]')).toHaveCount(0);
        await expect(page.locator('a[href$="/user-roles"]')).toHaveCount(0);
    });
});

test.describe('Employee (self-registered)', () => {
    test('is limited to self-service and blocked from HR screens', async ({ page }) => {
        const email = `rbac-emp-${Date.now()}@example.com`;

        // Register — this assigns the Employee role and logs in.
        await page.goto('/register');
        await page.fill('input[name="firstName"]', 'Rbac');
        await page.fill('input[name="lastName"]', 'Employee');
        await page.fill('input[name="email"]', email);
        await page.fill('input[name="password"]', 'password123!');
        await page.fill('input[name="password_confirmation"]', 'password123!');
        await page.click('button[type="submit"]');
        await page.waitForURL(/\/dashboard$/);

        for (const path of ['/leave-requests', '/payslips', '/attendance']) {
            await expectStatus(page, path, 200);
        }
        for (const path of ['/employees', '/payroll', '/employee-loans', '/roles']) {
            await expectStatus(page, path, 403);
        }

        // Admin/HR nav sections are hidden for a plain employee.
        await page.goto('/dashboard');
        await expect(page.locator('a[href$="/employees"]')).toHaveCount(0);
        await expect(page.locator('a[href$="/roles"]')).toHaveCount(0);
    });
});
