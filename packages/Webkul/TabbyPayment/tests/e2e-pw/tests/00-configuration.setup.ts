import { test as setup, expect } from "../setup";
import {
    TABBY_CURRENCIES,
    channelCurrencyCodes,
    configureTabbyPayment,
    createCurrency,
    createExchangeRate,
    enableChannelCurrencies,
    generateWebhook,
    openPaymentMethodsPage,
    openWebhooksPage,
} from "../utils/admin";
import { createSimpleProduct } from "../utils/customer";
import { readFixtures, saveFixtures } from "../utils/fixtures";

setup("offers the currencies tabby accepts on the current channel", async ({
    adminPage,
}) => {
    setup.setTimeout(240000);

    for (const currency of TABBY_CURRENCIES) {
        await createCurrency(adminPage, currency);
        await createExchangeRate(adminPage, currency);
    }

    await enableChannelCurrencies(adminPage, TABBY_CURRENCIES);

    const enabled = await channelCurrencyCodes(adminPage);

    for (const currency of TABBY_CURRENCIES) {
        expect(enabled).toContain(currency.name);
    }
});

setup("enables tabby payment from the admin panel", async ({ adminPage }) => {
    await configureTabbyPayment(adminPage);

    await expect(
        adminPage.getByText(/configuration saved successfully/i).first(),
    ).toBeVisible({ timeout: 30000 });

    await openPaymentMethodsPage(adminPage);

    await expect(
        adminPage.locator(
            'input[type="checkbox"][name="sales[payment_methods][tabbypayment][active]"]',
        ),
    ).toBeChecked();

    await expect(
        adminPage.locator(
            'input[type="checkbox"][name="sales[payment_methods][tabbypayment][mock_mode]"]',
        ),
    ).toBeChecked();
});

setup("registers the notification webhook", async ({ adminPage }) => {
    await generateWebhook(adminPage);

    await openWebhooksPage(adminPage);

    await expect(
        adminPage.getByText(/tabbypayment\/sandbox-notification/i).first(),
    ).toBeVisible({ timeout: 30000 });
});

setup("creates the product the suite buys", async ({ adminPage }) => {
    setup.setTimeout(240000);

    const product = await createSimpleProduct(adminPage);

    expect(product.name).not.toEqual("");

    saveFixtures({ product });

    expect(readFixtures().product.name).toEqual(product.name);
});
