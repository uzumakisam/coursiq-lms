export type Course = {
  id: number;
  title: string;
  description: string | null;
  status: string;
  price_minor: number;
  currency: string;
  published_lessons_count: number;
  category?: { name: string; slug: string } | null;
  instructor?: { first_name: string; last_name: string } | null;
};

export type Enrollment = {
  id: number;
  course_id: number;
  status: string;
  progress_percent: number;
  completed_at: string | null;
};
export type Lesson = {
  id: number;
  title: string;
  type: string;
  duration_minutes: number;
  sort_order: number;
  is_free_preview: boolean;
  completed: boolean;
  section?: { title: string };
};
export type LessonDetail = Lesson & { content_json?: { body?: unknown } | null };
export type Profile = { id: number; first_name: string; last_name: string; email: string; roles: string[] };
export type Summary = { enrollments_total: number; courses_completed: number; available_exams: number };

export class ApiError extends Error {
  constructor(message: string, public status: number) {
    super(message);
    this.name = "ApiError";
  }
}

export async function request<T>(
  path: string,
  token?: string,
  options: { method?: "GET" | "POST" | "PATCH" | "PUT"; body?: unknown; signal?: AbortSignal } = {},
): Promise<T> {
  const response = await fetch((import.meta.env.DEV ? "http://127.0.0.1:8000" : "") + "/api/v1" + path, {
    method: options.method ?? "GET",
    signal: options.signal,
    credentials: "omit",
    redirect: "error",
    cache: "no-store",
    headers: {
      Accept: "application/json",
      ...(token ? { Authorization: "Bearer " + token } : {}),
      ...(options.body !== undefined ? { "Content-Type": "application/json" } : {}),
    },
    ...(options.body !== undefined ? { body: JSON.stringify(options.body) } : {}),
  });
  const data = await response.json().catch(() => null);
  if (!response.ok || data?.success !== true) {
    throw new ApiError(
      typeof data?.message === "string" && response.status < 500
        ? data.message
        : "The service is unavailable. Please try again.",
      response.status,
    );
  }
  return data.data as T;
}

export function errorMessage(error: unknown): string {
  return error instanceof ApiError ? error.message : "Couldn't reach the service. Please try again.";
}

export async function login(email: string, password: string, code?:string) {
  const data = await request<{ access_token?: string; requires_2fa:boolean }>("/auth/login", undefined, {
    method: "POST",
    body: { email, password, code },
  });
  if (data?.requires_2fa) return null;
  if (typeof data?.access_token !== "string") {
    throw new ApiError("The API did not return a session token.", 502);
  }
  return data.access_token;
}

export function activeEnrollment(enrollments: Enrollment[], courseId: number) {
  return enrollments.find((item) => item.course_id === courseId && (item.status === "active" || item.status === "completed"));
}

export function priceLabel(course: Course) {
  if (!course.price_minor) return "Free";
  try {
    return new Intl.NumberFormat("en", { style: "currency", currency: course.currency }).format(course.price_minor / 100);
  } catch {
    return course.currency + " " + (course.price_minor / 100).toFixed(2);
  }
}
