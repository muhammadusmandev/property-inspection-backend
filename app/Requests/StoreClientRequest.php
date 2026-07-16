<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreClientRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone_number' => 'nullable|string|max:20|phone:AUTO',
            'gender' => 'required|in:male,female,other',
            'company' => 'nullable|string|max:150',
            'website' => 'nullable|url|max:255',
            'incorporation_no' => 'nullable|string|max:100',
            // Company logo
            'logo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
            'address' => 'nullable|string|min:5|max:100',
            'address_2' => 'nullable|string|max:100',
            'city' => 'nullable|string|min:2|max:50',
            'state' => 'nullable|string|max:50',
            'postal_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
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
            'address.required' => 'Must add address.',
            'address.min' => 'Address must be at least 5 characters long.',
            'city.required' => 'Must add city.',
            'city.min' => 'City must be at least 2 characters long.',
            'postal_code.required' => 'Must add zip code.',
            'country.required' => 'Must select country.',
            'website.url' => 'Please enter a valid website URL.'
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
