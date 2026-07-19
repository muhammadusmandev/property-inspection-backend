<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => 'sometimes|string|max:100',
            'last_name' => 'sometimes|string|max:100',
            'email' => [
                'sometimes',
                'email',
                Rule::unique('users', 'email')->ignore($this->route('client')),
            ],
            'phone_number' => 'nullable|string|max:20|phone:AUTO',
            'gender'       => 'sometimes|in:male,female,other',
            // Company details
            'company' => 'sometimes|nullable|string|max:150',
            'website' => 'sometimes|nullable|url|max:255',
            'incorporation_no' => 'sometimes|nullable|string|max:100',
            'logo' => 'sometimes|nullable|image|mimes:jpeg,jpg,png,webp|max:2048',
            'remove_logo' => 'sometimes|boolean',
            'address' => 'sometimes|nullable|string|min:5|max:100',
            'address_2' => 'sometimes|nullable|string|max:100',
            'city' => 'sometimes|nullable|string|min:2|max:50',
            'state' => 'sometimes|nullable|string|max:50',
            'postal_code' => 'sometimes|nullable|string|max:20',
            'country' => 'sometimes|nullable|string|max:100',
        ];
    }

     /**
     * Get custom validation messages.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('validationMessages.email.unique'),
            'phone_number.phone' => __('validationMessages.phone_number.phone'),
            'gender.in' => __('validationMessages.gender.in'),
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     * @return void
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Oops! Validation Failed.',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
