<?php

namespace Database\Seeders;

use App\Enums\PageType;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates only what is missing, so running it again never changes existing content.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->createAdmin();
        $this->createSettings();
        $this->createPages();
    }

    /**
     * Looks for any account, not for this email. Otherwise, running the seeder after the
     * owner changed their email would add a second admin with the default password.
     */
    private function createAdmin(): void
    {
        User::query()->firstOr(fn () => User::query()->create([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'password' => '11111111',
        ]));
    }

    /** Every other setting gets its row when the owner first saves it. */
    private function createSettings(): void
    {
        $settings = [
            'site_title' => 'Orbit',
            'hero_headline' => null,
            'bio_text' => null,
            'footer_copyright' => null,
        ];

        foreach ($settings as $key => $value) {
            SiteSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /** The dashboard can edit pages, but not create them. */
    private function createPages(): void
    {
        Page::query()->firstOrCreate(['slug' => 'about'], [
            'type' => PageType::About,
            'title' => 'About',
            'content' => ['body' => null, 'show_social_links' => true],
        ]);

        Page::query()->firstOrCreate(['slug' => 'contact'], [
            'type' => PageType::Contact,
            'title' => 'Contact',
            'content' => ['display_email' => null, 'display_phone' => null, 'form_enabled' => true],
        ]);
    }
}
