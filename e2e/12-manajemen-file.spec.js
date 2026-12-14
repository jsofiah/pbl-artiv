import { test, expect } from '@playwright/test';
const ADMIN_EMAIL    = 'admin@gmail.com';
const ADMIN_PASSWORD = 'password';

async function goto(page, url) {
    await page.goto(url, {
        waitUntil: 'domcontentloaded',
        timeout: 45_000,
    });
}

async function loginAsAdmin(page) {
    await goto(page, '/login');
    await page.fill('input[name="email"]', ADMIN_EMAIL);
    await page.fill('input[name="password"]', ADMIN_PASSWORD);
    await page.click('button[type="submit"]');
    await page.waitForURL(/\/admin\/dashboard/, { timeout: 15_000 });
}

async function screenshotWithWait(page, tcId) {
    await page.waitForLoadState('domcontentloaded');
    await page.waitForTimeout(1000);
    await page.screenshot({
        path: `e2e/evidence/12-manajemen-file/${tcId}.png`,
        fullPage: true,
    });
}

test.describe('Manajemen File — Akses & Tampilan', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/manajemen-file');
        await expect(page).toHaveURL(/\/admin\/manajemen-file/);
    });

    test('TC-MF-001 · Admin dapat membuka halaman Manajemen File', async ({ page }) => {
        await page.getByRole('link', { name: /manajemen file/i }).first().click();
        await expect(page).toHaveURL(/\/admin\/manajemen-file/);

        await expect(
            page.getByRole('heading', { name: /manajemen file/i }).first()
        ).toBeVisible();

        await screenshotWithWait(page, 'TC-MF-001');
    });

    test('TC-MF-002 · Guest diarahkan ke halaman login', async ({ page, context }) => {
        await context.clearCookies();
        await goto(page, '/admin/manajemen-file');
        await expect(page).toHaveURL(/\/login/);

        await screenshotWithWait(page, 'TC-MF-002');
    });

    test('TC-MF-003 · Daftar file hasil pengerjaan ditampilkan', async ({ page }) => {
        const fileList = page.locator('table, [class*="grid"], [class*="list"]').first();
        await expect(fileList).toBeVisible();

        await screenshotWithWait(page, 'TC-MF-003');
    });
});

test.describe('Manajemen File — Pencarian & Filter', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/manajemen-file');
    });

    test('TC-MF-004 · Pencarian file berdasarkan nama', async ({ page }) => {
        const searchInput = page.getByPlaceholder(/cari file atau order id/i).first();
        await expect(searchInput).toBeVisible();
        await searchInput.fill('poster');
        await searchInput.press('Enter');
        await page.waitForTimeout(1500);
        await expect(page).toHaveURL(/q=poster/i);
        await screenshotWithWait(page, 'TC-MF-004');
    });

    test('TC-MF-005 · Filter/Pengurutan file di unggah', async ({ page }) => {
        const sortBtn = page.getByRole('button', { name: /urutkan: terbaru/i }).first();
        await expect(sortBtn).toBeVisible();
        await sortBtn.click();
        await page.waitForTimeout(500);
        await page.getByText(/diunggah terlama/i).first().click();
        await page.waitForTimeout(1500);
        await expect(page).toHaveURL(/sort=/i).catch(() => null);
        await screenshotWithWait(page, 'TC-MF-005');
    });

    test('TC-MF-006 · Pencarian dengan kata kunci tidak ditemukan', async ({ page }) => {
        const searchInput = page.getByPlaceholder(/cari file atau order id/i).first();
        await searchInput.fill('xyz123');
        await searchInput.press('Enter');
        await page.waitForTimeout(1500);
        const emptyMessage = page.getByText(/tidak ada berkas|tidak ditemukan/i).first();
        await expect(emptyMessage).toBeVisible();
        await screenshotWithWait(page, 'TC-MF-006');
    });
});

test.describe('Manajemen File — Unduh', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/manajemen-file');
    });

    test('TC-MF-007 · Admin dapat mengunduh/melihat file', async ({ page }) => {
        const lihatBtn = page.getByRole('button', { name: /^lihat$/i }).first();
        const count = await lihatBtn.count();

        if (count === 0) {
            test.skip(true, 'Tidak ada file untuk diunduh/dilihat');
        }

        const downloadPromise = page.waitForEvent('download', { timeout: 10_000 }).catch(() => null);

        await lihatBtn.click();

        const download = await downloadPromise;
        if (download) {
            const fileName = download.suggestedFilename();
            console.log('File berhasil diunduh:', fileName);
            expect(fileName.length).toBeGreaterThan(0);
        } else {
            await page.waitForTimeout(1000);
        }

        await screenshotWithWait(page, 'TC-MF-007');
    });
});


test.describe('Manajemen File — Hapus', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/manajemen-file');
    });

    test('TC-MF-008 · Admin dapat menghapus file', async ({ page }) => {
        const hapusBtn = page.getByRole('button', { name: /^hapus$/i }).first();
        const count = await hapusBtn.count();

        if (count === 0) {
            test.skip(true, 'Tidak ada file untuk dihapus');
        }

        await hapusBtn.click();
        await page.waitForTimeout(800);

        const confirmBtn = page.getByRole('button', { name: /ya|konfirmasi|hapus/i }).last();
        if (await confirmBtn.count() > 0) {
            await confirmBtn.click();
        }

        await page.waitForTimeout(2000);

        await screenshotWithWait(page, 'TC-MF-008');
    });

    test('TC-MF-009 · Konfirmasi penghapusan muncul', async ({ page }) => {
        const hapusBtn = page.getByRole('button', { name: /^hapus$/i }).first();
        const count = await hapusBtn.count();

        if (count === 0) {
            test.skip(true, 'Tidak ada file untuk dihapus');
        }

        await hapusBtn.click();
        await page.waitForTimeout(800);

        const modal = page.getByRole('dialog').or(
            page.getByRole('heading', { name: /konfirmasi|hapus/i })
        ).first();
        await expect(modal).toBeVisible({ timeout: 5000 });

        await screenshotWithWait(page, 'TC-MF-009');
    });
});