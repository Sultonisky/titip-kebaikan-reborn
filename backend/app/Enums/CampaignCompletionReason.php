<?php

namespace App\Enums;

enum CampaignCompletionReason: string
{
    case EXPIRED = 'expired';
    case TARGET_REACHED = 'target_reached';
}
