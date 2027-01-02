import { Checkout, Studio, Members, FinalQuiz } from "../academy";
import { createFileRoute } from "@tanstack/react-router";
import { useEffect, useState } from "react";
import type { FormEvent, ReactNode } from "react";
import {
  ArrowLeft, ArrowRight, BookOpen, BookMarked, CheckCircle2, ChevronRight, Clock3,
  Code2, Compass, GitBranch, GraduationCap, LayoutDashboard, LockKeyhole, LogOut,
  Search, Terminal, CircleAlert, LibraryBig, LoaderCircle,
} from "lucide-react";
import {
  activeEnrollment, ApiError, errorMessage, login, priceLabel, request,
} from "../lib/learning-api";
import type { Course, Enrollment, Lesson, LessonDetail, Profile } from "../lib/learning-api";

const repository = "https://github.com/Gowthamgolla/coursiq-lms";
export const Route = createFileRoute("/")({ component: LearningApp });
type View = "studio" | "members" | "overview" | "explore" | "learning";

function Brand() {
  return <div className="cq-brand"><span className="cq-mark"><GraduationCap size={24} /></span><span>Coursiq<span className="cq-brand-dot">.</span></span></div>;
}

function ErrorNotice({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return <div className="cq-error" role="alert"><CircleAlert size={19} /><span>{message}</span>{onRetry && <button type="button" className="cq-link" onClick={onRetry}>Try again</button>}</div>;
}

function LearningApp() {
  const [token, setToken] = useState<string | null>(null);
  const [sessionMessage, setSessionMessage] = useState("");
  return token ? <Workspace token={token} onSessionEnd={(message) => {
    setToken(null);
    setSessionMessage(message ?? "");
  }} /> : <SignIn onLogin={(next) => { setSessionMessage(""); setToken(next); }} sessionMessage={sessionMessage} />;
}

function SignIn({ onLogin, sessionMessage }: { onLogin: (token: string) => void; sessionMessage: string }) {
  const [email, setEmail] = useState("");
  const [code,setCode]=useState<string|null>(null);
  const [password, setPassword] = useState("");
  const [pending, setPending] = useState(false);
  const [hydrated, setHydrated] = useState(false);
  const [error, setError] = useState(sessionMessage);
  useEffect(() => {
    setHydrated(true);
    const state=new URLSearchParams(window.location.search).get("checkout");
    if(state) setError(state==="returned"?"Sign in to check My learning. Enrollment appears once Stripe confirms payment.":"Checkout cancelled. Sign in to continue.");
  }, []);
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setPending(true);
    setError("");
    try {
      const token=await login(email.trim(), password, code??undefined);
      if(token===null){ setCode(""); return; }
      onLogin(token);
    } catch (reason) {
      setError(errorMessage(reason));
    } finally {
      setPending(false);
    }
  }
  return <div className="cq-login-layout">
    <section className="cq-login-story">
      <Brand />
      <div className="cq-story-inner">
        <span className="cq-story-tag">Open-source learning workspace</span>
        <h1>Make progress.<br />One lesson<br />at a time<span>.</span></h1>
        <p>Explore courses, build practical skills and track the work you actually complete.</p>
        <div className="cq-story-visual" aria-hidden="true">
          <div className="cq-visual-card"><span><BookOpen size={25} /></span><div><strong>Read and learn</strong><div className="cq-visual-line" /><div className="cq-visual-line short" /></div></div>
          <div className="cq-visual-card second"><span><CheckCircle2 size={25} /></span><div><strong>Build a learning habit</strong><div className="cq-visual-line" /><div className="cq-visual-line short" /></div></div>
        </div>
      </div>
      <a href={repository} className="cq-story-link">Explore the source code <ArrowRight size={16} /></a>
    </section>
    <main className="cq-login-main">
      <div className="cq-login-card">
        <p className="cq-eyebrow">Academy sign-in</p>
        <h2>Welcome to Coursiq</h2>
        <p className="cq-muted">Sign in to your academy account.</p>
        {error && <ErrorNotice message={error} />}
        <form method="post" onSubmit={submit} className="cq-form">
          <label htmlFor="cq-email">Email address</label>
          <input id="cq-email" disabled={!hydrated || pending} type="email" autoComplete="username" placeholder="you@example.test" value={email} onChange={(event) => setEmail(event.target.value)} required />
          <label htmlFor="cq-password">Password</label>
          <input id="cq-password" disabled={!hydrated || pending} type="password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} required />
          {code!==null && <><label htmlFor="verify">Check your email for an 8-digit code. It expires in five minutes.</label>
          <input id="verify" inputMode="numeric" pattern="[0-9]{8}" autoComplete="one-time-code" required value={code} onChange={e=>setCode(e.target.value)}/>
          <button type="button" onClick={()=>setCode(null)}>Start over</button></>}
          <button className="cq-primary" type="submit" disabled={!hydrated || pending}>{pending ? "Signing in…" : "Sign in"} <ArrowRight size={18} /></button>
        </form>
        {import.meta.env.DEV && <><div className="cq-demo-note"><Terminal size={19} /><div><strong>First time here?</strong><p>From the Laravel directory, run <code>php artisan coursiq:demo</code> to generate a private local demo login.</p><a href={repository + "/blob/main/laravel/README.md"}>Setup instructions <ArrowRight size={13} /></a></div></div>
        <p className="cq-small">For local testing only. Do not enter real student information.</p></>}
      </div>
    </main>
  </div>;
}

