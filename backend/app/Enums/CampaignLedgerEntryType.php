<?php

namespace App\Enums;

enum CampaignLedgerEntryType: string
{
    case DISBURSED = 'disbursed';
    case OPERATIONAL = 'operational';
    case VOLUNTEER = 'volunteer';
}
