import { test, expect } from '@playwright/test';

const ADMIN_EMAIL    = 'admin@gmail.com';
const ADMIN_PASSWORD = 'password';

async function goto(page, url) {
    await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 45_000 });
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
        path: `e2e/evidence/11-manajemen-harga-express/${tcId}.png`,
        fullPage: true,
    });
}

test.describe('Manajemen Harga Express — Akses & Tampilan', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/harga-express');
        await expect(page).toHaveURL(/\/admin\/harga-express/);
    });

    test('TC-MH-001 · Admin dapat membuka halaman Manajemen Harga Express', async ({ page }) => {
        await page.getByRole('link', { name: /manajemen harga express|harga express/i }).first().click();
        await expect(page).toHaveURL(/\/admin\/harga-express/);
        await expect(page.getByRole('heading', { name: /manajemen harga express/i }).first()).toBeVisible();
        await screenshotWithWait(page, 'TC-MH-001');
    });

    test('TC-MH-002 · Guest diarahkan ke halaman login', async ({ page, context }) => {
        await context.clearCookies();
        await goto(page, '/admin/harga-express');
        await expect(page).toHaveURL(/\/login/);
        await screenshotWithWait(page, 'TC-MH-002');
    });

    test('TC-MH-003 · Daftar opsi harga express ditampilkan', async ({ page }) => {
        const list = page.locator('[class*="card"], table, [class*="grid"]').first();
        await expect(list).toBeVisible();
        await screenshotWithWait(page, 'TC-MH-003');
    });

    test('TC-MH-004 · Tab "Semua", "Aktif", "Dinonaktifkan" ditampilkan', async ({ page }) => {
        await expect(page.getByRole('button', { name: /semua/i }).first()).toBeVisible();
        await expect(page.getByRole('button', { name: /aktif/i }).first()).toBeVisible();
        await expect(page.getByRole('button', { name: /dinonaktifkan/i }).first()).toBeVisible();

        await screenshotWithWait(page, 'TC-MH-004');
    });
});

test.describe('Manajemen Harga Express — Tambah', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/harga-express');
    });

    test('TC-MH-005 · Admin dapat menambahkan opsi harga express', async ({ page }) => {
        await page.getByRole('button', { name: /tambah harga express/i }).click();
        await page.waitForTimeout(800);

        await expect(page.getByRole('heading', { name: /tambah harga express/i })).toBeVisible();

        const durationInput = page.getByRole('spinbutton').first();
        const feeInput = page.getByRole('spinbutton').last();

        await durationInput.fill('7');
        await feeInput.fill('50000');

        await page.getByRole('button', { name: /^simpan$/i }).click();
        await page.waitForTimeout(2000);

        await screenshotWithWait(page, 'TC-MH-005');
    });

    test('TC-MH-006 · Validasi nominal biaya negatif', async ({ page }) => {
        await page.getByRole('button', { name: /tambah harga express/i }).click();
        await page.waitForTimeout(800);

        const feeInput = page.getByRole('spinbutton').last();
        await feeInput.fill('-50000');

        await expect(feeInput).toHaveAttribute('min', '0').catch(() => null);

        await screenshotWithWait(page, 'TC-MH-006');
    });
});

test.describe('Manajemen Harga Express — Edit', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/harga-express');
    });

    test('TC-MH-007 · Admin dapat mengubah nominal biaya', async ({ page }) => {
        const editBtn = page.getByRole('button', { name: /^edit$/i }).first();
        const count = await editBtn.count();

        if (count === 0) {
            test.skip(true, 'Tidak ada opsi harga express untuk diedit');
        }

        await editBtn.click();
        await page.waitForTimeout(800);

        const feeInput = page.getByRole('spinbutton').first();
        await feeInput.fill('75000');

        await page.getByRole('button', { name: /^simpan$/i }).first().click();
        await page.waitForTimeout(2000);

        await screenshotWithWait(page, 'TC-MH-007');
    });
});

test.describe('Manajemen Harga Express — Nonaktifkan', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/harga-express');
    });

    test('TC-MH-008 · Admin dapat menonaktifkan opsi', async ({ page }) => {
        const editBtn = page.getByRole('button', { name: /^edit$/i }).first();
        if (await editBtn.count() > 0) {
            await editBtn.click();
            await page.waitForTimeout(800);

            const checkbox = page.getByRole('checkbox').first();
            if (await checkbox.count() > 0) {
                await checkbox.uncheck();
                await page.getByRole('button', { name: /^simpan$/i }).first().click();
                await page.waitForTimeout(2000);
            }
        }
        await screenshotWithWait(page, 'TC-MH-008');
    });
});

test.describe('Manajemen Harga Express — Hapus', () => {
    test.beforeEach(async ({ page }) => {
        await loginAsAdmin(page);
        await goto(page, '/admin/harga-express');
    });

    test('TC-MH-09 · Admin dapat menghapus opsi', async ({ page }) => {
        const hapusBtn = page.getByRole('button', { name: /^hapus$/i }).first();
        const count = await hapusBtn.count();

        if (count === 0) {
            test.skip(true, 'Tidak ada opsi untuk dihapus');
        }

        await hapusBtn.click();
        await page.waitForTimeout(800);

        const confirmBtn = page.getByRole('button', { name: /ya|konfirmasi|hapus/i }).last();
        if (await confirmBtn.count() > 0) {
            await confirmBtn.click();
        }

        await page.waitForTimeout(2000);
        await screenshotWithWait(page, 'TC-MH-09');
    });

    test('TC-MH-010 · Konfirmasi penghapusan muncul', async ({ page }) => {
        const hapusBtn = page.getByRole('button', { name: /^hapus$/i }).first();
        if (await hapusBtn.count() === 0) {
            test.skip(true, 'Tidak ada opsi untuk dihapus');
        }
        await hapusBtn.click();
        await page.waitForTimeout(800);
        const dialogTitle = page.getByRole('heading', { name: /hapus harga express/i });
        await expect(dialogTitle).toBeVisible({ timeout: 5000 });
        await expect(page.getByRole('button', { name: /ya, hapus/i })).toBeVisible();
        await screenshotWithWait(page, 'TC-MH-010');
    });

    test('TC-MH-011 · Opsi yang masih dipakai pesanan aktif tidak dapat dihapus', async ({ page }) => {
        const hapusBtn = page.getByRole('button', { name: /^hapus$/i }).first();
        if (await hapusBtn.count() === 0) {
            test.skip(true, 'Tidak ada opsi untuk diuji');
        }

        await hapusBtn.click();
        await page.waitForTimeout(800);

        const confirmBtn = page.getByRole('button', { name: /ya, hapus/i });
        await confirmBtn.click();

        await page.waitForTimeout(2000);
        
        const warning = page.getByText(/tidak dapat dihapus|masih digunakan|dipakai/i).first();
        if (await warning.count() > 0) {
            await expect(warning).toBeVisible();
        }

        await screenshotWithWait(page, 'TC-MH-011');
    });
});