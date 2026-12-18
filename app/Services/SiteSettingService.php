<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;

class SiteSettingService
{
    public function __construct(private FileUploadService $fileUploadService) {}

    /** @return array<string, mixed> */
    public function all(): array
    {
        return SiteSetting::query()
            ->editable()
            ->get()
            ->pluck('value', 'key')
            ->all();
    }

    /**
     * Saves all the given settings or none of them, and leaves the others alone.
     *
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });
    }

    /** The name visitors see, used to sign the site's emails. */
    public function siteName(): string
    {
        $savedName = SiteSetting::query()->firstWhere('key', SiteSetting::SITE_TITLE)?->value;

        return is_string($savedName) && trim($savedName) !== ''
            ? trim($savedName)
            : config('orbit.default_site_name');
    }

    public function cvUrl(): ?string
    {
        return $this->fileUploadService->url(
            SiteSetting::query()->firstWhere('key', SiteSetting::CV_PATH)?->value,
        );
    }
}
