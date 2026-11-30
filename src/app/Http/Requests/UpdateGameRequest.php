<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGameRequest extends FormRequest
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
            'title' => ['required', 'string', Rule::unique('games')->ignore($this->route('game')), 'max:255'],
            'description' => ['string', 'max:2000', 'nullable'],
            'release_date' => ['required', 'date_format:Y-m-d'],
            'cover_url' => ['url', 'max:255', 'nullable'],
            'genre_ids' => ['required', 'array', 'min:1'],
            'genre_ids.*' => ['integer', 'exists:genres,id'],
            'platform_ids' => ['required', 'array', 'min:1'],
            'platform_ids.*' => ['integer', 'exists:platforms,id']
        ];
    }
}
