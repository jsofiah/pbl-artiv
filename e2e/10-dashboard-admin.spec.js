import { test, expect } from "@playwright/test";
import fs from "fs";
import { masuk, harusDitolak, menuDashboard } from "./helpers/dashboard.js";
import { saveEvidence } from "./helpers/evidence.js";

const URL = "/admin/dashboard";
const ANGKA = /^\s*[\d,]+\s*$/;

async function bukaDashboard(page) {
    await masuk(page, "admin");
    await page.goto(URL);
}

const kartu = (page, label) => page.locator("main a").filter({ has: page.getByText(label, { exact: true }) });

const nilai = (page, label) => kartu(page, label).locator("h3");

// Nilai di panel ringkasan bulan ini (kanan grafik)
const panel = (page, label) => page.locator(`main p:text-is("${label}") + * `).first();

async function bukaModalEkspor(page, format) {
    await page.getByRole("button", { name: "Ekspor Laporan" }).click();
    await page.getByRole("button", { name: format }).click();
    await expect(page.getByRole("heading", { name: "Ekspor Laporan Transaksi" })).toBeVisible();
}

async function isiTanggal(page, mulai, sampai) {
    await page.locator('input[name="start_date"]').fill(mulai);
    await page.locator('input[name="end_date"]').fill(sampai);
    await page.getByRole("button", { name: "Mulai Ekspor" }).click();
}

