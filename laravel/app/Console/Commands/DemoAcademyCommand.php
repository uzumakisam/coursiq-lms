<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\CourseSection;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DemoAcademyCommand extends Command
{
    protected $signature = 'coursiq:demo {--role=student : student, instructor or admin} {--json : Print the newly created demo login as JSON}';

    protected $description = 'Create fictional courses and a fresh learner account in the local development database';

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('Demo accounts are only available in local or testing environments.');

            return self::FAILURE;
        }

        $kind = $this->option('role');
        if (! in_array($kind, ['student', 'instructor', 'admin'], true)) {
            return self::FAILURE;
        }
        $login = DB::transaction(function () use ($kind): array {
            $tenant = Tenant::query()->firstOrCreate(['slug' => 'coursiq-demo-academy'], [
                'name' => 'Coursiq Demo Academy',
                'status' => 'active',
                'billing_email' => 'academy@example.test',
                'settings_json' => ['coursiq_demo' => true],
            ]);
            if (($tenant->settings_json['coursiq_demo'] ?? false) !== true) {
                throw new \RuntimeException('The demo tenant slug is already in use by a non-demo tenant.');
            }

            $instructor = User::query()->firstOrCreate([
                'tenant_id' => $tenant->id,
                'email' => 'coursiq-instructor-'.$tenant->id.'@example.test',
            ], [
                'first_name' => 'Coursiq',
                'last_name' => 'Studio',
                'password' => Str::random(48),
                'status' => 'active',
            ]);

            $definitions = [
                [
                    'category' => ['Web Development', 'web-development'],
                    'title' => 'Web Development Foundations',
                    'slug' => 'web-development-foundations',
                    'description' => 'Learn how HTML, CSS and JavaScript work together to build accessible web pages.',
                    'lessons' => [
                        ['The anatomy of a web page', 'html-foundations', 8, "HTML gives a document structure. Use a main element for primary content, a heading for the page title, and paragraphs for related text.\n\nPractice: write a simple page with one main heading, an image with useful alternate text, and a link. Navigate your page using only the keyboard."],
                        ['Style with CSS', 'style-with-css', 12, "CSS controls presentation. A selector targets elements; declarations define properties such as color, spacing, and layout. Use relative units and flexible widths instead of fixed dimensions.\n\nPractice: create a two-column layout that becomes a single column on narrow screens."],
                        ['Add interaction with JavaScript', 'javascript-interaction', 10, "Events let your application respond to users. Listen for a click on a real button, update the relevant state, and render the result. Keep behavior separate from presentation.\n\nPractice: build a counter with increment and reset buttons and make the updated value visible to assistive technology."],
                    ],
                ],
                [
                    'category' => ['Data & Programming', 'data-programming'],
                    'title' => 'Python for Everyday Automation',
                    'slug' => 'python-everyday-automation',
                    'description' => 'Write small scripts to transform data, automate repetitive work, and handle errors confidently.',
                    'lessons' => [
                        ['Think in inputs and outputs', 'inputs-outputs', 9, "Every useful script takes input, performs a transformation, and produces output. Start by describing the task in plain language, then choose simple data structures.\n\nPractice: take a list of task durations and calculate the total and average."],
                        ['Work with lists and dictionaries', 'lists-dictionaries', 11, "A list stores ordered items. A dictionary associates keys with values. Iterate over records, validate the fields you need, and use clear variable names.\n\nPractice: create a list of expense dictionaries containing a category and amount. Group and sum expenses by category."],
                        ['Make your scripts reliable', 'reliable-scripts', 10, "Validate input before processing. Handle expected errors explicitly and give useful error messages. Test empty inputs, invalid values, and normal examples.\n\nPractice: extend your expense script to reject invalid numbers and explain the error to the user."],
                    ],
                ],
                [
                    'category' => ['Developer Tools', 'developer-tools'],
                    'title' => 'Git and Open Source Essentials',
                    'slug' => 'git-open-source-essentials',
                    'description' => 'Learn a practical version-control workflow: commits, branches, pull requests, and code review.',
                    'lessons' => [
                        ['Your first focused commit', 'focused-commit', 7, "A commit records a change to tracked files. Review the diff before staging, add only related changes, and write a message that explains why the change exists.\n\nPractice: initialize a repository, create a README, and make a descriptive commit."],
                        ['Branches and pull requests', 'branches-pull-requests', 13, "A branch lets you work independently before merging. A pull request explains your proposed change and invites review. Read the project's contribution rules and link the relevant issue.\n\nPractice: improve the README on a feature branch, then review the diff before opening a pull request."],
                        ['Review and maintain', 'review-maintain', 9, "Good reviews prioritize correctness, security, and maintainability. Explain concerns respectfully, include reproduction steps, and update tests when behavior changes.\n\nPractice: review a small patch, identify one edge case, and propose a focused test."],
                    ],
                ],
            ];

            foreach ($definitions as $definition) {
                [$name, $slug] = $definition['category'];
                $category = Category::query()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'slug' => $slug],
                    ['name' => $name]
                );
                $course = Course::query()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'slug' => $definition['slug']],
                    [
                        'instructor_id' => $instructor->id,
                        'category_id' => $category->id,
                        'title' => $definition['title'],
                        'description' => $definition['description'],
                        'status' => 'published',
                        'price_minor' => 0,
                        'currency' => 'USD',
                        'published_at' => now(),
                    ]
                );
                $section = CourseSection::query()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'course_id' => $course->id, 'title' => 'Getting started'],
                    ['sort_order' => 1]
                );
                foreach ($definition['lessons'] as $index => [$title, $lessonSlug, $minutes, $body]) {
                    CourseLesson::query()->firstOrCreate(
                        ['course_id' => $course->id, 'slug' => $lessonSlug],
                        [
                            'tenant_id' => $tenant->id,
                            'section_id' => $section->id,
                            'title' => $title,
                            'type' => 'text',
                            'content_json' => ['body' => $body],
                            'duration_minutes' => $minutes,
                            'sort_order' => $index + 1,
                            'is_free_preview' => $index === 0,
                            'is_published' => true,
                            'published_at' => now(),
                        ]
                    );
                }
            }

            $checks = [
                'web-development-foundations' => ['Which language controls page presentation?', ['HTML', 'CSS'], 1],
                'python-everyday-automation' => ['Which Python structure associates keys with values?', ['Dictionary', 'List'], 0],
                'git-open-source-essentials' => ['Which action invites review before merging?', ['Deleting a branch', 'Opening a pull request'], 1],
            ];
            foreach ($checks as $slug => [$prompt, $options, $correct]) {
                $id = Course::where('tenant_id', $tenant->id)->where('slug', $slug)->firstOrFail()->id;
                DB::table('course_finals')->insertOrIgnore(['course_id' => $id, 'questions' => json_encode([compact('prompt', 'options', 'correct')], JSON_THROW_ON_ERROR)]);
            }

            $password = Str::random(32);
            $email = 'learner-'.Str::lower(Str::random(12)).'@example.test';
            $learner = User::query()->create([
                'tenant_id' => $tenant->id,
                'first_name' => 'Demo',
                'last_name' => 'Learner',
                'email' => $email,
                'password' => $password,
                'status' => 'active',
            ]);
            $role = Role::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'slug' => 'student'],
                ['name' => 'Student', 'is_system' => true]
            );
            // Never grant a privileged role to this demo account.
            if ($role->permissions()->exists()) {
                throw new \RuntimeException('The demo student role has unexpected permissions.');
            }
            if ($kind !== 'student') {
                $role = Role::whereNull('tenant_id')->where('slug', $kind)->firstOrFail();
            }
            $learner->roles()->sync([$role->id]);

            return ['email' => $email, 'password' => $password];
        });

        if ($this->option('json')) {
            $this->line(json_encode($login, JSON_THROW_ON_ERROR));
        } else {
            $this->info('Created a fictional account in the local demo academy.');
            $this->line('Email: '.$login['email']);
            $this->line('Password: '.$login['password']);
            $this->warn('Local demo credentials only. Do not share this terminal output or use these credentials outside your local environment.');
        }

        return self::SUCCESS;
    }
}
