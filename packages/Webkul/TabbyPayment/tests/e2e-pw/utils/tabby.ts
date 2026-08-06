import { expect, type Page } from "@playwright/test";
import { generateWebhook } from "./admin";
import {
    addProductToCart,
    expectAcceptedCurrency,
    flashMessages,
    placeOrderWithTabbyPayment,
    proceedToCheckout,
    registerAndLoginCustomer,
    selectCurrency,
    type TestCustomer,
} from "./customer";
import { testProduct, type TestProduct } from "./fixtures";

export { testProduct, type TestProduct };

export const HOSTED_PAGE_URL = /tabbypayment\/mock\/checkout/;

export const SUCCESS_PAGE_URL = /checkout\/onepage\/success/;

export const CART_PAGE_URL = /checkout\/cart/;

export const SCENARIO = {
    approve: "tabby-mock-approve",
    approveTabClosed: "tabby-mock-approve-tab-closed",
    approveNoWebhook: "tabby-mock-approve-no-webhook",
    approveDuplicateWebhook: "tabby-mock-approve-duplicate-webhook",
    reject: "tabby-mock-reject",
    cancel: "tabby-mock-cancel",
    unauthorizedReturn: "tabby-mock-unauthorized-return",
};

export type HostedPayment = {
    paymentId: string;
    referenceId: string;
    status: string;
    amount: string;
};

export type Settlement = {
    captures: number;
    refunds: number;
};

export async function waitForHostedPage(page: Page): Promise<void> {
    await page.waitForURL(
        (url) => HOSTED_PAGE_URL.test(url.href) || CART_PAGE_URL.test(url.href),
        { timeout: 60000 },
    );

    if (!CART_PAGE_URL.test(page.url())) {
        return;
    }

    const messages = await flashMessages(page);

    throw new Error(
        `Tabby sent the shopper back to the cart instead of its hosted page: ${
            messages.join(" | ") || "nothing was flashed"
        }`,
    );
}

export async function reachHostedPage(
    adminPage: Page,
    shopPage: Page,
): Promise<HostedPayment & { customer: TestCustomer; product: TestProduct }> {
    const product = testProduct();

    const customer = await registerAndLoginCustomer(shopPage);

    await selectCurrency(shopPage, "AED");
    await expectAcceptedCurrency(shopPage);

    await addProductToCart(shopPage, product.name);
    await proceedToCheckout(shopPage);
    await placeOrderWithTabbyPayment(shopPage);

    await waitForHostedPage(shopPage);

    if (await shopPage.locator("#tabby-mock-no-webhook").count()) {
        await generateWebhook(adminPage);

        await shopPage.reload({ waitUntil: "domcontentloaded" });

        await expect(shopPage.locator("#tabby-mock-no-webhook")).toHaveCount(0);
    }

    return { ...(await readHostedPayment(shopPage)), customer, product };
}

export async function openProductPage(
    page: Page,
    productName: string,
): Promise<void> {
    await page.goto(`/${productName}`, { waitUntil: "domcontentloaded" });

    const onProductPage = await page
        .getByRole("button", { name: /add to cart/i })
        .first()
        .isVisible()
        .catch(() => false);

    if (onProductPage) {
        return;
    }

    await page.goto("/", { waitUntil: "domcontentloaded" });
    await page.getByPlaceholder("Search products here").fill(productName);
    await page.keyboard.press("Enter");

    const productLink = page
        .getByRole("link", { name: new RegExp(productName, "i") })
        .first();

    await productLink.waitFor({ state: "visible", timeout: 30000 });

    await Promise.all([
        page.waitForLoadState("domcontentloaded"),
        productLink.click(),
    ]);
}

export async function readHostedPayment(page: Page): Promise<HostedPayment> {
    const read = async (id: string) =>
        (await page.locator(`#${id}`).innerText()).trim();

    return {
        paymentId: await read("tabby-mock-payment-id"),
        referenceId: await read("tabby-mock-reference-id"),
        status: await read("tabby-mock-status"),
        amount: await read("tabby-mock-amount"),
    };
}

export async function chooseScenario(page: Page, id: string): Promise<void> {
    const button = page.locator(`#${id}`);

    await button.waitFor({ state: "visible", timeout: 30000 });

    await button.click();

    await page.waitForFunction(
        (scenarioId) => !document.getElementById(scenarioId),
        id,
        { timeout: 60000 },
    );
}

export async function openHostedPage(
    page: Page,
    paymentId: string,
): Promise<void> {
    await page.goto(`tabbypayment/mock/checkout?payment_id=${paymentId}`, {
        waitUntil: "domcontentloaded",
    });
}

export async function readSettlement(page: Page): Promise<Settlement> {
    const read = async (id: string) =>
        Number((await page.locator(`#${id}`).innerText()).trim());

    return {
        captures: await read("tabby-mock-captured"),
        refunds: await read("tabby-mock-refunded"),
    };
}

export async function settlementFor(
    page: Page,
    paymentId: string,
): Promise<Settlement> {
    await openHostedPage(page, paymentId);

    return readSettlement(page);
}

export async function deliverLateNotification(
    page: Page,
    paymentId: string,
): Promise<void> {
    const button = page.locator("#tabby-mock-deliver");

    await button.waitFor({ state: "visible", timeout: 30000 });

    await Promise.all([
        page.waitForResponse(
            (response) =>
                response.url().includes("tabbypayment/mock/deliver") &&
                response.request().method() === "POST",
            { timeout: 60000 },
        ),
        button.click(),
    ]);

    await openHostedPage(page, paymentId);
}

export async function countCustomerOrders(page: Page): Promise<number> {
    const response = await page.request.get("customer/account/orders", {
        headers: {
            "X-Requested-With": "XMLHttpRequest",
            Accept: "application/json",
        },
    });

    expect(response.ok()).toBeTruthy();

    const body = await response.json();

    return (body.records ?? []).length;
}
