import { expect, type Page } from "@playwright/test";
import { createAddress } from "./Address";

export type TestCustomer = {
    firstName: string;
    lastName: string;
    email: string;
    password: string;
};

export async function registerAndLoginCustomer(
    page: Page,
): Promise<TestCustomer> {
    const timestamp = Date.now();

    const customer = {
        firstName: "user",
        lastName: "k",
        email: `user.${timestamp}@example.com`,
        password: `User@${timestamp}`,
    };

    await page.goto("customer/register", {
        waitUntil: "domcontentloaded",
    });

    const alreadyAuthenticated = await page
        .locator("body")
        .textContent()
        .then((text) => /hello!\s*user/i.test(text ?? ""))
        .catch(() => false);

    if (!alreadyAuthenticated) {
        const registerFormVisible = await page
            .locator('input[name="first_name"]')
            .isVisible()
            .catch(() => false);

        if (registerFormVisible) {
            await page.fill('input[name="first_name"]', customer.firstName);
            await page.fill('input[name="last_name"]', customer.lastName);
            await page.fill('input[name="email"]', customer.email);
            await page.fill('input[name="password"]', customer.password);
            await page.fill(
                'input[name="password_confirmation"]',
                customer.password,
            );

            await Promise.all([
                page.waitForLoadState("domcontentloaded").catch(() => null),
                page.getByRole("button", { name: /register/i }).click(),
            ]);
        }
    }

    await page.goto("customer/login", {
        waitUntil: "domcontentloaded",
    });

    const loginFormVisible = await page
        .locator('input[name="email"]')
        .isVisible()
        .catch(() => false);

    if (loginFormVisible) {
        await page.fill('input[name="email"]', customer.email);
        await page.fill('input[name="password"]', customer.password);

        await Promise.all([
            page.waitForLoadState("domcontentloaded").catch(() => null),
            page.getByRole("button", { name: /sign in/i }).click(),
        ]);
    }

    await settle(page);

    return customer;
}

export const TABBY_ACCEPTED_CURRENCIES = ["AED", "SAR", "KWD"];

function currencySwitcherToggle(page: Page) {
    return page
        .locator('div[role="button"]')
        .filter({ has: page.locator('span[role="presentation"]') })
        .filter({ hasText: /\b[A-Z]{3}\b/ })
        .first();
}

function currencySwitcherOption(page: Page, currencyCode: string) {
    return page
        .locator("span.cursor-pointer")
        .filter({ hasText: new RegExp(`\\b${currencyCode}\\b`) })
        .first();
}

export async function currentCurrencyCode(page: Page): Promise<string> {
    const toggle = currencySwitcherToggle(page);

    await toggle
        .waitFor({ state: "attached", timeout: 30000 })
        .catch(() => null);

    if (!(await toggle.count())) {
        throw new Error(
            `${page.url()} renders no storefront currency switcher, so the active currency cannot be read. Bagisto only renders it once the current channel offers more than one currency or locale, and never on the cart and checkout pages.`,
        );
    }

    const label = ((await toggle.textContent()) ?? "").trim();

    return label.match(/\b[A-Z]{3}\b/)?.[0] ?? "";
}

export async function settle(page: Page): Promise<void> {
    await page
        .waitForLoadState("networkidle", { timeout: 30000 })
        .catch(() => null);
}

export async function selectCurrency(
    page: Page,
    currencyCode: string = "AED",
): Promise<void> {
    let applied = "";

    for (let attempt = 0; attempt < 5; attempt++) {
        await settle(page);

        await page.goto(`/?currency=${currencyCode}`, {
            waitUntil: "domcontentloaded",
        });

        await settle(page);

        if ((await currentCurrencyCode(page)) !== currencyCode) {
            await currencySwitcherToggle(page).click();

            const option = currencySwitcherOption(page, currencyCode);

            await option
                .waitFor({ state: "visible", timeout: 20000 })
                .catch(() => null);

            if (!(await option.count())) {
                throw new Error(
                    `The storefront currency switcher does not offer ${currencyCode}. Enable it on the current channel first.`,
                );
            }

            await Promise.all([
                page.waitForLoadState("domcontentloaded"),
                option.click(),
            ]);

            await settle(page);
        }

        await page.goto("/", { waitUntil: "domcontentloaded" });

        await settle(page);

        applied = await currentCurrencyCode(page);

        if (applied === currencyCode) {
            return;
        }
    }

    throw new Error(
        `The storefront kept falling back to ${applied || "an unknown currency"} after ${currencyCode} was selected. A request still in flight from the previous page wrote its own session back over it.`,
    );
}

