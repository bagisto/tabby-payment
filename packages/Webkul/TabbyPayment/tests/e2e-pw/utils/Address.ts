import { Page, expect } from "@playwright/test";

export async function createAddress(page: Page): Promise<void> {
    // Wait for form to be ready
    await page.waitForLoadState("networkidle");

    // Fill Billing Address (ALWAYS NEW)
    await page.fill('input[name="billing.company_name"]', "Webkul");
    await page.fill('input[name="billing.first_name"]', "John");
    await page.fill('input[name="billing.last_name"]', "Doe");
    await page.fill('input[name="billing.email"]', "cust@example.com");
    await page.fill('input[name="billing.address.[0]"]', "Test Road");

    await page.selectOption('select[name="billing.country"]', "IN");
    await page.selectOption('select[name="billing.state"]', "UP");

    await page.fill('input[name="billing.city"]', "Noida");
    await page.fill('input[name="billing.postcode"]', "201301");
    await page.fill('input[name="billing.phone"]', "9999999999");

    // ALWAYS use billing as shipping
    const useBillingForShipping = page.locator(
        'input[name="billing.use_for_shipping"]',
    );

    if (await useBillingForShipping.count()) {
        await useBillingForShipping.check({ force: true });
    }

    // Optional: ensure NOT saving address (important)
    const saveAddress = page.locator('input[name="billing.save_address"]');

    if (await saveAddress.count()) {
        const isChecked = await saveAddress.isChecked().catch(() => false);
        if (isChecked) {
            await saveAddress.uncheck({ force: true });
        }
    }

    const saveBtn = page.getByRole("button", { name: /save/i });

    await saveBtn.waitFor({ state: "visible", timeout: 20000 });
    await saveBtn.click();

    await Promise.all([
        page.locator('input[name="shipping_method"]').first().waitFor({
            state: "attached",
            timeout: 20000,
        }),
        page.getByRole("button", { name: /proceed/i }).click(),
    ]);
}
