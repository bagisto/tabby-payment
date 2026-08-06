import { test, expect } from "../setup";
import { reachHostedPage } from "../utils/tabby";

test.describe("Tabby Checkout Redirect", () => {
    test.describe.configure({ timeout: 180000 });

    test("sends the shopper to tabby with the payment it created", async ({
        adminPage,
        shopPage,
    }) => {
        const payment = await reachHostedPage(adminPage, shopPage);

        expect(payment.paymentId).not.toEqual("");
        expect(payment.referenceId).toMatch(/^\d+$/);
        expect(payment.status).toEqual("CREATED");
    });

    test("hands tabby the cart total to be paid", async ({
        adminPage,
        shopPage,
    }) => {
        const payment = await reachHostedPage(adminPage, shopPage);

        const figures = payment.amount.match(/\d[\d,]*(?:\.\d+)?/g) ?? [];

        const amount = Number(
            (figures[figures.length - 1] ?? "").replace(/,/g, ""),
        );

        expect(amount).toBeGreaterThan(0);
    });

    test("offers every scenario tabby can answer with", async ({
        adminPage,
        shopPage,
    }) => {
        await reachHostedPage(adminPage, shopPage);

        for (const id of [
            "tabby-mock-approve",
            "tabby-mock-approve-tab-closed",
            "tabby-mock-approve-no-webhook",
            "tabby-mock-approve-duplicate-webhook",
            "tabby-mock-reject",
            "tabby-mock-cancel",
            "tabby-mock-unauthorized-return",
        ]) {
            await expect(shopPage.locator(`#${id}`)).toBeVisible();
        }
    });

    test("does not warn about a missing webhook once one is registered", async ({
        adminPage,
        shopPage,
    }) => {
        await reachHostedPage(adminPage, shopPage);

        await expect(shopPage.locator("#tabby-mock-no-webhook")).toHaveCount(0);
    });
});
