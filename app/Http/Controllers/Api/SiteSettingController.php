<?php

namespace App\Http\Controllers\Api;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\SiteSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class SiteSettingController extends Controller
{
    public function index(SiteSettingService $siteSettingService): JsonResponse
    {
        $settings = $siteSettingService->all();

        // Hidden links and skills stay private, so visitors can't find them in the response.
        foreach (['social_links', 'skills'] as $list) {
            $settings[$list] = collect($settings[$list] ?? [])
                ->where('is_visible', true)
                ->map(fn (array $item) => Arr::except($item, 'is_visible'))
                ->values();
        }

        $settings['cv_url'] = $this->cvIsShown() ? $siteSettingService->cvUrl() : null;

        return response()->json(['data' => $settings]);
    }

    private function cvIsShown(): bool
    {
        $aboutPage = Page::query()
            ->where('type', PageType::About)
            ->where('is_published', true)
            ->first();

        return $aboutPage !== null && ($aboutPage->content['show_cv_button'] ?? true);
    }
}
