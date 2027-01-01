export type JsonObject = Record<string, unknown>;
export interface CoursiqOptions {
  baseUrl: string;
  token?: string;
  fetch?: typeof fetch;
  timeoutMs?: number;
}
export class CoursiqError extends Error {
  readonly code: string;
  readonly status: number | null;
  constructor(message: string, options?: { code?: string; status?: number | null });
}
export class CoursiqClient {
  constructor(options: CoursiqOptions);
  getProfile(): Promise<JsonObject>;
  listCourses(): Promise<JsonObject[]>;
  listCategories(): Promise<JsonObject[]>;
  listTags(): Promise<JsonObject[]>;
  listMyEnrollments(): Promise<JsonObject[]>;
  getStudentDashboard(): Promise<JsonObject>;
  getInstructorDashboard(): Promise<JsonObject>;
  getInstallationStatus(): Promise<JsonObject>;
  getCourse(courseId: number | string): Promise<JsonObject>;
  listCourseSections(courseId: number | string): Promise<JsonObject[]>;
  listCourseLessons(courseId: number | string): Promise<JsonObject[]>;
}