const navigation: { key: View; label: string; icon: typeof Compass }[] = [
  { key: "overview", label: "Overview", icon: LayoutDashboard },
  { key: "explore", label: "Explore courses", icon: Compass },
  { key: "learning", label: "My learning", icon: BookMarked },
];

function Workspace({ token, onSessionEnd }: { token: string; onSessionEnd: (message?: string) => void }) {
  const [view, setView] = useState<View>("overview");
  const [profile, setProfile] = useState<Profile | null>(null);
  const [courses, setCourses] = useState<Course[]>([]);
  const [enrollments, setEnrollments] = useState<Enrollment[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [retry, setRetry] = useState(0);
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState("All courses");
  const [courseId, setCourseId] = useState<number | null>(null);
  const [lessons, setLessons] = useState<Lesson[] | null>(null);
  const [lessonId, setLessonId] = useState<number | null>(null);
  const [detail, setDetail] = useState<LessonDetail | null>(null);
  const [courseError, setCourseError] = useState("");
  const [outlineRetry, setOutlineRetry] = useState(0);
  const [lessonRetry, setLessonRetry] = useState(0);
  const [busy, setBusy] = useState(false);
  const selected = courses.find((course) => course.id === courseId);
  const enrolled = selected ? activeEnrollment(enrollments, selected.id) : undefined;
  const completed = enrollments.filter((item) => item.status !== "canceled" && item.progress_percent >= 100).length;
  const myCourses = courses.filter((course) => activeEnrollment(enrollments, course.id));
  const published = courses.filter((course) => course.status === "published");

  const admin = profile?.roles.some(role=>["admin","super_admin"].includes(role));
  const links = [...navigation];
  if (admin || profile?.roles.includes("instructor")) links.push({key:"studio",label:"Instructor studio",icon:GraduationCap});
  if (admin) links.push({key:"members",label:"Members",icon:LibraryBig});

  function handleError(reason: unknown, setter: (message: string) => void) {
    if (reason instanceof ApiError && reason.status === 401) {
      onSessionEnd("Your session expired. Sign in again.");
    } else {
      setter(errorMessage(reason));
    }
  }

  useEffect(() => {
    const controller = new AbortController();
    const signal = controller.signal;
    setLoading(true);
    setError("");
    Promise.all([
      request<Profile>("/me", token, { signal }),
      request<Course[]>("/courses", token, { signal }),
      request<Enrollment[]>("/enrollments/me", token, { signal }),
    ]).then(([me, catalog, items]) => {
      if (signal.aborted) return;
      setProfile(me);
      setCourses(catalog.filter((course) => course.status === "published"));
      setEnrollments(items);
      setLoading(false);
    }).catch((reason) => {
      if (!signal.aborted) {
        handleError(reason, setError);
        setLoading(false);
      }
    });
    return () => controller.abort();
  }, [token, retry]); // Refresh explicitly on retry or enrollment reload.

  useEffect(() => {
    if (courseId === null) return;
    const controller = new AbortController();
    setLessons(null);
    setCourseError("");
    request<Lesson[]>("/courses/" + courseId + "/lessons", token, { signal: controller.signal })
      .then((items) => { if (!controller.signal.aborted) setLessons(items); })
      .catch((reason) => { if (!controller.signal.aborted) handleError(reason, setCourseError); });
    return () => controller.abort();
  }, [token, courseId, outlineRetry]);

  useEffect(() => {
    if (lessonId === null) return;
    const controller = new AbortController();
    setDetail(null);
    setCourseError("");
    request<LessonDetail>("/courses/lessons/" + lessonId, token, { signal: controller.signal })
      .then((item) => { if (!controller.signal.aborted) setDetail(item); })
      .catch((reason) => { if (!controller.signal.aborted) handleError(reason, setCourseError); });
    return () => controller.abort();
  }, [token, lessonId, lessonRetry]);

  function navigate(next: View) {
    setView(next); setCourseId(null); setLessonId(null); setLessons(null); setDetail(null);
    setCategory("All courses"); setQuery(""); setCourseError("");
  }
  function openCourse(course: Course) {
    setCourseId(course.id); setLessonId(null); setLessons(null); setDetail(null); setCourseError("");
  }
  async function enroll() {
    if (!selected || busy) return;
    setBusy(true); setCourseError("");
    try {
      const item = await request<Enrollment>("/enrollments", token, { method: "POST", body: { course_id: selected.id } });
      setEnrollments((previous) => [...previous.filter((old) => old.id !== item.id), item]);
      setOutlineRetry((old) => old + 1);
    } catch (reason) { handleError(reason, setCourseError); }
    finally { setBusy(false); }
  }
  async function completeLesson() {
    if (busy || !enrolled || !detail || detail.type !== "text") return;
    setBusy(true); setCourseError("");
    try {
      const response = await request<{ enrollment: Enrollment }>("/courses/lessons/" + detail.id + "/complete", token, { method: "POST" });
      setEnrollments((items) => items.map((item) => item.id === response.enrollment.id ? response.enrollment : item));
      setLessons((items) => items?.map((item) => item.id === detail.id ? { ...item, completed: true } : item) ?? null);
    } catch (reason) { handleError(reason, setCourseError); }
    finally { setBusy(false); }
  }
  async function signOut() {
    setBusy(true);
    try {
      await request<unknown>("/auth/logout", token, { method: "POST" });
      onSessionEnd();
    } catch {
      onSessionEnd("Signed out of this browser. The server could not confirm token revocation; it expires within one hour.");
    }
  }
  function chooseLesson(item: Lesson) {
    if (busy || (!enrolled && !item.is_free_preview)) return;
    setLessonId(item.id); setDetail(null); setCourseError("");
  }

  const list = view === "learning" ? myCourses : published;
  const categories = ["All courses", ...Array.from(new Set(list.map((course) => course.category?.name).filter((name): name is string => Boolean(name))))];
  const filtered = list.filter((course) => (
    (category === "All courses" || course.category?.name === category)
    && (course.title + " " + (course.description ?? "")).toLowerCase().includes(query.toLowerCase().trim())
  ));
  return <div className="cq-workspace">
    <aside className="cq-sidebar">
      <Brand />
      <nav aria-label="Learning workspace">
        {links.map(({ key, label, icon: Icon }) => <button key={key} disabled={busy} aria-current={view === key && !selected ? "page" : undefined} className={"cq-nav-item " + (view === key ? "active" : "")} onClick={() => navigate(key)}><Icon size={20} /><span>{label}</span></button>)}
      </nav>
      <div className="cq-sidebar-bottom">
        <div className="cq-local-label"><span /> Academy workspace</div>
        <a href={repository} className="cq-source">GitHub repository <ArrowRight size={15} /></a>
        <button className="cq-sign-out" disabled={busy} onClick={signOut}><LogOut size={18} /> Sign out</button>
      </div>
    </aside>
    <div className="cq-main">
      <header className="cq-topbar">
        <span>{selected ? "Courses / " + selected.title : links.find((item) => item.key === view)?.label}</span>
        <div className="cq-profile"><span className="cq-avatar">{profile?.first_name?.[0] ?? "L"}</span><div><strong>{profile ? profile.first_name + " " + profile.last_name : "Learner"}</strong><small>Academy account</small></div></div>
      </header>
      <main className="cq-page">
        {loading ? <div className="cq-loading" role="status"><LoaderCircle className="cq-spin" /> Loading your workspace…</div> : error ? <ErrorNotice message={error} onRetry={() => setRetry((old) => old + 1)} /> : view==="studio" ? <Studio token={token} onChange={()=>setRetry(n=>n+1)}/> : view==="members" && profile ? <Members token={token} self={profile.id}/> : selected ? <>
          <button className="cq-back" disabled={busy} onClick={() => { setCourseId(null); setLessonId(null); setLessons(null); setDetail(null); }}><ArrowLeft size={18} /> Back to courses</button>
          <div className="cq-course-header">
            <p className="cq-eyebrow">{selected.category?.name ?? "Course"}</p>
            <h1>{selected.title}</h1>
            <p>{selected.description ?? "Start learning with this course."}</p>
            <div className="cq-course-meta"><span><BookOpen size={17} />{selected.published_lessons_count} lessons</span><span><GraduationCap size={17} />{selected.instructor ? selected.instructor.first_name + " " + selected.instructor.last_name : "Course instructor"}</span></div>
            {enrolled ? <div className="cq-course-progress"><Progress value={enrolled.progress_percent} /><strong>{enrolled.progress_percent}% complete</strong></div> : <div className="cq-enroll-area">{selected.price_minor === 0 ? <button className="cq-primary cq-fit" onClick={enroll} disabled={busy}>{busy ? "Enrolling…" : "Enroll for free"} <ArrowRight size={17} /></button> : <Checkout token={token} id={selected.id} price={priceLabel(selected)}/>}</div>}
          </div>
          {courseError && <ErrorNotice message={courseError} onRetry={() => lessonId !== null ? setLessonRetry((n) => n + 1) : setOutlineRetry((n) => n + 1)} />}
          {enrolled && enrolled.progress_percent===100 && <FinalQuiz key={selected.id} token={token} id={selected.id}/>}
          <div className="cq-reader-layout">
            <section className="cq-outline" aria-label="Course lessons"><h2>Course content</h2>
              {lessons === null ? <p className="cq-muted">Loading lessons…</p> : lessons.length === 0 ? <p className="cq-muted">No published lessons yet.</p> : lessons.map((item, index) => {
                const locked = !enrolled && !item.is_free_preview;
                return <button key={item.id} className={"cq-lesson " + (lessonId === item.id ? "selected" : "")} disabled={busy || locked} onClick={() => chooseLesson(item)} aria-current={lessonId === item.id ? "true" : undefined}><span className="cq-lesson-number">{item.completed ? <CheckCircle2 size={20} /> : locked ? <LockKeyhole size={17} /> : index + 1}</span><span><strong>{item.title}</strong><small>{item.duration_minutes} min {locked ? "· Enroll to unlock" : item.is_free_preview && !enrolled ? "· Preview" : item.completed ? "· Complete" : ""}</small></span><ChevronRight size={16} /></button>;
              })}
            </section>
            <article className="cq-reading" aria-label="Lesson reader">
              {lessonId === null ? <div className="cq-reader-empty"><div className="cq-empty-icon"><BookOpen size={30} /></div><h2>Ready to learn?</h2><p>{enrolled ? "Choose a lesson from the course outline to begin." : "Enroll to access the complete course, or open a free preview."}</p></div> : detail === null ? <div className="cq-loading" role="status"><LoaderCircle className="cq-spin" />Loading lesson…</div> : <>
                <p className="cq-eyebrow"><Clock3 size={15} /> {detail.duration_minutes} min · {detail.type === "text" ? "Reading" : detail.type}</p>
                <h2>{detail.title}</h2>
                {detail.type === "text" && typeof detail.content_json?.body === "string" ? <div className="cq-lesson-body">{detail.content_json.body.split(/\n\s*\n/).map((paragraph, index) => <p key={index}>{paragraph}</p>)}</div> : <p className="cq-muted">This lesson format is not supported by the lesson reader yet.</p>}
                <div className="cq-reader-footer">
                  {enrolled && detail.type === "text" && typeof detail.content_json?.body === "string" && <button className="cq-primary cq-fit" onClick={completeLesson} disabled={busy || lessons?.some((item) => item.id === lessonId && item.completed)}>{lessons?.some((item) => item.id === lessonId && item.completed) ? "Lesson completed" : busy ? "Saving…" : "Mark as complete"} <CheckCircle2 size={18} /></button>}
                  {lessons && lessons.findIndex((item) => item.id === lessonId) < lessons.length - 1 && (enrolled || lessons[lessons.findIndex((item) => item.id === lessonId) + 1]?.is_free_preview) && <button className="cq-secondary" disabled={busy} onClick={() => chooseLesson(lessons[lessons.findIndex((item) => item.id === lessonId) + 1])}>Next lesson <ArrowRight size={17} /></button>}
                </div>
              </>}
            </article>
          </div>
        </> : <>
          {view === "overview" ? <>
            <section className="cq-hero"><div><p className="cq-eyebrow">Your learning space</p><h1>Welcome, {profile?.first_name ?? "learner"}.</h1><p>Keep learning, track your progress, and discover your next course.</p><button className="cq-hero-button" onClick={() => navigate("explore")}>Explore courses <ArrowRight size={18} /></button></div><div className="cq-hero-art" aria-hidden="true"><BookOpen size={76} strokeWidth={1.2} /><span><CheckCircle2 size={30} /></span></div></section>
            <section className="cq-stats" aria-label="Your progress"><Stat icon={<BookMarked size={22} />} title="Enrolled courses" value={myCourses.length} /><Stat icon={<CheckCircle2 size={22} />} title="Completed courses" value={completed} /><Stat icon={<LibraryBig size={22} />} title="Courses available" value={published.length} /></section>
            <div className="cq-section-title"><div><h2>{myCourses.length ? "Continue learning" : "Start learning"}</h2><p>{myCourses.length ? "Pick up where you left off." : "Explore the courses available in your academy."}</p></div><button className="cq-link" onClick={() => navigate(myCourses.length ? "learning" : "explore")}>View all <ArrowRight size={16} /></button></div>
            <CourseGrid courses={(myCourses.length ? myCourses : published).slice(0, 3)} enrollments={enrollments} onOpen={openCourse} empty="Your academy has no published courses yet." />
          </> : <>
            <div className="cq-section-title cq-page-title"><div><h1>{view === "learning" ? "My learning" : "Explore courses"}</h1><p>{view === "learning" ? "Continue your enrolled courses and see your saved progress." : "Find a course to build your next skill."}</p></div></div>
            <div className="cq-filters"><label className="cq-search"><Search size={19} /><input aria-label="Search courses" placeholder="Search courses" value={query} onChange={(event) => setQuery(event.target.value)} /></label><label className="cq-select"><span>Category</span><select value={category} onChange={(event) => setCategory(event.target.value)}>{categories.map((name) => <option key={name}>{name}</option>)}</select></label></div>
            <CourseGrid courses={filtered} enrollments={enrollments} onOpen={openCourse} empty={view === "learning" && !list.length ? "You haven't enrolled in any courses yet." : "No matching courses. Try a different search."} />
            {view === "learning" && !list.length && <button className="cq-primary cq-fit" onClick={() => navigate("explore")}>Browse courses <ArrowRight size={17} /></button>}
          </>}
        </>}
      </main>
      <footer className="cq-footer">Coursiq LMS <a href={repository}>Open source on GitHub</a></footer>
    </div>
  </div>;
}

function Stat({ icon, title, value }: { icon: ReactNode; title: string; value: number }) {
  return <div className="cq-stat"><span>{icon}</span><div><strong>{value}</strong><small>{title}</small></div></div>;
}

function Progress({ value }: { value: number }) {
  return <progress className="cq-progress" max={100} value={Math.max(0, Math.min(100, value))} aria-label="Course progress" />;
}

function CourseGrid({ courses, enrollments, onOpen, empty }: { courses: Course[]; enrollments: Enrollment[]; onOpen: (course: Course) => void; empty: string }) {
  if (!courses.length) return <div className="cq-empty"><BookOpen size={30} /><p>{empty}</p></div>;
  return <div className="cq-course-grid">{courses.map((course) => {
    const enrollment = activeEnrollment(enrollments, course.id);
    const slug = course.category?.slug ?? "";
    const Icon = slug === "web-development" ? Code2 : slug === "developer-tools" ? GitBranch : slug === "data-programming" ? Terminal : BookOpen;
    const theme = slug === "developer-tools" ? "mint" : slug === "data-programming" ? "orange" : "purple";
    return <article className="cq-card" key={course.id}>
      <div className={"cq-card-art " + theme}><Icon size={44} strokeWidth={1.5} /><span>{priceLabel(course)}</span></div>
      <div className="cq-card-content"><p className="cq-card-category">{course.category?.name ?? "Course"}</p><h3>{course.title}</h3><p className="cq-card-description">{course.description ?? "Explore the course content."}</p>
        <div className="cq-card-meta"><BookOpen size={16} /> {course.published_lessons_count} lessons</div>
        {enrollment && <div className="cq-card-progress"><div><span>{enrollment.progress_percent >= 100 ? "Completed" : "Progress"}</span><strong>{enrollment.progress_percent}%</strong></div><Progress value={enrollment.progress_percent} /></div>}
        <button className="cq-card-button" onClick={() => onOpen(course)}>{enrollment ? "Continue learning" : "View course"} <ArrowRight size={17} /></button>
      </div>
    </article>;
  })}</div>;
}
