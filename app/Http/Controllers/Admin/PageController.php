<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePageRequest;
use App\Http\Resources\PageResource;
use App\Models\Page;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PageController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PageResource::collection(Page::query()->orderBy('title')->get());
    }

    public function update(UpdatePageRequest $request, Page $page): PageResource
    {
        $changes = $request->validated();

        // Merge, so sending one field never erases the others.
        if (isset($changes['content'])) {
            $changes['content'] = [...$page->content ?? [], ...$changes['content']];
        }

        $page->update($changes);

        return new PageResource($page);
    }
}
