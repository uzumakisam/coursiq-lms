#!/usr/bin/env node
import { CoursiqClient, CoursiqError } from "../src/index.js";

const usage = "Usage: coursiq <status|profile|courses|categories|tags|enrollments|student-dashboard|instructor-dashboard|course ID|sections ID|lessons ID>\n" +
  "Set COURSIQ_API_URL (ending in /api/v1) and COURSIQ_TOKEN in your environment.\n" +
  "status does not need a token. Prints JSON to stdout.";

const command = process.argv[2];
if (!command || command === "--help" || command === "-h") {
  console.log(usage);
} else {
  const commands = {
    "status": ["getInstallationStatus", 0],
    "profile": ["getProfile", 0],
    "courses": ["listCourses", 0],
    "categories": ["listCategories", 0],
    "tags": ["listTags", 0],
    "enrollments": ["listMyEnrollments", 0],
    "student-dashboard": ["getStudentDashboard", 0],
    "instructor-dashboard": ["getInstructorDashboard", 0],
    "course": ["getCourse", 1],
    "sections": ["listCourseSections", 1],
    "lessons": ["listCourseLessons", 1],
  };
  try {
    if (!Object.hasOwn(commands, command) || process.argv.length !== 3 + commands[command][1]) {
      throw new TypeError("Unknown command or incorrect number of arguments. See --help.");
    }
    const client = new CoursiqClient({
      baseUrl: process.env.COURSIQ_API_URL,
      token: process.env.COURSIQ_TOKEN,
    });
    console.log(JSON.stringify(await client[commands[command][0]](...process.argv.slice(3)), null, 2));
  } catch (err) {
    const detail = err instanceof CoursiqError ? err.code + ": " + err.message :
      err instanceof TypeError ? err.message : "Unexpected error";
    console.error(detail);
    process.exitCode = 1;
  }
}
