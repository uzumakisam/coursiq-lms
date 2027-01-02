<?php

declare(strict_types=1);

use App\Modules\AccessControl\Http\Controllers\Api\V1\AdminRoleController;
use App\Modules\Auth\Http\Controllers\Api\V1\AuthController;
use App\Modules\Auth\Http\Controllers\Api\V1\ProfileController;
use App\Modules\Auth\Http\Controllers\Api\V1\SessionController;
use App\Modules\Auth\Http\Controllers\Api\V1\TwoFactorController;
use App\Modules\Courses\Http\Controllers\Api\V1\CourseController;
use App\Modules\Courses\Http\Controllers\Api\V1\CourseSectionController;
use App\Modules\Courses\Http\Controllers\Api\V1\CourseTagController;
use App\Modules\Courses\Http\Controllers\Api\V1\CategoryController;
use App\Modules\Courses\Http\Controllers\Api\V1\CourseReviewController;
use App\Modules\Courses\Http\Controllers\Api\V1\CurriculumController;
use App\Modules\Courses\Http\Controllers\Api\V1\DiscussionController;
use App\Modules\Courses\Http\Controllers\Api\V1\EnrollmentController;
use App\Modules\Courses\Http\Controllers\Api\V1\LessonController;
use App\Modules\Courses\Http\Controllers\Api\V1\StudentNoteController;
use App\Modules\Courses\Http\Controllers\Api\V1\AssignmentController;
use App\Modules\Courses\Http\Controllers\Api\V1\AssignmentSubmissionController;
use App\Modules\Courses\Http\Controllers\Api\V1\WishlistController;
use App\Modules\Exams\Http\Controllers\Api\V1\ExamAttemptController;
use App\Modules\Exams\Http\Controllers\Api\V1\ExamController;
use App\Modules\Exams\Http\Controllers\Api\V1\QuizAttemptController;
use App\Modules\Exams\Http\Controllers\Api\V1\QuizController;
use App\Modules\Exams\Http\Controllers\Api\V1\QuizQuestionController;
use App\Modules\Dashboard\Http\Controllers\Api\V1\AdminDashboardController;
use App\Modules\Dashboard\Http\Controllers\Api\V1\InstructorDashboardController;
use App\Modules\Dashboard\Http\Controllers\Api\V1\StudentDashboardController;
use App\Modules\Payments\Http\Controllers\Api\V1\CouponController;
use App\Modules\Payments\Http\Controllers\Api\V1\OrderController;
use App\Modules\Payments\Http\Controllers\Api\V1\PaymentWebhookController;
use App\Modules\SaaS\Http\Controllers\Api\V1\InstallerController;
use App\Modules\SaaS\Http\Controllers\Api\V1\TenantAdminController;
use App\Modules\SaaS\Http\Controllers\Api\V1\TenantOnboardingController;
use App\Modules\SaaS\Http\Controllers\Api\V1\UpdateManagerController;
use App\Modules\Cms\Http\Controllers\Api\V1\PageController;
use App\Modules\Cms\Http\Controllers\Api\V1\PageBuilderController;
use App\Modules\Cms\Http\Controllers\Api\V1\PostController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/install/status', [InstallerController::class, 'status']);
    Route::post('/install/setup', [InstallerController::class, 'setup'])->middleware('throttle:2,10');
    Route::post('/payments/webhooks/{provider}', [PaymentWebhookController::class, 'receive'])
        ->middleware('throttle:60,1');

    Route::post('/saas/onboard', [TenantOnboardingController::class, 'onboard']);

    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,15');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:3,15');

        Route::middleware(['auth:sanctum', 'ensure.user.active'])->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/2fa/enable', [TwoFactorController::class, 'enable']);
            Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])->middleware('throttle:5,10');
            Route::post('/2fa/disable', [TwoFactorController::class, 'disable']);
        });
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->group(function (): void {
        Route::get('/me', [ProfileController::class, 'me']);
        Route::get('/me/profile', [ProfileController::class, 'show']);
        Route::put('/me/profile', [ProfileController::class, 'update']);

        Route::get('/me/sessions', [SessionController::class, 'index']);
        Route::delete('/me/sessions/{tokenId}', [SessionController::class, 'destroy']);
        Route::delete('/me/sessions', [SessionController::class, 'destroyAllExceptCurrent']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context', 'ensure.2fa.passed', 'can:roles.manage'])->prefix('admin')->group(function (): void {
        Route::get('/dashboard/summary', [AdminDashboardController::class, 'summary']);
        Route::get('/roles', [AdminRoleController::class, 'index']);
        Route::post('/roles', [AdminRoleController::class, 'store']);
        Route::put('/roles/{role}', [AdminRoleController::class, 'update']);
        Route::delete('/roles/{role}', [AdminRoleController::class, 'destroy']);
        Route::put('/roles/{role}/permissions', [AdminRoleController::class, 'syncPermissions']);
        Route::put('/users/{user}/roles', [AdminRoleController::class, 'syncUserRoles']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context', 'ensure.2fa.passed'])->prefix('tenant')->group(function (): void {
        Route::get('/current', [TenantAdminController::class, 'showCurrent']);
        Route::post('/domains', [TenantAdminController::class, 'attachDomain'])->middleware('can:roles.manage');
        Route::get('/users', [TenantAdminController::class, 'users'])->middleware('can:roles.manage');
        Route::post('/users', [TenantAdminController::class, 'createUser'])->middleware('can:roles.manage');
        Route::patch('/users/{user}/status', [TenantAdminController::class, 'updateUserStatus'])->middleware('can:roles.manage');
        Route::put('/settings', [TenantAdminController::class, 'updateSettings'])->middleware('can:roles.manage');
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('courses')->group(function (): void {
        Route::get('/', [CourseController::class, 'index']);
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/tags', [CourseTagController::class, 'index']);
        Route::post('/tags', [CourseTagController::class, 'store'])->middleware('can:courses.publish');
        Route::post('/', [CourseController::class, 'store'])->middleware('can:courses.publish');
        Route::get('/{course}', [CourseController::class, 'show']);
        Route::put('/{course}', [CourseController::class, 'update'])->middleware('can:courses.publish');
        Route::put('/{course}/tags', [CourseTagController::class, 'sync'])->middleware('can:courses.publish');
        Route::get('/{course}/reviews', [CourseReviewController::class, 'index']);
        Route::get('/{course}/discussions', [DiscussionController::class, 'index']);
        Route::get('/{course}/sections', [CourseSectionController::class, 'index']);
        Route::post('/{course}/sections', [CourseSectionController::class, 'store'])->middleware('can:courses.publish');
        Route::put('/{course}/sections/{section}', [CourseSectionController::class, 'update'])->middleware('can:courses.publish');
        Route::delete('/{course}/sections/{section}', [CourseSectionController::class, 'destroy'])->middleware('can:courses.publish');
        Route::get('/{course}/lessons', [LessonController::class, 'index']);
        Route::post('/{course}/lessons', [LessonController::class, 'store'])->middleware('can:courses.publish');
        Route::patch('/{course}/curriculum/reorder', [CurriculumController::class, 'reorder'])->middleware('can:courses.publish');
        Route::get('/lessons/{lesson}', [LessonController::class, 'show']);
        Route::put('/lessons/{lesson}', [LessonController::class, 'update'])->middleware('can:courses.publish');
        Route::delete('/lessons/{lesson}', [LessonController::class, 'destroy'])->middleware('can:courses.publish');
        Route::post('/lessons/{lesson}/duplicate', [LessonController::class, 'duplicate'])->middleware('can:courses.publish');
        Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])
        ->prefix('instructor/dashboard')
        ->group(function (): void {
            Route::get('/summary', [InstructorDashboardController::class, 'summary']);
        });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])
        ->prefix('student/dashboard')
        ->group(function (): void {
            Route::get('/summary', [StudentDashboardController::class, 'summary']);
        });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('enrollments')->group(function (): void {
        Route::get('/me', [EnrollmentController::class, 'myEnrollments']);
        Route::post('/', [EnrollmentController::class, 'enroll']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('students')->group(function (): void {
        Route::post('/reviews', [CourseReviewController::class, 'store']);
        Route::post('/wishlist', [WishlistController::class, 'toggle']);
        Route::post('/notes', [StudentNoteController::class, 'store']);
        Route::post('/discussions', [DiscussionController::class, 'store']);
        Route::post('/discussions/{discussion}/replies', [DiscussionController::class, 'reply']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('exams')->group(function (): void {
        Route::get('/', [ExamController::class, 'index']);
        Route::post('/', [ExamController::class, 'store'])->middleware('can:courses.publish');
        Route::post('/{exam}/publish', [ExamController::class, 'publish'])->middleware('can:courses.publish');
        Route::post('/{exam}/attempts/start', [ExamAttemptController::class, 'start']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('quizzes')->group(function (): void {
        Route::get('/', [QuizController::class, 'index']);
        Route::post('/', [QuizController::class, 'store'])->middleware('can:quiz.manage');
        Route::post('/{quiz}/publish', [QuizController::class, 'publish'])->middleware('can:quiz.manage');
        Route::post('/{quiz}/questions', [QuizQuestionController::class, 'store'])->middleware('can:quiz.manage');
        Route::post('/{quiz}/attempts/start', [QuizAttemptController::class, 'start']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('exam-attempts')->group(function (): void {
        Route::post('/{attempt}/submit', [ExamAttemptController::class, 'submit']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('quiz-attempts')->group(function (): void {
        Route::post('/{attempt}/submit', [QuizAttemptController::class, 'submit']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('assignments')->group(function (): void {
        Route::get('/', [AssignmentController::class, 'index']);
        Route::post('/', [AssignmentController::class, 'store'])->middleware('can:assignment.manage');
        Route::post('/{assignment}/publish', [AssignmentController::class, 'publish'])->middleware('can:assignment.manage');
        Route::post('/{assignment}/submissions', [AssignmentSubmissionController::class, 'submit']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('payments')->group(function (): void {
        Route::get('/coupons', [CouponController::class, 'index'])->middleware('can:payments.manage');
        Route::post('/coupons', [CouponController::class, 'store'])->middleware('can:payments.manage');
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::post('/orders/{order}/capture', [OrderController::class, 'capture']);
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context'])->prefix('cms')->group(function (): void {
        Route::get('/pages', [PageController::class, 'index']);
        Route::post('/pages', [PageController::class, 'store'])->middleware('can:cms.manage');
        Route::get('/posts', [PostController::class, 'index']);
        Route::post('/posts', [PostController::class, 'store'])->middleware('can:cms.manage');
    });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context', 'ensure.2fa.passed', 'can:cms.manage'])
        ->prefix('admin/page-builder')
        ->group(function (): void {
            Route::get('/pages', [PageBuilderController::class, 'index']);
            Route::post('/pages/{page}/save-draft', [PageBuilderController::class, 'saveDraft']);
            Route::post('/pages/{page}/publish', [PageBuilderController::class, 'publish']);
            Route::get('/pages/{page}/revisions', [PageBuilderController::class, 'revisions']);
            Route::post('/pages/{page}/restore/{revisionId}', [PageBuilderController::class, 'restore'])
                ->whereNumber('revisionId');
        });

    Route::middleware(['auth:sanctum', 'ensure.user.active', 'ensure.2fa.passed', 'can:roles.manage'])
        ->prefix('admin/updater')
        ->group(function (): void {
            Route::get('/history', [UpdateManagerController::class, 'index']);
            Route::post('/apply', [UpdateManagerController::class, 'apply']);
        });
});

Route::middleware(['auth:sanctum', 'ensure.user.active', 'tenant.context', 'ensure.2fa.passed'])
    ->prefix('v1/academy')->controller(\App\Http\Controllers\AcademyController::class)->group(function () {
        Route::get('/studio', 'studio')->middleware('can:courses.publish');
        Route::post('/studio', 'save')->middleware('can:courses.publish');
        Route::get('/{course}/final', 'finalQuiz');
        Route::post('/{course}/final', 'finalQuiz')->middleware('throttle:12,1');
    });

Route::post('v1/billing/stripe', [\App\Http\Controllers\BillingController::class, 'webhook']);
Route::middleware(['auth:sanctum','ensure.user.active','tenant.context','ensure.2fa.passed'])
    ->prefix('v1/academy')->group(function () {
        Route::post('/{course}/checkout', [\App\Http\Controllers\BillingController::class, 'start'])->middleware('throttle:10,1');
        Route::get('/studio/{course}', [\App\Http\Controllers\AcademyController::class, 'edit'])->middleware('can:courses.publish');
        Route::put('/studio/{course}', [\App\Http\Controllers\AcademyController::class, 'revise'])->middleware('can:courses.publish');
    });
