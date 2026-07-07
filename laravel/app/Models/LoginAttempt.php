<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoginAttempt extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'email',
        'ip_address',
        'fingerprint',
        'status',
        'reason',
        'attempted_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'attempted_at' => 'datetime',
    ];
}
