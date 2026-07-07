<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageComponent extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'layout_id',
        'component_type',
        'props_json',
        'sort_order',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'props_json' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function layout(): BelongsTo
    {
        return $this->belongsTo(PageLayout::class, 'layout_id');
    }
}
