<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ProjectResource::collection(
            Project::query()->visibleToPublic()->inDisplayOrder()->get(),
        );
    }

    public function show(string $slug): ProjectResource
    {
        $project = Project::query()
            ->visibleToPublic()
            ->where('slug', $slug)
            ->firstOrFail();

        return new ProjectResource($project);
    }
}
