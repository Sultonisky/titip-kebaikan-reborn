<?php

namespace App\Models;

use App\Enums\CampaignCompletionReason;
use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable([
    'category_id',
    'slug',
    'name',
    'address',
    'description',
    'image_path',
    'goal',
    'requirements',
    'is_active',
    'is_featured',
    'expires_at',
    'completion_reason',
    'completed_at',
])]
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('campaigns')
            ->logOnly([
                'category_id',
                'name',
                'is_active',
                'is_featured',
                'expires_at',
                'completion_reason',
                'completed_at',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function financial(): HasOne
    {
        return $this->hasOne(CampaignFinancial::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CampaignLedgerEntry::class);
    }

    public function status(): string
    {
        if ($this->trashed()) {
            return 'trashed';
        }

        if ($this->completion_reason !== null
            || ($this->is_active && $this->expires_at?->isBefore(today()))) {
            return 'completed';
        }

        return $this->is_active ? 'active' : 'inactive';
    }

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'expires_at' => 'date',
            'completion_reason' => CampaignCompletionReason::class,
            'completed_at' => 'datetime',
        ];
    }
}
