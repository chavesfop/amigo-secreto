<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RevealParticipantRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $token = $this->input('token');

        if (is_string($token) && preg_match('/\A(?:[0-9a-f]{8}-){3}[0-9a-f]{8}\z/i', $token)) {
            $this->merge(['token' => strtolower(str_replace('-', '', $token))]);
        } elseif (is_string($token)) {
            $this->merge(['token' => strtolower($token)]);
        }
    }

    public function rules(): array
    {
        return ['token' => ['bail', 'required', 'string', 'regex:/\A(?:[0-9]{4}|[0-9a-f]{32})\z/']];
    }

    public function messages(): array
    {
        return [
            'token.required' => 'Informe o token recebido no cadastro.',
            'token.*' => 'Digite os quatro dígitos do token ou cole o código antigo por inteiro.',
        ];
    }
}
