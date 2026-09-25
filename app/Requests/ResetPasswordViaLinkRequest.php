<?php

namespace App\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordViaLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => [ 'required', 'string']
        ];
    }
}
