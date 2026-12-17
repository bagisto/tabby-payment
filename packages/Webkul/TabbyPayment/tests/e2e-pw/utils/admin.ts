import { expect, type Page } from "@playwright/test";

export async function loginAsAdmin(page: Page) {
    const adminCredentials = {
        email: "admin@example.com",
        password: "admin123",
    };

    await page.goto("admin/login");
    await page.fill('input[name="email"]', adminCredentials.email);
    await page.fill('input[name="password"]', adminCredentials.password);
    await page.press('input[name="password"]', "Enter");
    await page.waitForURL("**/admin/dashboard");

    return adminCredentials;
}

export const PAYMENT_METHODS_PAGE = "admin/configuration/sales/payment_methods";

export async function openPaymentMethodsPage(adminPage: Page) {
    await adminPage.goto(PAYMENT_METHODS_PAGE, {
        waitUntil: "domcontentloaded",
    });

    await adminPage
        .locator(
            'input[type="checkbox"][name="sales[payment_methods][tabbypayment][active]"]',
        )
        .waitFor({ state: "attached", timeout: 60000 });
}

export async function configureTabbyPayment(adminPage: Page) {
    const tabbyConfig = {
        title: "Pay in 4, No interest, No fees",
        description: "Tabby Payment Gateway",
        merchantCode: "RSDGTgf5Y",
        testPublicKey: "RFGHDTIU56Y5R",
        testSecretKey: "asFDYHGSDFHJERTSY",
    };

    await openPaymentMethodsPage(adminPage);

    await enableToggle(adminPage, "active");
    await enableToggle(adminPage, "mock_mode");

    await fillField(adminPage, "title", tabbyConfig.title);
    await fillField(adminPage, "description", tabbyConfig.description);
    await fillField(adminPage, "merchant_code", tabbyConfig.merchantCode);
    await fillField(adminPage, "test_public", tabbyConfig.testPublicKey);
    await fillField(adminPage, "test_secret", tabbyConfig.testSecretKey);

    await selectField(adminPage, "mock_webhook_delivery", "inline");
    await selectField(adminPage, "mock_rejection_reason", "none");

    await Promise.all([
        adminPage.waitForResponse(
            (response) =>
                response.request().method() === "POST" &&
                response.url().includes("admin/configuration"),
        ),
        adminPage.getByRole("button", { name: "Save Configuration" }).click(),
    ]);
}

async function fillField(adminPage: Page, field: string, value: string) {
    const name = `sales[payment_methods][tabbypayment][${field}]`;

    const control = adminPage
        .locator(`input[name="${name}"], textarea[name="${name}"]`)
        .first();

    await control.waitFor({ state: "visible", timeout: 30000 });

    await control.fill(value);
}

async function enableToggle(adminPage: Page, field: string) {
    const name = `sales[payment_methods][tabbypayment][${field}]`;

    const checkbox = adminPage.locator(
        `input[type="checkbox"][name="${name}"]`,
    );

    await checkbox.waitFor({ state: "attached", timeout: 30000 });

    if (await checkbox.isChecked()) {
        return;
    }

    await adminPage.locator(`input[name="${name}"] + div`).last().click();

    await expect(checkbox).toBeChecked({ timeout: 10000 });
}

async function selectField(adminPage: Page, field: string, value: string) {
    const name = `sales[payment_methods][tabbypayment][${field}]`;

    const input = adminPage.locator(`input[type="hidden"][name="${name}"]`);

    await input.waitFor({ state: "attached", timeout: 20000 });

    if ((await input.inputValue()) !== value) {
        await adminPage.locator(`[role="combobox"][name="${name}"]`).click();

        await adminPage
            .locator(
                `[role="listbox"][id="${name}-options"] [role="option"][data-value="${value}"]`,
            )
            .click();
    }

    await expect(input).toHaveValue(value);
}

export type TestCurrency = {
    code: string;
    name: string;
    aliases: string[];
    symbol: string;
    decimal: string;
    rate: string;
};

export const TABBY_CURRENCIES: TestCurrency[] = [
    {
        code: "AED",
        name: "UAE Dirham",
        aliases: ["United Arab Emirates Dirham"],
        symbol: "د.إ",
        decimal: "2",
        rate: "3.67",
    },
    {
        code: "SAR",
        name: "Saudi Riyal",
        aliases: [],
        symbol: "﷼",
        decimal: "2",
        rate: "3.75",
    },
    {
        code: "KWD",
        name: "Kuwaiti Dinar",
        aliases: [],
        symbol: "د.ك",
        decimal: "3",
        rate: "0.31",
    },
];

