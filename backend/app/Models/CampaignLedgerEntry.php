<?php

namespace App\Models;

use App\Enums\CampaignLedgerEntryType;
use Database\Factories\CampaignLedgerEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['campaign_id', 'created_by', 'entry_type', 'amount', 'description', 'reversal_of_id'])]
class CampaignLedgerEntry extends Model
{
    /** @use HasFactory<CampaignLedgerEntryFactory> */
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('campaign_ledger')
            ->logOnly(['campaign_id', 'created_by', 'entry_type', 'amount', 'description', 'reversal_of_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_id');
    }

    protected function casts(): array
    {
        return [
            'entry_type' => CampaignLedgerEntryType::class,
            'amount' => 'decimal:2',
        ];
    }
}
