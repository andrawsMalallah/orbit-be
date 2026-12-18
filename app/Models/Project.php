<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Services\FileUploadService;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    /** Lowercase letters and numbers, separated by single hyphens. */
    public const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    protected $fillable = [
        'name',
        'slug',
        'tagline',
        'description',
        'full_description',
        'tech_stack',
        'thumbnail_path',
        'cover_image_path',
        'live_url',
        'repo_url',
        'status',
        'featured',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'tech_stack' => 'array',
            'status' => ProjectStatus::class,
            'featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Projects visitors may see. "featured" is shown as "Active" in the dashboard.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        $query->where('featured', true)->where('status', '!=', ProjectStatus::Archived);
    }

    /**
     * The id settles ties, so projects with the same order number never swap places.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function inDisplayOrder(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    protected static function booted(): void
    {
        // Both run after the database change worked, so a failed save never loses a picture.
        static::updated(function (Project $project): void {
            $fileService = app(FileUploadService::class);

            foreach (['thumbnail_path', 'cover_image_path'] as $imageField) {
                if ($project->wasChanged($imageField)) {
                    $fileService->deleteAfterCommit($project->getOriginal($imageField));
                }
            }
        });

        static::deleted(function (Project $project): void {
            $fileService = app(FileUploadService::class);
            $fileService->deleteAfterCommit($project->thumbnail_path);
            $fileService->deleteAfterCommit($project->cover_image_path);
        });
    }
}