test.describe("Dashboard Admin", () => {
    // Halaman memuat aset dari internet; dengan slowMo, 30 detik bawaan sering kurang
    // retries: server PHP bawaan sesekali macet saat memuat halaman
    test.describe.configure({ timeout: 120_000, retries: 1 });

    test.afterEach(async ({ page }, testInfo) => {
        await saveEvidence(page, testInfo);
    });

    test("TC-DA-001: Membuka Dashboard lewat menu sidebar", async ({ page }) => {
        await masuk(page, "admin");
        await page.goto("/admin/monitoring");

        await menuDashboard(page, URL).click();

        await expect(page).toHaveURL(/\/admin\/dashboard$/);
        await expect(page.getByRole("heading", { name: "Halo, Admin!" })).toBeVisible();
        await expect(menuDashboard(page, URL)).toHaveClass(/bg-white\/20/);
    });

    test("TC-DA-002: Tamu diarahkan ke login staff", async ({ page }) => {
        await page.goto(URL);

        await expect(page).toHaveURL(/\/staff\/login$/);
    });

    test("TC-DA-003: Customer ditolak", async ({ page }) => {
        await masuk(page, "customer");
        await harusDitolak(page, URL);
    });

    test("TC-DA-004: Designer ditolak", async ({ page }) => {
        await masuk(page, "designer");
        await harusDitolak(page, URL);
    });

    test("TC-DA-005: Kartu Butuh Verifikasi", async ({ page }) => {
        await bukaDashboard(page);

        await expect(nilai(page, "Butuh Verifikasi")).toHaveText(ANGKA);
        await expect(kartu(page, "Butuh Verifikasi")).toContainText("Bukti transfer baru");
    });

    test("TC-DA-006: Kartu Sudah Dibayar", async ({ page }) => {
        await bukaDashboard(page);

        await expect(nilai(page, "Sudah Dibayar")).toHaveText(ANGKA);
        await expect(kartu(page, "Sudah Dibayar")).toContainText("Lunas bulan ini");
    });

    test("TC-DA-007: Pesanan Selesai sama antara kartu dan panel bulan ini", async ({ page }) => {
        await bukaDashboard(page);

        const diKartu = (await nilai(page, "Pesanan Selesai").innerText()).trim();

        expect(diKartu).toMatch(ANGKA);
        await expect(panel(page, "Order Selesai")).toContainText(`${diKartu} Pesanan`);
    });

    test("TC-DA-008: Total omset bulan ini dalam Rupiah", async ({ page }) => {
        await bukaDashboard(page);

        await expect(panel(page, "Total omset")).toHaveText(/^\s*Rp\s+[\d.]+\s*$/);
    });

    test("TC-DA-009: Kartu Menunggu Bayar", async ({ page }) => {
        await bukaDashboard(page);

        await expect(nilai(page, "Menunggu Bayar")).toHaveText(ANGKA);
        await expect(kartu(page, "Menunggu Bayar")).toContainText("< 24 jam");
    });

    test("TC-DA-010: Kartu Cari Desainer dan Sedang Dikerjakan", async ({ page }) => {
        await bukaDashboard(page);

        await expect(nilai(page, "Cari Desainer")).toHaveText(ANGKA);
        await expect(nilai(page, "Sedang Dikerjakan")).toHaveText(ANGKA);
    });

    test("TC-DA-011: Grafik pendapatan harian dan order per kategori tergambar", async ({ page }) => {
        await bukaDashboard(page);

        // ApexCharts dimuat dari CDN, butuh internet
        await expect(page.getByRole("heading", { name: "Statistik Pendapatan Harian" })).toBeVisible();
        await expect(page.locator("#chart-statistik svg.apexcharts-svg")).toBeVisible();
        await expect(page.getByRole("heading", { name: "Jumlah Order Terjual per Kategori Jasa" })).toBeVisible();
        await expect(page.locator("#chart-kategori svg.apexcharts-svg")).toBeVisible();
    });

    test("TC-DA-012: Tabel transaksi terbaru maksimal 5 baris", async ({ page }) => {
        await bukaDashboard(page);

        for (const kolom of ["Kode Order", "Customer & Layanan", "Nominal", "Status", "Aksi"]) {
            await expect(page.getByRole("columnheader", { name: kolom })).toBeVisible();
        }
        const baris = page.locator("main tbody tr");
        expect(await baris.count()).toBeGreaterThanOrEqual(1);
        expect(await baris.count()).toBeLessThanOrEqual(5);
    });

    test("TC-DA-013: Kartu mengarah ke Monitoring dengan filter yang sesuai", async ({ page }) => {
        await bukaDashboard(page);

        const tujuan = {
            "Butuh Verifikasi": "tab=pembayaran",
            "Sudah Dibayar": "subtab=berhasil",
            "Menunggu Bayar": "status_order=pending_unpaid",
            "Pesanan Selesai": "status_order=completed",
            "Cari Desainer": "status_order=waiting_designer",
            "Sedang Dikerjakan": "status_order=in_progress",
        };

        for (const [label, filter] of Object.entries(tujuan)) {
            await page.goto(URL);
            await kartu(page, label).click();
            await expect(page, label).toHaveURL(new RegExp(`/admin/monitoring\\?.*${filter}`));
        }
    });

    test("TC-DA-014: Tombol Lihat Laporan membuka halaman Laporan", async ({ page }) => {
        await bukaDashboard(page);

        await page.getByRole("link", { name: "Lihat Laporan" }).click();

        await expect(page).toHaveURL(/\/admin\/laporan$/);
    });

    for (const [id, format, ekstensi] of [
        ["TC-DA-015", "Excel (.xlsx)", "xlsx"],
        ["TC-DA-016", "PDF (.pdf)", "pdf"],
        ["TC-DA-017", "CSV (.csv)", "csv"],
    ]) {
        test(`${id}: Ekspor laporan ${ekstensi}`, async ({ page }) => {
            await bukaDashboard(page);
            await bukaModalEkspor(page, format);

            const unduhan = page.waitForEvent("download");
            await isiTanggal(page, "2026-01-01", "2026-12-31");
            const file = await unduhan;

            expect(file.suggestedFilename()).toBe(`laporan-transaksi.${ekstensi}`);
            expect(fs.statSync(await file.path()).size).toBeGreaterThan(0);
            await expect(page.getByText("Laporan berhasil diunduh")).toBeVisible();
        });
    }

    test("TC-DA-018: Ekspor ditolak jika tanggal akhir sebelum tanggal awal", async ({ page }) => {
        // BUG: fetch ekspor tidak mengirim "Accept: application/json", jadi gagal validasi = redirect 200
        // dan halaman HTML terunduh sebagai laporan. Hapus baris ini setelah diperbaiki.
        test.fail(true, "Bug ekspor: tanggal terbalik tetap mengunduh file");
        await bukaDashboard(page);
        await bukaModalEkspor(page, "CSV (.csv)");
        let terunduh = false;
        page.on("download", () => (terunduh = true));

        await isiTanggal(page, "2026-12-31", "2026-01-01");

        await expect(page.getByText("Gagal mengunduh laporan.")).toBeVisible();
        expect(terunduh).toBe(false);
    });

    test("TC-DA-019: Tombol Batal menutup modal ekspor", async ({ page }) => {
        await bukaDashboard(page);
        await bukaModalEkspor(page, "PDF (.pdf)");

        await page.getByRole("button", { name: "Batal" }).click();

        await expect(page.getByRole("heading", { name: "Ekspor Laporan Transaksi" })).toBeHidden();
    });
});
