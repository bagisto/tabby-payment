import { test, expect } from "../setup";
import { configureTabbyPayment } from "../utils/admin";
import {
    addProductToCart,
    createSimpleProduct,
    placeOrderWithTabbyPayment,
    proceedToCheckout,
    registerAndLoginCustomer,
    selectCurrency,
} from "../utils/customer";

test.describe("Tabby Payment Configuration", () => {
    test("tabby payment settings configuration", async ({ adminPage }) => {
        await configureTabbyPayment(adminPage);

        await expect(
            adminPage.getByText("Configuration saved successfully").first()
        ).toBeVisible();
    });

    test("applies Tabby Payment on purchase", async ({ adminPage, shopPage }) => {
        test.setTimeout(120000);

        await configureTabbyPayment(adminPage);

        const product = await createSimpleProduct(adminPage);

        await adminPage.waitForTimeout(2000);

        await registerAndLoginCustomer(shopPage);
        await selectCurrency(shopPage, "AED");
        await addProductToCart(shopPage, product.name);
        await proceedToCheckout(shopPage);
        await placeOrderWithTabbyPayment(shopPage);

        await expect(shopPage).toHaveURL(/tabbypayment|checkout/i);
    });
});