export function currencyNamePattern(currency: TestCurrency): RegExp {
    const names = [currency.name, ...currency.aliases].map((name) =>
        name.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"),
    );

    return new RegExp(`^\\s*(${names.join("|")})\\s*$`);
}

export function hasCurrency(names: string[], currency: TestCurrency): boolean {
    const pattern = currencyNamePattern(currency);

    return names.some((name) => pattern.test(name));
}

export const CURRENCIES_PAGE = "admin/settings/currencies";
export const EXCHANGE_RATES_PAGE = "admin/settings/exchange-rates";
export const CHANNELS_PAGE = "admin/settings/channels";

async function gridContains(adminPage: Page, text: string | RegExp) {
    const row = adminPage.locator(".row p").filter({ hasText: text });

    await adminPage
        .locator(".row .shimmer")
        .first()
        .waitFor({ state: "detached", timeout: 30000 })
        .catch(() => null);

    await row
        .first()
        .waitFor({ state: "visible", timeout: 10000 })
        .catch(() => null);

    return (await row.count()) > 0;
}

export async function createCurrency(
    adminPage: Page,
    currency: TestCurrency,
): Promise<void> {
    await adminPage.goto(CURRENCIES_PAGE, { waitUntil: "domcontentloaded" });

    if (
        await gridContains(adminPage, new RegExp(`^\\s*${currency.code}\\s*$`))
    ) {
        return;
    }

    await adminPage
        .getByRole("button", { name: "Create Currency" })
        .first()
        .click();

    const code = adminPage.locator('input[name="code"]');

    await code.waitFor({ state: "visible", timeout: 30000 });

    const form = adminPage
        .locator("form")
        .filter({ has: adminPage.locator('input[name="code"]') })
        .first();

    await code.fill(currency.code);
    await form.locator('input[name="name"]').fill(currency.name);
    await form.locator('input[name="symbol"]').fill(currency.symbol);
    await form.locator('input[name="decimal"]').fill(currency.decimal);
    await form.locator('input[name="group_separator"]').fill(",");
    await form.locator('input[name="decimal_separator"]').fill(".");
    await form.locator('select[name="currency_position"]').selectOption("left");

    await adminPage.getByRole("button", { name: "Save Currency" }).click();

    await expect(
        adminPage.getByText(/currency created successfully/i).first(),
    ).toBeVisible({ timeout: 30000 });
}

export async function createExchangeRate(
    adminPage: Page,
    currency: TestCurrency,
): Promise<void> {
    await adminPage.goto(EXCHANGE_RATES_PAGE, {
        waitUntil: "domcontentloaded",
    });

    if (await gridContains(adminPage, currencyNamePattern(currency))) {
        return;
    }

    await adminPage
        .getByRole("button", { name: "Create Exchange Rate" })
        .first()
        .click();

    const target = adminPage.locator('select[name="target_currency"]');

    await target.waitFor({ state: "visible", timeout: 30000 });

    const option = target
        .locator("option")
        .filter({ hasText: currencyNamePattern(currency) })
        .first();

    await target.selectOption((await option.getAttribute("value")) as string);

    await adminPage.locator('input[name="rate"]').fill(currency.rate);

    await adminPage.getByRole("button", { name: "Save Exchange Rate" }).click();

    await expect(
        adminPage.getByText(/exchange rate created successfully/i).first(),
    ).toBeVisible({ timeout: 30000 });
}

export async function openChannelEditPage(adminPage: Page): Promise<void> {
    await Promise.all([
        adminPage.waitForResponse(
            (response) =>
                response.url().includes(CHANNELS_PAGE) &&
                response.request().headers()["x-requested-with"] ===
                    "XMLHttpRequest",
            { timeout: 30000 },
        ),
        adminPage.goto(CHANNELS_PAGE, { waitUntil: "domcontentloaded" }),
    ]);

    const edit = adminPage.locator("p.place-self-end span.icon-edit").first();

    await edit.waitFor({ state: "visible", timeout: 30000 });

    await Promise.all([
        adminPage.waitForURL("**/admin/settings/channels/edit/**", {
            timeout: 30000,
        }),
        edit.click(),
    ]);

    await adminPage
        .locator('input[type="checkbox"][name="currencies[]"]')
        .first()
        .waitFor({ state: "attached", timeout: 30000 });
}