export async function expectAcceptedCurrency(page: Page): Promise<string> {
    const code = await currentCurrencyCode(page);

    expect(
        TABBY_ACCEPTED_CURRENCIES,
        `the storefront is browsing in ${code || "an unknown currency"}, which tabby does not accept`,
    ).toContain(code);

    return code;
}

export async function flashMessages(page: Page): Promise<string[]> {
    const html = await page.content().catch(() => "");

    const match = html.match(/let flashes = (\[[\s\S]*?\]);/);

    if (!match) {
        return [];
    }

    try {
        return (JSON.parse(match[1]) as Array<{ message?: string }>).map(
            (flash) => String(flash.message ?? ""),
        );
    } catch {
        return [];
    }
}

export async function selectSavedAddress(page: Page): Promise<void> {
    const billingAddress = page.locator('input[name="billing.id"]').first();

    await billingAddress.waitFor({ state: "visible", timeout: 20000 });
    await billingAddress.check({ force: true });

    const useBillingForShipping = page.locator(
        'input[name="billing.use_for_shipping"]',
    );

    if (await useBillingForShipping.count()) {
        const isChecked = await useBillingForShipping
            .isChecked()
            .catch(() => false);

        if (!isChecked) {
            await useBillingForShipping.check({ force: true });
        }
    }

    await Promise.all([
        page.locator('input[name="shipping_method"]').first().waitFor({
            state: "attached",
            timeout: 20000,
        }),
        page.getByRole("button", { name: /proceed/i }).click(),
    ]);
}

export async function createSimpleProduct(adminPage) {
    const name = `test-product-${Math.floor(Math.random() * 1000)}`;
    const sku = `product-sku-${Math.floor(Math.random() * 1000)}`;
    const price = 20;

    await adminPage.goto("admin/catalog/products");
    await adminPage.getByRole("button", { name: /create product/i }).click();
    await adminPage.waitForLoadState("domcontentloaded");
    await adminPage.getByText(/create new product/i).waitFor();

    await adminPage.selectOption('select[name="type"]', "simple");
    await adminPage.selectOption('select[name="attribute_family_id"]', {
        index: 0,
    });
    await adminPage.fill('input[name="sku"]', sku);

    const createModal = adminPage
        .locator("div")
        .filter({ hasText: /create new product/i })
        .first();
    await createModal
        .getByRole("button", { name: /save product/i })
        .first()
        .click({ force: true });
    await createModal.waitFor({ state: "hidden" });

    const nameInput = adminPage.locator('input[name="name"]').first();
    await nameInput.waitFor({ state: "visible", timeout: 30000 });

    const urlKeyInput = adminPage.locator('input[name="url_key"]').first();
    await urlKeyInput.waitFor({ state: "visible", timeout: 30000 });

    for (let attempt = 0; attempt < 5; attempt++) {
        await nameInput.fill("");
        await nameInput.fill(name);
        await nameInput.blur();

        if ((await urlKeyInput.inputValue()).trim() !== "") {
            break;
        }

        await adminPage.waitForTimeout(1000);
    }

    if ((await urlKeyInput.inputValue()).trim() === "") {
        await urlKeyInput.fill(name);
    }

    await expect(nameInput).toHaveValue(name);
    await expect(urlKeyInput).not.toHaveValue("");

    await adminPage.fillInTinymce(
        "#short_description_ifr",
        "product.shortDescription",
    );
    await adminPage.fillInTinymce("#description_ifr", "product.description");

    await adminPage.locator("#meta_title").fill("product.name");
    await adminPage.locator("#meta_keywords").fill("product.name");
    await adminPage
        .locator("#meta_description")
        .fill("product.shortDescription");

    await adminPage
        .locator('input[name="price"]')
        .first()
        .fill(price.toString());

    const weightInput = adminPage.locator('input[name="weight"], #weight');
    if (await weightInput.count()) {
        const weightField = weightInput.first();
        await weightField.scrollIntoViewIfNeeded();
        await weightField.waitFor({ state: "visible" });
        const currentValue = await weightField.inputValue();
        if (!currentValue) {
            await weightField.fill("1");
        }
    }

    const inventoryInputs = adminPage.locator('input[name^="inventories["]');
    const inventoryCount = await inventoryInputs.count();
    if (inventoryCount > 0) {
        await inventoryInputs.first().fill("50");
    }

    const status = adminPage.locator('input[name="status"]');
    if (!(await status.isChecked())) {
        await status.check({ force: true });
    }

    const visible = adminPage.locator('input[name="visible_individually"]');
    if (!(await visible.isChecked())) {
        await visible.check({ force: true });
    }

    const channelInputs = adminPage.locator(
        'input[type="checkbox"][name="channels[]"]',
    );
    const channelCount = await channelInputs.count();
    if (channelCount > 0) {
        const firstChannel = channelInputs.first();
        const channelId = await firstChannel.getAttribute("id");
        if (channelId) {
            await adminPage.locator(`label[for="${channelId}"]`).click();
        } else if (!(await firstChannel.isChecked())) {
            await firstChannel.check({ force: true });
        }
    } else {
        const channelLabel = adminPage
            .locator('label[for^="channels_"]')
            .first();
        if (await channelLabel.count()) {
            await channelLabel.click();
        }
    }

    const categoryInputs = adminPage.locator('input[name="categories[]"]');
    const categoryCount = await categoryInputs.count();
    for (let i = 0; i < categoryCount; i++) {
        const categoryInput = categoryInputs.nth(i);
        const categoryId = await categoryInput.getAttribute("id");
        if (categoryId) {
            await adminPage.locator(`label[for="${categoryId}"]`).click();
        } else if (!(await categoryInput.isChecked())) {
            await categoryInput.check({ force: true });
        }
    }

    await adminPage.locator("button.primary-button:visible").first().click();
    await adminPage.waitForLoadState("domcontentloaded");

    await expect(adminPage.getByText(/successfully/i).first()).toBeVisible({
        timeout: 30000,
    });

    return { name, sku, price };
}

