<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->user()->id),
            'bio' => ['nullable', 'string', 'max:200'],
            'blade' => ['nullable', 'string', 'max:100'],
            'forehand_rubber' => ['nullable', 'string', 'max:100'],
            'backhand_rubber' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['username' => $this->normalizeUsername($this->input('username'))]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->usernameMessages();
    }
}
