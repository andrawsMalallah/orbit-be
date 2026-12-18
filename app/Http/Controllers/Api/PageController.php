<?php

namespace App\Http\Controllers\Api;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Resources\PageResource;
use App\Models\Page;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PageController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $pages = Page::query()
            ->where('is_published', true)
            ->whereIn('type', [PageType::About, PageType::Contact])
            ->orderBy('title')
            ->get();

        return PageResource::collection($pages);
    }

    public function show(string $slug): PageResource
    {
        $page = Page::query()
            ->where('slug', $slug)
            ->whereIn('type', [PageType::About, PageType::Contact])
            ->where('is_published', true)
            ->firstOrFail();

        return new PageResource($page);
    }
}
