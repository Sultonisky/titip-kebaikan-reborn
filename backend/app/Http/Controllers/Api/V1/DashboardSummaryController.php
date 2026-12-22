<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\SummaryResource;
use App\Models\User;
use App\Services\Dashboard\DashboardSummaryService;
use Illuminate\Http\Request;

class DashboardSummaryController extends Controller
{
    public function __invoke(Request $request, DashboardSummaryService $summaryService): SummaryResource
    {
        /** @var User $user */
        $user = $request->user();

        return new SummaryResource($summaryService->summarize($user));
    }
}
