/**
 * Read-only Coursiq v1 client. Access controls belong to the server, not the SDK.
 * No external dependencies, token storage, automatic retries or telemetry.
 */
export class CoursiqError extends Error {
  constructor(message, { code = "UNKNOWN", status = null } = {}) {
    super(message);
    this.name = "CoursiqError";
    this.code = code;
    this.status = status;
  }
}

function apiRoot(value) {
  let url;
  try { url = new URL(value); } catch { throw new TypeError("Set a valid API base URL"); }
  const local = ["localhost", "127.0.0.1", "[::1]"].includes(url.hostname);
  if (url.protocol !== "https:" && !(local && url.protocol === "http:")) {
    throw new TypeError("Use HTTPS outside local development");
  }
  if (url.username || url.password || url.search || url.hash) {
    throw new TypeError("API base URL cannot contain credentials, query or fragment");
  }
  // Accept a deployment prefix, but require the explicit API root.
  const pathname = url.pathname.replace(/\/+$/, "");
  if (!pathname.endsWith("/api/v1")) throw new TypeError("API base URL must end in /api/v1");
  url.pathname = pathname + "/";
  return url.href;
}

function id(value) {
  if (typeof value === "number" && Number.isSafeInteger(value) && value > 0) {
    return String(value);
  }
  if (typeof value === "string" && /^[1-9][0-9]*$/.test(value) && value.length <= 20) {
    return value;
  }
  throw new TypeError("Resource ID must be a positive integer");
}

function object(value) {
  return value !== null && typeof value === "object" && !Array.isArray(value);
}

const endpoints = {
  profile: ["me", "object"],
  courses: ["courses", "array"],
  categories: ["courses/categories", "array"],
  tags: ["courses/tags", "array"],
  enrollments: ["enrollments/me", "array"],
  studentDashboard: ["student/dashboard/summary", "object"],
  instructorDashboard: ["instructor/dashboard/summary", "object"],
  installationStatus: ["install/status", "object", true],
};

export class CoursiqClient {
  #baseUrl;
  #token;
  #fetch;
  #timeoutMs;

  constructor({ baseUrl, token, fetch: fetchFn = globalThis.fetch, timeoutMs = 15000 } = {}) {
    this.#baseUrl = apiRoot(baseUrl);
    if (token !== undefined && (typeof token !== "string" || !token || /\s/.test(token))) {
      throw new TypeError("Bearer token must be a non-empty string without whitespace");
    }
    if (typeof fetchFn !== "function") throw new TypeError("A Fetch implementation is required");
    if (!Number.isInteger(timeoutMs) || timeoutMs < 1 || timeoutMs > 120000) {
      throw new RangeError("timeoutMs must be an integer from 1 to 120000");
    }
    this.#token = token;
    this.#fetch = fetchFn;
    this.#timeoutMs = timeoutMs;
  }

  async #get(path, shape, publicEndpoint = false) {
    if (!publicEndpoint && !this.#token) {
      throw new CoursiqError("An access token is required", { code: "AUTH_REQUIRED" });
    }
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), this.#timeoutMs);
    const headers = { Accept: "application/json" };
    if (!publicEndpoint) headers.Authorization = "Bearer " + this.#token;
    try {
      const response = await this.#fetch(new URL(path, this.#baseUrl), {
        method: "GET", headers, signal: controller.signal, redirect: "error", credentials: "omit",
      });
      if (!response.ok) {
        // Never include an upstream error body; it may contain personal data or secrets.
        throw new CoursiqError("Coursiq API returned HTTP " + response.status, {
          code: "HTTP_ERROR", status: response.status,
        });
      }
      let body;
      try { body = await response.json(); } catch {
        if (controller.signal.aborted) throw new CoursiqError("Request timed out", { code: "TIMEOUT" });
        throw new CoursiqError("Invalid JSON response", { code: "INVALID_RESPONSE", status: response.status });
      }
      if (!object(body) || body.success !== true ||
          (shape === "array" ? (!Array.isArray(body.data) || !body.data.every(object)) : !object(body.data))) {
        throw new CoursiqError("Unexpected Coursiq response format", {
          code: "INVALID_RESPONSE", status: response.status,
        });
      }
      return body.data;
    } catch (error) {
      if (error instanceof CoursiqError) throw error;
      if (controller.signal.aborted) throw new CoursiqError("Request timed out", { code: "TIMEOUT" });
      throw new CoursiqError("Request failed", { code: "NETWORK_ERROR" });
    } finally {
      clearTimeout(timer);
    }
  }

  getProfile() { return this.#get(...endpoints.profile); }
  listCourses() { return this.#get(...endpoints.courses); }
  listCategories() { return this.#get(...endpoints.categories); }
  listTags() { return this.#get(...endpoints.tags); }
  listMyEnrollments() { return this.#get(...endpoints.enrollments); }
  getStudentDashboard() { return this.#get(...endpoints.studentDashboard); }
  getInstructorDashboard() { return this.#get(...endpoints.instructorDashboard); }
  getInstallationStatus() { return this.#get(...endpoints.installationStatus); }
  getCourse(courseId) { return this.#get("courses/" + id(courseId), "object"); }
  listCourseSections(courseId) { return this.#get("courses/" + id(courseId) + "/sections", "array"); }
  listCourseLessons(courseId) { return this.#get("courses/" + id(courseId) + "/lessons", "array"); }
}
