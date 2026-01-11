<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRecipeRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'instructions' => ['sometimes', 'string'],
            'cuisine' => ['sometimes', 'nullable', 'string', 'max:255'],
            'preparation_time' => ['sometimes', 'integer', 'min:0'],
            'cooking_time' => ['sometimes', 'integer', 'min:0'],
            'servings' => ['sometimes', 'integer', 'min:1'],
            'dietary_info' => ['sometimes', 'nullable', 'array'],
            'dietary_info.*' => ['string', 'max:100'],
            'ingredients' => ['sometimes', 'array', 'min:1'],
            'ingredients.*.id' => ['required_with:ingredients', 'integer', 'exists:ingredients,id'],
            'ingredients.*.quantity' => ['required_with:ingredients', 'string', 'max:100'],
            'ingredients.*.unit' => ['sometimes', 'nullable', 'string', 'max:50'],

        ];
    }
}
