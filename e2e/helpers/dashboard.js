// Login bersama untuk test dashboard (09 & 10).
// Route login dibatasi 5x per menit, jadi tiap peran login sekali lalu cookie-nya dipakai ulang.
import { expect } from "@playwright/test";

const AKUN = {
    admin: { email: "admin@gmail.com", url: "/staff/login", tombol: "Masuk ke Panel" },
    designer: { email: "designer@gmail.com", url: "/staff/login", tombol: "Masuk ke Panel" },
    customer: { email: "customer@gmail.com", url: "/login", tombol: "Masuk" },
};
const PASSWORD = process.env.E2E_PASSWORD || "password";
const cookies = {};

export async function masuk(page, peran) {
    if (cookies[peran]) {
        await page.context().addCookies(cookies[peran]);
        return;
    }
    const { email, url, tombol } = AKUN[peran];
    await page.goto(url);
    await page.locator('input[name="email"]').fill(email);
    await page.locator('input[name="password"]').fill(PASSWORD);
    await page.getByRole("button", { name: tombol, exact: true }).click();
    await expect(page).not.toHaveURL(/\/login/);
    cookies[peran] = await page.context().cookies();
}

export async function harusDitolak(page, url) {
    const respons = await page.goto(url);
    expect(respons.status()).toBe(403);
    await expect(page.getByText("Ups! Akses dilarang!")).toBeVisible();
}

export function menuDashboard(page, url) {
    return page.locator(`nav a[href$="${url}"]`).first();
}
