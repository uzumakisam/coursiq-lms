import test from "node:test";
import assert from "node:assert/strict";
import { CoursiqClient, CoursiqError } from "../src/index.js";
import { createServer } from "node:http";
import { once } from "node:events";

const api = "https://example.test/api/v1";
const token = "test-token-not-a-real-credential";
const json = (value, status = 200) => new Response(JSON.stringify(value), { status });
const make = (fetch, extras = {}) => new CoursiqClient({ baseUrl: api, token, fetch, ...extras });

const cases = [
  ["getProfile", [], "me", {}],
  ["listCourses", [], "courses", []],
  ["listCategories", [], "courses/categories", []],
  ["listTags", [], "courses/tags", []],
  ["listMyEnrollments", [], "enrollments/me", []],
  ["getStudentDashboard", [], "student/dashboard/summary", {}],
  ["getInstructorDashboard", [], "instructor/dashboard/summary", {}],
  ["getInstallationStatus", [], "install/status", {}],
  ["getCourse", [3], "courses/3", {}],
  ["listCourseSections", [3], "courses/3/sections", []],
  ["listCourseLessons", ["3"], "courses/3/lessons", []],
];

for (const [method, args, path, data] of cases) {
  test(method + " matches the Laravel contract", async () => {
    const client = make(async (url, init) => {
      assert.equal(url.href, api + "/" + path);
      assert.equal(init.method, "GET");
      assert.equal(init.headers.Accept, "application/json");
      assert.equal(init.redirect, "error");
      assert.equal(init.credentials, "omit");
      assert.equal(init.headers.Authorization, method === "getInstallationStatus" ? undefined : "Bearer " + token);
      return json({ success: true, data });
    });
    assert.deepEqual(await client[method](...args), data);
  });
}

test("requires HTTPS outside localhost and a valid API root", () => {
  for (const baseUrl of ["http://example.test/api/v1", "https://example.test", "https://user:pass@example.test/api/v1",
    "https://example.test/api/v1?q=1", "https://example.test/api/v1#x", "file:///api/v1"]) {
    assert.throws(() => new CoursiqClient({ baseUrl }), TypeError);
  }
  assert.doesNotThrow(() => new CoursiqClient({ baseUrl: "http://127.0.0.1:8000/api/v1/" }));
});

test("protected method fails locally without a token", async () => {
  const client = make(() => assert.fail("Must not call network"), { token: undefined });
  await assert.rejects(client.listCourses(), { code: "AUTH_REQUIRED" });
});

test("rejects unsafe resource IDs before sending requests", () => {
  const client = make(() => assert.fail("Must not call network"));
  for (const bad of ["../me", "1/../../m", "1?private=1", -1, 0, 1.2, NaN, "0", {}, undefined]) {
    assert.throws(() => client.getCourse(bad), TypeError);
  }
});

test("does not expose upstream error body", async () => {
  const client = make(async () => json({ message: "secret upstream text" }, 403));
  await assert.rejects(client.listCourses(), e =>
    e instanceof CoursiqError && e.status === 403 && e.code === "HTTP_ERROR" && !e.message.includes("secret"));
});

test("rejects invalid JSON and malformed success envelopes", async () => {
  for (const response of [
    new Response("<html>"), json({ success: true }), json({ success: false, data: [] }),
    json({ success: true, data: {} }), json({ success: true, data: [1] }),
  ]) {
    await assert.rejects(make(async () => response).listCourses(), { code: "INVALID_RESPONSE" });
  }
});

test("network and timeout failures are normalized", async () => {
  await assert.rejects(make(async () => { throw Error("sensitive network text"); }).listCourses(), { code: "NETWORK_ERROR" });
  const client = make(async (_url, { signal }) => new Promise((_resolve, reject) => {
    signal.addEventListener("abort", () => reject(new Error("aborted")), { once: true });
  }), { timeoutMs: 10 });
  await assert.rejects(client.listCourses(), { code: "TIMEOUT" });
});

test("real HTTP mock server roundtrip and no redirects with token", async () => {
  let count = 0;
  const server = createServer((req, res) => {
    count++;
    if (req.url === "/api/v1/courses") {
      assert.equal(req.headers.authorization, "Bearer " + token);
      res.setHeader("Content-Type", "application/json");
      res.end(JSON.stringify({ success: true, data: [{ id: 7, title: "Test course" }] }));
    } else if (req.url === "/api/v1/me") {
      res.writeHead(302, { Location: "/api/v1/redirected" }); res.end();
    } else {
      res.writeHead(500); res.end();
    }
  });
  server.listen(0, "127.0.0.1");
  await once(server, "listening");
  try {
    const client = new CoursiqClient({ baseUrl: "http://127.0.0.1:" + server.address().port + "/api/v1", token });
    assert.deepEqual(await client.listCourses(), [{ id: 7, title: "Test course" }]);
    await assert.rejects(client.getProfile(), { code: "NETWORK_ERROR" });
    assert.equal(count, 2);
  } finally {
    server.closeAllConnections();
    await new Promise(resolve => server.close(resolve));
  }
});
