<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The three fixed social links become one ordered list that can also hold custom links.
 * "is_visible" goes away, because an empty text is now the way to hide it.
 */
return new class extends Migration
{
    private const array OLD_LINKS = [
        'social_github' => 'GitHub',
        'social_linkedin' => 'LinkedIn',
        'social_twitter' => 'Twitter',
    ];

    public function up(): void
    {
        $savedLinks = DB::table('site_settings')->whereIn('key', array_keys(self::OLD_LINKS))->get()->keyBy('key');

        $links = collect(self::OLD_LINKS)
            ->filter(fn (string $label, string $key) => filled($savedLinks->get($key)?->value))
            ->map(fn (string $label, string $key) => [
                'label' => $label,
                'url' => $savedLinks[$key]->value,
                'is_visible' => (bool) $savedLinks[$key]->is_visible,
            ])
            ->values();

        if ($links->isNotEmpty()) {
            DB::table('site_settings')->insert([
                'key' => 'social_links',
                'value' => $links->toJson(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('site_settings')->whereIn('key', array_keys(self::OLD_LINKS))->delete();

        // Text that was hidden must not appear on the site once the column is gone.
        DB::table('site_settings')->where('is_visible', false)->update(['value' => null]);

        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn('is_visible');
        });
    }

    /** Custom links don't fit the old rows, so the list itself is kept as it is. */
    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->boolean('is_visible')->default(true);
        });
    }
};
