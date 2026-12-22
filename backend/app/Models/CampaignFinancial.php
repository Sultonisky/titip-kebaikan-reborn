<?php

namespace App\Models;

use Database\Factories\CampaignFinancialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['campaign_id', 'target_amount'])]
class CampaignFinancial extends Model
{
    /** @use HasFactory<CampaignFinancialFactory> */
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('campaign_financials')
            ->logOnly(['campaign_id', 'target_amount'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
        ];
    }
}
