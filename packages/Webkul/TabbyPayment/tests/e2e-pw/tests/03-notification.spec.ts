import { test, expect } from "../setup";

test.describe("Tabby Notification Endpoint", () => {
    test("refuses a notification that presents no token", async ({
        request,
    }) => {
        const response = await request.post(
            "tabbypayment/sandbox-notification",
            {
                data: { id: "not-a-payment", status: "authorized" },
            },
        );

        expect(response.status()).toEqual(401);
    });

    test("refuses a notification that presents the wrong token", async ({
        request,
    }) => {
        const response = await request.post(
            "tabbypayment/sandbox-notification",
            {
                headers: { "X-Tabby-Webhook-Token": "not-the-right-token" },
                data: { id: "not-a-payment", status: "authorized" },
            },
        );

        expect(response.status()).toEqual(401);
    });

    test("answers without asking for a csrf token", async ({ request }) => {
        const response = await request.post(
            "tabbypayment/sandbox-notification",
            {
                data: { id: "not-a-payment", status: "authorized" },
            },
        );

        expect(response.status()).not.toEqual(419);
    });

    test("keeps the production endpoint reachable", async ({ request }) => {
        const response = await request.post(
            "tabbypayment/production-notification",
            {
                data: { id: "not-a-payment", status: "authorized" },
            },
        );

        expect([200, 401]).toContain(response.status());
    });
});
