import { test, expect } from "@playwright/test";
import { execFileSync } from "node:child_process";

const php = process.env.PHP_BINARY || "C:\\xampp\\php\\php.exe";
let hr;
test.beforeAll(() => {
    hr = JSON.parse(
        execFileSync(php, ["tests/Browser/fixture.php", "create"], {
            encoding: "utf8",
        }),
    );
});
test.afterAll(() => {
    if (hr)
        execFileSync(php, [
            "tests/Browser/fixture.php",
            "cleanup",
            String(hr.id),
        ]);
});

test("Photon selection automatically fills fields, clears stale suggestions and saves only on submission", async ({
    page,
}) => {
    test.setTimeout(180000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto("/login");
    await page.getByLabel("Email address").fill(hr.email);
    await page.getByLabel("Password", { exact: true }).fill(hr.password);
    await page.getByRole("button", { name: "Sign in", exact: true }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.route("**/hr/branch-location-search", (route) =>
        route.fulfill({
            json: {
                results: [
                    {
                        label: "Lipa City",
                        latitude: 13.94,
                        longitude: 121.16,
                        details: { city: "Lipa City", province: "Batangas" },
                    },
                    {
                        label: "Synthetic Cooperative Office",
                        latitude: 13.9411,
                        longitude: 121.1622,
                        details: {
                            branch_name: "Synthetic Cooperative Office",
                            address: "12 Gen. Luna Street, Barangay 1",
                            city: "Lipa City",
                            province: "Batangas",
                            postal_code: "4217",
                            branch_code: "MALICIOUS",
                            status: "inactive",
                        },
                    },
                    {
                        label: "Invalid coordinates",
                        latitude: 200,
                        longitude: 121.17,
                        details: { city: "Must not apply" },
                    },
                    {
                        label: "Replacement Office",
                        latitude: 13.95,
                        longitude: 121.17,
                        details: {
                            branch_name: "Replacement Office",
                            address: "34 Test Road",
                            city: "San Jose",
                            province: "Batangas",
                        },
                    },
                ],
            },
        }),
    );
    await page.goto("/hr/branches/create");
    const map = page.getByRole("region", {
        name: "Branch location map",
        exact: true,
    });
    const info = page.getByRole("region", {
        name: "Branch Information",
        exact: true,
    });
    const query = page.getByLabel("Search Location", { exact: true });
    const search = page.getByRole("button", { name: "Search", exact: true });
    const field = (label) => page.getByLabel(label, { exact: true });
    const code = hr.prefix + "-MAP";
    expect((await info.boundingBox()).y).toBeGreaterThan(
        (await map.boundingBox()).y,
    );
    const qbox = await query.boundingBox(),
        sbox = await search.boundingBox();
    expect(Math.abs(qbox.y - sbox.y)).toBeLessThan(2);
    expect(Math.abs(qbox.height - sbox.height)).toBeLessThan(2);
    expect(sbox.x).toBeGreaterThanOrEqual(qbox.x + qbox.width);
    await field("Branch code").fill(code);
    await field("Geofencing Radius (Meters)").fill("40");
    async function choose(label) {
        await expect(map.locator(".leaflet-control-container")).toHaveCount(1);
        await expect(search).toBeEnabled();
        await query.fill("Test location");
        await search.click();
        await page
            .getByRole("list", { name: "Location search results" })
            .getByRole("button", { name: label, exact: true })
            .click();
    }
    await choose("Lipa City");
    await expect(field("Branch name")).toHaveValue("");
    await expect(field("Street address")).toHaveValue("");
    await expect(field("City")).toHaveValue("Lipa City");
    await choose("Synthetic Cooperative Office");
    await expect(
        page.getByRole("list", { name: "Location search results" }),
    ).toBeHidden();
    await expect(
        page.getByRole("group", { name: "Apply location details" }),
    ).toHaveCount(0);
    await expect(
        page.getByRole("button", { name: "Apply Details", exact: true }),
    ).toHaveCount(0);
    await expect(
        page.getByRole("button", {
            name: "Keep Existing Details",
            exact: true,
        }),
    ).toHaveCount(0);
    await expect(page.getByText(/^Selected:/)).toHaveCount(0);
    await expect(page.getByText(/Search results are approximate/)).toHaveCount(
        0,
    );
    await expect(page.getByText(/Search by Photon/)).toHaveCount(0);
    await expect(page.locator(".swal2-popup")).toHaveCount(0);
    await expect(map.locator(".leaflet-control-attribution")).toContainText(
        "Photon",
    );
    await expect(map.locator(".leaflet-control-attribution")).toContainText(
        "OpenStreetMap",
    );
    await expect(field("Branch name")).toHaveValue(
        "Synthetic Cooperative Office",
    );
    await expect(field("Street address")).toHaveValue(
        "12 Gen. Luna Street, Barangay 1",
    );
    await expect(field("Postal code (optional)")).toHaveValue("4217");
    await expect(field("Branch code")).toHaveValue(code);
    await expect(field("Branch status")).toHaveValue("active");
    await expect(field("Geofencing Radius (Meters)")).toHaveValue("40");
    await field("Street address").fill("Manual address to preserve");
    await choose("Replacement Office");
    await expect(field("Latitude")).toHaveValue("13.9500000");
    await expect(field("Street address")).toHaveValue("34 Test Road");
    await expect(field("Postal code (optional)")).toHaveValue("");
    await field("Street address").fill("Manually corrected address");
    await field("Postal code (optional)").fill("4200");
    await choose("Lipa City");
    await expect(field("Branch name")).toHaveValue("");
    await expect(field("Street address")).toHaveValue(
        "Manually corrected address",
    );
    await expect(field("Postal code (optional)")).toHaveValue("4200");
    await expect(field("City")).toHaveValue("Lipa City");
    await choose("Synthetic Cooperative Office");
    await choose("Replacement Office");
    await page
        .getByRole("button", { name: "Reset Location", exact: true })
        .click();
    await expect(field("Latitude")).toHaveValue("");
    await expect(field("Street address")).toHaveValue("34 Test Road");
    await choose("Replacement Office");
    await expect(field("Street address")).toHaveValue("34 Test Road");
    await expect(field("Postal code (optional)")).toHaveValue("");
    await expect(field("City")).toHaveValue("San Jose");
    await expect(field("Branch code")).toHaveValue(code);
    await expect(field("Branch status")).toHaveValue("active");
    await expect(page.locator(".leaflet-marker-icon")).toHaveCount(1);
    await expect(page.locator(".leaflet-overlay-pane path")).toHaveCount(1);
    await choose("Invalid coordinates");
    await expect(
        page.getByText(/selected result has invalid coordinates/),
    ).toBeVisible();
    await expect(field("Latitude")).toHaveValue("13.9500000");
    await expect(field("City")).toHaveValue("San Jose");
    const directory = await page.request.get(
        "/hr/branches?q=" + encodeURIComponent(code),
    );
    expect(await directory.text()).toContain("No branches match this view");
    await page
        .getByRole("button", { name: "Save branch", exact: true })
        .click();
    await expect(page).toHaveURL(/\/hr\/branches\/\d+$/);
    await page.getByRole("link", { name: "Edit branch", exact: true }).click();
    await expect(field("Branch name")).toHaveValue("Replacement Office");
    await expect(field("Street address")).toHaveValue("34 Test Road");
    await choose("Lipa City");
    await expect(field("City")).toHaveValue("Lipa City");
    await expect(field("Branch name")).toHaveValue("Replacement Office");
    await expect(field("Street address")).toHaveValue("34 Test Road");
    await choose("Synthetic Cooperative Office");
    await expect(field("Branch name")).toHaveValue(
        "Synthetic Cooperative Office",
    );
    await expect(field("Street address")).toHaveValue(
        "12 Gen. Luna Street, Barangay 1",
    );
    await expect(field("Geofencing Radius (Meters)")).toHaveValue("40");
    await page.getByRole("link", { name: "Cancel", exact: true }).click();
    await page.getByRole("link", { name: "Edit branch", exact: true }).click();
    await expect(field("City")).toHaveValue("San Jose");
    for (const width of [390, 320]) {
        await page.setViewportSize({ width, height: 900 });
        const inputBox = await query.boundingBox(),
            buttonBox = await search.boundingBox();
        expect(Math.abs(inputBox.y - buttonBox.y)).toBeLessThan(2);
        expect(buttonBox.x + buttonBox.width).toBeLessThanOrEqual(width);
        expect((await info.boundingBox()).y).toBeGreaterThan(
            (await map.boundingBox()).y,
        );
        expect(
            await page.evaluate(
                () => document.documentElement.scrollWidth <= innerWidth,
            ),
        ).toBe(true);
    }
    await page.screenshot({
        path: "test-results/screenshots/branch-autofill-mobile.png",
        fullPage: true,
    });
});
