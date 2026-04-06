import { test, expect } from "../setup";
import { Page } from "@playwright/test";
import { fillInTinymce } from "../utils/tinymce";

export async function registerAndLoginCustomer(page: Page): Promise<void> {
    const customer = {
        firstName: "user",
        lastName: "k",
        email: "user@example.com",
        password: "user@example.com",
    };

    await page.goto("http://127.0.0.1:8000/customer/register", {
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

    await page.goto("http://127.0.0.1:8000/customer/login", {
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
}

export async function selectCurrency(
    page: Page,
    currencyCode: string = "AED",
): Promise<void> {
    await page.goto(`http://127.0.0.1:8000/?currency=${currencyCode}`, {
        waitUntil: "domcontentloaded",
    });

    await expect(page.locator("body")).toContainText(
        new RegExp(`\\b${currencyCode}\\b`, "i"),
        {
            timeout: 10000,
        },
    );

    const currencyTrigger = page.locator('div[role="button"]').first();

    await expect(currencyTrigger).toContainText(new RegExp(currencyCode, "i"), {
        timeout: 10000,
    });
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

    await adminPage.goto("http://127.0.0.1:8000/admin/catalog/products");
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

    await adminPage.waitForLoadState("networkidle");
    const nameInput = adminPage.locator('input[name="name"]').first();
    await nameInput.waitFor({ state: "visible" });
    await nameInput.fill(name);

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
    await adminPage.waitForLoadState("networkidle");

    return { name, sku, price };
}

export async function addProductToCart(
    page: Page,
    productName: string,
): Promise<void> {
    const productUrl = `http://127.0.0.1:8000/${productName}`;
    const getVisibleAddToCartButton = () =>
        page
            .getByRole("button", { name: /add to cart/i })
            .or(
                page
                    .locator("button.secondary-button")
                    .filter({ hasText: /add to cart/i }),
            )
            .first();

    /**
     * Product pages are reachable by URL key after creation, so try that first
     * and fall back to search only when storefront indexing lags behind.
     */
    await page.goto(productUrl, { waitUntil: "domcontentloaded" });

    const productPageVisible = await getVisibleAddToCartButton()
        .isVisible()
        .catch(() => false);

    if (!productPageVisible) {
        await page.goto("http://127.0.0.1:8000/", {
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
    await checkoutPage.goto("http://127.0.0.1:8000/checkout/cart");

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
    await selectSavedAddress(checkoutPage);

    await selectShippingIfVisibleForThisStore(checkoutPage);
    await expect(
        checkoutPage.locator('input[name="payment[method]"]').first(),
    ).toBeAttached({ timeout: 20000 });
}

export async function selectShippingIfVisibleForThisStore(page: Page): Promise<void> {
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

export async function placeOrderWithTabbyPayment(page: Page): Promise<void> {
    const paymentOptions = page.locator('input[name="payment[method]"]');
    await expect(paymentOptions.first()).toBeAttached({ timeout: 20000 });

    const tabbyPaymentOption = page.locator(
        'input[name="payment[method]"][value="tabbypayment"]',
    );

    const tabbyPaymentCard = page
        .locator("label")
        .filter({ hasText: /tabby/i })
        .first();

    const tabbyPaymentImage = page
        .locator('label[for="tabbypayment"]')
        .first();

    if (await tabbyPaymentOption.count()) {
        await tabbyPaymentOption.check({ force: true });
    } else if (await tabbyPaymentCard.isVisible().catch(() => false)) {
        await tabbyPaymentCard.click();
    } else if (await tabbyPaymentImage.isVisible().catch(() => false)) {
        await tabbyPaymentImage.click();
    } else {
        const availableMethods = await page
            .locator('input[name="payment[method]"]')
            .evaluateAll((elements) =>
                elements.map(
                    (element) =>
                        (element as HTMLInputElement).value || element.id || "",
                ),
            );

        throw new Error(
            `Tabby payment option not found. Available methods: ${availableMethods.join(", ") || "none"}`,
        );
    }

    const placeOrderButton = page.getByRole("button", { name: "Place Order" });

    await expect(placeOrderButton).toBeVisible({ timeout: 20000 });

    await placeOrderButton.click();
}
