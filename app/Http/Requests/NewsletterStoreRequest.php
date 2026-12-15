<?php

namespace App\Http\Requests;

use App\Rules\NotDisposableEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class NewsletterStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('newsletter_email');

        $this->merge(['newsletter_email' => is_string($email) ? Str::lower($email) : $email]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'newsletter_email' => ['required', 'string', 'email', 'max:255', new NotDisposableEmail],
            // Honeypot: people never see this field, bots fill it in.
            'newsletter_website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'newsletter_email' => 'email address',
        ];
    }
}
