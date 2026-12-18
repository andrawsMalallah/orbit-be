<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Arr;
use Throwable;

class ProjectService
{
    /** The picture fields of the project form, and the column that keeps each one's path. */
    private const array IMAGE_COLUMNS = [
        'thumbnail' => 'thumbnail_path',
        'cover_image' => 'cover_image_path',
    ];

    public function __construct(private FileUploadService $fileUploadService) {}

    /**
     * Saves a project together with its pictures. The Project model deletes replaced pictures.
     *
     * @param  array<string, mixed>  $values  Validated values, including the picture fields.
     */
    public function save(Project $project, array $values): Project
    {
        $newPaths = [];

        try {
            foreach (self::IMAGE_COLUMNS as $field => $column) {
                $picture = Arr::pull($values, $field);
                $shouldRemove = Arr::pull($values, "remove_{$field}");

                if ($picture) {
                    $values[$column] = $newPaths[] = $this->fileUploadService->storeImage($picture);
                } elseif ($shouldRemove) {
                    $values[$column] = null;
                }
            }

            $project->fill($values)->save();
        } catch (Throwable $exception) {
            // The project wasn't saved, so nothing uses the pictures stored above.
            foreach ($newPaths as $newPath) {
                $this->fileUploadService->delete($newPath);
            }

            throw $exception;
        }

        return $project;
    }
}
