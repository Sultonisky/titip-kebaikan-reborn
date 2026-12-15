<?php

namespace App\Http\Controllers\Api\V1;

use App\Exports\Donation\DonationExport;
use App\Exports\Donation\DonationsExport;
use App\Exports\Donation\DonorExport;
use App\Exports\Donation\DonorsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\IndexDonationsRequest;
use App\Http\Requests\Donation\IndexDonorsRequest;
use App\Http\Resources\Donation\DonationResource;
use App\Http\Resources\Donation\DonorResource;
use App\Models\Donation;
use App\Models\Donor;
use App\Services\Donation\DonationQueryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DonationController extends Controller
{
    public function index(
        IndexDonationsRequest $request,
        DonationQueryService $queryService,
    ): AnonymousResourceCollection {
        Gate::authorize('viewAny', Donation::class);

        return DonationResource::collection($queryService->paginate($request->validated()));
    }

    public function show(Donation $donation, DonationQueryService $queryService): DonationResource
    {
        Gate::authorize('view', $donation);

        return new DonationResource($queryService->find($donation));
    }

    public function exportDonations(IndexDonationsRequest $request): BinaryFileResponse
    {
        Gate::authorize('export', Donation::class);

        $timestamp = now()->setTimezone('Asia/Jakarta')->format('Ymd_His');
        $filename = "donasi_{$timestamp}.xlsx";

        return Excel::download(
            new DonationsExport($request->validated()),
            $filename,
        );
    }

    public function exportDonation(Donation $donation): BinaryFileResponse
    {
        Gate::authorize('export', Donation::class);
        Gate::authorize('view', $donation);

        $timestamp = now()->setTimezone('Asia/Jakarta')->format('Ymd_His');
        $filename = "donasi_{$donation->order_id}_{$timestamp}.xlsx";

        return Excel::download(
            new DonationExport($donation),
            $filename,
        );
    }

    public function indexDonors(
        IndexDonorsRequest $request,
        DonationQueryService $queryService,
    ): AnonymousResourceCollection {
        Gate::authorize('viewAny', Donor::class);

        return DonorResource::collection($queryService->paginateDonors($request->validated()));
    }

    public function showDonor(Donor $donor, DonationQueryService $queryService): DonorResource
    {
        Gate::authorize('view', $donor);

        return new DonorResource($queryService->findDonor($donor));
    }

    public function exportDonors(IndexDonorsRequest $request): BinaryFileResponse
    {
        Gate::authorize('export', Donor::class);

        $timestamp = now()->setTimezone('Asia/Jakarta')->format('Ymd_His');
        $filename = "donatur_{$timestamp}.xlsx";

        return Excel::download(
            new DonorsExport($request->validated()),
            $filename,
        );
    }

    public function exportDonor(Donor $donor): BinaryFileResponse
    {
        Gate::authorize('export', Donor::class);
        Gate::authorize('view', $donor);

        $timestamp = now()->setTimezone('Asia/Jakarta')->format('Ymd_His');
        $filename = "donatur_{$donor->id}_{$timestamp}.xlsx";

        return Excel::download(
            new DonorExport($donor),
            $filename,
        );
    }
}
