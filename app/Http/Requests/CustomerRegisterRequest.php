<?php

namespace App\Http\Requests;

use App\Rules\NotDisposableEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CustomerRegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'register_name' => ['required', 'string', 'max:255'],
            'register_phone' => ['required', 'string', 'max:50', 'unique:customers,phone'],
            'register_email' => ['required', 'email', 'max:255', 'unique:customers,email', new NotDisposableEmail],
            'register_password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
