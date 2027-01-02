import { test, expect } from "@playwright/test";

test("local learner signs in, enrolls, reads, saves completion and sees persisted progress", async ({ page }) => {
  const email = process.env.COURSIQ_DEMO_EMAIL;
  const password = process.env.COURSIQ_DEMO_PASSWORD;
  if (!email || !password) throw new Error("Create a local demo account and supply COURSIQ_DEMO_EMAIL and COURSIQ_DEMO_PASSWORD.");
  const probe = await page.request.get("http://127.0.0.1:8000/api/v1/me", { headers: { Accept: "application/json", Origin: "http://127.0.0.1:3000" } });
  console.info("Direct API health probe:", probe.status(), probe.headers()["content-type"]);
  expect(probe.status(), "The standalone Laravel HTTP API must reject unauthenticated access").toBe(401);
  expect(probe.headers()["content-type"]).toContain("application/json");
  expect(probe.headers()["access-control-allow-origin"]).toBe("http://127.0.0.1:3000");
  page.on("response", (response) => {
    const path = new URL(response.url()).pathname;
    if (path.startsWith("/api/v1/")) console.info("API", response.request().method(), path, response.status());
  });
  page.on("pageerror", (error) => console.info("Browser exception type:", error.name));
  await page.goto("/");
  await expect(page.getByRole("heading", { name: "Welcome to Coursiq" })).toBeVisible();
  await expect(page.getByLabel("Email address")).toBeEnabled({ timeout: 20_000 });
  await page.getByLabel("Email address").fill(email);
  await page.getByLabel("Password").fill(password);
  const loginResponse = page.waitForResponse((response) => new URL(response.url()).pathname === "/api/v1/auth/login");
  await page.getByRole("button", { name: "Sign in", exact: true }).click();
  expect((await loginResponse).status(), "Local login must succeed").toBe(200);
  await expect(page.getByRole("heading", { name: "Welcome, Demo." })).toBeVisible({ timeout: 20_000 });
  await page.getByRole("button", { name: "Explore courses", exact: true }).first().click();
  await page.getByRole("textbox", { name: "Search courses" }).fill("Web Development");
  await expect(page.getByRole("heading", { name: "Web Development Foundations" })).toBeVisible();
  await expect(page.getByRole("heading", { name: "Python for Everyday Automation" })).toHaveCount(0);
  await page.getByRole("button", { name: "View course", exact: true }).click();
  await expect(page.getByRole("button", { name: /Style with CSS/ })).toBeDisabled();
  await page.getByRole("button", { name: "Enroll for free" }).click();
  await expect(page.getByText("0% complete", { exact: true })).toBeVisible();
  await page.getByRole("button", { name: /The anatomy of a web page/ }).click();
  await expect(page.getByText("HTML gives a document structure.", { exact: false })).toBeVisible();
  await page.getByRole("button", { name: "Mark as complete" }).click();
  await expect(page.getByText("33% complete", { exact: true })).toBeVisible();
  await page.getByRole("button", { name: "Next lesson" }).click();
  await expect(page.getByRole("heading", { name: "Style with CSS" })).toBeVisible();
  await page.getByRole("button", { name: "Mark as complete" }).click();
  await expect(page.getByText("67% complete", { exact: true })).toBeVisible();
  await page.getByRole("button", { name: "Next lesson" }).click();
  await page.getByRole("button", { name: "Mark as complete" }).click();
  await expect(page.getByText("100% complete", { exact: true })).toBeVisible();
  await page.getByRole("button", { name: "Sign out", exact: true }).click();
  await expect(page.getByRole("heading", { name: "Welcome to Coursiq" })).toBeVisible();
  await expect(page.getByLabel("Email address")).toBeEnabled({ timeout: 20_000 });
  await page.getByLabel("Email address").fill(email);
  await page.getByLabel("Password").fill(password);
  await page.getByRole("button", { name: "Sign in", exact: true }).click();
  await expect(page.getByRole("heading", { name: "Welcome, Demo." })).toBeVisible({ timeout: 20_000 });
  await page.getByRole("button", { name: "My learning" }).click();
  await expect(page.getByText("100%", { exact: true })).toBeVisible();
  await expect(page.getByRole("heading", { name: "Web Development Foundations" })).toBeVisible();
  // The layout remains usable on a phone-sized viewport.
  await page.setViewportSize({ width: 390, height: 844 });
  await expect(page.getByRole("button", { name: "Continue learning" })).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
});

test("instructor publishes a course, student earns a certificate and admin manages access",async({page})=>{
  const {execFileSync}=await import("node:child_process");
  async function enter(role:string){
    const account=JSON.parse(execFileSync("php",["laravel/artisan","coursiq:demo","--role="+role,"--json"],{encoding:"utf8"}));
    await page.goto("/");
    await page.getByLabel("Email address").fill(account.email);
    await page.getByLabel("Password").fill(account.password);
    await page.getByRole("button",{name:"Sign in",exact:true}).click();
    await expect(page.getByRole("heading",{name:"Welcome, Demo."})).toBeVisible();
    return account.email;
  }
  const click=async(name:string)=>page.getByRole("button",{name,exact:true}).first().click();
  await enter("instructor");
  await click("Instructor studio");
  await click("New course");
  for(const [key,value] of Object.entries({"Course title":"Arithmetic workshop",Description:"Addition basics","Lesson title":"Counting pairs","Reading material":"Two pairs make four.","Question text":"Two plus two?","Option A":"Four","Option B":"Three"})){
    await page.getByLabel(key,{exact:true}).fill(value);
  }
  await click("Save draft");
  await click("Edit");
  await page.getByLabel("Reading material").fill("Two pairs make four in total.");
  await click("Save changes");
  await expect(page.getByRole("button",{name:"Save changes"})).toHaveCount(0);
  await click("Publish");
  await expect(page.getByRole("button",{name:"Unpublish"})).toBeVisible();
  await click("Sign out");
  const email=await enter("student");
  await click("Explore courses");
  await page.getByLabel("Search courses").fill("Arithmetic workshop");
  await click("View course");
  await click("Enroll for free");
  await expect(page.getByText("0% complete",{exact:true})).toBeVisible();
  await page.getByRole("button",{name:/Counting pairs/}).click();
  await expect(page.getByText("Two pairs make four in total.")).toBeVisible();
  await click("Mark as complete");
  await page.getByLabel("Four",{exact:true}).check();
  await click("Submit quiz");
  await expect(page.getByRole("heading",{name:"Certificate of completion"})).toBeVisible();
  await click("Sign out");
  await enter("admin");
  await click("Members");
  await page.getByLabel("Search members").fill(email);
  await click("Suspend");
  await click("Activate");
  await expect(page.getByRole("button",{name:"Suspend",exact:true})).toBeVisible();
});
