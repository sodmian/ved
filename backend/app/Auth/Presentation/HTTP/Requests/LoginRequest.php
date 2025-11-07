<?php

declare(strict_types=1);

namespace App\Auth\Presentation\HTTP\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->guest() || auth()->check() && $this->boolean('should_reauthenticate');
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required',
        ];
    }

    public function getCredentials(): array
    {
        return [
            'email' => mb_strtolower($this->input('email', '')),
            'password' => $this->input('password'),
        ];
    }
}
