import { test, expect } from "../setup";
import {
    TABBY_CURRENCIES,
    channelCurrencyCodes,
    configureTabbyPayment,
    hasCurrency,
    openPaymentMethodsPage,
} from "../utils/admin";

test.describe("Tabby Payment Configuration", () => {
    test("offers every currency tabby accepts on the current channel", async ({
        adminPage,
    }) => {
        const enabled = await channelCurrencyCodes(adminPage);

        for (const currency of TABBY_CURRENCIES) {
            expect(hasCurrency(enabled, currency)).toBe(true);
        }
    });

    test("saves the tabby payment settings", async ({ adminPage }) => {
        await configureTabbyPayment(adminPage);

        await openPaymentMethodsPage(adminPage);

        await expect(
            adminPage.locator(
                'input[type="checkbox"][name="sales[payment_methods][tabbypayment][active]"]',
            ),
        ).toBeChecked();
    });

    test("keeps the saved settings on reload", async ({ adminPage }) => {
        await openPaymentMethodsPage(adminPage);

        await expect(
            adminPage.locator(
                'input[name="sales[payment_methods][tabbypayment][title]"]',
            ),
        ).toHaveValue("Pay in 4, No interest, No fees");

        await expect(
            adminPage.locator(
                'input[name="sales[payment_methods][tabbypayment][merchant_code]"]',
            ),
        ).toHaveValue("RSDGTgf5Y");
    });

    test("offers the mock mode fields the simulated gateway runs on", async ({
        adminPage,
    }) => {
        await openPaymentMethodsPage(adminPage);

        await expect(
            adminPage.locator(
                'input[type="checkbox"][name="sales[payment_methods][tabbypayment][mock_mode]"]',
            ),
        ).toBeChecked();

        await expect(
            adminPage.locator(
                'input[type="hidden"][name="sales[payment_methods][tabbypayment][mock_webhook_delivery]"]',
            ),
        ).toBeAttached();

        await expect(
            adminPage.locator(
                'input[type="hidden"][name="sales[payment_methods][tabbypayment][mock_rejection_reason]"]',
            ),
        ).toBeAttached();
    });
});
