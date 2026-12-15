<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Campaign\CreateCampaign;
use App\Actions\Campaign\DeleteCampaign;
use App\Actions\Campaign\ReactivateCampaign;
use App\Actions\Campaign\RestoreCampaign;
use App\Actions\Campaign\SetCampaignFeatured;
use App\Actions\Campaign\UpdateCampaign;
use App\Actions\Campaign\UpdateCampaignStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Campaign\IndexCampaignsRequest;
use App\Http\Requests\Campaign\StoreCampaignRequest;
use App\Http\Requests\Campaign\UpdateCampaignFeaturedRequest;
use App\Http\Requests\Campaign\UpdateCampaignRequest;
use App\Http\Requests\Campaign\UpdateCampaignStatusRequest;
use App\Http\Resources\Campaign\CampaignResource;
use App\Http\Resources\Campaign\CategoryResource;
use App\Models\Campaign;
use App\Services\Campaign\CampaignQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class CampaignController extends Controller
{
    public function categories(CampaignQueryService $queryService): AnonymousResourceCollection
    {
        Gate::authorize('campaigns.view');

        return CategoryResource::collection($queryService->categories());
    }

    public function index(
        IndexCampaignsRequest $request,
        CampaignQueryService $queryService,
    ): AnonymousResourceCollection {
        Gate::authorize('viewAny', Campaign::class);

        return CampaignResource::collection($queryService->paginate($request->validated()));
    }

    public function store(StoreCampaignRequest $request, CreateCampaign $action, CampaignQueryService $queryService): JsonResponse
    {
        Gate::authorize('create', Campaign::class);
        $campaign = $action->execute($request->validated());

        return (new CampaignResource($queryService->find($campaign)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Campaign $campaign, CampaignQueryService $queryService): CampaignResource
    {
        Gate::authorize('view', $campaign);

        return new CampaignResource($queryService->find($campaign));
    }

    public function update(
        UpdateCampaignRequest $request,
        Campaign $campaign,
        UpdateCampaign $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        Gate::authorize('update', $campaign);

        return new CampaignResource($queryService->find($action->execute($campaign, $request->validated())));
    }

    public function updateStatus(
        UpdateCampaignStatusRequest $request,
        Campaign $campaign,
        UpdateCampaignStatus $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        Gate::authorize('update', $campaign);

        return new CampaignResource($queryService->find(
            $action->execute($campaign, $request->boolean('is_active')),
        ));
    }

    public function updateFeatured(
        UpdateCampaignFeaturedRequest $request,
        Campaign $campaign,
        SetCampaignFeatured $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        Gate::authorize('feature', $campaign);

        return new CampaignResource($queryService->find(
            $action->execute($campaign, $request->boolean('is_featured')),
        ));
    }

    public function destroy(Campaign $campaign, DeleteCampaign $action): JsonResponse
    {
        Gate::authorize('delete', $campaign);
        $action->execute($campaign);

        return response()->json(['ok' => true]);
    }

    public function restore(int $id, RestoreCampaign $action, CampaignQueryService $queryService): CampaignResource
    {
        $campaign = Campaign::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $campaign);

        return new CampaignResource($queryService->find($action->execute($campaign)));
    }

    public function reactivate(
        Campaign $campaign,
        ReactivateCampaign $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        Gate::authorize('reactivate', $campaign);

        return new CampaignResource($queryService->find($action->execute($campaign)));
    }
}
