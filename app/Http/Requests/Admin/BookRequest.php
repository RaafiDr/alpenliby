<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('access-admin') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'inventory_number' => ['nullable', 'string', 'max:50'],
            'entry_date' => ['nullable', 'date'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:150'],
            'publish_city' => ['nullable', 'string', 'max:100'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'year' => ['nullable', 'integer', 'min:1000', 'max:2100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'call_number' => ['nullable', 'string', 'max:40'],
            'source' => ['nullable', 'string', 'max:100'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'entry_month' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:5000'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_url' => ['nullable', 'url', 'max:255'],
            'remove_cover' => ['sometimes', 'boolean'],
            'initial_copies' => ['nullable', 'integer', 'min:0', 'max:100'],
            'shelf_id' => ['nullable', 'integer', 'exists:shelves,id'],
        ];
    }
}
