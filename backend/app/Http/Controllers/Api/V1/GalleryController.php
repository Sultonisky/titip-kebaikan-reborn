<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Gallery\CreateGallery;
use App\Actions\Gallery\DeleteGallery;
use App\Actions\Gallery\DeleteGalleryItem;
use App\Actions\Gallery\RestoreGallery;
use App\Actions\Gallery\UpdateGallery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Gallery\IndexGalleriesRequest;
use App\Http\Requests\Gallery\StoreGalleryRequest;
use App\Http\Requests\Gallery\UpdateGalleryRequest;
use App\Http\Resources\Campaign\CategoryResource;
use App\Http\Resources\Gallery\GalleryResource;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Services\Gallery\GalleryQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class GalleryController extends Controller
{
    public function categories(GalleryQueryService $queryService): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Gallery::class);

        return CategoryResource::collection($queryService->categories());
    }

    public function index(
        IndexGalleriesRequest $request,
        GalleryQueryService $queryService,
    ): AnonymousResourceCollection {
        Gate::authorize('viewAny', Gallery::class);

        return GalleryResource::collection($queryService->paginate($request->validated()));
    }

    public function store(
        StoreGalleryRequest $request,
        CreateGallery $action,
        GalleryQueryService $queryService,
    ): JsonResponse {
        Gate::authorize('create', Gallery::class);
        $gallery = $action->execute($request->validated());

        return (new GalleryResource($queryService->find($gallery)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Gallery $gallery, GalleryQueryService $queryService): GalleryResource
    {
        Gate::authorize('view', $gallery);

        return new GalleryResource($queryService->find($gallery));
    }

    public function update(
        UpdateGalleryRequest $request,
        Gallery $gallery,
        UpdateGallery $action,
        GalleryQueryService $queryService,
    ): GalleryResource {
        Gate::authorize('update', $gallery);

        return new GalleryResource($queryService->find($action->execute($gallery, $request->validated())));
    }

    public function destroy(Gallery $gallery, DeleteGallery $action): JsonResponse
    {
        Gate::authorize('delete', $gallery);
        $action->execute($gallery);

        return response()->json(['ok' => true]);
    }

    public function destroyItem(
        Gallery $gallery,
        GalleryItem $item,
        DeleteGalleryItem $action,
    ): JsonResponse {
        Gate::authorize('update', $gallery);
        $action->execute($item);

        return response()->json(['ok' => true]);
    }

    public function restore(int $id, RestoreGallery $action, GalleryQueryService $queryService): GalleryResource
    {
        $gallery = Gallery::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $gallery);

        return new GalleryResource($queryService->find($action->execute($gallery)));
    }
}