export async function enableChannelCurrencies(
    adminPage: Page,
    currencies: TestCurrency[],
): Promise<void> {
    await openChannelEditPage(adminPage);

    for (const currency of currencies) {
        const label = adminPage
            .locator('label[for^="currencies_"]')
            .filter({ hasText: currencyNamePattern(currency) })
            .first();

        await label.waitFor({ state: "visible", timeout: 30000 });

        const checkbox = adminPage.locator(
            `input#${await label.getAttribute("for")}`,
        );

        if (await checkbox.isChecked()) {
            continue;
        }

        await label.click();

        await expect(checkbox).toBeChecked({ timeout: 10000 });
    }

    await Promise.all([
        adminPage.waitForLoadState("domcontentloaded"),
        adminPage
            .locator('button[type="submit"].primary-button')
            .first()
            .click(),
    ]);

    await expect(
        adminPage.getByText(/update channel successfully/i).first(),
    ).toBeVisible({ timeout: 30000 });
}

export async function channelCurrencyCodes(adminPage: Page) {
    await openChannelEditPage(adminPage);

    const checked = adminPage.locator(
        'input[type="checkbox"][name="currencies[]"]:checked',
    );

    const names: string[] = [];

    for (let index = 0; index < (await checked.count()); index++) {
        const id = await checked.nth(index).getAttribute("id");

        names.push(
            (
                await adminPage
                    .locator(`label[for="${id}"]`)
                    .last()
                    .textContent()
            )?.trim() ?? "",
        );
    }

    return names;
}

export const WEBHOOKS_PAGE = "admin/tabbypayment/webhooks";

export async function openWebhooksPage(adminPage: Page) {
    await adminPage.goto(WEBHOOKS_PAGE, { waitUntil: "domcontentloaded" });
}

export async function generateWebhook(adminPage: Page) {
    await openWebhooksPage(adminPage);

    const generate = adminPage.getByRole("link", { name: /generate webhook/i });

    await generate.waitFor({ state: "visible", timeout: 30000 });

    await Promise.all([
        adminPage.waitForLoadState("domcontentloaded"),
        generate.click(),
    ]);
}

export async function countWebhookRows(adminPage: Page) {
    await openWebhooksPage(adminPage);

    const rows = adminPage.locator('.row:has-text("sandbox-notification")');

    await adminPage
        .getByText(/sandbox-notification/i)
        .first()
        .waitFor({ state: "visible", timeout: 30000 })
        .catch(() => null);

    return rows.count();
}

export async function openLatestOrder(adminPage: Page) {
    await adminPage.goto("admin/sales/orders", {
        waitUntil: "domcontentloaded",
    });

    const firstOrder = adminPage
        .locator('a[href*="admin/sales/orders/view/"]')
        .first();

    await firstOrder.waitFor({ state: "visible", timeout: 30000 });

    await Promise.all([
        adminPage.waitForLoadState("domcontentloaded"),
        firstOrder.click(),
    ]);
}

export async function refundLatestOrder(adminPage: Page) {
    await openLatestOrder(adminPage);

    const trigger = adminPage
        .locator("div.transparent-button")
        .filter({ hasText: /^\s*Refund\s*$/ })
        .last();

    await trigger.waitFor({ state: "visible", timeout: 30000 });

    const quantities = adminPage.locator('input[name^="refund[items]["]');

    let opened = false;

    for (let attempt = 0; attempt < 3 && !opened; attempt++) {
        await trigger.click();

        opened = await quantities
            .first()
            .waitFor({ state: "visible", timeout: 10000 })
            .then(() => true)
            .catch(() => false);
    }

    expect(opened).toBeTruthy();

    const total = await quantities.count();

    for (let index = 0; index < total; index++) {
        await quantities.nth(index).fill("1");
    }

    await adminPage
        .locator("div.transparent-button")
        .filter({ hasText: /update totals/i })
        .first()
        .click();

    const submit = adminPage
        .getByRole("button", { name: "Refund", exact: true })
        .last();

    await expect(submit).toBeEnabled({ timeout: 30000 });

    await Promise.all([
        adminPage.waitForLoadState("domcontentloaded"),
        submit.click(),
    ]);

    await expect(
        adminPage.getByText(/refund created successfully/i).first(),
    ).toBeVisible({ timeout: 30000 });
}
