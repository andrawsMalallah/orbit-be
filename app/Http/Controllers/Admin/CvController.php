<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadCvRequest;
use App\Models\SiteSetting;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Throwable;

class CvController extends Controller
{
    public function store(UploadCvRequest $request, FileUploadService $fileUploadService): JsonResponse
    {
        $newPath = $fileUploadService->storeCv($request->file('cv'));

        $setting = SiteSetting::query()->firstOrNew(['key' => SiteSetting::CV_PATH]);
        $previousPath = $setting->value;

        try {
            $setting->fill(['value' => $newPath])->save();
        } catch (Throwable $exception) {
            // The new file isn't in use, so don't leave it behind.
            $fileUploadService->delete($newPath);

            throw $exception;
        }

        $fileUploadService->deleteAfterCommit($previousPath);

        return response()->json(['url' => $fileUploadService->url($newPath)], 201);
    }

    public function destroy(FileUploadService $fileUploadService): JsonResponse
    {
        $setting = SiteSetting::query()->firstWhere('key', SiteSetting::CV_PATH);

        if ($setting) {
            $setting->delete();
            $fileUploadService->deleteAfterCommit($setting->value);
        }

        return response()->json(['message' => 'CV removed.']);
    }
}
