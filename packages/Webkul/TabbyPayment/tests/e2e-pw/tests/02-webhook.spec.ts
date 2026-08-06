import { test, expect } from "../setup";
import {
    countWebhookRows,
    generateWebhook,
    openWebhooksPage,
} from "../utils/admin";

test.describe("Tabby Webhooks", () => {
    test("shows the webhook screen from the admin menu", async ({
        adminPage,
    }) => {
        await openWebhooksPage(adminPage);

        await expect(
            adminPage.getByText(/tabby webhook/i).first(),
        ).toBeVisible();

        await expect(
            adminPage.getByRole("link", { name: /generate webhook/i }),
        ).toBeVisible();
    });

    test("registers a webhook and lists it", async ({ adminPage }) => {
        await generateWebhook(adminPage);

        await expect(adminPage).toHaveURL(/admin\/tabbypayment\/webhooks/);

        await expect(
            adminPage.getByText(/tabbypayment\/sandbox-notification/i).first(),
        ).toBeVisible({ timeout: 30000 });
    });

    test("marks the registered webhook as a test endpoint", async ({
        adminPage,
    }) => {
        await openWebhooksPage(adminPage);

        const row = adminPage
            .locator(".row")
            .filter({ hasText: /sandbox-notification/i })
            .first();

        await expect(row).toBeVisible({ timeout: 30000 });
        await expect(row).toContainText(/test/i);
    });

    test("keeps the registration after a reload", async ({ adminPage }) => {
        expect(await countWebhookRows(adminPage)).toBeGreaterThan(0);
    });
});
