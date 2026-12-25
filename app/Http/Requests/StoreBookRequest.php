<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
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
        'title' => ['required', 'string', 'max:255'],
        'category_id' => ['required', 'integer', 'exists:categories,id'],
        'authors' => ['required', 'array', 'min:1'],
        'authors.*' => ['required', 'string', 'max:255'],
        'quantity' => ['required', 'integer', 'min:0'],
        'price' => ['required', 'numeric', 'min:0'],
        'description' => ['nullable', 'string'],
        ];
    }
}
