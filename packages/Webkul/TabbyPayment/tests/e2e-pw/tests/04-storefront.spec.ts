import { test, expect } from "../setup";
import {
    addProductToCart,
    placeOrderWithTabbyPayment,
    proceedToCheckout,
    registerAndLoginCustomer,
    selectCurrency,
} from "../utils/customer";
import { openProductPage, testProduct } from "../utils/tabby";

test.describe("Tabby Storefront Widgets", () => {
    test("shows the instalment promo on a product page in a currency tabby accepts", async ({ shopPage }) => {
        const product = testProduct();

        await selectCurrency(shopPage, "AED");

        await openProductPage(shopPage, product.name);

        await expect(
            shopPage.locator("script#v-tabby-promotion-template"),
        ).toBeAttached({ timeout: 30000 });
    });

    test("hides the instalment promo in a currency tabby does not accept", async ({ shopPage }) => {
        const product = testProduct();

        await selectCurrency(shopPage, "USD");

        await openProductPage(shopPage, product.name);

        await expect(
            shopPage.locator("script#v-tabby-promotion-template"),
        ).toHaveCount(0);
    });

    test("shows the cart promo in a currency tabby accepts", async ({ shopPage }) => {
        const product = testProduct();

        await selectCurrency(shopPage, "AED");
        await addProductToCart(shopPage, product.name);

        await shopPage.goto("checkout/cart", {
            waitUntil: "domcontentloaded",
        });

        await expect(
            shopPage.locator("script#v-tabby-promotion-template"),
        ).toBeAttached({ timeout: 30000 });
    });

    test("still offers tabby as a payment method in a currency it does not accept", async ({ shopPage }) => {
        test.setTimeout(180000);

        const product = testProduct();

        await registerAndLoginCustomer(shopPage);
        await selectCurrency(shopPage, "USD");
        await addProductToCart(shopPage, product.name);
        await proceedToCheckout(shopPage);

        await expect(
            shopPage.locator('input[name="payment[method]"]#tabbypayment'),
        ).toHaveCount(1);
    });

    test("tells the shopper why when tabby is placed in a currency it does not accept", async ({ shopPage }) => {
        test.setTimeout(180000);

        const product = testProduct();

        await registerAndLoginCustomer(shopPage);
        await selectCurrency(shopPage, "USD");
        await addProductToCart(shopPage, product.name);
        await proceedToCheckout(shopPage);
        await placeOrderWithTabbyPayment(shopPage);

        await shopPage.waitForURL("**/checkout/cart", { timeout: 60000 });

        await expect(shopPage.locator("body")).toContainText(
            /cannot be paid in this currency/i,
            { timeout: 30000 },
        );
    });
});
