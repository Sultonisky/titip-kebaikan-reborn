<?php

namespace App\Actions\Campaign;

use App\Models\Campaign;
use Illuminate\Support\Facades\DB;

class DeleteCampaign
{
    public function execute(Campaign $campaign): void
    {
        DB::transaction(function () use ($campaign): void {
            $campaign->update(['is_featured' => false]);
            $campaign->delete();
        });
    }
}
