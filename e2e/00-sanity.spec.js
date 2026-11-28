import { test } from "@playwright/test";

test("SANITY: apa yang sebenarnya terjadi saat login?", async ({ page }) => {
  page.on("response", r => {
    if (r.url().includes("/login") || r.request().method() === "POST") {
      const loc = r.headers()["location"] || "-";
      console.log(`[RESP] ${r.status()} ${r.request().method()} ${r.url()} → ${loc}`);
    }
  });

  page.on("framenavigated", f => {
    if (f === page.mainFrame()) console.log(`[NAV] ${f.url()}`);
  });

  await page.goto("/login", { waitUntil: "domcontentloaded" });
  console.log("[AWAL] URL:", page.url());

  await page.fill('input[name="email"]', "customer@gmail.com");
  await page.fill('input[name="password"]', "password");
  console.log("[ACTION] submit login");
  await page.click('button[type="submit"]');

  await page.waitForTimeout(15_000);
  console.log("[AKHIR] URL final:", page.url());

  const body = await page.locator("body").innerText();
  console.log("[BODY 500 char]:", body.slice(0, 500));
});