import { test, expect } from "../setup";
import {
    CART_PAGE_URL,
    SCENARIO,
    SUCCESS_PAGE_URL,
    chooseScenario,
    countCustomerOrders,
    deliverLateNotification,
    openHostedPage,
    reachHostedPage,
    readSettlement,
    settlementFor,
} from "../utils/tabby";

test.describe("Tabby Hosted Page Scenarios", () => {
    test.describe.configure({ timeout: 240000 });

    test("approving places the order and thanks the shopper", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        await chooseScenario(shopPage, SCENARIO.approve);

        await expect(shopPage).toHaveURL(SUCCESS_PAGE_URL, { timeout: 60000 });

        await expect(shopPage.locator("body")).toContainText(
            /thank you for your order/i,
        );

        const settlement = await settlementFor(shopPage, paymentId);

        expect(settlement.captures).toEqual(1);
    });

    test("approving then closing the tab still places the order", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        expect(await countCustomerOrders(shopPage)).toEqual(0);

        await openHostedPage(shopPage, paymentId);
        await chooseScenario(shopPage, SCENARIO.approveTabClosed);

        await expect(shopPage).toHaveURL(/tabbypayment\/mock\/checkout/);

        const settlement = await readSettlement(shopPage);

        expect(settlement.captures).toEqual(1);

        expect(await countCustomerOrders(shopPage)).toEqual(1);
    });

    test("approving without a notification still places the order on return", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        await chooseScenario(shopPage, SCENARIO.approveNoWebhook);

        await expect(shopPage).toHaveURL(SUCCESS_PAGE_URL, { timeout: 60000 });

        expect(await countCustomerOrders(shopPage)).toEqual(1);

        const settlement = await settlementFor(shopPage, paymentId);

        expect(settlement.captures).toEqual(1);
    });

    test("a notification arriving late captures nothing a second time", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        await chooseScenario(shopPage, SCENARIO.approveNoWebhook);

        await expect(shopPage).toHaveURL(SUCCESS_PAGE_URL, { timeout: 60000 });

        await openHostedPage(shopPage, paymentId);
        await deliverLateNotification(shopPage, paymentId);

        const settlement = await readSettlement(shopPage);

        expect(settlement.captures).toEqual(1);

        expect(await countCustomerOrders(shopPage)).toEqual(1);
    });

    test("the same notification delivered twice places one order", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        await chooseScenario(shopPage, SCENARIO.approveDuplicateWebhook);

        await expect(shopPage).toHaveURL(SUCCESS_PAGE_URL, { timeout: 60000 });

        const settlement = await settlementFor(shopPage, paymentId);

        expect(settlement.captures).toEqual(1);

        expect(await countCustomerOrders(shopPage)).toEqual(1);
    });

    test("a rejected payment places no order", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        await chooseScenario(shopPage, SCENARIO.reject);

        await expect(shopPage).toHaveURL(CART_PAGE_URL, { timeout: 60000 });

        const settlement = await settlementFor(shopPage, paymentId);

        expect(settlement.captures).toEqual(0);

        expect(await countCustomerOrders(shopPage)).toEqual(0);
    });

    test("a cancelled payment places no order", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        await chooseScenario(shopPage, SCENARIO.cancel);

        await expect(shopPage).toHaveURL(CART_PAGE_URL, { timeout: 60000 });

        const settlement = await settlementFor(shopPage, paymentId);

        expect(settlement.captures).toEqual(0);

        expect(await countCustomerOrders(shopPage)).toEqual(0);
    });

    test("returning to success without authorising is refused", async ({
        adminPage,
        shopPage,
    }) => {
        const { paymentId } = await reachHostedPage(adminPage, shopPage);

        await chooseScenario(shopPage, SCENARIO.unauthorizedReturn);

        await expect(shopPage).toHaveURL(CART_PAGE_URL, { timeout: 60000 });

        const settlement = await settlementFor(shopPage, paymentId);

        expect(settlement.captures).toEqual(0);

        expect(await countCustomerOrders(shopPage)).toEqual(0);
    });
});
