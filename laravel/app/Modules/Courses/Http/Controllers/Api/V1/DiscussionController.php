<?php

declare(strict_types=1);

namespace App\Modules\Courses\Http\Controllers\Api\V1;

use App\Models\Course;
use App\Models\CourseLesson;
use App\Models\Discussion;
use App\Models\DiscussionReply;
use App\Models\Enrollment;
use App\Modules\Courses\Http\Requests\StoreDiscussionReplyRequest;
use App\Modules\Courses\Http\Requests\StoreDiscussionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscussionController
{
    public function store(StoreDiscussionRequest $request): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        $course = Course::query()->findOrFail((int) $request->validated('course_id'));
        $lessonId = $request->validated('lesson_id');

        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        if ($lessonId !== null) {
            $lesson = CourseLesson::query()->findOrFail((int) $lessonId);
            if ((int) $lesson->tenant_id !== $tenantId || (int) $lesson->course_id !== (int) $course->id) {
                abort(403, 'Cross-tenant access is forbidden.');
            }
        }

        $enrolled = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $course->id)
            ->where('student_id', $request->user()->id)
            ->where('status', 'active')
            ->exists();

        if (! $enrolled) {
            return response()->json(['success' => false, 'message' => 'Enrollment required to create discussion.'], 403);
        }

        $discussion = Discussion::query()->create([
            'tenant_id' => $tenantId,
            'course_id' => $course->id,
            'lesson_id' => $lessonId,
            'user_id' => $request->user()->id,
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'is_pinned' => false,
            'is_locked' => false,
        ]);

        return response()->json(['success' => true, 'data' => $discussion], 201);
    }

    public function index(Request $request, Course $course): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $course->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        $items = Discussion::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $course->id)
            ->with(['user:id,first_name,last_name'])
            ->withCount('replies')
            ->orderByDesc('is_pinned')
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $items]);
    }

    public function reply(StoreDiscussionReplyRequest $request, Discussion $discussion): JsonResponse
    {
        $tenantId = (int) $request->attributes->get('tenant_id', 0);
        if ((int) $discussion->tenant_id !== $tenantId) {
            abort(403, 'Cross-tenant access is forbidden.');
        }

        if ((bool) $discussion->is_locked) {
            return response()->json(['success' => false, 'message' => 'Discussion is locked.'], 422);
        }

        $enrolled = Enrollment::query()
            ->where('tenant_id', $tenantId)
            ->where('course_id', $discussion->course_id)
            ->where('student_id', $request->user()->id)
            ->where('status', 'active')
            ->exists();

        if (! $enrolled) {
            return response()->json(['success' => false, 'message' => 'Enrollment required to reply.'], 403);
        }

        $reply = DiscussionReply::query()->create([
            'tenant_id' => $tenantId,
            'discussion_id' => $discussion->id,
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        return response()->json(['success' => true, 'data' => $reply], 201);
    }
}
