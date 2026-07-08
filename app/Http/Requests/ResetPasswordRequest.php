<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest{
	
    public function authorize(): bool
    {
        // true if you want anyone to access this request
        return true;
    }

    public function rules(): array
    {
        return [
            'email'    => 'required|email',
            'token'    => 'required|string',
            'password' => 'required|string|confirmed|min:8',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required'    => 'Email is required.',
            'email.email'       => 'Please enter a valid email.',
            'token.required'    => 'Reset token is required.',
            'password.required' => 'Password is required.',
            'password.confirmed'=> 'Password confirmation does not match.',
        ];
    }
}
