import { execFileSync } from "node:child_process";
import { closeSync, mkdirSync, openSync, rmSync } from "node:fs";
import { dirname, resolve, sep } from "node:path";

export default function globalSetup() {
    const workspace = resolve(".");
    const browserRoot = resolve(".tools/playwright");
    const database = resolve(process.env.DB_DATABASE || "");
    const privateRoot = resolve(process.env.PRIVATE_DISK_ROOT || "");
    const expectedPrefix = browserRoot + sep;

    if (
        process.env.PLAYWRIGHT_ISOLATED !== "1" ||
        !browserRoot.startsWith(workspace + sep) ||
        !database.startsWith(expectedPrefix) ||
        !privateRoot.startsWith(expectedPrefix)
    ) {
        throw new Error(
            "Refusing to prepare a browser environment outside .tools/playwright.",
        );
    }

    mkdirSync(browserRoot, { recursive: true });
    rmSync(database, { force: true });
    rmSync(privateRoot, { force: true, recursive: true });
    mkdirSync(dirname(database), { recursive: true });
    mkdirSync(privateRoot, { recursive: true });
    closeSync(openSync(database, "w", 0o600));

    const php = process.env.PHP_BINARY || "C:\\xampp\\php\\php.exe";
    execFileSync(
        php,
        ["artisan", "migrate", "--seed", "--force", "--no-interaction"],
        {
            cwd: workspace,
            env: process.env,
            stdio: "inherit",
        },
    );
    if (process.platform === "win32") {
        execFileSync(
            process.env.ComSpec || "C:\\Windows\\System32\\cmd.exe",
            ["/d", "/s", "/c", "npm.cmd run build"],
            {
                cwd: workspace,
                env: process.env,
                stdio: "inherit",
            },
        );
    } else {
        execFileSync("npm", ["run", "build"], {
            cwd: workspace,
            env: process.env,
            stdio: "inherit",
        });
    }
}
