<?php

namespace App\Http\Resources;

use App\Models\Project;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Project */
class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fileService = app(FileUploadService::class);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'tagline' => $this->tagline,
            'description' => $this->description,
            'full_description' => $this->full_description,
            'tech_stack' => $this->tech_stack ?? [],
            'thumbnail_path' => $this->thumbnail_path,
            'thumbnail_url' => $fileService->url($this->thumbnail_path),
            'cover_image_path' => $this->cover_image_path,
            'cover_image_url' => $fileService->url($this->cover_image_path),
            'live_url' => $this->live_url,
            'repo_url' => $this->repo_url,
            'status' => $this->status->value,
            'featured' => $this->featured,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
