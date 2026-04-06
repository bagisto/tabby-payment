import type { Page } from "@playwright/test";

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

export async function configureTabbyPayment(adminPage: Page) {
    const tabbyConfig = {
        title: "Pay in 4, No interest, No fees",
        description: "Tabby Payment Gateway",
        merchantCode: "RSDGTgf5Y",
        testPublicKey: "RFGHDTIU56Y5R",
        testSecretKey: "asFDYHGSDFHJERTSY",
    };

    await adminPage.goto("admin/configuration/sales/payment_methods");

    await adminPage.fill(
        'input[name="sales[payment_methods][tabbypayment][title]"]',
        tabbyConfig.title
    );

    await adminPage.fill(
        'textarea[name="sales[payment_methods][tabbypayment][description]"]',
        tabbyConfig.description
    );

    await adminPage.fill(
        'input[name="sales[payment_methods][tabbypayment][merchant_code]"]',
        tabbyConfig.merchantCode
    );

    const toggle = adminPage.locator(
        'input[name="sales[payment_methods][tabbypayment][active]"] + div'
    );

    const className = await toggle.getAttribute("class");

    if (!className?.includes("bg-blue")) {
        await toggle.click();
    }

    await adminPage.fill(
        'input[name="sales[payment_methods][tabbypayment][test_public]"]',
        tabbyConfig.testPublicKey
    );

    await adminPage.fill(
        'input[name="sales[payment_methods][tabbypayment][test_secret]"]',
        tabbyConfig.testSecretKey
    );

    await adminPage.getByRole("button", { name: "Save Configuration" }).click();
}
