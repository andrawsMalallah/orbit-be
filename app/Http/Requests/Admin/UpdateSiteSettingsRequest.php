<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Each form sends only its own settings. Names that aren't listed here are dropped. */
class UpdateSiteSettingsRequest extends FormRequest
{
    private const array MENU_PAGES = ['projects', 'about', 'contact'];

    private const int MAX_SOCIAL_LINKS = 10;

    private const int MAX_SKILLS = 40;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Brand
            'site_title' => ['nullable', 'string', 'max:100'],
            'footer_copyright' => ['nullable', 'string', 'max:255'],

            // Menu: every page exactly once, in the order it is shown
            'menu' => ['array', 'list', 'size:'.count(self::MENU_PAGES)],
            'menu.*.page' => ['required', 'distinct', Rule::in(self::MENU_PAGES)],
            'menu.*.label' => ['nullable', 'string', 'max:30'],

            // Top section
            'hero_label' => ['nullable', 'string', 'max:100'],
            'hero_headline' => ['nullable', 'string', 'max:255'],
            'hero_role' => ['nullable', 'string', 'max:100'],
            'bio_text' => ['nullable', 'string', 'max:2000'],
            'show_availability' => ['boolean'],
            'availability_text' => ['nullable', 'string', 'max:100'],
            'show_hero_buttons' => ['boolean'],
            'projects_button_text' => ['nullable', 'string', 'max:50'],
            'contact_button_text' => ['nullable', 'string', 'max:50'],

            // Projects
            'projects_label' => ['nullable', 'string', 'max:100'],
            'projects_heading' => ['nullable', 'string', 'max:100'],

            // Profile
            'social_links' => ['array', 'list', 'max:'.self::MAX_SOCIAL_LINKS],
            'social_links.*.label' => ['required', 'string', 'max:50'],
            'social_links.*.url' => ['required', 'string', 'max:500', 'url:http,https'],
            'social_links.*.is_visible' => ['required', 'boolean'],
            'skills' => ['array', 'list', 'max:'.self::MAX_SKILLS],
            'skills.*.label' => ['required', 'string', 'max:50'],
            'skills.*.is_visible' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'social_links.max' => sprintf('You can add up to %d links.', self::MAX_SOCIAL_LINKS),
            'social_links.*.label.required' => 'Enter a name.',
            'social_links.*.url.required' => 'Enter a web address.',
            'social_links.*.url.url' => 'Enter a full web address that starts with https:// or http://.',
            'skills.max' => sprintf('You can add up to %d skills.', self::MAX_SKILLS),
            'skills.*.label.required' => 'Enter a name.',
        ];
    }

    /**
     * Plain field names for error messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'menu.*.label' => 'name',
            'bio_text' => 'intro text',
            'social_links.*.label' => 'name',
            'social_links.*.url' => 'web address',
            'skills.*.label' => 'name',
        ];
    }
}
