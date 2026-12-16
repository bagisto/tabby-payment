import { defineConfig, devices } from "@playwright/test";
import dotenv from "dotenv";
import path from "path";

export const TESTS_ROOT_PATH = __dirname;
export const STATE_DIR_PATH = `${TESTS_ROOT_PATH}/.state`;
export const ADMIN_AUTH_STATE_PATH = `${STATE_DIR_PATH}/admin-auth.json`;

dotenv.config({
    path: path.resolve(__dirname, "../../../../../.env"),
    quiet: true,
});

export const BASE_URL = `${
    process.env.BASE_URL || process.env.APP_URL || "http://127.0.0.1:8000"
}/`.replace(/\/+$/, "/");

export default defineConfig({
    testDir: "./tests",

    timeout: 240 * 1000,

    expect: { timeout: 20 * 1000 },

    outputDir: "./test-results",

    fullyParallel: false,

    workers: 1,

    forbidOnly: !!process.env.CI,

    retries: 2,

    reportSlowTests: null,

    reporter: [
        [
            "html",
            {
                outputFolder: "./playwright-report",
            },
        ],
        ["json", { outputFile: "./test-results/results.json" }],
    ],

    use: {
        baseURL: BASE_URL,
        screenshot: { mode: "only-on-failure", fullPage: true },
        video: "retain-on-failure",
        trace: "retain-on-failure",
    },

    projects: [
        {
            name: "setup",
            testMatch: /.*\.setup\.ts/,
            use: { ...devices["Desktop Chrome"] },
        },

        {
            name: "chromium",
            testIgnore: /.*\.setup\.ts/,
            use: { ...devices["Desktop Chrome"] },
            dependencies: ["setup"],
        },
    ],
});
