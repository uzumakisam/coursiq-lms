<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseLesson extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'course_id',
        'section_id',
        'title',
        'slug',
        'type',
        'content_json',
        'duration_minutes',
        'sort_order',
        'is_free_preview',
        'is_published',
        'published_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'content_json' => 'array',
        'is_free_preview' => 'bool',
        'is_published' => 'bool',
        'published_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(CourseSection::class, 'section_id');
    }

    public function progresses(): HasMany
    {
        return $this->hasMany(LessonProgress::class, 'lesson_id');
    }

    public function studentNotes(): HasMany
    {
        return $this->hasMany(StudentNote::class, 'lesson_id');
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class, 'lesson_id');
    }
}
