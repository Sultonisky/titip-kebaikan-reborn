<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Campaign\CreateCampaign;
use App\Actions\Campaign\CreateCampaignLedgerEntry;
use App\Actions\Campaign\DeleteCampaign;
use App\Actions\Campaign\ReactivateCampaign;
use App\Actions\Campaign\RestoreCampaign;
use App\Actions\Campaign\ReverseCampaignLedgerEntry;
use App\Actions\Campaign\SetCampaignFeatured;
use App\Actions\Campaign\UpdateCampaign;
use App\Actions\Campaign\UpdateCampaignStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Campaign\IndexCampaignLedgerEntriesRequest;
use App\Http\Requests\Campaign\IndexCampaignsRequest;
use App\Http\Requests\Campaign\ReverseCampaignLedgerEntryRequest;
use App\Http\Requests\Campaign\StoreCampaignLedgerEntryRequest;
use App\Http\Requests\Campaign\StoreCampaignRequest;
use App\Http\Requests\Campaign\UpdateCampaignFeaturedRequest;
use App\Http\Requests\Campaign\UpdateCampaignRequest;
use App\Http\Requests\Campaign\UpdateCampaignStatusRequest;
use App\Http\Resources\Campaign\CampaignLedgerEntryResource;
use App\Http\Resources\Campaign\CampaignResource;
use App\Http\Resources\Campaign\CategoryResource;
use App\Models\Campaign;
use App\Models\CampaignLedgerEntry;
use App\Models\User;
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
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('view', $campaign);

        return new CampaignResource($queryService->find($campaign));
    }

    public function ledger(
        IndexCampaignLedgerEntriesRequest $request,
        Campaign $campaign,
        CampaignQueryService $queryService,
    ): AnonymousResourceCollection {
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('viewLedger', $campaign);

        return CampaignLedgerEntryResource::collection(
            $queryService->paginateLedgerEntries($campaign, $request->validated()),
        );
    }

    public function storeLedgerEntry(
        StoreCampaignLedgerEntryRequest $request,
        Campaign $campaign,
        CreateCampaignLedgerEntry $action,
    ): JsonResponse {
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('createLedgerEntry', $campaign);

        /** @var User $actor */
        $actor = $request->user();
        $entry = $action->execute($campaign, $actor, $request->validated());

        return CampaignLedgerEntryResource::make($entry->load('creator'))
            ->response()
            ->setStatusCode(201);
    }

    public function reverseLedgerEntry(
        ReverseCampaignLedgerEntryRequest $request,
        Campaign $campaign,
        CampaignLedgerEntry $entry,
        ReverseCampaignLedgerEntry $action,
    ): CampaignLedgerEntryResource {
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('createLedgerEntry', $campaign);

        /** @var User $actor */
        $actor = $request->user();

        return new CampaignLedgerEntryResource(
            $action->execute($campaign, $entry, $actor, $request->validated('description'))->load('creator'),
        );
    }

    public function update(
        UpdateCampaignRequest $request,
        Campaign $campaign,
        UpdateCampaign $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('update', $campaign);

        return new CampaignResource($queryService->find($action->execute($campaign, $request->validated())));
    }

    public function updateStatus(
        UpdateCampaignStatusRequest $request,
        Campaign $campaign,
        UpdateCampaignStatus $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        $this->abortIfKotakAmal($campaign);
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
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('feature', $campaign);

        return new CampaignResource($queryService->find(
            $action->execute($campaign, $request->boolean('is_featured')),
        ));
    }

    public function destroy(Campaign $campaign, DeleteCampaign $action): JsonResponse
    {
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('delete', $campaign);
        $action->execute($campaign);

        return response()->json(['ok' => true]);
    }

    public function restore(int $id, RestoreCampaign $action, CampaignQueryService $queryService): CampaignResource
    {
        $campaign = Campaign::onlyTrashed()->findOrFail($id);
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('restore', $campaign);

        return new CampaignResource($queryService->find($action->execute($campaign)));
    }

    public function reactivate(
        Campaign $campaign,
        ReactivateCampaign $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        $this->abortIfKotakAmal($campaign);
        Gate::authorize('reactivate', $campaign);

        return new CampaignResource($queryService->find($action->execute($campaign)));
    }

    private function abortIfKotakAmal(Campaign $campaign): void
    {
        abort_if($campaign->category()->where('slug', 'kotak_amal')->exists(), 404);
    }
}
