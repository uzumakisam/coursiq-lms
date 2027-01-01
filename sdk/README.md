# Coursiq API SDK (experimental)

Dependency-free, read-only JavaScript client and command-line tool for the
existing Coursiq v1 Laravel API implementation pack. TypeScript declarations are
included. Node.js 20+ is required; prefer a currently supported Node release.

This package is a local development preview. It is not published to npm and has
not been integration-tested against a live Laravel deployment.

## Quick start

From the repository root:

```sh
cd sdk
npm run check
npm test
```

No dependency installation is needed. The tests use simulated responses and a
local HTTP mock server (no real accounts or external servers).

## JavaScript

```js
import { CoursiqClient, CoursiqError } from "./sdk/src/index.js";

const client = new CoursiqClient({
  baseUrl: process.env.COURSIQ_API_URL,
  token: process.env.COURSIQ_TOKEN,
  timeoutMs: 15000
});

try {
  const courses = await client.listCourses();
  console.log(courses.map(({ id, title }) => ({ id, title })));
} catch (error) {
  if (error instanceof CoursiqError) console.error(error.code, error.status);
  else throw error;
}
```

Set the API root to the URL of your own integrated Coursiq API, e.g.
`https://lms.example.org/api/v1`. Only HTTPS is accepted except on loopback
for development. Obtain an appropriate access token from your own backend;
don't commit or share tokens. The SDK does not store them or retry requests.
The server remains responsible for authentication, roles, enrollment and tenant
isolation. The existing API is not approved for production use.

## CLI

Set `COURSIQ_API_URL` and `COURSIQ_TOKEN` through your shell or secret manager.
From the repository root, run:

```sh
node sdk/bin/coursiq.js --help
node sdk/bin/coursiq.js status
node sdk/bin/coursiq.js courses
node sdk/bin/coursiq.js sections 1
node sdk/bin/coursiq.js enrollments
```

Status is unauthenticated. Read-only endpoints require an appropriate token.
Output may include personal/course data; do not publish it or put it in shared logs.

## API methods

| Method | Laravel API path (relative to /api/v1) |
|---|---|
| getInstallationStatus | GET /install/status |
| getProfile | GET /me |
| listCourses | GET /courses |
| getCourse(id) | GET /courses/{course} |
| listCategories | GET /courses/categories |
| listTags | GET /courses/tags |
| listCourseSections(id) | GET /courses/{course}/sections |
| listCourseLessons(id) | GET /courses/{course}/lessons |
| listMyEnrollments | GET /enrollments/me |
| getStudentDashboard | GET /student/dashboard/summary |
| getInstructorDashboard | GET /instructor/dashboard/summary |

Results unwrap the existing `{ success: true, data: ... }` envelope;
resource fields remain flexible because the backend contract is still evolving.
The SDK rejects malformed responses and redirects and normalizes errors without
including upstream error bodies in error messages.

## Known limitations

- Read-only API methods only. No payments, mutations, auth/login, or installer setup.
- No live Laravel test application is included in the original archive.
- No publishing or package registry ownership is asserted. The manifest is
  intentionally private pending API integration and package-name review.

## License

[Apache License 2.0](LICENSE). Third-party notices, where present, remain applicable.
