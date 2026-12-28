<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => \App\Support\Input::nameRules(100),
            'last_name' => \App\Support\Input::nameRules(100),
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            // Whoever controls the email can reset the password, so changing it needs the password.
            'current_password' => $this->changesEmail() ? ['required', 'current_password'] : ['exclude'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'current_password.required' => __('Enter your current password to change your email address.'),
            'current_password.current_password' => __('This password is not correct.'),
        ];
    }

    private function changesEmail(): bool
    {
        return $this->input('email') !== $this->user()->email;
    }
}
