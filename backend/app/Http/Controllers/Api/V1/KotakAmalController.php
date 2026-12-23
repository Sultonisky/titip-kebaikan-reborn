<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Campaign\CreateCampaign;
use App\Actions\Campaign\UpdateCampaign;
use App\Actions\Campaign\UpdateCampaignStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\KotakAmal\IndexKotakAmalRequest;
use App\Http\Requests\KotakAmal\StoreKotakAmalRequest;
use App\Http\Requests\KotakAmal\UpdateKotakAmalRequest;
use App\Http\Requests\KotakAmal\UpdateKotakAmalStatusRequest;
use App\Http\Resources\Campaign\CampaignResource;
use App\Models\Campaign;
use App\Models\Category;
use App\Services\Campaign\CampaignQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class KotakAmalController extends Controller
{
    public function publicIndex(
        Request $request,
        CampaignQueryService $queryService,
    ): AnonymousResourceCollection {
        $category = $this->category();

        return CampaignResource::collection($queryService->paginate([
            'status' => 'active',
            'category_id' => $category->id,
            'search' => $request->string('search')->trim()->toString(),
            'page' => $request->integer('page', 1),
            'per_page' => $request->integer('per_page', 15),
        ], includeKotakAmal: true));
    }

    public function index(
        IndexKotakAmalRequest $request,
        CampaignQueryService $queryService,
    ): AnonymousResourceCollection {
        Gate::authorize('kotak_amal.view');

        return CampaignResource::collection($queryService->paginate([
            ...$request->validated(),
            'category_id' => $this->category()->id,
        ], includeKotakAmal: true));
    }

    public function store(
        StoreKotakAmalRequest $request,
        CreateCampaign $action,
        CampaignQueryService $queryService,
    ): JsonResponse {
        Gate::authorize('kotak_amal.create');

        $validated = [
            ...$request->validated(),
            'category_id' => $this->category()->id,
            'goal' => null,
            'requirements' => [],
            'target_amount' => '0.00',
        ];
        $campaign = $action->execute($validated);

        return (new CampaignResource($queryService->find($campaign)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id, CampaignQueryService $queryService): CampaignResource
    {
        Gate::authorize('kotak_amal.view');

        return new CampaignResource($queryService->find($this->find($id)));
    }

    public function update(
        UpdateKotakAmalRequest $request,
        int $id,
        UpdateCampaign $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        Gate::authorize('kotak_amal.update');

        $campaign = $this->find($id);
        $campaign->loadMissing('financial');
        $validated = [
            ...$request->validated(),
            'category_id' => $campaign->category_id,
            'goal' => null,
            'requirements' => [],
            'target_amount' => $campaign->financial?->target_amount ?? '0.00',
        ];

        return new CampaignResource($queryService->find($action->execute($campaign, $validated)));
    }

    public function updateStatus(
        UpdateKotakAmalStatusRequest $request,
        int $id,
        UpdateCampaignStatus $action,
        CampaignQueryService $queryService,
    ): CampaignResource {
        Gate::authorize('kotak_amal.update_status');

        $campaign = $this->find($id);

        return new CampaignResource($queryService->find(
            $action->execute($campaign, $request->boolean('is_active')),
        ));
    }

    private function find(int $id): Campaign
    {
        return Campaign::query()
            ->where('category_id', $this->category()->id)
            ->findOrFail($id);
    }

    private function category(): Category
    {
        return Category::query()
            ->where('slug', 'kotak_amal')
            ->firstOrFail();
    }
}
