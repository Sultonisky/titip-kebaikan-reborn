<?php

namespace App\Console\Commands;

use App\Actions\Campaign\ExpireCampaigns;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('campaigns:complete-expired')]
#[Description('Tandai kampanye aktif yang kedaluwarsa sebagai selesai')]
class CompleteExpiredCampaigns extends Command
{
    public function handle(ExpireCampaigns $action): int
    {
        $completed = $action->execute();
        $this->info("Kampanye kedaluwarsa diselesaikan: {$completed}.");

        return self::SUCCESS;
    }
}
