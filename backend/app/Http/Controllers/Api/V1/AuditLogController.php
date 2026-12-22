<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\IndexAuditLogsRequest;
use App\Http\Resources\Audit\ActivityLogResource;
use App\Services\Audit\ActivityLogQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AuditLogController extends Controller
{
    public function index(IndexAuditLogsRequest $request, ActivityLogQueryService $queryService): AnonymousResourceCollection
    {
        Gate::authorize('audit_logs.view');

        return ActivityLogResource::collection(
            $queryService->paginate($request->validated()),
        );
    }

    public function events(Request $request, ActivityLogQueryService $queryService): JsonResponse
    {
        Gate::authorize('audit_logs.view');

        $logName = $request->query('log_name');
        $logName = is_string($logName) && $logName !== '' ? $logName : null;

        return response()->json([
            'data' => $queryService->distinctEvents($logName),
        ]);
    }

    public function logNames(ActivityLogQueryService $queryService): JsonResponse
    {
        Gate::authorize('audit_logs.view');

        return response()->json([
            'data' => $queryService->distinctLogNames(),
        ]);
    }
}
