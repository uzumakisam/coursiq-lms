import { createFileRoute } from "@tanstack/react-router";

const repository = "https://github.com/uzumakisam/skill-canvas-lms";

export const Route = createFileRoute("/")({
  component: Index,
});

const modules = [
  { title: "Laravel API", detail: "Course, account, enrollment, and assessment modules in an implementation pack.", path: "/tree/main/laravel" },
  { title: "Developer SDK", detail: "Read-only JavaScript API client with TypeScript declarations, a CLI, and tests.", path: "/tree/main/sdk" },
  { title: "Project roadmap", detail: "Architecture, integration requirements, and milestones for a runnable LMS.", path: "/blob/main/docs/RELEASE_READINESS.md" },
];

function Index() {
  return (
    <div className="min-h-screen bg-slate-50 text-slate-950">
      <header className="border-b border-slate-200 bg-white">
        <nav aria-label="Main" className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-5">
          <a href="/" className="flex items-center gap-3 text-lg font-bold tracking-tight">
            <span aria-hidden="true" className="grid size-9 place-items-center rounded-lg bg-teal-800 text-white">C</span>
            Coursiq LMS
          </a>
          <a href={repository} className="text-sm font-medium text-slate-700 underline-offset-4 hover:underline">View source on GitHub</a>
        </nav>
      </header>
      <main className="mx-auto max-w-6xl px-6 py-14 sm:py-20">
        <section className="grid gap-10 lg:grid-cols-[1.15fr_0.85fr] lg:items-center">
          <div>
            <p className="mb-4 text-sm font-semibold text-teal-800">Development preview</p>
            <h1 className="max-w-2xl text-4xl font-bold tracking-tight sm:text-5xl">Build learning experiences with Coursiq.</h1>
            <p className="mt-5 max-w-xl text-lg leading-8 text-slate-600">A modular LMS project with Laravel API modules and independently testable developer tooling.</p>
            <div className="mt-8 flex flex-wrap gap-3">
              <a className="rounded-lg bg-teal-800 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-900" href={repository + "/blob/main/README.md"}>Development guide</a>
              <a className="rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold hover:bg-slate-100" href={repository + "/tree/main/sdk"}>Explore the SDK</a>
            </div>
          </div>
          <aside className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 className="text-lg font-semibold">Current project status</h2>
            <dl className="mt-4 divide-y divide-slate-100 text-sm">
              <div className="flex justify-between gap-4 py-3"><dt>SDK and CLI</dt><dd className="font-medium text-teal-800">Available for testing</dd></div>
              <div className="flex justify-between gap-4 py-3"><dt>Laravel application</dt><dd className="font-medium text-slate-600">Integration pending</dd></div>
              <div className="flex justify-between gap-4 py-3"><dt>Student and instructor UI</dt><dd className="font-medium text-slate-600">Planned</dd></div>
            </dl>
            <p className="mt-4 rounded-lg bg-amber-50 p-3 text-sm leading-6 text-amber-950">Not ready for production or real student data. Read the release checklist before deploying.</p>
          </aside>
        </section>
        <section aria-labelledby="explore" className="mt-16">
          <h2 id="explore" className="text-2xl font-semibold tracking-tight">Explore the project</h2>
          <div className="mt-5 grid gap-4 md:grid-cols-3">
            {modules.map((module) => (
              <a key={module.title} href={repository + module.path} className="rounded-xl border border-slate-200 bg-white p-6 transition hover:border-teal-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                <h3 className="font-semibold">{module.title}</h3>
                <p className="mt-2 text-sm leading-6 text-slate-600">{module.detail}</p>
                <span className="mt-4 inline-block text-sm font-medium text-teal-800">Read more</span>
              </a>
            ))}
          </div>
        </section>
      </main>
      <footer className="border-t border-slate-200 px-6 py-6 text-center text-sm text-slate-600">Coursiq LMS · Developer preview</footer>
    </div>
  );
}
