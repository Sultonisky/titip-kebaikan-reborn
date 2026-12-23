<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Sponsorship\CreateSponsorship;
use App\Actions\Sponsorship\UpdateSponsorship;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sponsorship\IndexSponsorshipRequest;
use App\Http\Requests\Sponsorship\StoreSponsorshipRequest;
use App\Http\Requests\Sponsorship\UpdateSponsorshipRequest;
use App\Http\Requests\Sponsorship\UpdateSponsorshipStatusRequest;
use App\Http\Resources\Sponsorship\SponsorshipResource;
use App\Services\Sponsorship\SponsorshipQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class SponsorshipController extends Controller
{
    public function index(
        IndexSponsorshipRequest $request,
        SponsorshipQueryService $queryService,
    ): AnonymousResourceCollection {
        Gate::authorize('sponsorships.view');

        return SponsorshipResource::collection($queryService->paginate($request->validated()));
    }

    public function store(StoreSponsorshipRequest $request, CreateSponsorship $action): JsonResponse
    {
        Gate::authorize('sponsorships.create');
        $sponsorship = $action->execute($request->validated());

        return (new SponsorshipResource($sponsorship))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id, SponsorshipQueryService $queryService): SponsorshipResource
    {
        Gate::authorize('sponsorships.view');

        return new SponsorshipResource($queryService->find($id));
    }

    public function update(
        UpdateSponsorshipRequest $request,
        int $id,
        UpdateSponsorship $action,
        SponsorshipQueryService $queryService,
    ): SponsorshipResource {
        Gate::authorize('sponsorships.update');

        return new SponsorshipResource(
            $action->execute($queryService->find($id), $request->validated()),
        );
    }

    public function updateStatus(
        UpdateSponsorshipStatusRequest $request,
        int $id,
        UpdateSponsorship $action,
        SponsorshipQueryService $queryService,
    ): SponsorshipResource {
        Gate::authorize('sponsorships.update_status');

        return new SponsorshipResource(
            $action->execute($queryService->find($id), $request->validated()),
        );
    }
}
