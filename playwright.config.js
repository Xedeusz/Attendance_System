import { defineConfig } from "@playwright/test";
import { resolve } from "node:path";

const php = process.env.PHP_BINARY || "C:\\xampp\\php\\php.exe";
const baseURL = process.env.PLAYWRIGHT_BASE_URL || "http://127.0.0.1:18746";
const browserOrigin = new URL(baseURL);
const reverbPort = Number(process.env.PLAYWRIGHT_REVERB_PORT || 18747);
const browserRoot = resolve(".tools/playwright");
const privateRoot = resolve(browserRoot, "storage/private");

if (
    !["127.0.0.1", "localhost", "::1"].includes(browserOrigin.hostname) ||
    browserOrigin.port === "8000"
) {
    throw new Error(
        "Playwright must use its isolated loopback origin and must not reuse port 8000.",
    );
}

const browserEnvironment = {
    ...process.env,
    APP_ENV: "local",
    APP_DEBUG: "false",
    APP_URL: browserOrigin.origin,
    APP_TIMEZONE: "Asia/Manila",
    PLAYWRIGHT_BASE_URL: browserOrigin.origin,
    PLAYWRIGHT_ISOLATED: "1",
    DB_CONNECTION: "sqlite",
    DB_DATABASE: resolve(browserRoot, "browser.sqlite"),
    DB_URL: "",
    CACHE_STORE: "array",
    QUEUE_CONNECTION: "sync",
    SESSION_DRIVER: "database",
    SESSION_SECURE_COOKIE: "false",
    SESSION_DOMAIN: "",
    SESSION_COOKIE: "ebas_session",
    MAIL_MAILER: "private_local",
    MAIL_LINK_BASE_URL: browserOrigin.origin,
    LOG_CHANNEL: "stderr",
    FILESYSTEM_DISK: "local",
    PRIVATE_DISK_ROOT: privateRoot,
    LEAVE_DISK_ROOT: resolve(privateRoot, "leave"),
    ATTENDANCE_DISK_ROOT: resolve(privateRoot, "attendance"),
    BROADCAST_CONNECTION: "reverb",
    REVERB_APP_ID: "playwright-isolated",
    REVERB_APP_KEY: "playwright-isolated-key",
    REVERB_APP_SECRET: "playwright-isolated-secret",
    REVERB_SERVER_HOST: "127.0.0.1",
    REVERB_SERVER_PORT: String(reverbPort),
    REVERB_HOST: "127.0.0.1",
    REVERB_PORT: String(reverbPort),
    REVERB_SCHEME: "http",
    REVERB_PUBLIC_HOST: "127.0.0.1",
    REVERB_PUBLIC_PORT: String(reverbPort),
    REVERB_PUBLIC_SCHEME: "http",
    REVERB_ALLOWED_ORIGINS: `${browserOrigin.host},127.0.0.1,localhost`,
    SECURITY_CSP_REPORT_ONLY: "false",
    SECURITY_CSP_ENFORCE: "false",
    SECURITY_HSTS_ENABLED: "false",
    PHP_INI_SCAN_DIR: resolve("scripts/php"),
};

Object.assign(process.env, browserEnvironment);

export default defineConfig({
    testDir: "./tests/Browser",
    testMatch: "*.spec.js",
    globalSetup: "./tests/Browser/global-setup.js",
    workers: 1,
    retries: 0,
    timeout: 90_000,
    reporter: "list",
    webServer: [
        {
            name: "Laravel isolated browser origin",
            command: `"${php}" artisan serve --host=127.0.0.1 --port=${browserOrigin.port} --no-reload --no-interaction`,
            url: `${browserOrigin.origin}/up`,
            env: browserEnvironment,
            reuseExistingServer: false,
            timeout: 120_000,
            stdout: "pipe",
            stderr: "pipe",
        },
        {
            name: "Reverb isolated browser origin",
            command: `"${php}" artisan reverb:start --host=127.0.0.1 --port=${reverbPort} --no-interaction`,
            port: reverbPort,
            env: browserEnvironment,
            reuseExistingServer: false,
            timeout: 120_000,
            stdout: "pipe",
            stderr: "pipe",
        },
    ],
    use: {
        baseURL: browserOrigin.origin,
        browserName: process.env.PLAYWRIGHT_BROWSER || "chromium",
        channel: process.env.PLAYWRIGHT_BROWSER ? undefined : "msedge",
        headless: true,
        trace: "off",
        screenshot: "only-on-failure",
    },
});
