import { test as base, expect, type Page } from "@playwright/test";
import { fillInTinymce } from "./utils/tinymce";

type AdminFixtures = {
    adminPage: Page;
    shopPage: Page;
};

export const test = base.extend<AdminFixtures>({
    adminPage: async ({ page }, use) => {
        const adminCredentials = {
            email: "admin@example.com",
            password: "admin123",
        };

        await page.goto("http://127.0.0.1:8000/admin");
        await page.fill('input[name="email"]', adminCredentials.email);
        await page.fill('input[name="password"]', adminCredentials.password);
        await page.press('input[name="password"]', "Enter");

        await page.waitForURL("**/admin/dashboard");

        (page as any).fillInTinymce = (
            iframeSelector: string,
            content: string,
        ) => fillInTinymce(page, iframeSelector, content);

        await use(page);
    },
    shopPage: async ({ browser }, use) => {
        const context = await browser.newContext({
            baseURL: "http://127.0.0.1:8000",
        });
        const page = await context.newPage();
        await use(page);
    },
});

export { expect };
