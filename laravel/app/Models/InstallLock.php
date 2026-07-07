<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstallLock extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'value',
        'locked_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'locked_at' => 'datetime',
    ];
}
