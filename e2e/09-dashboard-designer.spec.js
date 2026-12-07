import { test, expect } from "@playwright/test";
import { masuk, harusDitolak, menuDashboard } from "./helpers/dashboard.js";
import { saveEvidence } from "./helpers/evidence.js";

const URL = "/designer/dashboard";

async function bukaDashboard(page) {
    await masuk(page, "designer");
    await page.goto(URL);

    // Designer yang belum pernah menyetujui Ketentuan Layanan akan tertutup modal
    const setuju = page.getByRole("button", { name: "Setujui & Lanjutkan" });
    if (await setuju.count()) {
        await page.getByText("Saya telah membaca dan menyetujui").click();
        await setuju.click();
        await expect(setuju).toBeHidden();
    }
}

const kartu = (page, label) =>
    page
        .locator("main a")
        .filter({ has: page.getByText(label, { exact: true }) })
        .filter({ has: page.locator("[data-animate-value]") });

const nilai = (page, label) => kartu(page, label).locator("[data-animate-value]");

const bagian = (page, judul) =>
    page.locator("main section").filter({ has: page.getByRole("heading", { name: judul, exact: true }) });

test.describe("Dashboard Designer", () => {
    // Halaman memuat aset dari internet; dengan slowMo, 30 detik bawaan sering kurang
    // retries: server PHP bawaan sesekali macet saat memuat halaman
    test.describe.configure({ timeout: 120_000, retries: 1 });

    test.afterEach(async ({ page }, testInfo) => {
        await saveEvidence(page, testInfo);
    });

    test("TC-DD-001: Membuka Dashboard lewat menu sidebar", async ({ page }) => {
        await bukaDashboard(page);
        await page.goto("/designer/job-pool");

        await menuDashboard(page, URL).click();

        await expect(page).toHaveURL(/\/designer\/dashboard$/);
        await expect(page.locator("main h1")).toContainText("Halo,");
        await expect(menuDashboard(page, URL)).toHaveClass(/bg-white\/20/);
    });

    test("TC-DD-002: Tamu diarahkan ke login staff", async ({ page }) => {
        await page.goto(URL);

        await expect(page).toHaveURL(/\/staff\/login$/);
    });

    test("TC-DD-003: Customer ditolak", async ({ page }) => {
        await masuk(page, "customer");
        await harusDitolak(page, URL);
    });

    test("TC-DD-004: Admin ditolak", async ({ page }) => {
        await masuk(page, "admin");
        await harusDitolak(page, URL);
    });

    test("TC-DD-005: Jumlah order aktif konsisten di kartu, kapasitas, dan grafik status", async ({ page }) => {
        await bukaDashboard(page);

        const jumlah = Number(await nilai(page, "Order Aktif").getAttribute("data-animate-value"));

        // Angka kartu beranimasi dari 0, toHaveText menunggu sampai selesai
        await expect(nilai(page, "Order Aktif")).toHaveText(String(jumlah).padStart(2, "0"));
        await expect(bagian(page, "Kapasitas Order")).toContainText(new RegExp(`${jumlah}\\s*/\\s*\\d+`));
        await expect(bagian(page, "Status Order Aktif")).toContainText(`${jumlah} total`);
    });

    test("TC-DD-006: Jumlah order selesai ditampilkan", async ({ page }) => {
        await bukaDashboard(page);

        const jumlah = await nilai(page, "Order Selesai").getAttribute("data-animate-value");

        await expect(nilai(page, "Order Selesai")).toHaveText(jumlah.padStart(2, "0"));
    });

    test("TC-DD-007: Rating rata-rata ditampilkan", async ({ page }) => {
        await bukaDashboard(page);

        const rating = Number(await nilai(page, "Rating Rata-rata").getAttribute("data-animate-value"));

        expect(rating).toBeGreaterThanOrEqual(0);
        expect(rating).toBeLessThanOrEqual(5);
        await expect(nilai(page, "Rating Rata-rata")).toHaveText(`${rating.toFixed(1)} / 5.0`);
    });

    test("TC-DD-008: Total pendapatan ditampilkan dalam Rupiah", async ({ page }) => {
        await bukaDashboard(page);

        const total = Number(await nilai(page, "Pendapatan").getAttribute("data-animate-value"));

        await expect(nilai(page, "Pendapatan")).toHaveText(`Rp ${total.toLocaleString("id-ID")}`);
    });

    test("TC-DD-009: Grafik Pendapatan Bulanan tergambar", async ({ page }) => {
        await bukaDashboard(page);

        await expect(page.getByRole("heading", { name: "Pendapatan Bulanan" })).toBeVisible();
        // Canvas selalu ada di HTML; pastikan Chart.js benar-benar menggambarnya
        await expect
            .poll(() => page.evaluate(() => Boolean(window.Chart?.getChart(document.getElementById("trenChart")))))
            .toBe(true);
    });

    test("TC-DD-010: Kartu ringkasan mengarah ke halaman terkait", async ({ page }) => {
        await bukaDashboard(page);

        const tujuan = {
            "Order Baru": /\/designer\/job-pool$/,
            "Order Aktif": /\/designer\/pekerjaan-saya$/,
            "Order Selesai": /\/designer\/riwayat/,
            "Rating Rata-rata": /\/designer\/riwayat/,
            "Pendapatan": /\/designer\/riwayat/,
        };

        for (const [label, url] of Object.entries(tujuan)) {
            await page.goto(URL);
            await kartu(page, label).click();
            await expect(page, label).toHaveURL(url);
        }
    });

    test("TC-DD-011: Tombol Ambil membuka detail job", async ({ page }) => {
        await bukaDashboard(page);
        const ambil = page.getByRole("link", { name: "Ambil", exact: true }).first();
        test.skip((await ambil.count()) === 0, "Job Pool kosong, tidak ada tombol Ambil");

        await ambil.click();

        await expect(page).toHaveURL(/\/designer\/job-pool\/[\w-]+$/);
    });
});
