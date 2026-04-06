import { test, expect } from "../setup.ts";
import { TabbyPaymentSettings } from "../utils/admin.ts";
import {
    registerAndLoginCustomer,
    selectCurrency,
    createSimpleProduct,
    addProductToCart,
    proceedToCheckout,
    placeOrderWithTabbyPayment,
} from "../utils/customer.ts";

test("tabby payment settings configuration", async ({ adminPage }) => {
    await TabbyPaymentSettings(adminPage);

    /**
     * Expect the success message should be visible
     */
    await expect(
        adminPage.getByText("Configuration saved successfully").first(),
    ).toBeVisible();
});

test("applies Tabby Payment on purchase", async ({ adminPage, shopPage }) => {
    test.setTimeout(120000);

    const product = await createSimpleProduct(adminPage);

    /**
     * Wait for product to be indexed/available in storefront
     */
    await adminPage.waitForTimeout(2000);

    await registerAndLoginCustomer(shopPage);

    // Select AED currency on the storefront immediately after login
    await selectCurrency(shopPage, "AED");

    /**
     * Add product to cart on storefront
     */
    await addProductToCart(shopPage, product.name);

    /**
     * Proceed to checkout
     */
    await proceedToCheckout(shopPage);

    await placeOrderWithTabbyPayment(shopPage);
});
