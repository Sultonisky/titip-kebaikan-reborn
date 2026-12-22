<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Gallery\IndexPublicGalleriesRequest;
use App\Http\Resources\Campaign\CategoryResource;
use App\Http\Resources\Gallery\PublicGalleryResource;
use App\Services\Gallery\GalleryQueryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicGalleryController extends Controller
{
    public function categories(GalleryQueryService $queryService): AnonymousResourceCollection
    {
        return CategoryResource::collection($queryService->publicCategories());
    }

    public function index(
        IndexPublicGalleriesRequest $request,
        GalleryQueryService $queryService,
    ): AnonymousResourceCollection {
        return PublicGalleryResource::collection($queryService->paginatePublic($request->validated()));
    }

    public function show(string $slug, GalleryQueryService $queryService): PublicGalleryResource
    {
        return new PublicGalleryResource($queryService->findPublicBySlug($slug));
    }
}
