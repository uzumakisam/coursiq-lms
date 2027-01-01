import test from "node:test";
import assert from "node:assert/strict";
import { execFile } from "node:child_process";
import { promisify } from "node:util";
import { createServer } from "node:http";
import { once } from "node:events";
import { fileURLToPath } from "node:url";
const run = promisify(execFile);
const executable = fileURLToPath(new URL("../bin/coursiq.js", import.meta.url));

test("CLI help and invalid command", async () => {
  const { stdout } = await run(process.execPath, [executable, "--help"]);
  assert.match(stdout, /COURSIQ_API_URL/);
  await assert.rejects(run(process.execPath, [executable, "unknown"]), { code: 1 });
});

test("CLI reads mock installation status without sending credentials", async () => {
  const server = createServer((request, response) => {
    assert.equal(request.url, "/api/v1/install/status");
    assert.equal(request.headers.authorization, undefined);
    response.setHeader("Content-Type", "application/json");
    response.end(JSON.stringify({ success: true, data: { installed: false, requires_install: true } }));
  });
  server.listen(0, "127.0.0.1");
  await once(server, "listening");
  try {
    const { stdout } = await run(process.execPath, [executable, "status"], {
      env: { ...process.env, COURSIQ_API_URL: "http://127.0.0.1:" + server.address().port + "/api/v1", COURSIQ_TOKEN: "mock-token" },
    });
    assert.deepEqual(JSON.parse(stdout), { installed: false, requires_install: true });
  } finally {
    server.closeAllConnections();
    await new Promise(resolve => server.close(resolve));
  }
});