export async function addProductToCart(
    page: Page,
    productName: string,
): Promise<void> {
    const productUrl = `/${productName}`;
    const getVisibleAddToCartButton = () =>
        page
            .getByRole("button", { name: /add to cart/i })
            .or(
                page
                    .locator("button.secondary-button")
                    .filter({ hasText: /add to cart/i }),
            )
            .first();

    await page.goto(productUrl, { waitUntil: "domcontentloaded" });

    const productPageVisible = await getVisibleAddToCartButton()
        .isVisible()
        .catch(() => false);

    if (!productPageVisible) {
        await page.goto("/", {
            waitUntil: "domcontentloaded",
        });

        await page.getByPlaceholder("Search products here").fill(productName);
        await page.keyboard.press("Enter");
        await page.waitForLoadState("domcontentloaded");

        const productLink = page
            .getByRole("link", { name: new RegExp(productName, "i") })
            .first();

        await productLink.waitFor({ state: "visible", timeout: 15000 });

        await Promise.all([
            page.waitForLoadState("domcontentloaded"),
            productLink.click(),
        ]);
    }

    const addToCartButton = getVisibleAddToCartButton();

    await addToCartButton.waitFor({ state: "visible", timeout: 20000 });
    await addToCartButton.scrollIntoViewIfNeeded();

    await Promise.all([
        page.waitForLoadState("domcontentloaded").catch(() => null),
        addToCartButton.click(),
    ]);

    await expect(page.locator("body")).toContainText(
        /added to cart|view cart|shopping cart/i,
        {
            timeout: 20000,
        },
    );
}

export async function proceedToCheckout(checkoutPage: Page): Promise<void> {
    await checkoutPage.goto("checkout/cart");

    const proceedToCheckoutButton = checkoutPage
        .getByRole("link", { name: /proceed to checkout/i })
        .or(
            checkoutPage.getByRole("button", {
                name: /proceed to checkout/i,
            }),
        )
        .first();

    await proceedToCheckoutButton.waitFor({
        state: "visible",
        timeout: 20000,
    });

    await Promise.all([
        checkoutPage.waitForURL("**/checkout/onepage"),
        proceedToCheckoutButton.click(),
    ]);

    await checkoutPage.waitForURL("**/checkout/onepage");
    await createAddress(checkoutPage);

    await selectShippingIfVisibleForThisStore(checkoutPage);
    await expect(
        checkoutPage.locator('input[name="payment[method]"]').first(),
    ).toBeAttached({ timeout: 20000 });

    await settle(checkoutPage);
}

