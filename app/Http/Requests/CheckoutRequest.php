<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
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
            'billing_name' => ['required', 'string', 'max:255'],
            'billing_phone' => ['required', 'string', 'max:50'],
            'billing_email' => ['required', 'email', 'max:255'],
            'billing_address_line1' => ['required', 'string', 'max:255'],
            'billing_state_region_id' => ['required', 'integer', 'exists:state_regions,id'],
            'billing_township_id' => [
                'required',
                'integer',
                'exists:townships,id',
                Rule::exists('townships', 'id')->where('state_region_id', $this->input('billing_state_region_id')),
            ],
            'order_notes' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', 'in:cod,online_payment'],
            'payment_id' => [
                'required_if:payment_method,online_payment', 'nullable', 'integer',
                Rule::exists('payments', 'id')->where('status', 'active')->where('payment_type', 'online_payment'),
            ],
            'payment_proof_photo' => ['required_if:payment_method,online_payment', 'nullable', 'image', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'billing_name.required' => 'Please enter the receiver’s name.',
            'billing_phone.required' => 'Please enter a phone number.',
            'billing_email.required' => 'Please enter your email address.',
            'billing_email.email' => 'Please enter a valid email address.',
            'billing_address_line1.required' => 'Please enter your address.',
            'billing_state_region_id.required' => 'Please select your state / region.',
            'billing_township_id.required' => 'Please select your township.',
            'payment_method.required' => 'Please choose a payment method.',
            'payment_method.in' => 'Please select a valid payment method.',
            'payment_id.required_if' => 'Please select an online payment account.',
            'payment_id.exists' => 'The selected payment account is unavailable.',
            'payment_proof_photo.required_if' => 'Please upload your payment proof for online payments.',
            'payment_proof_photo.image' => 'Payment proof must be an image file.',
            'payment_proof_photo.max' => 'Payment proof must be smaller than 2MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'billing_name' => 'name',
            'billing_phone' => 'phone',
            'billing_email' => 'email',
            'billing_address_line1' => 'address',
            'billing_state_region_id' => 'state / region',
            'billing_township_id' => 'township',
        ];
    }
}
