<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadCvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cv' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cv.mimes' => 'Choose a PDF file.',
            'cv.max' => 'The CV can be up to 5 MB.',
            // PHP itself refuses the file when it is over the server's upload limit.
            'cv.uploaded' => 'The upload failed. The CV can be up to 5 MB.',
        ];
    }
}