export async function selectShippingIfVisibleForThisStore(
    page: Page,
): Promise<void> {
    const shippingOptions = page.locator('input[name="shipping_method"]');
    const shippingOptionCount = await shippingOptions.count();

    if (!shippingOptionCount) {
        return;
    }

    const flatRateOption = page.locator(
        'input[name="shipping_method"][value*="flatrate"]',
    );

    const flatRateLabel = page
        .locator("label")
        .filter({ hasText: /flat rate/i })
        .first();

    if (await flatRateOption.count()) {
        const flatRateId = await flatRateOption.first().getAttribute("id");

        if (flatRateId) {
            await page.locator(`label[for="${flatRateId}"]`).last().click();
        } else {
            await flatRateLabel.click();
        }
    } else if (await flatRateLabel.isVisible().catch(() => false)) {
        await flatRateLabel.click();
    } else {
        const firstShippingOption = shippingOptions.first();
        const optionId = await firstShippingOption.getAttribute("id");

        if (optionId) {
            await page.locator(`label[for="${optionId}"]`).last().click();
        } else {
            await firstShippingOption.check({ force: true });
        }
    }
}

export async function cartPaymentMethod(page: Page): Promise<string | null> {
    const response = await page.request
        .get("api/checkout/onepage/summary", {
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                Accept: "application/json",
            },
        })
        .catch(() => null);

    if (!response?.ok()) {
        return null;
    }

    const body = await response.json().catch(() => null);

    return body?.data?.payment_method ?? null;
}

export async function placeOrderWithTabbyPayment(page: Page): Promise<void> {
    const paymentOptions = page.locator('input[name="payment[method]"]');
    await expect(paymentOptions.first()).toBeAttached({ timeout: 20000 });

    const tabbyPaymentOption = page.locator(
        'input[name="payment[method]"]#tabbypayment',
    );

    const tabbyPaymentCard = page.locator('label[for="tabbypayment"]').last();

    if (!(await tabbyPaymentOption.count())) {
        const availableMethods = await paymentOptions.evaluateAll((elements) =>
            elements.map((element) => element.id || ""),
        );

        throw new Error(
            `Tabby payment option not found. Available methods: ${availableMethods.join(", ") || "none"}`,
        );
    }

    const storePaymentMethod = page
        .waitForResponse(
            (response) =>
                response
                    .url()
                    .includes("api/checkout/onepage/payment-methods") &&
                response.request().method() === "POST",
            { timeout: 60000 },
        )
        .catch(() => null);

    await tabbyPaymentCard.click();

    await expect(tabbyPaymentOption).toBeChecked({ timeout: 20000 });

    const savedPaymentMethod = await storePaymentMethod;

    if (savedPaymentMethod && !savedPaymentMethod.ok()) {
        const body = await savedPaymentMethod.text().catch(() => "");

        throw new Error(
            `Selecting tabby was refused with HTTP ${savedPaymentMethod.status()}: ${body.slice(0, 500)}`,
        );
    }

    await settle(page);

    await expect
        .poll(() => cartPaymentMethod(page), { timeout: 30000 })
        .toBe("tabbypayment");

    const placeOrderButton = page.getByRole("button", { name: "Place Order" });

    await expect(placeOrderButton).toBeVisible({ timeout: 20000 });

    const storeOrder = page
        .waitForResponse(
            (response) =>
                response.url().includes("api/checkout/onepage/orders") &&
                response.request().method() === "POST",
            { timeout: 60000 },
        )
        .catch(() => null);

    await placeOrderButton.click();

    const response = await storeOrder;

    if (response && !response.ok()) {
        const body = await response.text().catch(() => "");

        throw new Error(
            `Place Order was refused with HTTP ${response.status()}: ${body.slice(0, 500)}`,
        );
    }
}
