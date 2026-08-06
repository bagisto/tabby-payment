import { test, expect } from "../setup";
import { openLatestOrder, refundLatestOrder } from "../utils/admin";
import {
    SCENARIO,
    SUCCESS_PAGE_URL,
    chooseScenario,
    reachHostedPage,
    settlementFor,
} from "../utils/tabby";

test.describe("Tabby Orders", () => {
    test.describe.configure({ timeout: 240000 });

    test("records the order against the tabby payment method", async ({
        adminPage,
        shopPage,
    }) => {
        await reachHostedPage(adminPage, shopPage);
        await chooseScenario(shopPage, SCENARIO.approve);

        await expect(shopPage).toHaveURL(SUCCESS_PAGE_URL, { timeout: 60000 });

        await openLatestOrder(adminPage);

        await expect(adminPage.locator("body")).toContainText(
            /pay in 4, no interest, no fees/i,
        );
    });

    test("leaves the order in a paid state and invoices it", async ({
        adminPage,
        shopPage,
    }) => {
        await reachHostedPage(adminPage, shopPage);
        await chooseScenario(shopPage, SCENARIO.approve);

        await expect(shopPage).toHaveURL(SUCCESS_PAGE_URL, { timeout: 60000 });

        await openLatestOrder(adminPage);

        await expect(adminPage.locator("body")).toContainText(
            /processing|completed/i,
        );

        await expect(
            adminPage.locator('a[href*="admin/sales/invoices/view/"]').first(),
        ).toBeAttached({ timeout: 30000 });
    });

    test("sends a refund raised in admin through to tabby", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        await chooseScenario(shopPage, SCENARIO.approve);

        await expect(shopPage).toHaveURL(SUCCESS_PAGE_URL, { timeout: 60000 });

        const before = await settlementFor(shopPage, paymentId);

        expect(before.refunds).toEqual(0);

        await refundLatestOrder(adminPage);

        const after = await settlementFor(shopPage, paymentId);

        expect(after.refunds).toEqual(1);
    });
});
