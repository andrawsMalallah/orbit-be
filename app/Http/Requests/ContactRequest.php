<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    /** A field people can't see. Only bots fill it in. */
    public const string SPAM_TRAP_FIELD = 'website';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            self::SPAM_TRAP_FIELD => ['nullable'],
        ];
    }

    public function isSpam(): bool
    {
        return $this->filled(self::SPAM_TRAP_FIELD);
    }
}
