<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/**
 * The only place that stores, deletes or builds addresses for uploaded files.
 * FILESYSTEM_DISK decides where they go: "public" on a local computer, "s3" (Neon) on the live site.
 */
class FileUploadService
{
    public function storeImage(UploadedFile $file): string
    {
        return $this->store($file, 'uploads');
    }

    public function storeCv(UploadedFile $file): string
    {
        return $this->store($file, 'cv');
    }

    private function store(UploadedFile $file, string $directory): string
    {
        // The extension comes from the file's real contents. The sender's file name can't be trusted.
        $filename = Str::uuid()->toString().'.'.$file->extension();

        $path = $file->storeAs($directory, $filename);

        if ($path === false) {
            throw new ServiceUnavailableHttpException(message: 'The file could not be saved. Please try again.');
        }

        return $path;
    }

    public function delete(string $path): void
    {
        Storage::delete($path);
    }

    /**
     * Deletes the file once the database change is final, so a failed change never loses a file.
     */
    public function deleteAfterCommit(?string $path): void
    {
        if ($path) {
            DB::afterCommit(fn () => $this->delete($path));
        }
    }

    public function url(?string $path): ?string
    {
        return $path ? Storage::url($path) : null;
    }
}
