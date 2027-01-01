<?php

declare(strict_types=1);

namespace App\Modules\Courses\Support;

use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Http\Request;

final class CourseAccess
{
    public static function tenantId(Request $request): int
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        abort_unless($tenantId > 0 && $request->user()?->status === 'active', 403, 'An active tenant membership is required.');

        return $tenantId;
    }

    public static function assertTenant(Request $request, Course $course): void
    {
        abort_unless(self::tenantId($request) === (int) $course->tenant_id, 403, 'Cross-tenant access is forbidden.');
    }

    public static function manages(Request $request, Course $course): bool
    {
        $user = $request->user();

        return (int) $user->tenant_id === (int) $course->tenant_id
            && $user->can('courses.publish')
            && ((int) $course->instructor_id === (int) $user->id || $user->can('roles.manage'));
    }

    public static function assertManaged(Request $request, Course $course): void
    {
        self::assertTenant($request, $course);
        abort_unless(self::manages($request, $course), 403, 'Only the course owner or a tenant administrator can edit this course.');
    }

    public static function assertReadable(Request $request, Course $course): void
    {
        self::assertTenant($request, $course);
        abort_unless($course->status === 'published' || self::manages($request, $course), 403, 'This course is not available.');
    }

    public static function enrollment(Request $request, Course $course): ?Enrollment
    {
        return Enrollment::query()
            ->where('tenant_id', $course->tenant_id)
            ->where('course_id', $course->id)
            ->where('student_id', $request->user()->id)
            ->whereIn('status', ['active', 'completed'])
            ->first();
    }
}
