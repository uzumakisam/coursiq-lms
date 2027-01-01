<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'course_id',
        'student_id',
        'status',
        'enrolled_at',
        'completed_at',
        'progress_percent',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'enrolled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function recalculateProgressFromLessons(): void
    {
        $totalLessons = CourseLesson::query()
            ->where('tenant_id', $this->tenant_id)
            ->where('course_id', $this->course_id)
            ->where('is_published', true)
            ->count();

        if ($totalLessons === 0) {
            $this->forceFill([
                'progress_percent' => 0,
                'completed_at' => null,
            ])->save();

            return;
        }

        $completedLessons = LessonProgress::query()
            ->where('tenant_id', $this->tenant_id)
            ->where('student_id', $this->student_id)
            ->where('status', 'completed')
            ->whereHas('lesson', function ($query): void {
                $query
                    ->where('course_id', $this->course_id)
                    ->where('is_published', true);
            })
            ->count();

        $progress = (int) round(($completedLessons / $totalLessons) * 100);
        $this->forceFill([
            'progress_percent' => $progress,
            'completed_at' => $progress >= 100 ? ($this->completed_at ?? now()) : null,
        ])->save();
    }
}
