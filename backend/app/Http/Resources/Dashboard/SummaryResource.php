<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SummaryResource extends JsonResource
{
    /**
     * @return array{
     *     year: int,
     *     campaigns: array{active_count: int, total_count: int}|null,
     *     donations: array{
     *         completed_amount: string,
     *         pending_count: int,
     *         pending_amount: string,
     *         monthly_completed_amounts: array<int, array{month: int, amount: string}>
     *     }|null,
     *     donors: array{registered_count: int, completed_donors_count: int}|null
     * }
     */
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
