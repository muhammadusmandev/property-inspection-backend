<?php

namespace App\Requests;

use App\Enums\InspectionType;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateReportRequest extends FormRequest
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
            'title' => 'required|string',
            'property_id' => 'required|integer|exists:properties,id',
            'type' => ['required', Rule::enum(InspectionType::class)],
            'report_date' => 'required|date',
            'type' => ['required', Rule::enum(InspectionType::class)],
            'occupancy_status' => [
                'nullable',
                Rule::in(['vacant', 'owner-occupied', 'tenant-occupied', 'under-construction', 'unknown']),
            ],
            'access_instructions' => 'nullable|string|max:5000',
            'key_location' => 'nullable|string|max:255',
            'key_return_instructions' => 'nullable|string|max:5000',
            'scheduled_date' => 'nullable|date',
            'scheduled_time' => 'nullable|date_format:H:i',
            'special_instructions' => 'nullable|string|max:5000',
        ];
    }

      /**
     * Handle a failed validation attempt.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     * @return void
     */
    protected function failedValidation(Validator  $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation failed.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
