<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UpdateHistory extends Model
{
    use HasFactory;

    protected $table = 'update_history';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'initiated_by',
        'package_version',
        'package_checksum',
        'status',
        'backup_taken',
        'notes_json',
        'started_at',
        'finished_at',
        'error_message',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'backup_taken' => 'bool',
        'notes_json' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }
}
