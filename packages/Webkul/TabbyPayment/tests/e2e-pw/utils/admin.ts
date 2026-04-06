export async function TabbyPaymentSettings(adminPage) {
    const tabbyConfig = {
        title: "Pay in 4, No interest, No fees",
        description: "Tabby Payment Gateway",
        merchantCode: "RSDGTgf5Y",
        testPublicKey: "RFGHDTIU56Y5R",
        testSecretKey: "asFDYHGSDFHJERTSY",
    };

    /**
     * Go to configuration page
     */
    await adminPage.goto(
        "http://127.0.0.1:8000/admin/configuration/sales/payment_methods",
    );

    /**
     * Fill Title
     */
    await adminPage.fill(
        'input[name="sales[payment_methods][tabbypayment][title]"]',
        tabbyConfig.title,
    );

    /**
     * Fill Description
     */
    await adminPage.fill(
        'textarea[name="sales[payment_methods][tabbypayment][description]"]',
        tabbyConfig.description,
    );

    /**
     * Fill Merchant Code
     */
    await adminPage.fill(
        'input[name="sales[payment_methods][tabbypayment][merchant_code]"]',
        tabbyConfig.merchantCode,
    );

    const toggle = adminPage.locator(
        'input[name="sales[payment_methods][tabbypayment][active]"] + div',
    );

    const className = await toggle.getAttribute("class");

    if (!className?.includes("bg-blue")) {
        await toggle.click();
    }

    /**
     * Fill Test Public Key
     */
    await adminPage.fill(
        'input[name="sales[payment_methods][tabbypayment][test_public]"]',
        tabbyConfig.testPublicKey,
    );

    /**
     * Fill Test Secret Key
     */
    await adminPage.fill(
        'input[name="sales[payment_methods][tabbypayment][test_secret]"]',
        tabbyConfig.testSecretKey,
    );

    /**
     * Click Save Configuration
     */
    await adminPage.getByRole("button", { name: "Save Configuration" }).click();
}
