<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemMeta extends Model
{
    use HasFactory;

    protected $table = 'system_meta';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'value',
    ];
}
