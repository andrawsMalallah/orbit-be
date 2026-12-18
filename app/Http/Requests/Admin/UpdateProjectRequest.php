<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    use ValidatesProjectImages;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $projectId = $this->route('project')?->id ?? $this->route('project');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'regex:'.Project::SLUG_PATTERN, Rule::unique('projects', 'slug')->ignore($projectId)],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'full_description' => ['nullable', 'string'],
            'tech_stack' => ['nullable', 'array'],
            'tech_stack.*' => ['string', 'max:100'],
            'live_url' => ['nullable', 'url:http,https', 'max:255'],
            'repo_url' => ['nullable', 'url:http,https', 'max:255'],
            'status' => ['sometimes', Rule::enum(ProjectStatus::class)],
            'featured' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
            ...$this->imageRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Use only lowercase letters, numbers and hyphens, for example my-project.',
            'live_url.url' => 'Enter a full web address that starts with https:// or http://.',
            'repo_url.url' => 'Enter a full web address that starts with https:// or http://.',
            ...$this->imageMessages(),
        ];
    }
}
