import { test as base, expect, type Page } from "@playwright/test";
import fs from "fs";
import { ADMIN_AUTH_STATE_PATH, STATE_DIR_PATH } from "./playwright.config";
import { loginAsAdmin } from "./utils/admin";
import { fillInTinymce } from "./utils/tinymce";

interface AdminPage extends Page {
    fillInTinymce: (iframeSelector: string, content: string) => Promise<void>;
}

type AdminFixtures = {
    adminPage: AdminPage;
    shopPage: Page;
};

const DEBUGBAR_STYLE =
    ".phpdebugbar, .phpdebugbar-open-btn { display: none !important; }";

async function hideDebugbar(page: Page) {
    await page.addInitScript((css) => {
        const inject = () => {
            const style = document.createElement("style");

            style.textContent = css;

            document.head?.appendChild(style);
        };

        if (document.head) {
            inject();
        } else {
            document.addEventListener("DOMContentLoaded", inject);
        }
    }, DEBUGBAR_STYLE);
}

export const test = base.extend<AdminFixtures>({
    adminPage: async ({ browser }, use) => {
        fs.mkdirSync(STATE_DIR_PATH, { recursive: true });

        const authExists = fs.existsSync(ADMIN_AUTH_STATE_PATH);

        const context = await browser.newContext(
            authExists ? { storageState: ADMIN_AUTH_STATE_PATH } : {}
        );

        const page = await context.newPage();

        await hideDebugbar(page);

        if (!authExists) {
            await loginAsAdmin(page);
            await context.storageState({ path: ADMIN_AUTH_STATE_PATH });
        } else {
            await page.goto("admin/dashboard");
        }

        if (page.url().includes("admin/login")) {
            await loginAsAdmin(page);
            await context.storageState({ path: ADMIN_AUTH_STATE_PATH });
        }

        (page as AdminPage).fillInTinymce = async function (
            iframeSelector: string,
            content: string
        ) {
            await fillInTinymce(page, iframeSelector, content);
        };

        await use(page as AdminPage);
        await context.close();
    },

    shopPage: async ({ browser }, use) => {
        const context = await browser.newContext();
        const page = await context.newPage();

        await hideDebugbar(page);

        await use(page);
        await context.close();
    },
});

export { expect };
