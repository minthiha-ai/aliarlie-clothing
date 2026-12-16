<?php

namespace App\Http\Requests;

use App\Rules\NotDisposableEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user('customer');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $emailChanged = $this->input('email') !== $this->user('customer')?->email;

        // Google accounts have a random password their owner has never seen.
        $needsCurrentPassword = ! $this->user('customer')?->google_id && ($emailChanged || $this->filled('password'));

        return [
            'current_password' => $needsCurrentPassword ? ['required', 'current_password:customer'] : ['nullable'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:50',
                Rule::unique('customers', 'phone')->ignore($this->user('customer')?->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->ignore($this->user('customer')?->id),
                ...($emailChanged ? [new NotDisposableEmail] : []),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter your current password to change your email or password.',
            'current_password.current_password' => 'Your current password is not correct.',
        ];
    }
}
