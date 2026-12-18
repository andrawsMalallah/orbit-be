<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;

class SiteSettingController extends Controller
{
    public function __construct(private SiteSettingService $siteSettingService) {}

    public function index(): JsonResponse
    {
        return $this->settingsResponse();
    }

    public function update(UpdateSiteSettingsRequest $request): JsonResponse
    {
        $this->siteSettingService->update($request->validated());

        return $this->settingsResponse();
    }

    private function settingsResponse(): JsonResponse
    {
        return response()->json(['data' => [
            ...$this->siteSettingService->all(),
            'cv_url' => $this->siteSettingService->cvUrl(),
        ]]);
    }
}
