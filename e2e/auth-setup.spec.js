// @ts-check
import { test as setup } from "@playwright/test";

const authFile = "e2e/.auth/customer.json";

setup("authenticate as customer", async ({ page }) => {
  // ═══════════════════════════════════════════════════════════════
  // LISTENER — dipasang SEBELUM navigasi apa pun
  // ═══════════════════════════════════════════════════════════════
  page.on("response", (r) => {
    if (r.url().includes("/login") || r.request().method() === "POST") {
      const loc = r.headers()["location"] || "-";
      console.log(`[RESP] ${r.status()} ${r.request().method()} ${r.url()} → ${loc}`);
    }
  });

  page.on("framenavigated", (f) => {
    if (f === page.mainFrame()) console.log(`[NAV] ${f.url()}`);
  });

  page.on("requestfailed", (r) => {
    console.log(`[FAILED] ${r.url()} — ${r.failure()?.errorText}`);
  });

  page.on("pageerror", (e) => {
    console.log(`[JS-ERR] ${e.message}`);
  });

  // ═══════════════════════════════════════════════════════════════
  // NAVIGASI & LOGIN
  // ═══════════════════════════════════════════════════════════════
  await page.goto("/login", { waitUntil: "domcontentloaded" });
  console.log("[AWAL] URL:", page.url());

  await page.fill('input[name="email"]', "customer@gmail.com");
  await page.fill('input[name="password"]', "password");

  console.log("[ACTION] submit login");
  await page.click('button[type="submit"]');

  // ⭐ KUNCI: waitUntil "domcontentloaded" — jangan nunggu "load"
  await page.waitForURL(/\/customer\/beranda/, {
    timeout: 60_000,
    waitUntil: "domcontentloaded",
  });

  console.log("✅ Login berhasil:", page.url());

  await page.context().storageState({ path: authFile });
});