<?php

namespace App\Http\Requests\Admin;

use App\Enums\PageType;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePageRequest extends FormRequest
{
    private const int MAX_CUSTOM_FIELDS = 10;

    public function authorize(): bool
    {
        return true;
    }

    /** An empty title goes back to the page's default name. */
    protected function prepareForValidation(): void
    {
        if ($this->exists('title') && blank($this->input('title'))) {
            $this->merge(['title' => ucfirst($this->route('page')->type->value)]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'is_published' => ['boolean'],
            'content' => ['sometimes', 'array'],
            ...$this->contentRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'content.custom_fields.max' => sprintf('You can add up to %d contact fields.', self::MAX_CUSTOM_FIELDS),
            'content.custom_fields.*.label.required' => 'Enter a name.',
            'content.custom_fields.*.value.required' => 'Enter a value.',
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
            'content.label' => 'small label',
            'content.body' => 'text',
            'content.skills_label' => 'small label',
            'content.cv_button_text' => 'button text',
            'content.social_links_label' => 'small label',
            'content.form_label' => 'small label',
            'content.submit_button_text' => 'button text',
            'content.display_email' => 'email',
            'content.display_phone' => 'phone',
            'content.custom_fields.*.label' => 'name',
            'content.custom_fields.*.value' => 'value',
        ];
    }

    /**
     * Each page type has a fixed set of fields. Anything else is dropped.
     *
     * @return array<string, mixed>
     */
    private function contentRules(): array
    {
        return match ($this->route('page')->type) {
            PageType::About => [
                'content.label' => ['nullable', 'string', 'max:100'],
                'content.body' => ['nullable', 'string', 'max:20000'],
                'content.show_skills' => ['boolean'],
                'content.skills_label' => ['nullable', 'string', 'max:100'],
                'content.show_cv_button' => ['boolean'],
                'content.cv_button_text' => ['nullable', 'string', 'max:50'],
                'content.show_social_links' => ['boolean'],
                'content.social_links_label' => ['nullable', 'string', 'max:100'],
            ],
            PageType::Contact => [
                'content.label' => ['nullable', 'string', 'max:100'],
                'content.display_email' => ['nullable', 'email', 'max:255'],
                'content.display_phone' => ['nullable', 'string', 'max:50'],
                'content.form_enabled' => ['boolean'],
                'content.form_label' => ['nullable', 'string', 'max:100'],
                'content.submit_button_text' => ['nullable', 'string', 'max:50'],
                'content.custom_fields' => ['array', 'list', 'max:'.self::MAX_CUSTOM_FIELDS],
                'content.custom_fields.*.label' => ['required', 'string', 'max:50'],
                'content.custom_fields.*.value' => ['required', 'string', 'max:255'],
            ],
        };
    }
}
